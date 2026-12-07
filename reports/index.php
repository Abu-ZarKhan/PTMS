<?php require __DIR__ . '/../includes/functions.php'; require __DIR__ . '/../includes/reports.php'; $u = require_login(); require_role('Admin', 'Lead Developer');
$title = 'Reports'; $active = 'reports'; $type = array_key_exists($_GET['type'] ?? '', reportTypes()) ? $_GET['type'] : 'project'; $f = reportFilters($_GET);
$d = reportData($type, $f); $qs = http_build_query(array_merge($_GET, ['type' => $type]));
$projs = role() === 'Admin' ? rows('SELECT id,name FROM projects ORDER BY name') : rows('SELECT id,name FROM projects WHERE lead_id=? ORDER BY name', [$u['id']]);
$sel = fn($n, $arr, $label) => '<select name="' . $n . '" class="form-select form-select-sm"><option value="">' . $label . '</option>' . implode('', array_map(fn($x) => '<option' . ($f[$n] === $x ? ' selected' : '') . '>' . e($x) . '</option>', $arr)) . '</select>';
$usel = fn($n, $list, $label) => '<select name="' . $n . '" class="form-select form-select-sm"><option value="">' . $label . '</option>' . implode('', array_map(fn($x) => '<option value="' . $x['id'] . '"' . ($f[$n] == $x['id'] ? ' selected' : '') . '>' . e($x['name']) . '</option>', $list)) . '</select>';
$dt = fn($n, $label) => '<label class="form-label small mb-0 text-muted">' . $label . '</label><input type="date" name="' . $n . '" class="form-control form-control-sm" value="' . e($f[$n]) . '">';
require __DIR__ . '/../includes/header.php'; ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3"><h5 class="mb-0">Reports</h5>
<div><a class="btn btn-sm btn-outline-primary" href="om_report.php"><i class="bi bi-clipboard-data"></i> O&amp;M Report</a> <a class="btn btn-sm btn-success" href="export.php?format=xlsx&<?= e($qs) ?>"><i class="bi bi-file-earmark-excel"></i> Export Excel</a> <a class="btn btn-sm btn-danger" href="export.php?format=pdf&<?= e($qs) ?>"><i class="bi bi-file-earmark-pdf"></i> Export PDF</a></div></div>
<form class="card shadow-sm border-0 mb-3" method="get"><div class="card-body"><div class="row g-2">
<div class="col-md-4"><label class="form-label small mb-0 text-muted">Report</label><select name="type" class="form-select form-select-sm"><?php foreach (reportTypes() as $k => $l) echo '<option value="' . $k . '"' . ($k === $type ? ' selected' : '') . '>' . e($l) . '</option>'; ?></select></div>
<div class="col-md-2"><label class="form-label small mb-0 text-muted">Project</label><?= $usel('project_id', $projs, 'All projects') ?></div>
<div class="col-md-2"><label class="form-label small mb-0 text-muted">Developer</label><?= $usel('developer_id', usersByRole('Developer'), 'All') ?></div>
<div class="col-md-2"><label class="form-label small mb-0 text-muted">QA Engineer</label><?= $usel('qa_id', usersByRole('QA Engineer'), 'All') ?></div>
<div class="col-md-2"><label class="form-label small mb-0 text-muted">Category</label><?= $sel('category', CATEGORIES, 'All') ?></div>
<div class="col-md-2"><label class="form-label small mb-0 text-muted">Priority</label><?= $sel('priority', PRIORITIES, 'All') ?></div>
<div class="col-md-2"><label class="form-label small mb-0 text-muted">Status</label><?= $sel('status', STATUSES, 'All') ?></div>
<div class="col-md-2"><?= $dt('from', 'From date') ?></div><div class="col-md-2"><?= $dt('to', 'To date') ?></div>
<div class="col-md-2"><?= $dt('idf', 'Initial deploy from') ?></div><div class="col-md-2"><?= $dt('idt', 'Initial deploy to') ?></div>
<div class="col-md-2"><?= $dt('adf', 'Actual deploy from') ?></div><div class="col-md-2"><?= $dt('adt', 'Actual deploy to') ?></div>
<div class="col-12"><button class="btn btn-primary btn-sm">Generate</button> <a class="btn btn-light btn-sm" href="?type=<?= e($type) ?>">Reset</a></div></div></div></form>
<div class="card shadow-sm border-0 mb-3"><div class="card-header"><?= e($d['title']) ?> <small class="text-muted fw-normal">&bull; <?= e($d['project']) ?> &bull; <?= e($d['range']) ?></small></div>
<div class="card-body border-bottom"><div class="row small"><?php foreach ($d['summary'] as [$l, $v]) echo '<div class="col-md-3 col-6 mb-1"><span class="text-muted">' . e($l) . ':</span> <strong>' . e($v) . '</strong></div>'; ?></div></div>
<div class="table-responsive"><table class="table table-sm table-hover mb-0"><thead><tr><?php foreach ($d['cols'] as $c) echo '<th>' . e(colParse($c)[0]) . '</th>'; ?></tr></thead><tbody>
<?php foreach ($d['rows'] as $r) { echo '<tr>'; foreach ($r as $i => $v) echo '<td>' . e(cellText($v, colParse($d['cols'][$i])[1])) . '</td>'; echo '</tr>'; } if (!$d['rows']) echo '<tr><td colspan="' . count($d['cols']) . '" class="text-center text-muted py-4">No records match the selected filters.</td></tr>'; ?></tbody></table></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
