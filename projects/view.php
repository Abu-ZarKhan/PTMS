<?php require __DIR__ . '/../includes/functions.php'; require __DIR__ . '/../includes/reports.php'; require __DIR__ . '/../includes/workflow.php'; $u = require_login(); require_role('Admin', 'Lead Developer');
$p = projectAccess((int)($_GET['id'] ?? 0)); if (!$p) { http_response_code(404); exit('Project not found or access denied.'); }
$pid = (int)$p['id']; $tab = in_array($_GET['tab'] ?? '', ['overview', 'tasks', 'team', 'reports', 'activity'], true) ? $_GET['tab'] : 'overview';
$title = $p['name']; $active = 'projects'; $st = stats('t.project_id=?', [$pid]);
require __DIR__ . '/../includes/header.php'; ?>
<nav class="small mb-2"><a href="index.php">Projects</a> &rsaquo; <?= e($p['name']) ?> &rsaquo; <?= ucfirst($tab) ?></nav>
<div class="d-flex justify-content-between align-items-start mb-2"><div><h5 class="mb-0"><?= e($p['name']) ?> <small class="text-muted">(<?= e($p['code']) ?>)</small> <?= badge($p['status']) ?></h5><small class="text-muted">Lead: <?= e($p['lead_name']) ?> &bull; Started <?= fdate($p['start_date']) ?></small></div>
<?php if ($tab === 'tasks'): ?><button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addTask"><i class="bi bi-plus-lg"></i> Add Task</button><?php endif; ?></div>
<ul class="nav nav-tabs mb-3"><?php foreach (['overview' => 'Overview', 'tasks' => 'Tasks', 'team' => 'Team', 'reports' => 'Reports', 'activity' => 'Activity'] as $k => $l) echo '<li class="nav-item"><a class="nav-link' . ($tab === $k ? ' active' : '') . '" href="?id=' . $pid . '&tab=' . $k . '">' . $l . '</a></li>'; ?></ul>
<?php if ($tab === 'overview'):
    $act = rows('SELECT l.*, u.name uname FROM activity_logs l LEFT JOIN users u ON u.id=l.user_id WHERE l.project_id=? ORDER BY l.id DESC LIMIT 8', [$pid]); ?>
<div class="row g-3 mb-3"><?= statCard('Total Tasks', $st['total'], 'bi-collection') . statCard('Open Tasks', $st['open_t'], 'bi-inbox', 'secondary') . statCard('In Progress', $st['inprog'] + $st['rework'], 'bi-hammer', 'primary') . statCard('QA Pending', $st['qa_pending'] + $st['qa_prog'], 'bi-bug', 'warning')
 . statCard('QA Passed', $st['qa_passed'], 'bi-patch-check', 'success') . statCard('Production Deployed', $st['deployed'], 'bi-rocket-takeoff', 'success') . statCard('Overdue', $st['overdue'], 'bi-exclamation-triangle', 'danger') ?></div>
<div class="row g-3"><div class="col-lg-5"><div class="card shadow-sm border-0"><div class="card-header">Overall Progress</div><div class="card-body"><?= progressBar(pct($st['deployed'], $st['total'])) ?><p class="small text-muted mt-2 mb-0"><?= $st['deployed'] ?> of <?= $st['total'] ?> tasks deployed to production.<br>Expected completion: <?= fdate($p['expected_end']) ?></p>
<?php if ($p['description']) echo '<hr><p class="mb-0">' . nl2br(e($p['description'])) . '</p>'; ?></div></div></div>
<div class="col-lg-7"><div class="card shadow-sm border-0"><div class="card-header">Recent Activity</div><ul class="list-group list-group-flush small"><?php foreach ($act as $a) echo '<li class="list-group-item">' . e($a['uname'] ?? 'System') . ' &ndash; ' . e(str_replace('_', ' ', $a['action'])) . ' ' . e($a['details']) . '<span class="float-end text-muted">' . fdate($a['created_at'], true) . '</span></li>'; if (!$act) echo '<li class="list-group-item text-muted">No activity yet.</li>'; ?></ul></div></div></div>

<?php elseif ($tab === 'tasks'):
    $w = ['t.project_id=?']; $pr = [$pid]; $f = $_GET;
    if (!empty($f['q'])) { $w[] = '(t.title LIKE ? OR t.task_code LIKE ?)'; $pr[] = '%' . $f['q'] . '%'; $pr[] = '%' . $f['q'] . '%'; }
    foreach (['category' => 't.category', 'status' => 't.status', 'priority' => 't.priority', 'developer' => 't.developer_id'] as $k => $c) if (($f[$k] ?? '') !== '') { $w[] = "$c=?"; $pr[] = $f[$k]; }
    if (validDate($f['from'] ?? '')) { $w[] = 'DATE(t.created_at)>=?'; $pr[] = $f['from']; } if (validDate($f['to'] ?? '')) { $w[] = 'DATE(t.created_at)<=?'; $pr[] = $f['to']; }
    $tasks = rows(TASK_SELECT . ' WHERE ' . implode(' AND ', $w) . ' ORDER BY t.id DESC', $pr);
    $devs = rows("SELECT DISTINCT u.id,u.name FROM users u JOIN roles r ON r.id=u.role_id WHERE r.name='Developer' ORDER BY u.name");
    $sel = fn($n, $arr, $all) => '<select name="' . $n . '" class="form-select form-select-sm"><option value="">' . $all . '</option>' . implode('', array_map(fn($x) => '<option' . (($f[$n] ?? '') === (string)$x ? ' selected' : '') . '>' . e($x) . '</option>', $arr)) . '</select>'; ?>
<form class="auto-filter row g-2 mb-3" method="get"><input type="hidden" name="id" value="<?= $pid ?>"><input type="hidden" name="tab" value="tasks">
<div class="col-md-3"><input class="form-control form-control-sm" name="q" placeholder="Search ID or title..." value="<?= e($f['q'] ?? '') ?>"></div>
<div class="col-6 col-md-2"><?= $sel('category', CATEGORIES, 'All categories') ?></div><div class="col-6 col-md-2"><?= $sel('status', STATUSES, 'All statuses') ?></div><div class="col-6 col-md-1"><?= $sel('priority', PRIORITIES, 'Priority') ?></div>
<div class="col-6 col-md-2"><select name="developer" class="form-select form-select-sm"><option value="">All developers</option><?php foreach ($devs as $d) echo '<option value="' . $d['id'] . '"' . (($f['developer'] ?? '') == $d['id'] ? ' selected' : '') . '>' . e($d['name']) . '</option>'; ?></select></div>
<div class="col-6 col-md-1"><input type="date" name="from" class="form-control form-control-sm" title="Created from" value="<?= e($f['from'] ?? '') ?>"></div><div class="col-6 col-md-1"><input type="date" name="to" class="form-control form-control-sm" title="Created to" value="<?= e($f['to'] ?? '') ?>"></div></form>
<div class="card shadow-sm border-0"><?= taskTable($tasks, false, 'No tasks match the filters. Click "Add Task" to create one.') ?></div>
<div class="modal fade" id="addTask" tabindex="-1"><div class="modal-dialog"><form class="modal-content ajax" method="post" action="<?= url('tasks/action.php') ?>" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="act" value="create"><input type="hidden" name="project_id" value="<?= $pid ?>">
<div class="modal-header"><h6 class="modal-title">Add Task &ndash; <?= e($p['name']) ?></h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><div class="form-msg"></div>
<div class="mb-2"><label class="form-label">Task Title *</label><input class="form-control" name="title" required maxlength="200"></div>
<div class="row g-2 mb-2"><div class="col"><label class="form-label">Category *</label><select class="form-select" name="category" required><?php foreach (CATEGORIES as $c) echo '<option>' . $c . '</option>'; ?></select></div>
<div class="col"><label class="form-label">Assign Developer *</label><select class="form-select" name="user_id" required><option value="">Select developer</option><?php foreach ($devs as $d) echo '<option value="' . $d['id'] . '">' . e($d['name']) . '</option>'; ?></select></div></div>
<div class="row g-2 mb-2"><div class="col"><label class="form-label">Priority</label><select class="form-select" name="priority"><?php foreach (PRIORITIES as $c) echo '<option' . ($c === 'Medium' ? ' selected' : '') . '>' . $c . '</option>'; ?></select></div><div class="col"><label class="form-label">Due Date</label><input type="date" class="form-control" name="due_date"></div></div>
<div class="mb-2"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="3"></textarea></div>
<div><label class="form-label">Attachment (max 5 MB)</label><input type="file" class="form-control" name="attachment"></div></div>
<div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Create Task</button></div></form></div></div>

<?php elseif ($tab === 'team'):
    $mem = rows("SELECT u.id,u.name,r.name role, SUM(t.status NOT IN ('Production Deployed','Closed') AND t.id IS NOT NULL) active_t, COUNT(t.id) total FROM project_members m JOIN users u ON u.id=m.user_id JOIN roles r ON r.id=u.role_id
      LEFT JOIN tasks t ON t.project_id=m.project_id AND (t.developer_id=u.id OR t.qa_id=u.id) WHERE m.project_id=? GROUP BY u.id,u.name,r.name ORDER BY r.id,u.name", [$pid]);
    $in = array_column($mem, 'id'); $avail = array_filter(array_merge(usersByRole('Developer'), usersByRole('QA Engineer')), fn($x) => !in_array($x['id'], $in)); ?>
<div class="card shadow-sm border-0"><div class="card-header d-flex justify-content-between align-items-center">Team Members
<form class="ajax d-flex gap-2" method="post" action="save.php"><?= csrf_field() ?><input type="hidden" name="act" value="team_add"><input type="hidden" name="id" value="<?= $pid ?>"><select name="user_id" class="form-select form-select-sm" required><option value="">Add member...</option><?php foreach ($avail as $a) echo '<option value="' . $a['id'] . '">' . e($a['name']) . '</option>'; ?></select><button class="btn btn-sm btn-primary">Add</button></form></div>
<div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Name</th><th>Role</th><th>Active Tasks</th><th>Total Tasks</th><th></th></tr></thead><tbody>
<?php foreach ($mem as $m): ?><tr><td><?= e($m['name']) ?></td><td><?= e($m['role']) ?></td><td><?= (int)$m['active_t'] ?></td><td><?= (int)$m['total'] ?></td><td class="text-end"><?php if ((int)$m['id'] !== (int)$p['lead_id']): ?><form class="d-inline ajax" method="post" action="save.php" data-confirm="Remove this member?"><?= csrf_field() ?><input type="hidden" name="act" value="team_remove"><input type="hidden" name="id" value="<?= $pid ?>"><input type="hidden" name="user_id" value="<?= $m['id'] ?>"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-x-lg"></i></button></form><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div></div>

<?php elseif ($tab === 'reports'): ?>
<div class="card shadow-sm border-0"><div class="card-header">Project Reports</div><div class="list-group list-group-flush">
<?php foreach (reportTypes() as $k => $r) echo '<a class="list-group-item list-group-item-action" href="' . url("reports/index.php?type=$k&project_id=$pid") . '"><i class="bi bi-file-earmark-bar-graph me-2"></i>' . e($r) . '</a>'; ?></div></div>

<?php else:
    $act = rows('SELECT l.*, u.name uname FROM activity_logs l LEFT JOIN users u ON u.id=l.user_id WHERE l.project_id=? ORDER BY l.id DESC LIMIT 100', [$pid]); ?>
<div class="card shadow-sm border-0"><div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Date/Time</th><th>User</th><th>Action</th><th>Details</th></tr></thead><tbody>
<?php foreach ($act as $a) echo '<tr><td class="text-nowrap">' . fdate($a['created_at'], true) . '</td><td>' . e($a['uname'] ?? '-') . '</td><td>' . e(str_replace('_', ' ', $a['action'])) . '</td><td>' . e($a['details']) . '</td></tr>'; ?></tbody></table></div></div>
<?php endif; require __DIR__ . '/../includes/footer.php'; ?>
