<?php
session_start();
require __DIR__.'/config.php';
if (!isset($_SESSION['admin_ok']) || $_SESSION['admin_ok'] !== true) {
  http_response_code(403); echo "Forbidden"; exit;
}
$pdo = pdo();

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=attempts.csv');

$out = fopen('php://output', 'w');
fputcsv($out, ['id','name','course','year_section','score','entries','created_at']);

$stmt = $pdo->query('SELECT id,name,course,year_section,score,entries,created_at FROM attempts ORDER BY id ASC');
while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
  fputcsv($out, $row);
}
fclose($out);

