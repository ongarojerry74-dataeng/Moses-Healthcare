/* Moses Healthcare - shared dashboard behaviour (vanilla JS) */
const csrf = document.querySelector('meta[name="csrf"]')?.content || '';

/* ---------- toast ---------- */
function toast(msg, ok = true) {
  const t = document.getElementById('toast');
  if (!t) return;
  t.textContent = msg;
  t.className = 'fixed bottom-5 right-5 left-5 sm:left-auto z-50 sm:max-w-xs rounded-xl px-4 py-3 text-sm text-white shadow-lg ' + (ok ? 'bg-emerald-600' : 'bg-red-600');
  clearTimeout(t._h);
  t._h = setTimeout(() => t.classList.add('hidden'), 4000);
}

/* ---------- network ---------- */
async function post(url, data) {
  const fd = data instanceof FormData ? data : new FormData();
  if (!(data instanceof FormData)) Object.entries(data).forEach(([k, v]) => fd.append(k, v));
  fd.set('csrf_token', csrf);
  try {
    const r = await fetch(url, { method: 'POST', body: fd, credentials: 'same-origin' });
    return await r.json();
  } catch (e) {
    return { success: false, message: 'Network or server error. Please try again.' };
  }
}
async function getJSON(url) {
  try {
    const r = await fetch(url, { credentials: 'same-origin' });
    return await r.json();
  } catch (e) { return { success: false, message: 'Network error.' }; }
}

/* ---------- sidebar: load sections inside the same page ---------- */
const sections = [...document.querySelectorAll('[data-section]')];
const links = [...document.querySelectorAll('[data-nav]')];
function showSection(id) {
  if (!sections.some(s => s.dataset.section === id)) id = sections[0]?.dataset.section;
  sections.forEach(s => s.classList.toggle('hidden', s.dataset.section !== id));
  links.forEach(l => l.classList.toggle('active', l.dataset.nav === id));
  const active = links.find(l => l.dataset.nav === id);
  const title = document.getElementById('pageTitle');
  if (active && title) title.textContent = active.textContent.trim();
  closeMenu();
  window.scrollTo({ top: 0 });
}
window.addEventListener('hashchange', () => showSection(location.hash.slice(1)));

/* ---------- mobile menu ---------- */
const sidebar = document.getElementById('sidebar'), overlay = document.getElementById('overlay');
function closeMenu() { sidebar?.classList.add('-translate-x-full'); overlay?.classList.add('hidden'); }
document.getElementById('menuBtn')?.addEventListener('click', () => {
  sidebar.classList.toggle('-translate-x-full'); overlay.classList.toggle('hidden');
});
overlay?.addEventListener('click', closeMenu);

/* ---------- AJAX forms ---------- */
document.querySelectorAll('form.ajax-form').forEach(form => {
  form.addEventListener('submit', async e => {
    e.preventDefault();
    if (!form.reportValidity()) return;
    const btn = form.querySelector('[type=submit]');
    btn && (btn.disabled = true);
    const res = await post(form.getAttribute('action'), new FormData(form));
    toast(res.message || (res.success ? 'Saved.' : 'Something went wrong.'), !!res.success);
    if (res.success) {
      if (form.dataset.after) location.hash = form.dataset.after;
      setTimeout(() => location.reload(), 700);
    } else if (btn) btn.disabled = false;
  });
});

/* ---------- action buttons (confirm/decline/cancel...) ---------- */
document.querySelectorAll('.js-act').forEach(b => {
  b.addEventListener('click', async () => {
    if (b.dataset.confirm && !confirm(b.dataset.confirm)) return;
    const payload = { action: b.dataset.action, id: b.dataset.id };
    if (b.dataset.prompt) {
      const note = prompt(b.dataset.prompt, '');
      if (note === null) return;
      payload.note = note;
    }
    b.disabled = true;
    const res = await post(b.dataset.url, payload);
    toast(res.message || 'Done.', !!res.success);
    if (res.success) setTimeout(() => location.reload(), 700); else b.disabled = false;
  });
});

/* ---------- client-side table filters ---------- */
document.querySelectorAll('[data-filter]').forEach(ctrl => {
  const table = document.getElementById(ctrl.dataset.filter);
  if (!table) return;
  const apply = () => {
    const box = document.querySelector(`[data-filter="${ctrl.dataset.filter}"][data-type="text"]`);
    const sel = document.querySelector(`[data-filter="${ctrl.dataset.filter}"][data-type="status"]`);
    const text = (box?.value || '').toLowerCase(), st = sel?.value || '';
    table.querySelectorAll('tbody tr[data-row]').forEach(tr => {
      const okText = !text || tr.textContent.toLowerCase().includes(text);
      const okSt = !st || tr.dataset.status === st;
      tr.classList.toggle('hidden', !(okText && okSt));
    });
  };
  ctrl.addEventListener('input', apply);
  ctrl.addEventListener('change', apply);
});

/* ---------- patient booking form ---------- */
const bookForm = document.getElementById('bookForm');
if (bookForm) {
  const api = bookForm.dataset.api;
  const spec = bookForm.specialty_id, doc = bookForm.doctor_id, date = bookForm.appointment_date, time = bookForm.appointment_time;
  const info = document.getElementById('doctorInfo');
  let doctors = [];
  const setOptions = (el, html) => { el.innerHTML = html; };
  const today = new Date(); today.setMinutes(today.getMinutes() - today.getTimezoneOffset());
  date.min = today.toISOString().slice(0, 10);

  spec.addEventListener('change', async () => {
    setOptions(doc, '<option value="">Loading...</option>'); setOptions(time, '<option value="">Select doctor and date first</option>'); info.textContent = '';
    if (!spec.value) { setOptions(doc, '<option value="">Select a specialty first</option>'); return; }
    const res = await getJSON(`${api}?action=doctors&specialty_id=${encodeURIComponent(spec.value)}`);
    doctors = res.doctors || [];
    if (!doctors.length) { setOptions(doc, '<option value="">No available doctors for this specialty</option>'); return; }
    setOptions(doc, '<option value="">Select a doctor</option>' + doctors.map(d => `<option value="${d.id}">${d.full_name.replace(/</g,'&lt;')}</option>`).join(''));
  });

  const loadSlots = async () => {
    setOptions(time, '<option value="">Select doctor and date first</option>');
    const d = doctors.find(x => String(x.id) === doc.value);
    info.textContent = d ? `Available: ${d.available_days.split(',').join(', ')} · ${d.from_time} - ${d.to_time}${d.bio ? ' · ' + d.bio : ''}` : '';
    if (!doc.value || !date.value) return;
    const res = await getJSON(`${api}?action=slots&doctor_id=${encodeURIComponent(doc.value)}&date=${encodeURIComponent(date.value)}`);
    const slots = res.slots || [];
    if (!slots.length) { setOptions(time, '<option value="">No free slots on this date</option>'); return; }
    setOptions(time, '<option value="">Select a time</option>' + slots.map(s => {
      const [h, m] = s.split(':'); const hh = ((+h + 11) % 12) + 1;
      return `<option value="${s}">${hh}:${m} ${+h < 12 ? 'AM' : 'PM'}</option>`;
    }).join(''));
  };
  doc.addEventListener('change', loadSlots);
  date.addEventListener('change', loadSlots);
}

/* ---------- initial section ---------- */
showSection(location.hash.slice(1));