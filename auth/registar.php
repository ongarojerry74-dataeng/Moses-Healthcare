<?php
require_once __DIR__ . '/../includes/layout.php';

if ($u = current_user()) { redirect(dashboard_for($u['role'])); }

$errors = [];
$old = ['full_name' => '', 'email' => '', 'phone' => '', 'dob' => '', 'gender' => '', 'address' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $k => $_) { $old[$k] = trim($_POST[$k] ?? ''); }
    $old['email'] = strtolower($old['email']);
    $password = (string)($_POST['password'] ?? '');
    $confirm  = (string)($_POST['confirm_password'] ?? '');

    if (!csrf_verify()) { $errors[] = 'Session expired. Please try again.'; }
    if (!valid_name($old['full_name'])) { $errors[] = 'Enter a valid full name (letters only, at least 3 characters).'; }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || strlen($old['email']) > 120) { $errors[] = 'Enter a valid email address.'; }
    if (!valid_phone($old['phone'])) { $errors[] = 'Enter a valid phone number (9-15 digits).'; }
    if (!valid_date($old['dob']) || $old['dob'] >= date('Y-m-d') || $old['dob'] < '1900-01-01') { $errors[] = 'Enter a valid date of birth in the past.'; }
    if (!in_array($old['gender'], ['Male', 'Female', 'Other'], true)) { $errors[] = 'Select your gender.'; }
    if (strlen($old['address']) < 3 || strlen($old['address']) > 255) { $errors[] = 'Enter your address (3-255 characters).'; }
    if ($err = password_error($password)) { $errors[] = $err; }
    if ($password !== $confirm) { $errors[] = 'Passwords do not match.'; }

    if (!$errors && fetch_one('SELECT id FROM users WHERE email = ?', [$old['email']])) {
        $errors[] = 'An account with this email already exists.';
    }

    if (!$errors) {
        $db = db();
        try {
            $db->begin_transaction();
            q('INSERT INTO users (full_name, email, phone, password, role) VALUES (?, ?, ?, ?, "patient")',
              [$old['full_name'], $old['email'], $old['phone'], password_hash($password, PASSWORD_DEFAULT)]);
            $uid = (int)$db->insert_id;
            q('INSERT INTO patients (user_id, date_of_birth, gender, address) VALUES (?, ?, ?, ?)',
              [$uid, $old['dob'], $old['gender'], $old['address']]);
            $db->commit();
            flash_set('success', 'Registration successful! Please log in.');
            redirect('auth/login.php');
        } catch (Throwable $ex) {
            $db->rollback();
            $errors[] = 'Registration failed. Please try again.';
        }
    }
}

auth_start('Patient Registration', 'Create your patient account', 'max-w-2xl'); ?>
<?php if ($errors): ?>
  <div class="mb-4 rounded-lg px-4 py-3 text-sm bg-red-50 text-red-800 border border-red-200">
    <ul class="list-disc pl-5"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul>
  </div>
<?php endif; ?>
<form method="post" id="regForm" class="grid grid-cols-1 sm:grid-cols-2 gap-4" novalidate>
  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
  <div class="sm:col-span-2"><label class="label" for="full_name">Full name</label>
    <input class="input" id="full_name" name="full_name" value="<?= e($old['full_name']) ?>" required></div>
  <div><label class="label" for="email">Email address</label>
    <input class="input" type="email" id="email" name="email" value="<?= e($old['email']) ?>" required></div>
  <div><label class="label" for="phone">Phone number</label>
    <input class="input" type="tel" id="phone" name="phone" value="<?= e($old['phone']) ?>" required></div>
  <div><label class="label" for="dob">Date of birth</label>
    <input class="input" type="date" id="dob" name="dob" max="<?= date('Y-m-d') ?>" value="<?= e($old['dob']) ?>" required></div>
  <div><label class="label" for="gender">Gender</label>
    <select class="input" id="gender" name="gender" required>
      <option value="">Select</option>
      <?php foreach (['Male', 'Female', 'Other'] as $g): ?><option <?= $old['gender'] === $g ? 'selected' : '' ?>><?= $g ?></option><?php endforeach; ?>
    </select></div>
  <div class="sm:col-span-2"><label class="label" for="address">Address</label>
    <input class="input" id="address" name="address" value="<?= e($old['address']) ?>" required></div>
  <div><label class="label" for="password">Password</label>
    <input class="input" type="password" id="password" name="password" minlength="8" required>
    <p class="text-xs text-slate-400 mt-1">At least 8 characters with letters and numbers.</p></div>
  <div><label class="label" for="confirm_password">Confirm password</label>
    <input class="input" type="password" id="confirm_password" name="confirm_password" required></div>
  <div class="sm:col-span-2"><button class="btn btn-primary w-full" type="submit">Register</button></div>
</form>
<p class="text-sm text-center text-slate-500 mt-4">Already registered? <a class="text-sky-700 font-semibold hover:underline" href="<?= e(url('auth/login.php')) ?>">Login</a></p>
<script>
document.getElementById('regForm').addEventListener('submit', e => {
  const f = e.target;
  if (f.password.value !== f.confirm_password.value) { e.preventDefault(); alert('Passwords do not match.'); }
});
</script>
<?php auth_end();