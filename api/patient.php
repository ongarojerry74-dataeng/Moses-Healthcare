<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('patient', true);
$action = $_REQUEST['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_verify()) { fail('Session expired. Refresh the page.', 419); }

switch ($action) {
    case 'doctors': // filter doctors by specialty
        $sid = (int)($_GET['specialty_id'] ?? 0);
        $rows = fetch_all(
            "SELECT d.id, u.full_name, d.bio, d.available_days,
                    TIME_FORMAT(d.start_time,'%H:%i') AS from_time, TIME_FORMAT(d.end_time,'%H:%i') AS to_time
             FROM doctors d JOIN users u ON u.id = d.user_id
             WHERE d.specialty_id = ? AND d.is_available = 1 ORDER BY u.full_name", [$sid]);
        json_out(['success' => true, 'doctors' => $rows]);

    case 'slots':
        json_out(['success' => true, 'slots' => get_free_slots((int)($_GET['doctor_id'] ?? 0), (string)($_GET['date'] ?? ''))]);

    case 'book':
        $patient = fetch_one('SELECT id FROM patients WHERE user_id = ?', [$user['id']]);
        if (!$patient) { fail('Patient profile not found.', 404); }
        $doctorId = (int)($_POST['doctor_id'] ?? 0);
        $specId   = (int)($_POST['specialty_id'] ?? 0);
        $date     = trim($_POST['appointment_date'] ?? '');
        $time     = trim($_POST['appointment_time'] ?? '');
        $reason   = trim($_POST['reason'] ?? '');

        if (!$specId) { fail('Select a medical specialty.'); }
        if (!$doctorId) { fail('Select a doctor.'); }
        if (!valid_date($date) || $date < date('Y-m-d')) { fail('Select a valid appointment date (today or later).'); }
        if (!valid_time($time)) { fail('Select a preferred time.'); }
        if (mb_strlen($reason) < 5 || mb_strlen($reason) > 500) { fail('Reason must be between 5 and 500 characters.'); }
        if (!fetch_one('SELECT id FROM doctors WHERE id = ? AND specialty_id = ? AND is_available = 1', [$doctorId, $specId])) {
            fail('The selected doctor is not available for this specialty.');
        }
        if (!in_array($time, get_free_slots($doctorId, $date), true)) {
            fail('That time slot is not available. Please choose another.');
        }

        $db = db();
        try {
            $db->begin_transaction();
            $clash = fetch_one("SELECT id FROM appointments WHERE doctor_id = ? AND appointment_date = ? AND appointment_time = ?
                                AND status IN ('pending','confirmed') FOR UPDATE", [$doctorId, $date, $time . ':00']);
            if ($clash) { $db->rollback(); fail('That slot was just taken. Please choose another.'); }
            q('INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, reason) VALUES (?, ?, ?, ?, ?)',
              [(int)$patient['id'], $doctorId, $date, $time . ':00', $reason]);
            $db->commit();
        } catch (mysqli_sql_exception $ex) {
            $db->rollback();
            fail('Could not book the appointment. Please try again.', 500);
        }
        json_out(['success' => true, 'message' => 'Appointment booked. Waiting for doctor confirmation.']);

    case 'cancel':
        $id = (int)($_POST['id'] ?? 0);
        $st = q("UPDATE appointments a JOIN patients p ON p.id = a.patient_id
                 SET a.status = 'cancelled'
                 WHERE a.id = ? AND p.user_id = ? AND a.status IN ('pending','confirmed')", [$id, $user['id']]);
        if ($st->affected_rows < 1) { fail('Appointment cannot be cancelled.'); }
        json_out(['success' => true, 'message' => 'Appointment cancelled.']);

    default:
        fail('Unknown action.', 400);
}