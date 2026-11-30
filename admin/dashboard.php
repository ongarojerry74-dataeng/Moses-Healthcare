<?php
require_once __DIR__ . '/../includes/layout.php';
$user = require_role('admin');

$counts = fetch_one("SELECT
    (SELECT COUNT(*) FROM patients) AS patients,
    (SELECT COUNT(*) FROM doctors) AS doctors,
    (SELECT COUNT(*) FROM appointments) AS appointments,
    (SELECT COUNT(*) FROM appointments WHERE status = 'pending') AS pending");

$specialties = fetch_all('SELECT id, name FROM specialties ORDER BY name');
$doctors = fetch_all("SELECT d.*, u.full_name, u.email, u.phone, s.name AS specialty,
                             TIME_FORMAT(d.start_time,'%H:%i') AS st, TIME_FORMAT(d.end_time,'%H:%i') AS et
                      FROM doctors d JOIN users u ON u.id = d.user_id JOIN specialties s ON s.id = d.specialty_id
                      ORDER BY u.full_name");
$patients = fetch_all("SELECT p.*, u.full_name, u.email, u.phone, u.created_at,
                              (SELECT COUNT(*) FROM appointments a WHERE a.patient_id = p.id) AS appt_count
                       FROM patients p JOIN users u ON u.id = p.user_id ORDER BY u.created_at DESC");
$appts = fetch_all("SELECT a.*, pu.full_name AS patient_name, du.full_name AS doctor_name, s.name AS specialty
                    FROM appointments a
                    JOIN patients p ON p.id = a.patient_id JOIN users pu ON pu.id = p.user_id
                    JOIN doctors d ON d.id = a.doctor_id JOIN users du ON du.id = d.user_id
                    JOIN specialties s ON s.id = d.specialty_id
                    ORDER BY a.appointment_date DESC, a.appointment_time DESC");
$api = url('api/admin.php');

layout_start('Dashboard', [
    ['overview', 'Dashboard', 'home'],
    ['doctors', 'Doctors', 'doctor'],
    ['availability', 'Doctor Availability', 'clock'],
    ['patients', 'Patients', 'users'],
    ['appointments', 'Appointments', 'list'],
], 'Admin'); ?>

<section data-section="overview" class="hidden space-y-6">
  <div class="welcome-card">
    <h2 class="text-xl font-bold">Welcome, <?= e($user['name']) ?></h2>
    <p class="text-sm text-sky-50 mt-1">Manage doctors, patients and appointments.</p>
  </div>
  <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    <?php stat_card('Registered patients', (int)$counts['patients'], 'users');
          stat_card('Doctors', (int)$counts['doctors'], 'doctor');
          stat_card('Total appointments', (int)$counts['appointments'], 'calendar');
          stat_card('Pending appointments', (int)$counts['pending'], 'hourglass'); ?>
  </div>
  <div class="card">
    <div class="card-title">Latest appointments</div>
    <?php if (!$appts): ?><p class="empty">No appointments yet.</p><?php else: ?>
    <div class="overflow-x-auto"><table class="tbl"><thead><tr><th>Patient</th><th>Doctor</th><th>Date</th><th>Time</th><th>Status</th></tr></thead><tbody>
      <?php foreach (array_slice($appts, 0, 5) as $a): ?><tr>
        <td><?= e($a['patient_name']) ?></td><td><?= e($a['doctor_name']) ?></td>
        <td><?= e(fmt_date($a['appointment_date'])) ?></td><td><?= e(fmt_time($a['appointment_time'])) ?></td><td><?= status_badge($a['status']) ?></td></tr>
      <?php endforeach; ?></tbody></table></div><?php endif; ?>
  </div>
</section>

<section data-section="doctors" class="hidden space-y-6">
  <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
    <div class="card xl:col-span-2">
      <div class="card-title">Add a doctor</div>
      <form class="ajax-form grid grid-cols-1 sm:grid-cols-2 gap-4" method="post" action="<?= e($api) ?>" data-after="doctors">
        <input type="hidden" name="action" value="add_doctor">
        <div><label class="label">Full name</label><input class="input" name="full_name" placeholder="Dr. Jane Doe" required></div>
        <div><label class="label">Medical specialty</label>
          <select class="input" name="specialty_id" required><option value="">Select</option>
            <?php foreach ($specialties as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
        <div><label class="label">Email (login)</label><input class="input" type="email" name="email" required></div>
        <div><label class="label">Phone</label><input class="input" type="tel" name="phone" required></div>
        <div><label class="label">Temporary password</label><input class="input" type="text" name="password" minlength="8" required>
          <p class="text-xs text-slate-400 mt-1">Min 8 characters, letters and numbers.</p></div>
        <div><label class="label">Short bio (optional)</label><input class="input" name="bio" maxlength="255"></div>
        <div class="sm:col-span-2"><label class="label">Available days</label><?= days_checkboxes(['Mon', 'Tue', 'Wed', 'Thu', 'Fri']) ?></div>
        <div><label class="label">Start time</label><input class="input" type="time" name="start_time" value="08:00" required></div>
        <div><label class="label">End time</label><input class="input" type="time" name="end_time" value="17:00" required></div>
        <div class="sm:col-span-2"><button class="btn btn-primary" type="submit">Create doctor account</button></div>
      </form>
    </div>
    <div class="card self-start">
      <div class="card-title">Medical specialties</div>
      <form class="ajax-form flex gap-2 mb-3" method="post" action="<?= e($api) ?>" data-after="doctors">
        <input type="hidden" name="action" value="add_specialty">
        <input class="input" name="name" placeholder="New specialty" maxlength="80" required>
        <button class="btn btn-primary" type="submit">Add</button>
      </form>
      <div class="flex flex-wrap gap-2"><?php foreach ($specialties as $s): ?>
        <span class="badge bg-sky-100 text-sky-800"><?= e($s['name']) ?></span><?php endforeach; ?></div>
    </div>
  </div>
  <div class="card">
    <div class="card-title">All doctors</div>
    <?php if (!$doctors): ?><p class="empty">No doctors added yet.</p><?php else: ?>
    <div class="overflow-x-auto"><table class="tbl"><thead><tr><th>Name</th><th>Specialty</th><th>Contact</th><th>Schedule</th><th>Status</th></tr></thead><tbody>
      <?php foreach ($doctors as $d): ?><tr>
        <td><?= e($d['full_name']) ?></td><td><?= e($d['specialty']) ?></td>
        <td><?= e($d['phone']) ?><br><span class="text-xs text-slate-400"><?= e($d['email']) ?></span></td>
        <td><?= e(str_replace(',', ', ', $d['available_days'])) ?><br><span class="text-xs text-slate-400"><?= e($d['st']) ?> - <?= e($d['et']) ?></span></td>
        <td><?= $d['is_available'] ? '<span class="badge badge-available">Available</span>' : '<span class="badge badge-unavailable">Unavailable</span>' ?></td></tr>
      <?php endforeach; ?></tbody></table></div><?php endif; ?>
  </div>
</section>

<section data-section="availability" class="hidden">
  <?php if (!$doctors): ?><div class="card"><p class="empty">Add a doctor first.</p></div><?php endif; ?>
  <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
  <?php foreach ($doctors as $d): ?>
    <form class="card ajax-form space-y-3" method="post" action="<?= e($api) ?>" data-after="availability">
      <input type="hidden" name="action" value="update_availability">
      <input type="hidden" name="doctor_id" value="<?= (int)$d['id'] ?>">
      <div class="flex justify-between items-start gap-2">
        <div><div class="font-bold text-sky-800"><?= e($d['full_name']) ?></div><div class="text-xs text-slate-500"><?= e($d['specialty']) ?></div></div>
        <label class="inline-flex items-center gap-2 text-sm font-semibold cursor-pointer">
          <input type="checkbox" name="is_available" value="1" class="accent-sky-600 w-4 h-4" <?= $d['is_available'] ? 'checked' : '' ?>> Available
        </label>
      </div>
      <div><label class="label">Working days</label><?= days_checkboxes(explode(',', $d['available_days'])) ?></div>
      <div class="grid grid-cols-2 gap-3">
        <div><label class="label">Start time</label><input class="input" type="time" name="start_time" value="<?= e($d['st']) ?>" required></div>
        <div><label class="label">End time</label><input class="input" type="time" name="end_time" value="<?= e($d['et']) ?>" required></div>
      </div>
      <button class="btn btn-primary btn-sm" type="submit">Save availability</button>
    </form>
  <?php endforeach; ?>
  </div>
</section>

<section data-section="patients" class="hidden">
  <div class="card">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
      <div class="card-title !mb-0">Registered patients (<?= count($patients) ?>)</div>
      <input class="input !w-64" placeholder="Search patients..." data-filter="patientTable" data-type="text">
    </div>
    <?php if (!$patients): ?><p class="empty">No patients registered yet.</p><?php else: ?>
    <div class="overflow-x-auto"><table class="tbl" id="patientTable">
      <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Age / Gender</th><th>Address</th><th>Appointments</th><th>Registered</th></tr></thead><tbody>
      <?php foreach ($patients as $p): ?><tr data-row>
        <td><?= e($p['full_name']) ?></td><td class="break-all"><?= e($p['email']) ?></td><td><?= e($p['phone']) ?></td>
        <td><?= age_from($p['date_of_birth']) ?> / <?= e($p['gender']) ?></td><td><?= e($p['address']) ?></td>
        <td><?= (int)$p['appt_count'] ?></td><td class="whitespace-nowrap"><?= e(date('d M Y', strtotime($p['created_at']))) ?></td></tr>
      <?php endforeach; ?></tbody></table></div><?php endif; ?>
  </div>
</section>

<section data-section="appointments" class="hidden">
  <div class="card">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
      <div class="card-title !mb-0">All appointments (<?= count($appts) ?>)</div>
      <div class="flex gap-2 flex-wrap">
        <input class="input !w-56" placeholder="Search..." data-filter="apptTable" data-type="text">
        <select class="input !w-auto" data-filter="apptTable" data-type="status">
          <option value="">All statuses</option><option value="pending">Pending</option><option value="confirmed">Confirmed</option>
          <option value="declined">Declined</option><option value="cancelled">Cancelled</option>
        </select>
      </div>
    </div>
    <?php if (!$appts): ?><p class="empty">No appointments yet.</p><?php else: ?>
    <div class="overflow-x-auto"><table class="tbl" id="apptTable">
      <thead><tr><th>#</th><th>Date &amp; time</th><th>Patient</th><th>Doctor</th><th>Specialty</th><th>Reason</th><th>Status</th></tr></thead><tbody>
      <?php foreach ($appts as $a): ?><tr data-row data-status="<?= e($a['status']) ?>">
        <td><?= (int)$a['id'] ?></td>
        <td class="whitespace-nowrap"><?= e(fmt_date($a['appointment_date'])) ?><br><span class="text-slate-500"><?= e(fmt_time($a['appointment_time'])) ?></span></td>
        <td><?= e($a['patient_name']) ?></td><td><?= e($a['doctor_name']) ?></td><td><?= e($a['specialty']) ?></td>
        <td class="max-w-xs"><?= e($a['reason']) ?></td><td><?= status_badge($a['status']) ?></td></tr>
      <?php endforeach; ?></tbody></table></div><?php endif; ?>
  </div>
</section>

<?php layout_end();