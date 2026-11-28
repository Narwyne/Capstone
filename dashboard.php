<?php
session_start();

header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

// -------------------------------------------------------
// DB CONFIG
// -------------------------------------------------------
include "includes/db.php";
// -------------------------------------------------------

// $pdo = null;
// try {
//     $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $dbuser, $dbpass, [
//         PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
//         PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
//     ]);
// } catch (PDOException $e) {
//     // silently fail — UI will show zeroes
// }

// ---- Stats ----
$total_reports   = 0;
$active_incidents = 0;
$resolved        = 0;
$high_risk       = 0;
$recent_incidents = [];

if ($pdo) {
    $total_reports    = $pdo->query("SELECT COUNT(*) FROM incidents")->fetchColumn();
    $active_incidents = $pdo->query("SELECT COUNT(*) FROM incidents WHERE status='open'")->fetchColumn();
    $resolved         = $pdo->query("SELECT COUNT(*) FROM incidents WHERE status='resolved'")->fetchColumn();
    $high_risk        = $pdo->query("SELECT COUNT(*) FROM incidents WHERE severity IN ('high','critical') AND status='open'")->fetchColumn();

    // location is COALESCEd: prefer the live name via location_id, fall
    // back to the point-in-time text snapshot if that location was since
    // renamed or deleted.
    $recent_incidents = $pdo->query("
        SELECT
            i.incident_type, i.severity,
            COALESCE(loc.name, i.location) AS location,
            i.description, i.reported_at, i.status,
            br.name AS branch
        FROM incidents i
        LEFT JOIN locations loc ON loc.id = i.location_id
        LEFT JOIN branches br ON br.id = loc.branch_id
        ORDER BY i.reported_at DESC
        LIMIT 5
    ")->fetchAll();
}

// ---- Helpers ----
function typeIcon($t) {
    return ['fire'=>'🔥','medical'=>'🏥','accident'=>'⚠️','suspicious'=>'👁️',
            'theft'=>'🔓','flooding'=>'🌊','earthquake'=>'🌍','other'=>'📋'][$t] ?? '📋';
}
function severityBorderColor($s) {
    return ['low'=>'border-emerald-400','medium'=>'border-amber-400',
            'high'=>'border-orange-500','critical'=>'border-red-600'][$s] ?? 'border-gray-300';
}
function timeAgo($datetime) {
    $diff = time() - strtotime($datetime);
    if ($diff < 60)     return 'Just now';
    if ($diff < 3600)   return floor($diff/60) . ' min ago';
    if ($diff < 86400)  return floor($diff/3600) . ' hr ago';
    return floor($diff/86400) . ' days ago';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard — ACLC Smart Campus</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="backpageScript.js"></script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">

  <style>
    body { font-family: 'DM Sans', sans-serif; }
    .mono { font-family: 'DM Mono', monospace; }

    /* Page load animations */
    @keyframes fadeUp {
      from { opacity: 0; transform: translateY(18px); }
      to   { opacity: 1; transform: translateY(0); }
    }
    @keyframes fadeIn {
      from { opacity: 0; }
      to   { opacity: 1; }
    }
    .anim { animation: fadeUp 0.45s ease both; }
    .nav-anim { animation: fadeIn 0.3s ease both; }

    /* Stat card accent line */
    .stat-card { position: relative; overflow: hidden; }
    .stat-card::before {
      content: '';
      position: absolute;
      top: 0; left: 0;
      width: 4px; height: 100%;
      border-radius: 4px 0 0 4px;
    }
    .stat-card.red::before    { background: #dc2626; }
    .stat-card.amber::before  { background: #f59e0b; }
    .stat-card.green::before  { background: #10b981; }
    .stat-card.orange::before { background: #f97316; }

    /* Action button hover lift */
    .action-btn {
      transition: transform 0.15s ease, box-shadow 0.15s ease;
    }
    .action-btn:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 24px rgba(0,0,0,0.12);
    }
    .action-btn:active {
      transform: translateY(0);
    }

    /* Incident row hover */
    .incident-item:hover {
      background: #fafafa;
    }

    /* Subtle background texture */
    body {
      background-color: #f3f4f6;
      background-image: radial-gradient(circle at 1px 1px, rgba(0,0,0,0.04) 1px, transparent 0);
      background-size: 24px 24px;
    }
  </style>
</head>

<body class="min-h-screen">

<!-- ============================================================
     NAVBAR
     ============================================================ -->
<nav class="sticky top-0 z-40 shadow-lg nav-anim" style="background:linear-gradient(90deg,#0d1a52,#152875 60%,#1c3494);">
  <div class="max-w-6xl mx-auto px-4 py-2.5 flex items-center justify-between text-white">

    <div class="flex items-center gap-3">
      <img src="assets/aclc_logo.webp" alt="ACLC College" class="w-9 h-9 rounded-full ring-2 ring-white/40 bg-white object-cover shrink-0">
      <div>
        <span class="text-xs text-blue-200 uppercase tracking-widest block leading-none">Smart Campus Incident Reporting and Risk Prediction System</span>
        <span class="font-bold text-lg leading-tight">Dashboard</span>
      </div>
    </div>

    <div class="flex items-center gap-2">
      <a href="profile.php" class="hidden sm:flex items-center gap-1.5 text-blue-200 hover:text-white text-sm transition">
        👤 <?= htmlspecialchars($_SESSION['user']) ?>
      </a>

      <?php if ($_SESSION['role'] === 'admin'): ?>
        <a href="admin.php"
           class="bg-white/15 hover:bg-white/25 text-white px-3 py-1.5 rounded-lg text-sm font-medium transition">
          🛡 Admin
        </a>
      <?php endif; ?>

      <a href="profile.php"
         class="sm:hidden bg-white/15 hover:bg-white/25 text-white px-3 py-1.5 rounded-lg text-sm font-medium transition">
        👤
      </a>

      <a href="logout.php"
         class="bg-red-600 hover:bg-red-700 text-white px-3 py-1.5 rounded-lg text-sm font-semibold transition">
        Logout
      </a>
    </div>

  </div>
  <div class="h-1 bg-gradient-to-r from-red-700 via-red-500 to-red-700"></div>
</nav>

<!-- ============================================================
     MAIN
     ============================================================ -->
<div class="max-w-6xl mx-auto px-4 py-6 space-y-6">

  <!-- WELCOME BANNER -->
  <div class="anim" style="animation-delay:0.05s">
    <h2 class="text-xl font-bold text-gray-800">
      Good <?= (date('H') < 12) ? 'morning' : ((date('H') < 18) ? 'afternoon' : 'evening') ?>,
      <span class="text-red-600"><?= htmlspecialchars(explode(' ', $_SESSION['user'])[0]) ?></span> 👋
    </h2>
    <p class="text-sm text-gray-400 mt-0.5">Here's your campus safety overview for today.</p>
  </div>

  <!-- QUICK ACTIONS -->
  <div class="grid grid-cols-2 md:grid-cols-4 gap-3 anim" style="animation-delay:0.1s">

    <button onclick="openReportModal()"
      class="action-btn text-white rounded-2xl p-5 shadow-md flex flex-col items-start gap-2 col-span-2 md:col-span-1"
      style="background:linear-gradient(135deg,#152875,#b91c1c);">
      <span class="text-2xl">🚨</span>
      <span class="font-bold text-sm leading-tight">Report Incident</span>
    </button>

    <!-- ✅ FUNCTIONAL -->
    <a href="incidents.php"
      class="action-btn bg-white text-gray-700 rounded-2xl p-5 shadow-sm border border-gray-100 flex flex-col items-start gap-2">
      <span class="text-2xl">📍</span>
      <span class="font-semibold text-sm leading-tight">View Incidents</span>
    </a>

    <a href="emergency.php"
      class="action-btn text-white rounded-2xl p-5 shadow-md flex flex-col items-start gap-2 no-underline"
      style="background:linear-gradient(135deg,#0d1a52,#7f1d1d);">
      <span class="text-2xl">📞</span>
      <span class="font-bold text-sm leading-tight">Emergency Service</span>
    </a>

    <a href="risk_prediction.php"
      class="action-btn text-gray-700 rounded-2xl p-5 shadow-md flex flex-col items-start gap-2 col-span-2 md:col-span-1">
      <span class="text-2xl">📊</span>
      <span class="font-semibold text-sm leading-tight">Risk Prediction</span>
    </a>

  </div>

  <!-- STAT CARDS -->
  <div class="grid grid-cols-2 md:grid-cols-4 gap-3 anim" style="animation-delay:0.16s">

    <div class="stat-card red bg-white rounded-2xl p-4 shadow-sm border border-gray-100">
      <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1">Total Reports</p>
      <p class="text-3xl font-bold text-red-600"><?= $total_reports ?></p>
    </div>

    <div class="stat-card amber bg-white rounded-2xl p-4 shadow-sm border border-gray-100">
      <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1">Active</p>
      <p class="text-3xl font-bold text-amber-500"><?= $active_incidents ?></p>
    </div>

    <div class="stat-card green bg-white rounded-2xl p-4 shadow-sm border border-gray-100">
      <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1">Resolved</p>
      <p class="text-3xl font-bold text-emerald-500"><?= $resolved ?></p>
    </div>

    <div class="stat-card orange bg-white rounded-2xl p-4 shadow-sm border border-gray-100">
      <p class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1">High Risk</p>
      <p class="text-3xl font-bold text-orange-500"><?= $high_risk ?></p>
    </div>

  </div>

  <!-- RECENT INCIDENTS -->
  <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden anim" style="animation-delay:0.22s">

    <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
      <h2 class="font-bold text-gray-800">Recent Incidents</h2>
      <span class="text-xs text-gray-400 mono"><?= date('M d, Y') ?></span>
    </div>

    <div class="divide-y divide-gray-50">

      <?php if (empty($recent_incidents)): ?>
      <div class="text-center py-14 text-gray-400">
        <div class="text-4xl mb-2">📭</div>
        <p class="text-sm font-medium">No incidents reported yet.</p>
        <p class="text-xs text-gray-300 mt-1">The campus is all clear!</p>
      </div>

      <?php else: ?>
      <?php foreach ($recent_incidents as $inc): ?>

      <?php
        $borderColor = severityBorderColor($inc['severity']);
        $icon = typeIcon($inc['incident_type']);
        $label = ucfirst(str_replace('_', ' ', $inc['incident_type']));
        $location = ucwords(str_replace('_', ' ', $inc['location']));
        $ago = timeAgo($inc['reported_at']);

        $severityColor = [
          'low'      => 'bg-emerald-100 text-emerald-700',
          'medium'   => 'bg-amber-100 text-amber-700',
          'high'     => 'bg-orange-100 text-orange-700',
          'critical' => 'bg-red-100 text-red-700',
        ][$inc['severity']] ?? 'bg-gray-100 text-gray-600';
      ?>

      <div class="incident-item flex items-start gap-4 px-5 py-4 border-l-4 <?= $borderColor ?> transition">
        <div class="text-2xl mt-0.5 shrink-0"><?= $icon ?></div>
        <div class="flex-1 min-w-0">
          <div class="flex items-center gap-2 flex-wrap">
            <span class="font-semibold text-gray-800 text-sm"><?= $label ?></span>
            <span class="text-xs font-semibold px-2 py-0.5 rounded-full <?= $severityColor ?>">
              <?= ucfirst($inc['severity']) ?>
            </span>
          </div>
          <p class="text-xs text-gray-500 mt-0.5">📍 <?= htmlspecialchars($location) ?><?= !empty($inc['branch']) ? ' · ' . htmlspecialchars($inc['branch']) : '' ?></p>
          <?php if (!empty($inc['description'])): ?>
          <p class="text-xs text-gray-400 mt-1 line-clamp-1"><?= htmlspecialchars($inc['description']) ?></p>
          <?php endif; ?>
        </div>
        <span class="text-xs text-gray-400 mono shrink-0 mt-0.5"><?= $ago ?></span>
      </div>

      <?php endforeach; ?>
      <?php endif; ?>

    </div>

    <?php if (!empty($recent_incidents)): ?>
    <div class="px-5 py-3 bg-gray-50 text-center">
      <a href="incidents.php" class="text-xs font-semibold text-red-600 hover:text-red-700 transition">
        View all incidents →
      </a>
    </div>
    <?php endif; ?>

  </div>

</div>

<?php include 'modals/report_incident_modal.php'; ?>
<?php include 'includes/voice_report_ui.php'; ?>
<!-- ============================================================
     MEDAI CHATBOT FLOATING BUTTON
     ============================================================ -->
<button id="medai-toggle"
  onclick="toggleMedai()"
  class="fixed bottom-6 right-6 z-50 text-white rounded-full w-14 h-14 flex items-center justify-center shadow-xl transition-all duration-200 hover:scale-105 active:scale-95"
  style="background:linear-gradient(135deg,#152875,#b91c1c);"
  title="Ask Medai">
  <span id="medai-icon" class="text-2xl">🤖</span>
</button>

<!-- Unread dot -->
<span id="medai-dot" class="fixed bottom-[68px] right-[18px] z-50 w-3 h-3 bg-amber-400 rounded-full border-2 border-white hidden"></span>

<!-- ============================================================
     MEDAI CHAT PANEL
     ============================================================ -->
<div id="medai-panel"
  class="fixed bottom-24 right-4 z-50 w-[340px] max-w-[calc(100vw-2rem)] bg-white rounded-2xl shadow-2xl border border-gray-100 flex flex-col overflow-hidden transition-all duration-300 origin-bottom-right"
  style="display:none; max-height: 520px;">

  <!-- Header -->
  <div class="text-white px-4 py-3 flex items-center gap-3" style="background:linear-gradient(90deg,#152875,#b91c1c);">
    <div class="w-9 h-9 rounded-full bg-white/20 flex items-center justify-center text-xl shrink-0">🤖</div>
    <div class="flex-1 min-w-0">
      <p class="font-bold text-sm leading-tight">Medai</p>
      <p class="text-xs text-red-200">Campus Safety Assistant</p>
    </div>
    <button onclick="clearMedaiChat()" class="text-red-200 hover:text-white text-xs mr-2" title="Clear chat">🗑</button>
    <button onclick="toggleMedai()" class="text-red-200 hover:text-white text-lg leading-none transition">✕</button>
  </div>

  <!-- Messages -->
  <div id="medai-messages" class="flex-1 overflow-y-auto px-4 py-3 space-y-3" style="max-height: 340px;">

    <!-- Welcome message -->
    <div class="flex gap-2 items-start">
      <div class="w-7 h-7 rounded-full bg-red-100 flex items-center justify-center text-sm shrink-0 mt-0.5">🤖</div>
      <div class="bg-gray-100 rounded-2xl rounded-tl-sm px-3 py-2 text-sm text-gray-700 max-w-[85%]">
        Hi! I'm <strong>Medai</strong>, your campus safety assistant. Ask me anything about incidents, safety tips, or emergency procedures! 🏫
      </div>
    </div>

  </div>

  <!-- Typing indicator (hidden by default) -->
  <div id="medai-typing" class="px-4 pb-1 hidden">
    <div class="flex gap-2 items-start">
      <div class="w-7 h-7 rounded-full bg-red-100 flex items-center justify-center text-sm shrink-0">🤖</div>
      <div class="bg-gray-100 rounded-2xl rounded-tl-sm px-3 py-2">
        <span class="flex gap-1">
          <span class="w-1.5 h-1.5 bg-gray-400 rounded-full animate-bounce" style="animation-delay:0s"></span>
          <span class="w-1.5 h-1.5 bg-gray-400 rounded-full animate-bounce" style="animation-delay:0.15s"></span>
          <span class="w-1.5 h-1.5 bg-gray-400 rounded-full animate-bounce" style="animation-delay:0.3s"></span>
        </span>
      </div>
    </div>
  </div>

  <!-- Suggested questions (shown initially) -->
  <div id="medai-suggestions" class="px-4 pb-2 flex flex-wrap gap-1.5">
    <button onclick="sendSuggestion('What incidents are active right now?')"
      class="text-xs bg-red-50 text-red-700 border border-red-200 rounded-full px-2.5 py-1 hover:bg-red-100 transition">
      Active incidents?
    </button>
    <button onclick="sendSuggestion('What should I do in a fire emergency?')"
      class="text-xs bg-red-50 text-red-700 border border-red-200 rounded-full px-2.5 py-1 hover:bg-red-100 transition">
      Fire emergency steps
    </button>
    <button onclick="sendSuggestion('How do I report an incident?')"
      class="text-xs bg-red-50 text-red-700 border border-red-200 rounded-full px-2.5 py-1 hover:bg-red-100 transition">
      How to report
    </button>
  </div>

  <!-- Input -->
  <div class="border-t border-gray-100 px-3 py-2 flex gap-2 items-end">
    <textarea id="medai-input"
      rows="1"
      placeholder="Ask about incidents or safety…"
      class="flex-1 resize-none text-sm border border-gray-200 rounded-xl px-3 py-2 focus:outline-none focus:border-red-400 transition"
      style="max-height:80px;"
      onkeydown="medaiKeydown(event)"
      oninput="this.style.height='auto';this.style.height=this.scrollHeight+'px'"
    ></textarea>
    <button id="medai-send-btn"
      onclick="sendMedai()"
      class="bg-red-600 hover:bg-red-700 text-white rounded-xl w-9 h-9 flex items-center justify-center shrink-0 transition disabled:opacity-50">
      <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-4 h-4">
        <path d="M3.105 2.288a.75.75 0 0 0-.826.95l1.414 4.926A1.5 1.5 0 0 0 5.135 9.25h6.115a.75.75 0 0 1 0 1.5H5.135a1.5 1.5 0 0 0-1.442 1.086l-1.414 4.926a.75.75 0 0 0 .826.95 28.896 28.896 0 0 0 15.293-7.154.75.75 0 0 0 0-1.115A28.897 28.897 0 0 0 3.105 2.288Z"/>
      </svg>
    </button>
  </div>

</div>

<!-- ============================================================
     MEDAI SCRIPT
     ============================================================ -->
<script>
  // Per-user localStorage key so different accounts on the same
  // browser don't see each other's chat history.
  const MEDAI_KEY  = 'medai_chat_<?= (int)($_SESSION['user_id'] ?? 0) ?>';

  let medaiHistory = JSON.parse(localStorage.getItem(MEDAI_KEY + '_api') || '[]');
  let medaiOpen    = false;
  let medaiData    = null;
  let medaiEmergencyContacts = null;

  function saveMedaiState() {
    localStorage.setItem(MEDAI_KEY + '_api', JSON.stringify(medaiHistory));
  }

  // ── Emergency escalation detection ──────────────────────────
  // Deliberately conservative substring matches for *live* emergency
  // language. Tune this list as needed — casual mentions like "how do
  // I report a fire" won't trigger it, only phrases signaling that
  // something is happening right now.
  const EMERGENCY_PHRASES = [
    'fire right now', 'on fire right now', 'building is on fire', "there's a fire",
    'theres a fire', 'smoke is filling', 'smoke everywhere',
    'not breathing', 'unconscious', 'no pulse', 'heart attack', 'having a seizure',
    'bleeding a lot', 'bleeding badly', "won't stop bleeding", 'wont stop bleeding',
    'overdose', 'collapsed', 'choking', "can't breathe", 'cant breathe',
    'active shooter', 'has a gun', 'has a knife', 'being attacked', 'someone is stabbing',
    'help me now', 'help us now', 'emergency right now', 'someone is dying',
  ];

  function detectEmergency(text) {
    const t = text.toLowerCase();
    return EMERGENCY_PHRASES.some(p => t.includes(p));
  }

  function escHtmlLocal(s) {
    return String(s || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
  }
  function escAttrLocal(s) {
    return String(s || '').replace(/&/g,'&amp;').replace(/"/g,'&quot;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
  }

  // ── Emergency contacts (real DB data, not hardcoded) ────────
  async function loadEmergencyContacts() {
    try {
      const res  = await fetch('medai_emergency.php');
      const data = await res.json();
      medaiEmergencyContacts = data.contacts || {};
    } catch {
      medaiEmergencyContacts = {};
    }
  }

  async function ensureMedaiContext() {
    const tasks = [];
    if (!medaiData) tasks.push(loadMedaiData());
    if (!medaiEmergencyContacts) tasks.push(loadEmergencyContacts());
    if (tasks.length) await Promise.all(tasks);
  }

  function formatContactsForPrompt() {
    if (!medaiEmergencyContacts) return 'not loaded';
    const parts = [];
    Object.entries(medaiEmergencyContacts).forEach(([cat, list]) => {
      (list || []).forEach(c => parts.push(`${c.name}:${c.number}(${cat})`));
    });
    return parts.length ? parts.join('; ') : 'none configured';
  }

  async function showEmergencyBanner(triggerText) {
    if (!medaiEmergencyContacts) await loadEmergencyContacts();

    const priority = ['fire', 'medical', 'police', 'campus', 'other'];
    const contacts = medaiEmergencyContacts || {};

    let buttonsHtml = '';
    priority.forEach(cat => {
      const list = contacts[cat];
      if (!list || !list[0]) return;
      const c   = list[0]; // top contact for this category
      const tel = String(c.number).replace(/[^0-9+]/g, '');
      buttonsHtml += `<a href="tel:${tel}" class="inline-flex items-center gap-1 bg-white border border-red-300 text-red-700 text-xs font-bold px-2.5 py-1.5 rounded-lg hover:bg-red-50 transition">📞 ${escHtmlLocal(c.name)} · ${escHtmlLocal(c.number)}</a>`;
    });

    if (!buttonsHtml) {
      buttonsHtml = `<a href="tel:911" class="inline-flex items-center gap-1 bg-white border border-red-300 text-red-700 text-xs font-bold px-2.5 py-1.5 rounded-lg hover:bg-red-50 transition">📞 National Emergency · 911</a>`;
    }

    const html = `
      <div class="border border-red-300 bg-red-50 rounded-xl p-3">
        <p class="font-bold text-red-700 text-sm mb-1">⚠️ This sounds urgent</p>
        <p class="text-xs text-red-600 mb-2">If you or someone else is in immediate danger, call now:</p>
        <div class="flex flex-wrap gap-1.5 mb-2">${buttonsHtml}</div>
        <button class="report-now-btn text-xs bg-red-600 hover:bg-red-700 text-white font-semibold px-3 py-1.5 rounded-lg transition" data-trigger="${escAttrLocal(triggerText)}">🚨 Report This Now</button>
      </div>`;

    appendMessage('assistant', html, true);
  }

  // Delegated so "Report Now" keeps working even after the chat log
  // is restored from localStorage on a later page load.
  document.getElementById('medai-messages').addEventListener('click', function(e) {
    const btn = e.target.closest('.report-now-btn');
    if (!btn) return;
    const trigger = btn.dataset.trigger || '';
    toggleMedai();
    openReportModal();
    setTimeout(() => {
      const descEl = document.getElementById('description');
      if (descEl && trigger) {
        descEl.value = trigger;
        descEl.dispatchEvent(new Event('input'));
      }
    }, 60);
  });

  function buildSystemPrompt(d) {
    const s = d.stats;
    const breakdown = d.byType.length
      ? d.byType.reduce((acc, r) => {
          acc[r.incident_type] = acc[r.incident_type] || [];
          acc[r.incident_type].push(`${r.severity}:${r.cnt}`);
          return acc;
        }, {})
      : null;
    const breakdownStr = breakdown
      ? Object.entries(breakdown).map(([t,v]) => `${t}(${v.join(',')})`).join('; ')
      : 'none';
    const recentStr = d.recent.length
      ? d.recent.map(r => `${r.incident_type}|${r.severity}|${r.location}|${r.reported_at.slice(0,16)}|${r.status}${r.last_note ? '|note:'+r.last_note : ''}`).join('\n')
      : 'none';
    const typesStr = (d.types||[]).map(t => t.slug).join(', ') || 'none';
    const locByBranch = {};
    (d.locations||[]).forEach(l => { (locByBranch[l.branch] = locByBranch[l.branch] || []).push(l.name); });
    const locStr = Object.entries(locByBranch).map(([b,n]) => `${b}: ${n.join(', ')}`).join(' | ') || 'none';

    return `You are Medai, ACLC Smart Campus safety assistant.
STATS: total=${s.total} active=${s.active} resolved=${s.resolved} high_risk=${s.high_risk}
OPEN BY TYPE: ${breakdownStr}
RECENT UNRESOLVED (type|sev|loc|time|status|note):\n${recentStr}
REPORT TYPES YOU MAY FILE: ${typesStr}
LOCATIONS YOU MAY USE (branch: names): ${locStr}
EMERGENCY CONTACTS (cite the exact name and number when relevant, never invent or alter a number): ${formatContactsForPrompt()}
Rules: Answer campus safety/incident questions using the data above only. If someone describes a live/ongoing emergency: FIRST give 2-4 very short immediate safety steps (e.g. fire: stay low, leave the building, don't use elevators, alert others). THEN give the most relevant number above. THEN offer to log a report.
ONLY offer to file a report for a real safety incident that fits one of the REPORT TYPES above. If it does not fit (e.g. traffic, jokes, hypotheticals, general questions), say you cannot file that and list the available types. Never invent a type or a location: the location MUST be one exact name from LOCATIONS above. If the user is off campus, use a location from the Outside branch and put the exact place in the description. If you cannot match a location, ask the user to pick one from the list.
To file a report collect: incident_type, severity(low/medium/high/critical), branch, location, description. When ready output exactly one line: SUBMIT_REPORT:{\"incident_type\":\"...\",\"severity\":\"...\",\"branch\":\"...\",\"location\":\"...\",\"description\":\"...\"}
Be concise. Bullets for steps. Never invent data.`;
  }

  async function loadMedaiData() {
    try {
      const res = await fetch('medai_incidents.php');
      medaiData = await res.json();
    } catch {
      medaiData = { stats:{total:0,active:0,resolved:0,high_risk:0}, byType:[], recent:[] };
    }
  }

  function toggleMedai() {
    medaiOpen = !medaiOpen;
    const panel = document.getElementById('medai-panel');
    if (medaiOpen) {
      panel.style.display = 'flex';
      panel.style.flexDirection = 'column';
      document.getElementById('medai-dot').classList.add('hidden');
      ensureMedaiContext();
      setTimeout(() => document.getElementById('medai-input').focus(), 100);
    } else {
      panel.style.display = 'none';
    }
  }

  function medaiKeydown(e) {
    if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); sendMedai(); }
  }

  function sendSuggestion(text) {
    document.getElementById('medai-input').value = text;
    document.getElementById('medai-suggestions').classList.add('hidden');
    sendMedai();
  }

  // `persist` controls whether the rendered bubble is written to the
  // localStorage UI log. Pass false when re-rendering from that log
  // (restoreMedaiChat) to avoid duplicating entries.
  function appendMessage(role, html, isHtml = false, persist = true) {
    const container = document.getElementById('medai-messages');
    const isUser    = role === 'user';
    const wrapper   = document.createElement('div');
    wrapper.className = isUser ? 'flex gap-2 items-start justify-end' : 'flex gap-2 items-start';
    const bubble = document.createElement('div');
    bubble.className = isUser
      ? 'bg-red-600 text-white rounded-2xl rounded-tr-sm px-3 py-2 text-sm max-w-[85%] whitespace-pre-wrap'
      : 'bg-gray-100 rounded-2xl rounded-tl-sm px-3 py-2 text-sm text-gray-700 max-w-[85%]';
    bubble.innerHTML = isHtml ? html : html
      .replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;')
      .replace(/\*\*(.*?)\*\*/g,'<strong>$1</strong>')
      .replace(/\n/g,'<br>');
    if (!isUser) {
      const av = document.createElement('div');
      av.className = 'w-7 h-7 rounded-full bg-red-100 flex items-center justify-center text-sm shrink-0 mt-0.5';
      av.textContent = '🤖';
      wrapper.appendChild(av);
    }
    wrapper.appendChild(bubble);
    container.appendChild(wrapper);
    container.scrollTop = container.scrollHeight;

    if (persist) {
      const log = JSON.parse(localStorage.getItem(MEDAI_KEY + '_ui') || '[]');
      log.push({ isUser, html: bubble.innerHTML });
      localStorage.setItem(MEDAI_KEY + '_ui', JSON.stringify(log));
    }
  }

  // Re-render any saved bubbles on page load so the chat looks the
  // same as before the refresh/restart.
  function restoreMedaiChat() {
    const log = JSON.parse(localStorage.getItem(MEDAI_KEY + '_ui') || '[]');
    if (!log.length) return;
    document.getElementById('medai-suggestions').classList.add('hidden');
    const container = document.getElementById('medai-messages');
    log.forEach(m => {
      const wrapper = document.createElement('div');
      wrapper.className = m.isUser ? 'flex gap-2 items-start justify-end' : 'flex gap-2 items-start';
      const bubble = document.createElement('div');
      bubble.className = m.isUser
        ? 'bg-red-600 text-white rounded-2xl rounded-tr-sm px-3 py-2 text-sm max-w-[85%] whitespace-pre-wrap'
        : 'bg-gray-100 rounded-2xl rounded-tl-sm px-3 py-2 text-sm text-gray-700 max-w-[85%]';
      bubble.innerHTML = m.html;
      if (!m.isUser) {
        const av = document.createElement('div');
        av.className = 'w-7 h-7 rounded-full bg-red-100 flex items-center justify-center text-sm shrink-0 mt-0.5';
        av.textContent = '🤖';
        wrapper.appendChild(av);
      }
      wrapper.appendChild(bubble);
      container.appendChild(wrapper);
    });
    container.scrollTop = container.scrollHeight;
  }
  restoreMedaiChat();

  // Wipe both the API-format history and the rendered UI log, and
  // reset the panel back to the welcome message.
  function clearMedaiChat() {
    localStorage.removeItem(MEDAI_KEY + '_api');
    localStorage.removeItem(MEDAI_KEY + '_ui');
    medaiHistory = [];
    document.getElementById('medai-messages').innerHTML = `
      <div class="flex gap-2 items-start">
        <div class="w-7 h-7 rounded-full bg-red-100 flex items-center justify-center text-sm shrink-0 mt-0.5">🤖</div>
        <div class="bg-gray-100 rounded-2xl rounded-tl-sm px-3 py-2 text-sm text-gray-700 max-w-[85%]">
          Hi! I'm <strong>Medai</strong>, your campus safety assistant. Ask me anything about incidents, safety tips, or emergency procedures! 🏫
        </div>
      </div>`;
    document.getElementById('medai-suggestions').classList.remove('hidden');
  }

  async function submitMedaiReport(payload) {
    appendMessage('assistant',
      `<p class="font-semibold">📋 Submitting report…</p>
       <p class="text-xs text-gray-500 mt-0.5">${payload.incident_type} · ${payload.severity} · ${payload.location}</p>`, true);
    try {
      const res  = await fetch('medai_report.php', {
        method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify(payload)
      });
      const data = await res.json();
      if (data.success) {
        appendMessage('assistant',
          `<p class="font-semibold text-emerald-700">✅ Report submitted!</p>
           <p class="text-xs text-gray-500 mt-0.5">Logged and marked active. Stay safe!</p>`, true);
        await loadMedaiData();
      } else {
        appendMessage('assistant', `⚠️ Error: ${data.error || 'Could not submit.'}`);
      }
    } catch {
      appendMessage('assistant', '⚠️ Network error submitting report. Try again.');
    }
  }

  function askConfirmSubmit(payload) {
    const container = document.getElementById('medai-messages');
    const wrapper = document.createElement('div');
    wrapper.className = 'flex gap-2 items-start';
    wrapper.innerHTML = `
      <div class="w-7 h-7 rounded-full bg-red-100 flex items-center justify-center text-sm shrink-0 mt-0.5">🤖</div>
      <div class="bg-gray-100 rounded-2xl rounded-tl-sm px-3 py-2 text-sm text-gray-700 max-w-[85%]">
        <p class="mb-2">Ready to submit this report?</p>
        <p class="text-xs text-gray-500 mb-2">${payload.incident_type} · ${payload.severity} · ${payload.location}${payload.description ? ' — ' + payload.description : ''}</p>
        <div class="confirm-btns flex gap-2">
          <button class="confirm-yes-btn text-xs bg-red-600 hover:bg-red-700 text-white px-3 py-1.5 rounded-lg font-semibold transition">✅ Yes, submit</button>
          <button class="confirm-no-btn text-xs bg-gray-200 hover:bg-gray-300 text-gray-700 px-3 py-1.5 rounded-lg font-semibold transition">✕ Cancel</button>
        </div>
      </div>`;
    container.appendChild(wrapper);
    container.scrollTop = container.scrollHeight;

    wrapper.querySelector('.confirm-yes-btn').addEventListener('click', async () => {
      wrapper.querySelector('.confirm-btns').remove();
      await submitMedaiReport(payload);
    });
    wrapper.querySelector('.confirm-no-btn').addEventListener('click', () => {
      wrapper.querySelector('.confirm-btns').remove();
      appendMessage('assistant', 'Okay, not submitted. Let me know if you want to change anything.');
      medaiHistory.push({ role:'assistant', content:'User cancelled report submission.' });
      saveMedaiState();
    });
  }

  async function sendMedai() {
    const input = document.getElementById('medai-input');
    const text  = input.value.trim();
    if (!text) return;
    document.getElementById('medai-suggestions').classList.add('hidden');
    input.value = '';
    input.style.height = 'auto';
    appendMessage('user', text);
    medaiHistory.push({ role:'user', content:text });

    // Sliding window — keep last 6 messages only
    if (medaiHistory.length > 6) medaiHistory = medaiHistory.slice(-6);
    saveMedaiState();

    // Detect now, but show the call banner AFTER the AI's safety advice.
    const isEmergency = detectEmergency(text);

    const typing = document.getElementById('medai-typing');
    const btn    = document.getElementById('medai-send-btn');
    typing.classList.remove('hidden');
    document.getElementById('medai-messages').scrollTop = 9999;
    btn.disabled = true;

    medaiData = null;   // always use fresh incident data
    await ensureMedaiContext();

    try {
      const res = await fetch('medai_proxy.php', {
        method:'POST',
        headers:{'Content-Type':'application/json'},
        body: JSON.stringify({ system: buildSystemPrompt(medaiData), messages: medaiHistory })
      });
      const data  = await res.json();
      let   reply = data.content?.map(b => b.text||'').join('') || 'No response. Please try again.';
      typing.classList.add('hidden');

      const match = reply.match(/SUBMIT_REPORT:(\{.*?\})/s);
      if (match) {
        try {
          const payload    = JSON.parse(match[1]);
          const cleanReply = reply.replace(/SUBMIT_REPORT:\{.*?\}/s,'').trim();
          if (cleanReply) appendMessage('assistant', cleanReply);
          medaiHistory.push({ role:'assistant', content:reply });
          saveMedaiState();
          if ((medaiData.types||[]).length && !medaiData.types.some(t => t.slug === payload.incident_type)) {
            appendMessage('assistant', "I can't file that type. Available types: " + medaiData.types.map(t => t.label).join(', ') + '.');
          } else {
            askConfirmSubmit(payload);
          }
        } catch {
          appendMessage('assistant', reply);
          medaiHistory.push({ role:'assistant', content:reply });
          saveMedaiState();
        }
      } else {
        appendMessage('assistant', reply);
        medaiHistory.push({ role:'assistant', content:reply });
        saveMedaiState();
      }

      if (isEmergency) await showEmergencyBanner(text);
    } catch {
      typing.classList.add('hidden');
      appendMessage('assistant', "Sorry, I'm having trouble connecting. Please try again.");
      if (isEmergency) await showEmergencyBanner(text);
    }
    btn.disabled = false;
    document.getElementById('medai-messages').scrollTop = 9999;
  }

  setTimeout(() => {
    if (!medaiOpen) document.getElementById('medai-dot').classList.remove('hidden');
  }, 2000);
</script>
<script src="js/theme.js"></script>
</body>
</html>