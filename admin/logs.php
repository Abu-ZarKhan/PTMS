<?php require __DIR__ . '/../includes/functions.php'; $u = require_login(); require_role('Admin');
$title = 'Activity Logs'; $active = 'logs';
$pg = max(1, (int)($_GET['p'] ?? 1)); $per = 50; $uid = (int)($_GET['user'] ?? 0); $w = $uid ? 'WHERE l.user_id=' . $uid : '';
$total = (int)val("SELECT COUNT(*) FROM activity_logs l $w");
$logs = rows("SELECT l.*, u.name uname, p.name pname FROM activity_logs l LEFT JOIN users u ON u.id=l.user_id LEFT JOIN projects p ON p.id=l.project_id $w ORDER BY l.id DESC LIMIT $per OFFSET " . ($pg - 1) * $per);
require __DIR__ . '/../includes/header.php'; ?>
<div class="d-flex justify-content-between mb-3"><h5 class="mb-0">Activity Logs</h5>
<form class="auto-filter"><select name="user" class="form-select form-select-sm"><option value="">All users</option><?php foreach (rows('SELECT id,name FROM users ORDER BY name') as $x) echo '<option value="' . $x['id'] . '"' . ($uid == $x['id'] ? ' selected' : '') . '>' . e($x['name']) . '</option>'; ?></select></form></div>
<div class="card shadow-sm border-0"><div class="table-responsive"><table class="table table-sm table-hover mb-0"><thead><tr><th>Date/Time</th><th>User</th><th>Action</th><th>Project</th><th>Details</th><th>IP</th></tr></thead><tbody>
<?php foreach ($logs as $l): ?><tr><td class="text-nowrap"><?= fdate($l['created_at'], true) ?></td><td><?= e($l['uname'] ?? '-') ?></td><td><?= e(str_replace('_', ' ', $l['action'])) ?></td><td><?= e($l['pname'] ?? '-') ?></td><td><?= e($l['details']) ?></td><td><?= e($l['ip_address']) ?></td></tr><?php endforeach; ?>
</tbody></table></div></div>
<nav class="mt-3"><ul class="pagination pagination-sm"><?php for ($i = 1; $i <= max(1, ceil($total / $per)); $i++) echo '<li class="page-item' . ($i == $pg ? ' active' : '') . '"><a class="page-link" href="?p=' . $i . '&user=' . $uid . '">' . $i . '</a></li>'; ?></ul></nav>
<?php require __DIR__ . '/../includes/footer.php'; ?>
