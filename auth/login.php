<?php
require_once __DIR__ . '/../includes/layout.php';

if ($u = current_user()) { redirect(dashboard_for($u['role'])); }

$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if (!csrf_verify()) {
        $error = 'Session expired. Please try again.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'Enter a valid email address and your password.';
    } else {
        $user = fetch_one('SELECT id, full_name, email, password, role FROM users WHERE email = ?', [$email]);
        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = ['id' => (int)$user['id'], 'name' => $user['full_name'], 'email' => $user['email'], 'role' => $user['role']];
            redirect(dashboard_for($user['role']));
        }
        $error = 'Invalid email or password.';
    }
}

auth_start('Login', 'Sign in to your account'); ?>
<?php if ($error): ?><div class="mb-4 rounded-lg px-4 py-3 text-sm bg-red-50 text-red-800 border border-red-200"><?= e($error) ?></div><?php endif; ?>
<form method="post" class="space-y-4" novalidate>
  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
  <div><label class="label" for="email">Email address</label>
    <input class="input" type="email" id="email" name="email" value="<?= e($email) ?>" required autofocus></div>
  <div><label class="label" for="password">Password</label>
    <input class="input" type="password" id="password" name="password" required></div>
  <button class="btn btn-primary w-full" type="submit">Login</button>
</form>
<p class="text-sm text-center text-slate-500 mt-4">New patient? <a class="text-sky-700 font-semibold hover:underline" href="<?= e(url('auth/register.php')) ?>">Create an account</a></p>
<p class="text-xs text-center text-slate-400 mt-2">Doctors: use the credentials provided by the administrator.</p>
<?php auth_end();