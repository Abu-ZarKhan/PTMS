<?php require __DIR__ . '/../includes/functions.php'; require __DIR__ . '/../includes/workflow.php'; $u = require_login(); require_role('Developer');
$title = 'My Tasks'; $active = 'mytasks'; $f = $_GET['status'] ?? 'active';
$w = 't.developer_id=?'; $pr = [$u['id']];
if ($f === 'active') $w .= " AND t.status NOT IN ('Production Deployed','Closed')"; elseif ($f === 'rework') $w .= " AND t.status='QA Rejected / Rework'"; elseif ($f === 'overdue') $w .= " AND t.due_date<CURDATE() AND t.status NOT IN ('Production Deployed','Closed')"; elseif ($f === 'done') $w .= " AND t.status IN ('Production Deployed','Closed')"; elseif ($f === 'qa') $w .= " AND t.status IN ('Development Completed','QA Pending','QA In Progress')";
$tasks = rows(TASK_SELECT . " WHERE $w ORDER BY FIELD(t.status,'QA Rejected / Rework','Assigned','In Progress') , t.due_date IS NULL, t.due_date, t.id DESC", $pr);
require __DIR__ . '/../includes/header.php'; ?>
<div class="d-flex justify-content-between mb-3"><h5 class="mb-0">My Tasks</h5><div class="d-flex gap-2"><input class="form-control form-control-sm table-search" data-table="#mt" placeholder="Search...">
<form class="auto-filter"><select name="status" class="form-select form-select-sm"><?php foreach (['active' => 'Active tasks', 'rework' => 'Rework', 'qa' => 'With QA', 'overdue' => 'Overdue', 'done' => 'Completed', 'all' => 'All'] as $k => $l) echo '<option value="' . $k . '"' . ($f === $k ? ' selected' : '') . '>' . $l . '</option>'; ?></select></form></div></div>
<div class="card shadow-sm border-0" id="mt"><?= taskTable($tasks, true, 'No tasks to show.') ?></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
