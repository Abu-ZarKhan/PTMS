<?php
// Lightweight endpoint polled by assets/js/app.js to detect new notifications.
// Deliberately does NOT refresh $_SESSION['last'], so polling never keeps an idle session alive.
require __DIR__ . '/../includes/functions.php';
header('Cache-Control: no-store');
$u = me();
if (!$u || time() - ($_SESSION['last'] ?? 0) > 3600) json_out(['ok' => false, 'expired' => true], 401);
session_write_close();
$after = max(0, (int)($_GET['after'] ?? 0));
$new = rows('SELECT * FROM notifications WHERE user_id=? AND id>? ORDER BY id ASC LIMIT 10', [$u['id'], $after]);
$items = array_map(function ($n) {
    [$ic, $tone] = notifMeta($n['message'], $n['notification_type'] ?? null);
    return ['id' => (int)$n['id'], 'message' => $n['message'], 'icon' => $ic, 'tone' => $tone, 'time' => ago($n['created_at']), 'url' => url('notifications/index.php?go=' . $n['id']), 'html' => notifItemHtml($n)];
}, $new);
json_out(['ok' => true, 'unread' => unreadCount(), 'latest' => (int)val('SELECT COALESCE(MAX(id),0) FROM notifications WHERE user_id=?', [$u['id']]), 'items' => $items]);
