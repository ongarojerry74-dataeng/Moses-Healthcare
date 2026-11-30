<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('doctor', true);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { fail('Invalid request.', 405); }
if (!csrf_verify()) { fail('Session expired. Refresh the page.', 419); }

$action = $_POST['action'] ?? '';
$id = (int)($_POST['id'] ?? 0);
$note = mb_substr(trim($_POST['note'] ?? ''), 0, 255);

if (!in_array($action, ['confirm', 'decline'], true)) { fail('Unknown action.', 400); }
$doctor = fetch_one('SELECT id FROM doctors WHERE user_id = ?', [$user['id']]);
if (!$doctor) { fail('Doctor profile not found.', 404); }

$status = $action === 'confirm' ? 'confirmed' : 'declined';
$st = q("UPDATE appointments SET status = ?, doctor_note = ? WHERE id = ? AND doctor_id = ? AND status = 'pending'",
        [$status, $note !== '' ? $note : null, $id, (int)$doctor['id']]);
if ($st->affected_rows < 1) { fail('This request can no longer be updated.'); }
json_out(['success' => true, 'message' => 'Appointment ' . $status . '.']);