<?php require __DIR__ . '/../includes/functions.php'; $u = require_login(); csrf_check();
$t = taskRow((int)($_POST['id'] ?? 0)); if (!$t) fail('Access denied.', 403);
try { if (!isset($_FILES['attachment'])) fail('Choose a file.'); saveUpload($_FILES['attachment'], (int)$t['id']); logAct('attachment_added', $t['task_code'], (int)$t['project_id'], (int)$t['id']); flash('Attachment uploaded.'); json_out(['ok' => true]); }
catch (RuntimeException $e) { fail($e->getMessage()); }
