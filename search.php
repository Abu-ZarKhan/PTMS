<?php require __DIR__ . '/includes/functions.php'; require __DIR__ . '/includes/workflow.php'; $u = require_login();
$title = 'Search'; $active = ''; $crumbs = [['Home', 'dashboard.php'], ['Search', null]];
$q = trim((string)($_GET['q'] ?? '')); if (mb_strlen($q) > 80) $q = mb_substr($q, 0, 80);
$tasks = $projs = [];
if (mb_strlen($q) >= 2) {
    $like = '%' . addcslashes($q, '%_\\') . '%'; [$sw, $sp] = scope();   // scope() limits tasks to what this user may see
    $tasks = rows("SELECT t.id,t.task_code,t.title,t.status,t.priority,p.name project_name FROM tasks t JOIN projects p ON p.id=t.project_id WHERE ($sw) AND (t.title LIKE ? OR t.task_code LIKE ? OR p.name LIKE ?) ORDER BY t.id DESC LIMIT 25", array_merge($sp, [$like, $like, $like]));
    if (isMgr()) $projs = rows('SELECT p.id,p.code,p.name,p.status FROM projects p WHERE ' . (role() === 'Admin' ? '1=1' : 'p.lead_id=?') . ' AND (p.name LIKE ? OR p.code LIKE ?) ORDER BY p.id DESC LIMIT 10', array_merge(role() === 'Admin' ? [] : [$u['id']], [$like, $like]));
}
require __DIR__ . '/includes/header.php'; ?>
<div class="page-head"><h5>Search</h5><div class="sub"><?= $q === '' ? 'Type at least 2 characters in the search box.' : (mb_strlen($q) < 2 ? 'Type at least 2 characters.' : count($tasks) + count($projs) . ' result' . (count($tasks) + count($projs) === 1 ? '' : 's') . ' for “' . e($q) . '”') ?></div></div>
<form class="mb-3 d-md-none" method="get"><input class="form-control" type="search" name="q" value="<?= e($q) ?>" placeholder="Search..." maxlength="80"></form>
<?php if (isMgr() && $projs): ?><div class="card shadow-sm border-0 mb-3"><div class="card-header">Projects</div><div class="list-group list-group-flush">
<?php foreach ($projs as $p): ?><a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center" href="<?= e(url('projects/view.php?id=' . $p['id'])) ?>"><span><b><?= e($p['name']) ?></b> <small class="text-muted"><?= e($p['code']) ?></small></span><?= badge($p['status']) ?></a><?php endforeach; ?></div></div><?php endif; ?>
<?php if ($tasks): ?><div class="card shadow-sm border-0"><div class="card-header">Tasks</div><div class="list-group list-group-flush">
<?php foreach ($tasks as $t): ?><a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center gap-2" href="<?= e(url('tasks/view.php?id=' . $t['id'])) ?>"><span class="min-w-0"><b><?= e($t['task_code']) ?></b> &middot; <?= e(oneLine($t['title'], 70)) ?><div class="small text-muted"><?= e($t['project_name']) ?></div></span><span class="d-flex gap-1"><?= badge($t['priority']) ?><?= badge($t['status']) ?></span></a><?php endforeach; ?></div></div><?php endif; ?>
<?php if (mb_strlen($q) >= 2 && !$tasks && !$projs) echo '<div class="card shadow-sm border-0">' . emptyState('bi-search', 'No results', 'Nothing matched “' . $q . '”. Check the spelling or try a shorter term.') . '</div>'; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
