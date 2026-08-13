<?php
require_once __DIR__ . '/../config.php';

session_name(SESSION_NAME);
session_start();

header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    json_out(false, 'Method not allowed.', [], 405);
}

require_login();
$uid = user_id();

// Leads by source (last 30 days)
$srcStmt = db()->prepare(
    "SELECT source, COUNT(*) as count
     FROM leads
     WHERE user_id = :uid AND created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
     GROUP BY source
     ORDER BY count DESC"
);
$srcStmt->execute([':uid' => $uid]);
$bySource = array_map(
    fn($r) => ['source' => $r['source'], 'count' => (int) $r['count']],
    $srcStmt->fetchAll()
);

json_out(true, 'Report generated.', [
    'by_source' => $bySource,
]);
