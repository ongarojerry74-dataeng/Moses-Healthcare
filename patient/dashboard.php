<?php
require_once __DIR__ . '/../includes/layout.php';
$user = require_role('patient');

$patient = fetch_one('SELECT * FROM patients WHERE user_id = ?', [$user['id']]);
if (!$patient) { redirect('auth/logout.php'); }
$pid = (int)$patient['id'];

$stats = fetch_one("SELECT COUNT(*) AS total, SUM(status='pending') AS pending, SUM(status='confirmed') AS confirmed,
                           SUM(status IN ('declined','cancelled')) AS closed
                    FROM appointments WHERE patient_id = ?", [$pid]);
$appts = fetch_all("SELECT a.*, u.full_name AS doctor_name, s.name AS specialty
                    FROM appointments a
                    JOIN doctors d ON d.id = a.doctor_id
                    JOIN users u ON u.id = d.user_id
                    JOIN specialties s ON s.id = d.specialty_id
                    WHERE a.patient_id = ?
                    ORDER BY a.appointment_date DESC, a.appointment_time DESC", [$pid]);
$specialties = fetch_all('SELECT id, name FROM specialties ORDER BY name');
$today = date('Y-m-d');
$upcoming = array_reverse(array_filter($appts, fn($a) => $a['appointment_date'] >= $today && in_array($a['status'], ['pending', 'confirmed'], true)));

layout_start('Dashboard', [
    ['overview', 'Dashboard', 'home'],
    ['book', 'Book Appointment', 'calendar'],
    ['appointments', 'My Appointments', 'list'],
], 'Patient'); ?>

<!-- Overview -->
<section data-section="overview" class="hidden space-y-6">
  <div class="welcome-card">
    <h2 class="text-xl font-bold">Welcome, <?= e($user['name']) ?></h2>
    <p class="text-sm text-sky-50 mt-1">Book and track your appointments with Moses Healthcare.</p>
  </div>
  <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    <?php stat_card('Total appointments', (int)$stats['total'], 'calendar');
          stat_card('Pending', (int)$stats['pending'], 'hourglass');
          stat_card('Confirmed', (int)$stats['confirmed'], 'check');
          stat_card('Declined / Cancelled', (int)$stats['closed'], 'x'); ?>
  </div>
  <div class="card">
    <div class="card-title">Upcoming appointments</div>
    <?php if (!$upcoming): ?><p class="empty">No upcoming appointments. <a href="#book" class="text-sky-700 font-semibold">Book one now</a>.</p>
    <?php else: ?><div class="overflow-x-auto"><table class="tbl">
      <thead><tr><th>Date</th><th>Time</th><th>Doctor</th><th>Specialty</th><th>Status</th></tr></thead><tbody>
      <?php foreach ($upcoming as $a): ?><tr>
        <td><?= e(fmt_date($a['appointment_date'])) ?></td><td><?= e(fmt_time($a['appointment_time'])) ?></td>
        <td><?= e($a['doctor_name']) ?></td><td><?= e($a['specialty']) ?></td><td><?= status_badge($a['status']) ?></td></tr>
      <?php endforeach; ?></tbody></table></div><?php endif; ?>
  </div>
</section>

<!-- Book appointment -->
<section data-section="book" class="hidden">
  <div class="card max-w-3xl">
    <div class="card-title">Book an appointment</div>
    <form id="bookForm" class="ajax-form grid grid-cols-1 sm:grid-cols-2 gap-4" method="post"
          action="<?= e(url('api/patient.php')) ?>" data-api="<?= e(url('api/patient.php')) ?>" data-after="appointments">
      <input type="hidden" name="action" value="book">
      <div><label class="label">Medical specialty</label>
        <select class="input" name="specialty_id" required>
          <option value="">Select a specialty</option>
          <?php foreach ($specialties as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?>
        </select></div>
      <div><label class="label">Available doctor</label>
        <select class="input" name="doctor_id" required><option value="">Select a specialty first</option></select></div>
      <div class="sm:col-span-2 text-xs text-sky-700 -mt-2" id="doctorInfo"></div>
      <div><label class="label">Appointment date</label>
        <input class="input" type="date" name="appointment_date" required></div>
      <div><label class="label">Preferred time</label>
        <select class="input" name="appointment_time" required><option value="">Select doctor and date first</option></select></div>
      <div class="sm:col-span-2"><label class="label">Reason for visit</label>
        <textarea class="input" name="reason" rows="3" minlength="5" maxlength="500" required placeholder="Briefly describe your symptoms or reason for the visit"></textarea></div>
      <div class="sm:col-span-2"><button class="btn btn-primary" type="submit">Book appointment</button></div>
    </form>
  </div>
</section>

<!-- Appointment history -->
<section data-section="appointments" class="hidden">
  <div class="card">
    <div class="card-title">Appointment history</div>
    <?php if (!$appts): ?><p class="empty">You have not booked any appointments yet.</p>
    <?php else: ?><div class="overflow-x-auto"><table class="tbl">
      <thead><tr><th>#</th><th>Date &amp; time</th><th>Doctor</th><th>Specialty</th><th>Reason</th><th>Status</th><th>Doctor's note</th><th></th></tr></thead><tbody>
      <?php foreach ($appts as $a): ?><tr>
        <td><?= (int)$a['id'] ?></td>
        <td class="whitespace-nowrap"><?= e(fmt_date($a['appointment_date'])) ?><br><span class="text-slate-500"><?= e(fmt_time($a['appointment_time'])) ?></span></td>
        <td><?= e($a['doctor_name']) ?></td><td><?= e($a['specialty']) ?></td>
        <td class="max-w-xs"><?= e($a['reason']) ?></td><td><?= status_badge($a['status']) ?></td>
        <td class="max-w-xs"><?= e($a['doctor_note'] ?? '-') ?></td>
        <td><?php if (in_array($a['status'], ['pending', 'confirmed'], true) && $a['appointment_date'] >= $today): ?>
          <button class="btn btn-outline btn-sm js-act" data-url="<?= e(url('api/patient.php')) ?>" data-action="cancel" data-id="<?= (int)$a['id'] ?>" data-confirm="Cancel this appointment?">Cancel</button>
        <?php endif; ?></td></tr>
      <?php endforeach; ?></tbody></table></div><?php endif; ?>
  </div>
</section>

<?php layout_end();