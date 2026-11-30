<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
require_once __DIR__ . '/../config/db.php';

const DAYS = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];

/* ---------- output / routing ---------- */
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function url(string $path = ''): string { return BASE_URL . '/' . ltrim($path, '/'); }
function redirect(string $path): void { header('Location: ' . url($path)); exit; }
function json_out(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}
function fail(string $msg, int $code = 422): void { json_out(['success' => false, 'message' => $msg], $code); }

/* ---------- database helpers (prepared statements only) ---------- */
function q(string $sql, array $params = []): mysqli_stmt
{
    $st = db()->prepare($sql);
    if ($params) {
        $types = '';
        foreach ($params as $p) { $types .= is_int($p) ? 'i' : 's'; }
        $st->bind_param($types, ...$params);
    }
    $st->execute();
    return $st;
}
function fetch_all(string $sql, array $params = []): array { return q($sql, $params)->get_result()->fetch_all(MYSQLI_ASSOC); }
function fetch_one(string $sql, array $params = []): ?array { return q($sql, $params)->get_result()->fetch_assoc() ?: null; }

/* ---------- sessions, roles, CSRF ---------- */
function current_user(): ?array { return $_SESSION['user'] ?? null; }
function dashboard_for(string $role): string { return "$role/dashboard.php"; }

function require_role(string $role, bool $json = false): array
{
    $u = current_user();
    if (!$u) {
        if ($json) { fail('Please log in again.', 401); }
        redirect('auth/login.php');
    }
    if ($u['role'] !== $role) {
        if ($json) { fail('Access denied.', 403); }
        redirect(dashboard_for($u['role']));
    }
    return $u;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(32)); }
    return $_SESSION['csrf'];
}
function csrf_verify(): bool
{
    return isset($_POST['csrf_token'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string)$_POST['csrf_token']);
}

function flash_set(string $type, string $msg): void { $_SESSION['flash'] = ['type' => $type, 'msg' => $msg]; }
function flash_get(): ?array { $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f; }

/* ---------- validation ---------- */
function valid_name(string $s): bool { return (bool)preg_match("/^[\p{L}][\p{L} .'\-]{2,99}$/u", $s); }
function valid_phone(string $s): bool { return (bool)preg_match('/^\+?[0-9][0-9 \-]{8,14}$/', $s); }
function valid_time(string $s): bool { return (bool)preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $s); }
function valid_date(string $s): bool { $d = DateTime::createFromFormat('Y-m-d', $s); return $d && $d->format('Y-m-d') === $s; }
function password_error(string $p): ?string
{
    if (strlen($p) < 8) { return 'Password must be at least 8 characters.'; }
    if (!preg_match('/[A-Za-z]/', $p) || !preg_match('/\d/', $p)) { return 'Password must contain letters and numbers.'; }
    return null;
}

/* ---------- appointments / availability ---------- */
function get_free_slots(int $doctorId, string $date): array
{
    $d = fetch_one('SELECT is_available, available_days, start_time, end_time FROM doctors WHERE id = ?', [$doctorId]);
    if (!$d || !$d['is_available'] || !valid_date($date) || $date < date('Y-m-d')) { return []; }
    $dow = (new DateTime($date))->format('D');
    if (!in_array($dow, explode(',', $d['available_days']), true)) { return []; }

    $booked = array_column(fetch_all(
        "SELECT TIME_FORMAT(appointment_time,'%H:%i') AS t FROM appointments
         WHERE doctor_id = ? AND appointment_date = ? AND status IN ('pending','confirmed')",
        [$doctorId, $date]), 't');

    $slots = [];
    $cur = strtotime("$date {$d['start_time']}");
    $end = strtotime("$date {$d['end_time']}");
    for (; $cur + 1800 <= $end; $cur += 1800) {
        if ($cur <= time()) { continue; }
        $t = date('H:i', $cur);
        if (!in_array($t, $booked, true)) { $slots[] = $t; }
    }
    return $slots;
}

/* ---------- view helpers ---------- */
function status_badge(string $s): string
{
    return '<span class="badge badge-' . e($s) . '">' . e(ucfirst($s)) . '</span>';
}
function fmt_date(string $d): string { return date('D, d M Y', strtotime($d)); }
function fmt_time(string $t): string { return date('h:i A', strtotime($t)); }
function age_from(string $dob): int { return (int)(new DateTime($dob))->diff(new DateTime())->y; }

function days_checkboxes(array $selected = [], string $name = 'days[]'): string
{
    $out = '<div class="flex flex-wrap gap-2">';
    foreach (DAYS as $d) {
        $chk = in_array($d, $selected, true) ? 'checked' : '';
        $out .= '<label class="inline-flex items-center gap-1 text-sm bg-sky-50 border border-sky-200 rounded-lg px-2 py-1 cursor-pointer">'
              . '<input type="checkbox" name="' . e($name) . '" value="' . $d . '" ' . $chk . ' class="accent-sky-600"> ' . $d . '</label>';
    }
    return $out . '</div>';
}