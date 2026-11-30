<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('admin', true);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { fail('Invalid request.', 405); }
if (!csrf_verify()) { fail('Session expired. Refresh the page.', 419); }

function posted_days(): array { return array_values(array_intersect(DAYS, (array)($_POST['days'] ?? []))); }

$action = $_POST['action'] ?? '';
switch ($action) {
    case 'add_specialty':
        $name = trim($_POST['name'] ?? '');
        if (mb_strlen($name) < 2 || mb_strlen($name) > 80) { fail('Specialty name must be 2-80 characters.'); }
        if (fetch_one('SELECT id FROM specialties WHERE name = ?', [$name])) { fail('That specialty already exists.'); }
        q('INSERT INTO specialties (name) VALUES (?)', [$name]);
        json_out(['success' => true, 'message' => 'Specialty added.']);

    case 'add_doctor':
        $name  = trim($_POST['full_name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $phone = trim($_POST['phone'] ?? '');
        $pass  = (string)($_POST['password'] ?? '');
        $spec  = (int)($_POST['specialty_id'] ?? 0);
        $bio   = mb_substr(trim($_POST['bio'] ?? ''), 0, 255);
        $days  = posted_days();
        $start = trim($_POST['start_time'] ?? '');
        $end   = trim($_POST['end_time'] ?? '');

        if (!valid_name($name)) { fail('Enter a valid doctor name.'); }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 120) { fail('Enter a valid email address.'); }
        if (!valid_phone($phone)) { fail('Enter a valid phone number.'); }
        if ($err = password_error($pass)) { fail($err); }
        if (!fetch_one('SELECT id FROM specialties WHERE id = ?', [$spec])) { fail('Select a medical specialty.'); }
        if (!$days) { fail('Select at least one available day.'); }
        if (!valid_time($start) || !valid_time($end) || $start >= $end) { fail('Enter valid working hours (start before end).'); }
        if (fetch_one('SELECT id FROM users WHERE email = ?', [$email])) { fail('A user with this email already exists.'); }

        $db = db();
        try {
            $db->begin_transaction();
            q('INSERT INTO users (full_name, email, phone, password, role) VALUES (?, ?, ?, ?, "doctor")',
              [$name, $email, $phone, password_hash($pass, PASSWORD_DEFAULT)]);
            $uid = (int)$db->insert_id;
            q('INSERT INTO doctors (user_id, specialty_id, bio, is_available, available_days, start_time, end_time) VALUES (?, ?, ?, 1, ?, ?, ?)',
              [$uid, $spec, $bio !== '' ? $bio : null, implode(',', $days), $start . ':00', $end . ':00']);
            $db->commit();
        } catch (mysqli_sql_exception $ex) {
            $db->rollback();
            fail('Could not add the doctor. Please try again.', 500);
        }
        json_out(['success' => true, 'message' => 'Doctor account created.']);

    case 'update_availability':
        $id    = (int)($_POST['doctor_id'] ?? 0);
        $avail = isset($_POST['is_available']) ? 1 : 0;
        $days  = posted_days();
        $start = trim($_POST['start_time'] ?? '');
        $end   = trim($_POST['end_time'] ?? '');
        if (!fetch_one('SELECT id FROM doctors WHERE id = ?', [$id])) { fail('Doctor not found.', 404); }
        if (!valid_time($start) || !valid_time($end) || $start >= $end) { fail('Enter valid working hours (start before end).'); }
        if ($avail && !$days) { fail('Select at least one available day.'); }
        q('UPDATE doctors SET is_available = ?, available_days = ?, start_time = ?, end_time = ? WHERE id = ?',
          [$avail, implode(',', $days), $start . ':00', $end . ':00', $id]);
        json_out(['success' => true, 'message' => 'Availability updated.']);

    default:
        fail('Unknown action.', 400);
}