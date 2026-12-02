<?php
// admin_reports_csv.php — CSV export of one month's incidents. Admin only.
session_start();

if (!isset($_SESSION['user']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Unauthorized');
}

require_once 'includes/db.php';
if (!$pdo) { http_response_code(500); exit('Database error'); }

$month = $_GET['month'] ?? date('Y-m');
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) $month = date('Y-m');

$start = $month . '-01 00:00:00';
$end   = date('Y-m-d H:i:s', strtotime($start . ' +1 month'));

$s = $pdo->prepare("
    SELECT i.id, i.reported_at, i.incident_type, i.severity, i.status,
           COALESCE(loc.name, i.location) AS location, br.name AS branch, i.description
    FROM incidents i
    LEFT JOIN locations loc ON loc.id = i.location_id
    LEFT JOIN branches br ON br.id = loc.branch_id
    WHERE i.reported_at >= ? AND i.reported_at < ?
    ORDER BY i.reported_at ASC
");
$s->execute([$start, $end]);

// Stop spreadsheet apps from running cells that start with = + - @
function csvSafe($v): string {
    $v = (string)$v;
    return ($v !== '' && strpos("=+-@\t\r", $v[0]) !== false) ? "'" . $v : $v;
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="incident_report_' . $month . '.csv"');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel reads it correctly
fputcsv($out, ['ID', 'Date Reported', 'Type', 'Severity', 'Status', 'Location', 'Branch', 'Description']);

while ($r = $s->fetch()) {
    fputcsv($out, [
        $r['id'],
        $r['reported_at'],
        csvSafe($r['incident_type']),
        $r['severity'],
        $r['status'],
        csvSafe(ucwords(str_replace('_', ' ', $r['location']))),
        csvSafe($r['branch'] ?? ''),
        csvSafe(preg_replace('/\s+/', ' ', $r['description'])),
    ]);
}
fclose($out);
