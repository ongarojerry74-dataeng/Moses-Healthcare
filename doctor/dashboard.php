<?php
require_once __DIR__ . '/../includes/layout.php';
$user = require_role('doctor');

$doctor = fetch_one('SELECT d.*, s.name AS specialty FROM doctors d JOIN specialties s ON s.id = d.specialty_id WHERE d.user_id = ?', [$user['id']]);
if (!$doctor) { redirect('auth/logout.php'); }
$did = (int)$doctor['id'];

$stats = fetch_one("SELECT COUNT(*) AS total, SUM(status='pending') AS pending, SUM(status='confirmed') AS confirmed,
                           SUM(status='declined') AS declined, COUNT(DISTINCT patient_id) AS patients
                    FROM appointments WHERE doctor_id = ?", [$did]);

$appts = fetch_all("SELECT a.*, u.full_name AS patient_name, u.phone, u.email, p.date_of_birth, p.gender, p.address
                    FROM appointments a
                    JOIN patients p ON p.id = a.patient_id
                    JOIN users u ON u.id = p.user_id
                    WHERE a.doctor_id = ?
                    ORDER BY a.appointment_date DESC, a.appointment_time DESC", [$did]);
$pending = array_values(array_filter($appts, fn($a) => $a['status'] === 'pending'));
usort($pending, fn($a, $b) => strcmp($a['appointment_date'] . $a['appointment_time'], $b['appointment_date'] . $b['appointment_time']));

layout_start('Dashboard', [
    ['overview', 'Dashboard', 'home'],
    ['requests', 'Appointment Requests', 'inbox'],
    ['appointments', 'All Appointments', 'list'],
], 'Doctor'); ?>

<section data-section="overview" class="hidden space-y-6">
  <div class="welcome-card">
    <h2 class="text-xl font-bold">Welcome, <?= e($user['name']) ?></h2>
    <p class="text-sm text-sky-50 mt-1"><?= e($doctor['specialty']) ?> &middot;
      <?= e(str_replace(',', ', ', $doctor['available_days'])) ?> &middot;
      <?= e(fmt_time($doctor['start_time'])) ?> - <?= e(fmt_time($doctor['end_time'])) ?> &middot;
      <?= $doctor['is_available'] ? 'Accepting appointments' : 'Currently unavailable' ?></p>
  </div>
  <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    <?php stat_card('Total appointments', (int)$stats['total'], 'calendar');
          stat_card('Pending requests', (int)$stats['pending'], 'hourglass');
          stat_card('Confirmed', (int)$stats['confirmed'], 'check');
          stat_card('Patients seen / booked', (int)$stats['patients'], 'users'); ?>
  </div>
  <div class="card">
    <div class="card-title">Next pending requests</div>
    <?php if (!$pending): ?><p class="empty">No pending requests.</p>
    <?php else: ?><div class="overflow-x-auto"><table class="tbl">
      <thead><tr><th>Patient</th><th>Date</th><th>Time</th><th>Reason</th></tr></thead><tbody>
      <?php foreach (array_slice($pending, 0, 5) as $a): ?><tr>
        <td><?= e($a['patient_name']) ?></td><td><?= e(fmt_date($a['appointment_date'])) ?></td>
        <td><?= e(fmt_time($a['appointment_time'])) ?></td><td><?= e($a['reason']) ?></td></tr>
      <?php endforeach; ?></tbody></table></div>
      <p class="mt-3 text-sm"><a href="#requests" class="text-sky-700 font-semibold">Review all requests &rarr;</a></p><?php endif; ?>
  </div>
</section>

<section data-section="requests" class="hidden space-y-4">
  <?php if (!$pending): ?><div class="card"><p class="empty">No appointment requests waiting for your response.</p></div><?php endif; ?>
  <?php foreach ($pending as $a): ?>
    <div class="card">
      <div class="flex flex-wrap justify-between gap-3">
        <div>
          <div class="font-bold text-sky-800 text-lg"><?= e($a['patient_name']) ?></div>
          <div class="text-sm text-slate-500"><?= e(fmt_date($a['appointment_date'])) ?> at <?= e(fmt_time($a['appointment_time'])) ?></div>
        </div>
        <div class="flex gap-2 items-start">
          <button class="btn btn-success btn-sm js-act" data-url="<?= e(url('api/doctor.php')) ?>" data-action="confirm" data-id="<?= (int)$a['id'] ?>" data-confirm="Confirm this appointment?">Confirm</button>
          <button class="btn btn-danger btn-sm js-act" data-url="<?= e(url('api/doctor.php')) ?>" data-action="decline" data-id="<?= (int)$a['id'] ?>" data-prompt="Reason for declining (optional):">Decline</button>
        </div>
      </div>
      <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-x-6 gap-y-2 mt-4 text-sm">
        <div><dt class="text-xs text-slate-400">Phone</dt><dd><?= e($a['phone']) ?></dd></div>
        <div><dt class="text-xs text-slate-400">Email</dt><dd class="break-all"><?= e($a['email']) ?></dd></div>
        <div><dt class="text-xs text-slate-400">Age / Gender</dt><dd><?= age_from($a['date_of_birth']) ?> yrs &middot; <?= e($a['gender']) ?></dd></div>
        <div><dt class="text-xs text-slate-400">Address</dt><dd><?= e($a['address']) ?></dd></div>
        <div class="sm:col-span-2"><dt class="text-xs text-slate-400">Reason for visit</dt><dd><?= e($a['reason']) ?></dd></div>
      </dl>
    </div>
  <?php endforeach; ?>
</section>

<section data-section="appointments" class="hidden">
  <div class="card">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
      <div class="card-title !mb-0">All appointments</div>
      <select class="input !w-auto" data-filter="docAppts" data-type="status">
        <option value="">All statuses</option><option value="pending">Pending</option><option value="confirmed">Confirmed</option>
        <option value="declined">Declined</option><option value="cancelled">Cancelled</option>
      </select>
    </div>
    <?php if (!$appts): ?><p class="empty">No appointments yet.</p>
    <?php else: ?><div class="overflow-x-auto"><table class="tbl" id="docAppts">
      <thead><tr><th>Date &amp; time</th><th>Patient</th><th>Contact</th><th>Age / Gender</th><th>Reason</th><th>Status</th><th>Your note</th></tr></thead><tbody>
      <?php foreach ($appts as $a): ?><tr data-row data-status="<?= e($a['status']) ?>">
        <td class="whitespace-nowrap"><?= e(fmt_date($a['appointment_date'])) ?><br><span class="text-slate-500"><?= e(fmt_time($a['appointment_time'])) ?></span></td>
        <td><?= e($a['patient_name']) ?><br><span class="text-xs text-slate-400"><?= e($a['address']) ?></span></td>
        <td><?= e($a['phone']) ?><br><span class="text-xs text-slate-400"><?= e($a['email']) ?></span></td>
        <td><?= age_from($a['date_of_birth']) ?> / <?= e($a['gender']) ?></td>
        <td class="max-w-xs"><?= e($a['reason']) ?></td><td><?= status_badge($a['status']) ?></td>
        <td class="max-w-xs"><?= e($a['doctor_note'] ?? '-') ?></td></tr>
      <?php endforeach; ?></tbody></table></div><?php endif; ?>
  </div>
</section>

<?php layout_end();