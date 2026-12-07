<?php require __DIR__ . '/../includes/functions.php'; $u = require_login(); require_role('Admin');
$b = row('SELECT b.*, s.name sender FROM admin_notifications b LEFT JOIN users s ON s.id=b.created_by WHERE b.id=?', [(int)($_GET['id'] ?? 0)]);
$active = 'bcast';
if (!$b) { http_response_code(404); $title = 'Not found'; $crumbs = [['Home', 'dashboard.php'], ['Notifications', 'admin/notifications.php'], ['Not found', null]];
    require __DIR__ . '/../includes/header.php'; echo '<div class="card shadow-sm border-0">' . emptyState('bi-bell-slash', 'Notification not found', 'It may have been deleted.', '<a class="btn btn-primary btn-sm" href="notifications.php">Back to history</a>') . '</div>'; require __DIR__ . '/../includes/footer.php'; exit; }
$rec = rows('SELECT n.is_read, n.read_at, u.name, r.name role FROM notifications n JOIN users u ON u.id=n.user_id JOIN roles r ON r.id=u.role_id WHERE n.broadcast_id=? ORDER BY n.is_read ASC, u.name', [$b['id']]);
$rc = count(array_filter($rec, fn($r) => $r['is_read'])); $title = $b['title']; [$ic, $tone] = NOTIF_TYPES[$b['notification_type']] ?? ['bi-bell-fill', 'primary'];
$crumbs = [['Home', 'dashboard.php'], ['Notifications', 'admin/notifications.php'], [oneLine($b['title'], 40), null]];
require __DIR__ . '/../includes/header.php'; ?>
<div class="row g-3"><div class="col-lg-7"><div class="card shadow-sm border-0 notice-card tone-edge-<?= $tone ?>"><div class="card-body p-4">
  <div class="d-flex align-items-start gap-3 mb-3"><span class="notif-ico lg tone-<?= $tone ?>"><i class="bi <?= $ic ?>"></i></span><div class="min-w-0"><span class="type-chip tone-<?= $tone ?>"><?= e($b['notification_type']) ?></span><h5 class="mt-2 mb-1"><?= e($b['title']) ?></h5>
  <div class="text-muted small">Sent by <b><?= e($b['sender'] ?? 'Unknown') ?></b> &middot; <?= e(fdate($b['created_at'], true)) ?> &middot; <?= e($b['audience_detail']) ?></div></div></div>
  <div class="notice-body"><?= nl2br(e($b['body'])) ?></div></div></div></div>
<div class="col-lg-5"><div class="card shadow-sm border-0"><div class="card-header d-flex justify-content-between"><span>Recipients</span><small class="text-muted"><?= $rc ?> of <?= count($rec) ?> read</small></div>
<?php if ($rec): ?><div class="table-responsive"><table class="table table-sm align-middle mb-0"><thead><tr><th>Person</th><th>Status</th></tr></thead><tbody>
<?php foreach ($rec as $r): ?><tr><td><?= e($r['name']) ?> <small class="text-muted">&middot; <?= e($r['role']) ?></small></td><td><?= $r['is_read'] ? '<span class="badge bg-success-subtle text-success-emphasis border border-success-subtle">Read ' . e(fdate($r['read_at'], true)) . '</span>' : '<span class="badge bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle">Unread</span>' ?></td></tr><?php endforeach; ?></tbody></table></div>
<?php else: echo emptyState('bi-people', 'No recipients', 'The people who received this have since been removed.'); endif; ?></div>
<a class="btn btn-sm btn-light mt-3" href="notifications.php"><i class="bi bi-arrow-left"></i> Back to history</a></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
