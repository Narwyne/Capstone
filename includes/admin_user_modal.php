<!-- includes/admin_user_modal.php — "User Details" modal (admin only) -->
<div id="userModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/60 backdrop-blur-sm p-4">
  <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md max-h-[90vh] overflow-y-auto animate-modal">
    <div class="text-white px-5 py-4 rounded-t-2xl flex justify-between items-center" style="background:linear-gradient(90deg,#152875,#b91c1c);">
      <h3 class="font-bold text-lg">👤 User Details</h3>
      <button onclick="closeUserModal()" class="text-white hover:text-red-200 text-2xl leading-none">&times;</button>
    </div>
    <div class="p-5 text-sm" id="userModalBody"></div>
  </div>
</div>

<script>
const usrEsc = s => String(s ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
const USR_SEV = { low:'bg-emerald-100 text-emerald-700', medium:'bg-amber-100 text-amber-700', high:'bg-orange-100 text-orange-700', critical:'bg-red-100 text-red-700' };
const USR_STA = { open:['bg-red-100 text-red-600','Open'], in_progress:['bg-blue-100 text-blue-600','In Progress'], resolved:['bg-green-100 text-green-600','Resolved'] };
const usrFmt  = s => String(s ?? '').replace(/_/g,' ').replace(/\b\w/g, c => c.toUpperCase());

function usrField(label, value) {
  return `<div class="bg-gray-50 rounded-xl p-3">
    <p class="text-xs text-gray-400 uppercase tracking-wider mb-1">${label}</p>
    <p class="font-semibold text-gray-700 break-words">${value ? usrEsc(value) : '<span class="text-gray-300 font-normal">Not provided</span>'}</p>
  </div>`;
}

async function openUserModal(id) {
  const m = document.getElementById('userModal');
  const body = document.getElementById('userModalBody');
  body.innerHTML = '<p class="text-xs text-gray-400 text-center py-6">Loading…</p>';
  m.classList.remove('hidden'); m.classList.add('flex');

  try {
    const fd = new FormData();
    fd.append('id', id);
    const res = await fetch('user_details_ajax.php', { method: 'POST', body: fd });
    const d = await res.json();
    if (!d.success) { body.innerHTML = `<p class="text-sm text-red-500">${usrEsc(d.message)}</p>`; return; }

    const u = d.user;
    const initials = (u.name || '?').split(' ').map(w => w[0]).join('').slice(0, 2).toUpperCase();
    const avatar = u.avatar
      ? `<img src="${usrEsc(u.avatar)}" alt="Avatar" class="w-16 h-16 rounded-2xl object-cover shadow">`
      : `<div class="w-16 h-16 rounded-2xl flex items-center justify-center text-white text-xl font-bold shadow" style="background:linear-gradient(135deg,#152875,#b91c1c);">${usrEsc(initials)}</div>`;
    const joined = u.created_at ? new Date(u.created_at.replace(' ', 'T')).toLocaleDateString('en-US', { year:'numeric', month:'short', day:'numeric' }) : '—';

    const reports = d.reports.length
      ? d.reports.map(r => {
          const st = USR_STA[r.status] || ['bg-gray-100 text-gray-600', r.status];
          return `<div class="flex items-center justify-between gap-2 bg-gray-50 rounded-xl px-3 py-2">
            <div class="min-w-0">
              <p class="font-semibold text-gray-700 text-xs">#${r.id} · ${usrEsc(usrFmt(r.incident_type))}</p>
              <p class="text-xs text-gray-400 truncate">📍 ${usrEsc(usrFmt(r.location))}</p>
            </div>
            <div class="flex gap-1 shrink-0">
              <span class="text-xs font-semibold px-2 py-0.5 rounded-full ${USR_SEV[r.severity] || 'bg-gray-100 text-gray-600'}">${usrEsc(usrFmt(r.severity))}</span>
              <span class="text-xs font-semibold px-2 py-0.5 rounded-full ${st[0]}">${st[1]}</span>
            </div>
          </div>`;
        }).join('')
      : '<p class="text-xs text-gray-400">No reports submitted (anonymous reports are not linked).</p>';

    body.innerHTML = `
      <div class="flex items-center gap-4 mb-4">
        ${avatar}
        <div class="min-w-0">
          <p class="font-bold text-gray-800 text-base break-words">${usrEsc(u.name)}</p>
          <p class="text-xs text-gray-400 break-all">${usrEsc(u.email || '—')}</p>
          <div class="flex gap-1 mt-1 flex-wrap">
            <span class="text-xs font-semibold px-2 py-0.5 rounded-full ${u.role === 'admin' ? 'bg-red-100 text-red-600' : 'bg-gray-100 text-gray-600'}">${u.role === 'admin' ? '🛡 Admin' : '👤 User'}</span>
            <span class="text-xs font-semibold px-2 py-0.5 rounded-full ${u.is_banned == 1 ? 'bg-gray-200 text-gray-600' : 'bg-green-100 text-green-700'}">${u.is_banned == 1 ? '🚫 Banned' : '● Active'}</span>
          </div>
        </div>
      </div>

      <div class="grid grid-cols-2 gap-3 mb-4">
        ${usrField('Phone', u.phone)}
        ${usrField('Student / Employee ID', u.student_id)}
        ${usrField('Course / Department', u.department)}
        ${usrField('Joined', joined)}
        <div class="col-span-2">${usrField('Bio', u.bio)}</div>
      </div>

      <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">
        Reports submitted: <span class="text-gray-700">${d.report_count}</span> <span class="normal-case font-normal">(latest 5)</span>
      </p>
      <div class="space-y-2">${reports}</div>`;
  } catch (_) {
    body.innerHTML = '<p class="text-sm text-red-500">Could not load user details.</p>';
  }
}

function closeUserModal() {
  const m = document.getElementById('userModal');
  m.classList.add('hidden'); m.classList.remove('flex');
}
document.getElementById('userModal').addEventListener('click', function (e) { if (e.target === this) closeUserModal(); });
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeUserModal(); });
</script>
