<?php require __DIR__ . '/../includes/functions.php'; $u = require_login();
if (isset($_GET['go'])) {
    $n = row('SELECT * FROM notifications WHERE id=? AND user_id=?', [(int)$_GET['go'], $u['id']]);
    if ($n) { notifSetRead($u['id'], (int)$n['id']); redirect($n['broadcast_id'] ? 'notifications/view.php?id=' . $n['id'] : ($n['task_id'] ? 'tasks/view.php?id=' . $n['task_id'] . (!empty($n['comment_id']) ? '#comment-' . (int)$n['comment_id'] : '') : 'notifications/index.php')); }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') { csrf_check(); q('UPDATE notifications SET is_read=1, read_at=COALESCE(read_at,NOW()) WHERE user_id=? AND is_read=0', [$u['id']]); flash('All notifications marked as read.'); redirect('notifications/index.php'); }
$title = 'Notifications'; $active = ''; $crumbs = [['Home', 'dashboard.php'], ['Notifications', null]];
$only = ($_GET['show'] ?? '') === 'unread';
$list = rows('SELECT * FROM notifications WHERE user_id=?' . ($only ? ' AND is_read=0' : '') . ' ORDER BY id DESC LIMIT 100', [$u['id']]);
$unreadN = (int)val('SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0', [$u['id']]);
require __DIR__ . '/../includes/header.php'; ?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2"><div class="page-head mb-0"><h5>Notifications</h5><div class="sub"><?= $unreadN ? $unreadN . ' unread' : 'You are all caught up' ?></div></div>
<form method="post" class="d-flex gap-2 align-items-center"><?= csrf_field() ?>
  <div class="btn-group btn-group-sm" role="group" aria-label="Filter"><a class="btn <?= $only ? 'btn-outline-secondary' : 'btn-secondary' ?>" href="?">All</a><a class="btn <?= $only ? 'btn-secondary' : 'btn-outline-secondary' ?>" href="?show=unread">Unread</a></div>
  <button type="button" class="btn btn-sm btn-light" id="soundTest"><i class="bi bi-volume-up"></i> Test sound</button><button class="btn btn-sm btn-outline-primary"<?= $unreadN ? '' : ' disabled' ?>><i class="bi bi-check2-all"></i> Mark all as read</button></form></div>
<div class="card shadow-sm border-0"><div class="list-group list-group-flush" id="notifPage">
<?php foreach ($list as $n): [$ic, $tone] = notifMeta($n['message'], $n['notification_type']); ?>
<a class="list-group-item list-group-item-action d-flex align-items-center gap-3 py-3 <?= $n['is_read'] ? '' : 'bg-primary-subtle' ?>" href="?go=<?= (int)$n['id'] ?>"><span class="notif-ico tone-<?= $tone ?>"><i class="bi <?= $ic ?>"></i></span><span class="flex-grow-1 <?= $n['is_read'] ? '' : 'fw-semibold' ?>"><?php if ($n['notification_type']): ?><span class="type-chip tone-<?= $tone ?>"><?= e($n['notification_type']) ?></span> <?php endif; ?><?= e($n['message']) ?></span><small class="text-muted text-nowrap"><?= fdate($n['created_at'], true) ?></small></a>
<?php endforeach; ?></div>
<?php if (!$list) echo emptyState('bi-bell-slash', $only ? 'No unread notifications' : 'No notifications yet', $only ? 'Everything has been read.' : 'Task updates and announcements will show up here.'); ?></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
