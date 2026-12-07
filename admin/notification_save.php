<?php require __DIR__ . '/../includes/functions.php'; $u = require_login(); require_role('Admin');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('Invalid request.', 405);
csrf_check();
$type = (string)($_POST['notification_type'] ?? '');
$ttl = trim((string)($_POST['title'] ?? '')); $body = trim((string)($_POST['body'] ?? ''));
$aud = (string)($_POST['audience'] ?? 'all');
if (!isset(NOTIF_TYPES[$type])) fail('Please choose a valid notification type.');
if ($ttl === '' || mb_strlen($ttl) > 150) fail('Title is required and must be 150 characters or fewer.');
if ($body === '' || mb_strlen($body) > 5000) fail('Message is required and must be 5000 characters or fewer.');
if (!in_array($aud, ['all', 'role', 'users'], true)) fail('Please choose who should receive this.');
$roles = array_map('strval', (array)($_POST['roles'] ?? [])); $ids = (array)($_POST['users'] ?? []);
$to = broadcastRecipients($aud, $roles, $ids);
if (!$to) fail($aud === 'all' ? 'There are no active users to notify.' : ($aud === 'role' ? 'Select at least one role that has active users.' : 'Select at least one active user.'));
$detail = $aud === 'all' ? 'All active users' : ($aud === 'role' ? implode(', ', array_values(array_intersect($roles, ['Admin', 'Lead Developer', 'Developer', 'QA Engineer']))) : count($to) . ' selected user' . (count($to) === 1 ? '' : 's'));
$pdo = db();
try {
    $pdo->beginTransaction();
    q('INSERT INTO admin_notifications(notification_type,title,body,audience,audience_detail,recipient_count,created_by) VALUES(?,?,?,?,?,?,?)', [$type, $ttl, $body, $aud, mb_substr($detail, 0, 255), count($to), $u['id']]);
    $bid = (int)$pdo->lastInsertId();
    $ins = $pdo->prepare('INSERT INTO notifications(user_id,broadcast_id,notification_type,message) VALUES(?,?,?,?)');
    foreach ($to as $r) $ins->execute([$r['id'], $bid, $type, mb_substr($ttl, 0, 255)]);
    $pdo->commit();
} catch (Throwable $ex) { if ($pdo->inTransaction()) $pdo->rollBack(); fail('Could not send the notification. Please try again.', 500); }
logAct('Notification Sent', $type . ': ' . oneLine($ttl, 120) . ' → ' . count($to) . ' user(s)');
flash('Notification sent to ' . count($to) . ' user' . (count($to) === 1 ? '' : 's') . '.');
if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch') json_out(['ok' => true, 'redirect' => url('admin/notifications.php')]);
redirect('admin/notifications.php');
