<?php require __DIR__ . '/../includes/functions.php'; $u = require_login();
$a = row('SELECT * FROM task_attachments WHERE id=?', [(int)($_GET['id'] ?? 0)]);
if (!$a || !taskRow((int)$a['task_id'])) { http_response_code(403); exit('Access denied.'); }
$f = ROOT . '/uploads/' . basename($a['stored_name']); if (!is_file($f)) { http_response_code(404); exit('File missing.'); }
header('Content-Type: application/octet-stream'); header('Content-Length: ' . filesize($f)); header('X-Content-Type-Options: nosniff');
header('Content-Disposition: attachment; filename="' . str_replace(['"', "\r", "\n"], '', $a['original_name']) . '"'); readfile($f);
