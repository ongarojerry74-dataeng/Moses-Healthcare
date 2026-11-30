<?php
require_once __DIR__ . '/includes/layout.php';
if ($u = current_user()) { redirect(dashboard_for($u['role'])); }
html_head('Welcome');
$features = [
  ['calendar', 'Easy online booking', 'Pick a specialty, choose a doctor and select a free time slot in a few clicks.'],
  ['doctor',   'Experienced doctors',  'Consult qualified specialists whose availability is always up to date.'],
  ['shield',   'Secure & private',     'Protected accounts with encrypted passwords and role-based access.'],
];
$steps = [['1', 'Create an account', 'Register as a patient in under a minute.'], ['2', 'Book your visit', 'Select a specialty, doctor, date and time.'], ['3', 'Get confirmed', 'Your doctor confirms and you track the status online.']];
$specialties = ['General Medicine', 'Pediatrics', 'Cardiology', 'Dermatology', 'Gynecology', 'Orthopedics', 'Dentistry'];
?>
<body class="bg-white antialiased text-slate-700">
<header class="hero text-white">
  <div class="max-w-6xl mx-auto px-5 sm:px-8 py-5 flex items-center justify-between">
    <a href="<?= e(url('index.php')) ?>"><?= brand_mark() ?></a>
    <nav class="flex items-center gap-2 sm:gap-3">
      <a class="btn btn-sm sm:!py-2 text-white hover:bg-white/10" href="<?= e(url('auth/login.php')) ?>">Login</a>
      <a class="btn btn-light btn-sm sm:!py-2" href="<?= e(url('auth/register.php')) ?>">Register</a>
    </nav>
  </div>
  <div class="max-w-6xl mx-auto px-5 sm:px-8 py-14 sm:py-20 lg:py-28 grid lg:grid-cols-2 gap-10 items-center">
    <div>
      <span class="inline-block text-xs font-head font-semibold tracking-widest uppercase bg-white/10 border border-white/20 rounded-full px-4 py-1.5">Trusted healthcare facility</span>
      <h1 class="font-head font-extrabold text-4xl sm:text-5xl leading-tight mt-5">Quality care, booked in minutes.</h1>
      <p class="mt-5 text-sky-100 text-base sm:text-lg leading-relaxed max-w-xl">Moses Healthcare connects patients with specialist doctors. Register, choose your doctor and manage appointments from any device.</p>
      <div class="mt-8 flex flex-wrap gap-3">
        <a class="btn btn-light !px-6 !py-3" href="<?= e(url('auth/register.php')) ?>">Book an appointment</a>
        <a class="btn !px-6 !py-3 border-white/40 text-white hover:bg-white/10" href="<?= e(url('auth/login.php')) ?>">Patient / Doctor / Admin login</a>
      </div>
    </div>
    <div class="hidden lg:block">
      <div class="bg-white/10 border border-white/20 rounded-3xl p-8 backdrop-blur">
        <div class="grid grid-cols-2 gap-4">
          <?php foreach ([['7+', 'Specialties'], ['30 min', 'Appointment slots'], ['24/7', 'Online booking'], ['3', 'User portals']] as [$n, $l]): ?>
            <div class="bg-white/10 rounded-2xl p-5"><div class="font-head text-3xl font-extrabold"><?= e($n) ?></div><div class="text-sm text-sky-100 mt-1"><?= e($l) ?></div></div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</header>

<section class="max-w-6xl mx-auto px-5 sm:px-8 py-16">
  <div class="text-center max-w-2xl mx-auto">
    <h2 class="font-head font-bold text-2xl sm:text-3xl text-sky-950">Everything you need for your visit</h2>
    <p class="mt-3 text-slate-500">A simple, professional system for patients, doctors and administrators.</p>
  </div>
  <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6 mt-10">
    <?php foreach ($features as [$ic, $t, $d]): ?>
      <div class="card hover:shadow-lg transition"><div class="feature-ic"><?= icon($ic, 'w-6 h-6') ?></div>
        <h3 class="font-head font-bold text-sky-950 mt-4"><?= e($t) ?></h3><p class="text-sm text-slate-500 mt-2"><?= e($d) ?></p></div>
    <?php endforeach; ?>
  </div>
</section>

<section class="bg-slate-50 border-y border-slate-200">
  <div class="max-w-6xl mx-auto px-5 sm:px-8 py-16">
    <h2 class="font-head font-bold text-2xl sm:text-3xl text-sky-950 text-center">How it works</h2>
    <div class="grid md:grid-cols-3 gap-6 mt-10">
      <?php foreach ($steps as [$n, $t, $d]): ?>
        <div class="text-center px-4"><div class="mx-auto w-12 h-12 rounded-full bg-sky-700 text-white font-head font-bold flex items-center justify-center"><?= e($n) ?></div>
          <h3 class="font-head font-bold text-sky-950 mt-4"><?= e($t) ?></h3><p class="text-sm text-slate-500 mt-1"><?= e($d) ?></p></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="max-w-6xl mx-auto px-5 sm:px-8 py-16 text-center">
  <h2 class="font-head font-bold text-2xl sm:text-3xl text-sky-950">Our medical specialties</h2>
  <div class="flex flex-wrap justify-center gap-3 mt-8">
    <?php foreach ($specialties as $s): ?><span class="px-5 py-2 rounded-full bg-sky-50 border border-sky-200 text-sky-800 text-sm font-head font-semibold"><?= e($s) ?></span><?php endforeach; ?>
  </div>
  <a class="btn btn-primary !px-8 !py-3 mt-10" href="<?= e(url('auth/register.php')) ?>">Get started today</a>
</section>

<footer class="bg-sky-950 text-sky-200 text-sm">
  <div class="max-w-6xl mx-auto px-5 sm:px-8 py-8 flex flex-col sm:flex-row gap-3 justify-between items-center">
    <?= brand_mark() ?><span>&copy; <?= date('Y') ?> Moses Healthcare. All rights reserved.</span>
  </div>
</footer>
</body>
</html>
  