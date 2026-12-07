<?php require __DIR__ . '/../includes/functions.php'; $u = require_login();
$n = notifOwn($u['id'], (int)($_GET['id'] ?? 0));
if (!$n) { http_response_code(404); $title = 'Not found'; $active = ''; $crumbs = [['Home', 'dashboard.php'], ['Notifications', 'notifications/index.php'], ['Not found', null]];
    require __DIR__ . '/../includes/header.php'; echo '<div class="card shadow-sm border-0">' . emptyState('bi-bell-slash', 'Notification not found', 'It may have been removed, or it was not sent to you.', '<a class="btn btn-primary btn-sm" href="' . e(url('notifications/index.php')) . '">Back to notifications</a>') . '</div>'; require __DIR__ . '/../includes/footer.php'; exit; }
if (!$n['broadcast_id']) redirect($n['task_id'] ? 'tasks/view.php?id=' . $n['task_id'] : 'notifications/index.php');
if (!$n['is_read']) { notifSetRead($u['id'], (int)$n['id']); $n['is_read'] = 1; }
$v = notifView($n); $title = $v['title']; $active = '';
$crumbs = [['Home', 'dashboard.php'], ['Notifications', 'notifications/index.php'], [oneLine($v['title'], 40), null]];
require __DIR__ . '/../includes/header.php'; ?>
<div class="card shadow-sm border-0 notice-card tone-edge-<?= e($v['tone']) ?>"><div class="card-body p-4">
  <div class="d-flex align-items-start gap-3 mb-3"><span class="notif-ico lg tone-<?= e($v['tone']) ?>"><i class="bi <?= e($v['icon']) ?>"></i></span>
    <div class="min-w-0"><span class="type-chip tone-<?= e($v['tone']) ?>"><?= e($v['type']) ?></span><h5 class="mt-2 mb-1"><?= e($v['title']) ?></h5>
    <div class="text-muted small">From <b><?= e($v['from']) ?></b> &middot; <?= e(fdate($v['when'], true)) ?></div></div></div>
  <div class="notice-body"><?= nl2br(e($v['body'])) ?></div>
</div><div class="card-footer bg-transparent"><a class="btn btn-sm btn-light" href="<?= e(url('notifications/index.php')) ?>"><i class="bi bi-arrow-left"></i> All notifications</a></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
