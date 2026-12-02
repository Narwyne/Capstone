<?php
// admin_reports.php — monthly report (screen + print). Admin only.
session_start();
header("Cache-Control: no-cache, no-store, must-revalidate");

if (!isset($_SESSION['user']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: dashboard.php");
    exit();
}

require_once 'includes/db.php';
require_once 'includes/types.php';

// ── Month selection (YYYY-MM) ─────────────────────────
$month = $_GET['month'] ?? date('Y-m');
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) $month = date('Y-m');

$start     = $month . '-01 00:00:00';
$end       = date('Y-m-d H:i:s', strtotime($start . ' +1 month'));
$prevStart = date('Y-m-d H:i:s', strtotime($start . ' -1 month'));
$monthName = date('F Y', strtotime($start));
$daysInMonth = (int)date('t', strtotime($start));

$incidents = [];
$prevTotal = 0;
if ($pdo) {
    $s = $pdo->prepare("
        SELECT i.id, i.incident_type, i.severity, i.status, i.description, i.reported_at,
               COALESCE(loc.name, i.location) AS location, br.name AS branch
        FROM incidents i
        LEFT JOIN locations loc ON loc.id = i.location_id
        LEFT JOIN branches br ON br.id = loc.branch_id
        WHERE i.reported_at >= ? AND i.reported_at < ?
        ORDER BY i.reported_at DESC
    ");
    $s->execute([$start, $end]);
    $incidents = $s->fetchAll();

    $p = $pdo->prepare("SELECT COUNT(*) FROM incidents WHERE reported_at >= ? AND reported_at < ?");
    $p->execute([$prevStart, $start]);
    $prevTotal = (int)$p->fetchColumn();
}

// ── Aggregate in PHP ──────────────────────────────────
$total    = count($incidents);
$byStatus = ['open' => 0, 'in_progress' => 0, 'resolved' => 0];
$bySev    = ['low' => 0, 'medium' => 0, 'high' => 0, 'critical' => 0];
$byType   = [];
$byLoc    = [];
$byDay    = array_fill(1, $daysInMonth, 0);

foreach ($incidents as $r) {
    $byStatus[$r['status']] = ($byStatus[$r['status']] ?? 0) + 1;
    $bySev[$r['severity']]  = ($bySev[$r['severity']] ?? 0) + 1;
    $byType[$r['incident_type']] = ($byType[$r['incident_type']] ?? 0) + 1;

    $key = ucwords(str_replace('_', ' ', $r['location'])) . ($r['branch'] ? ' · ' . $r['branch'] : '');
    $byLoc[$key]['count'] = ($byLoc[$key]['count'] ?? 0) + 1;
    $byLoc[$key]['high']  = ($byLoc[$key]['high'] ?? 0) + (in_array($r['severity'], ['high', 'critical']) ? 1 : 0);

    $byDay[(int)date('j', strtotime($r['reported_at']))]++;
}
arsort($byType);
uasort($byLoc, fn($a, $b) => $b['count'] <=> $a['count']);
$byLoc = array_slice($byLoc, 0, 10, true);

$highRisk = $bySev['high'] + $bySev['critical'];
$resolvedPct = $total ? round($byStatus['resolved'] / $total * 100) : 0;

// Type labels from admin-managed list
$typeLabels = [];
foreach (incidentTypes($pdo ?? null, false) as $t) $typeLabels[$t['slug']] = $t['label'];
$tl = fn($slug) => $typeLabels[$slug] ?? ucfirst(str_replace('_', ' ', $slug));

// Change vs previous month
if ($prevTotal > 0) {
    $diff = round(($total - $prevTotal) / $prevTotal * 100);
    $change = ($diff > 0 ? '▲ +' : ($diff < 0 ? '▼ ' : '')) . $diff . '% vs last month (' . $prevTotal . ')';
    $changeColor = $diff > 0 ? 'text-red-600' : ($diff < 0 ? 'text-emerald-600' : 'text-gray-500');
} else {
    $change = $total > 0 ? 'No reports last month' : '—';
    $changeColor = 'text-gray-500';
}

$prevMonth = date('Y-m', strtotime($start . ' -1 month'));
$nextMonth = date('Y-m', strtotime($start . ' +1 month'));
$sevBadge = ['low'=>'bg-emerald-100 text-emerald-700','medium'=>'bg-amber-100 text-amber-700','high'=>'bg-orange-100 text-orange-700','critical'=>'bg-red-100 text-red-700'];
$staLabel = ['open'=>'Open','in_progress'=>'In Progress','resolved'=>'Resolved'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Monthly Report <?= htmlspecialchars($monthName) ?> — ACLC Smart Campus</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=DM+Mono:wght@500&display=swap" rel="stylesheet">
  <style>
    body { font-family:'DM Sans',sans-serif; background:#f3f4f6; }
    .mono { font-family:'DM Mono',monospace; }
    .print-only { display:none; }
    @media print {
      .no-print { display:none !important; }
      .print-only { display:block !important; }
      body { background:#fff; }
      .card { box-shadow:none !important; break-inside:avoid; }
      @page { margin:14mm; }
    }
  </style>
</head>
<body class="min-h-screen">

<nav class="no-print sticky top-0 z-40 shadow-lg" style="background:linear-gradient(90deg,#0d1a52,#152875 60%,#1c3494);">
  <div class="max-w-6xl mx-auto px-4 py-2.5 flex items-center justify-between text-white">
    <div class="flex items-center gap-3">
      <img src="assets/aclc_logo.webp" alt="ACLC College" class="w-9 h-9 rounded-full ring-2 ring-white/40 bg-white object-cover shrink-0">
      <div>
        <span class="text-xs text-blue-200 uppercase tracking-widest block leading-none">Smart Campus Incident Reporting and Risk Prediction System</span>
        <span class="font-bold text-lg leading-tight">Monthly Report</span>
      </div>
    </div>
    <a href="admin.php" class="bg-white text-[#152875] hover:bg-blue-50 px-3 py-1.5 rounded-lg text-sm font-semibold transition">← Admin Panel</a>
  </div>
  <div class="h-1 bg-gradient-to-r from-red-700 via-red-500 to-red-700"></div>
</nav>

<div class="max-w-6xl mx-auto px-4 py-6 space-y-5">

  <!-- Print header -->
  <div class="print-only text-center border-b pb-3">
    <h1 class="text-xl font-bold">ACLC College — Tacloban City</h1>
    <p class="text-sm">Smart Campus Incident Report for <?= htmlspecialchars($monthName) ?></p>
    <p class="text-xs text-gray-500">Generated <?= date('M d, Y H:i') ?></p>
  </div>

  <!-- Controls -->
  <div class="no-print card bg-white rounded-2xl shadow-sm border border-gray-100 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <form method="GET" class="flex items-center gap-2">
      <a href="?month=<?= $prevMonth ?>" class="px-3 py-2 rounded-xl border border-gray-200 text-gray-500 hover:bg-gray-50 text-sm">←</a>
      <input type="month" name="month" value="<?= htmlspecialchars($month) ?>" max="<?= date('Y-m') ?>" onchange="this.form.submit()"
        class="border border-gray-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-red-400">
      <a href="?month=<?= $nextMonth ?>" class="px-3 py-2 rounded-xl border border-gray-200 text-gray-500 hover:bg-gray-50 text-sm">→</a>
    </form>
    <div class="flex gap-2">
      <a href="admin_reports_csv.php?month=<?= htmlspecialchars($month) ?>"
         class="text-sm font-semibold px-4 py-2 rounded-xl bg-emerald-100 hover:bg-emerald-200 text-emerald-700 transition">⬇ Export CSV</a>
      <button onclick="window.print()" class="text-sm font-semibold px-4 py-2 rounded-xl text-white hover:opacity-90 transition"
        style="background:linear-gradient(90deg,#152875,#b91c1c);">🖨 Print / Save as PDF</button>
    </div>
  </div>

  <h2 class="text-lg font-bold text-gray-800"><?= htmlspecialchars($monthName) ?> Summary</h2>

  <?php if ($total === 0): ?>
  <div class="card bg-white rounded-2xl shadow-sm border border-gray-100 text-center py-16 text-gray-400">
    <div class="text-5xl mb-3">📭</div>
    <p class="font-semibold">No incidents reported in <?= htmlspecialchars($monthName) ?>.</p>
  </div>
  <?php else: ?>

  <!-- Summary cards -->
  <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
    <div class="card bg-white rounded-2xl p-4 shadow-sm border border-gray-100">
      <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1">Total Reports</p>
      <p class="text-3xl font-bold text-red-600"><?= $total ?></p>
      <p class="text-xs mt-1 <?= $changeColor ?>"><?= htmlspecialchars($change) ?></p>
    </div>
    <div class="card bg-white rounded-2xl p-4 shadow-sm border border-gray-100">
      <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1">Resolved</p>
      <p class="text-3xl font-bold text-emerald-500"><?= $byStatus['resolved'] ?></p>
      <p class="text-xs mt-1 text-gray-500"><?= $resolvedPct ?>% of total</p>
    </div>
    <div class="card bg-white rounded-2xl p-4 shadow-sm border border-gray-100">
      <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1">Still Open / In Progress</p>
      <p class="text-3xl font-bold text-amber-500"><?= $byStatus['open'] + $byStatus['in_progress'] ?></p>
      <p class="text-xs mt-1 text-gray-500"><?= $byStatus['open'] ?> open · <?= $byStatus['in_progress'] ?> in progress</p>
    </div>
    <div class="card bg-white rounded-2xl p-4 shadow-sm border border-gray-100">
      <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1">High / Critical</p>
      <p class="text-3xl font-bold text-orange-500"><?= $highRisk ?></p>
      <p class="text-xs mt-1 text-gray-500"><?= $bySev['critical'] ?> critical</p>
    </div>
  </div>

  <!-- Charts -->
  <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
    <div class="card bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
      <h3 class="font-bold text-gray-700 mb-3 text-sm">📈 Reports per Day</h3>
      <canvas id="dayChart" height="200"></canvas>
    </div>
    <div class="card bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
      <h3 class="font-bold text-gray-700 mb-3 text-sm">🗂 By Incident Type</h3>
      <canvas id="typeChart" height="200"></canvas>
    </div>
    <div class="card bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
      <h3 class="font-bold text-gray-700 mb-3 text-sm">⚠️ By Severity</h3>
      <canvas id="sevChart" height="200"></canvas>
    </div>
    <div class="card bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
      <h3 class="font-bold text-gray-700 mb-3 text-sm">📍 Top Locations</h3>
      <div class="overflow-x-auto">
        <table class="w-full text-sm">
          <thead><tr class="text-left text-xs font-semibold text-gray-400 uppercase tracking-wider border-b border-gray-100">
            <th class="pb-2">Location</th><th class="pb-2 text-right">Reports</th><th class="pb-2 text-right">High/Crit</th>
          </tr></thead>
          <tbody>
            <?php foreach ($byLoc as $name => $d): ?>
            <tr class="border-b border-gray-50">
              <td class="py-2 text-gray-700"><?= htmlspecialchars($name) ?></td>
              <td class="py-2 text-right mono text-gray-600"><?= $d['count'] ?></td>
              <td class="py-2 text-right mono <?= $d['high'] ? 'text-red-600 font-semibold' : 'text-gray-400' ?>"><?= $d['high'] ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Incident list -->
  <div class="card bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
    <h3 class="font-bold text-gray-700 mb-3 text-sm">📋 Incidents in <?= htmlspecialchars($monthName) ?> (<?= $total ?>)</h3>
    <div class="overflow-x-auto">
      <table class="w-full text-xs">
        <thead><tr class="text-left font-semibold text-gray-400 uppercase tracking-wider border-b border-gray-100">
          <th class="pb-2">ID</th><th class="pb-2">Date</th><th class="pb-2">Type</th><th class="pb-2">Severity</th>
          <th class="pb-2">Status</th><th class="pb-2">Location</th><th class="pb-2">Description</th>
        </tr></thead>
        <tbody>
          <?php foreach ($incidents as $r): ?>
          <tr class="border-b border-gray-50 align-top">
            <td class="py-2 mono text-gray-400">#<?= $r['id'] ?></td>
            <td class="py-2 mono text-gray-500 whitespace-nowrap"><?= date('M d, H:i', strtotime($r['reported_at'])) ?></td>
            <td class="py-2 text-gray-700"><?= htmlspecialchars($tl($r['incident_type'])) ?></td>
            <td class="py-2"><span class="px-2 py-0.5 rounded-full font-semibold <?= $sevBadge[$r['severity']] ?? '' ?>"><?= ucfirst($r['severity']) ?></span></td>
            <td class="py-2 text-gray-600"><?= $staLabel[$r['status']] ?? $r['status'] ?></td>
            <td class="py-2 text-gray-600"><?= htmlspecialchars(ucwords(str_replace('_', ' ', $r['location'])) . ($r['branch'] ? ' · ' . $r['branch'] : '')) ?></td>
            <td class="py-2 text-gray-500"><?= htmlspecialchars(mb_strimwidth($r['description'], 0, 90, '…')) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <?php endif; ?>
</div>

<?php if ($total > 0): ?>
<script>
const COLORS = ['#152875','#b91c1c','#f59e0b','#10b981','#6366f1','#0ea5e9','#f97316','#64748b'];

new Chart(document.getElementById('dayChart'), {
  type: 'line',
  data: {
    labels: <?= json_encode(array_keys($byDay)) ?>,
    datasets: [{ label: 'Reports', data: <?= json_encode(array_values($byDay)) ?>, borderColor: '#b91c1c',
                 backgroundColor: 'rgba(185,28,28,.12)', fill: true, tension: .3 }]
  },
  options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
});

new Chart(document.getElementById('typeChart'), {
  type: 'doughnut',
  data: {
    labels: <?= json_encode(array_map($tl, array_keys($byType))) ?>,
    datasets: [{ data: <?= json_encode(array_values($byType)) ?>, backgroundColor: COLORS }]
  },
  options: { plugins: { legend: { position: 'right' } } }
});

new Chart(document.getElementById('sevChart'), {
  type: 'bar',
  data: {
    labels: ['Low', 'Medium', 'High', 'Critical'],
    datasets: [{ data: <?= json_encode(array_values($bySev)) ?>, backgroundColor: ['#10b981','#f59e0b','#f97316','#dc2626'] }]
  },
  options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
});
</script>
<?php endif; ?>
</body>
</html>
