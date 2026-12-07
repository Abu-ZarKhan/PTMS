<?php require __DIR__ . '/../includes/functions.php'; require __DIR__ . '/../includes/reports.php'; require __DIR__ . '/../includes/om_report.php'; $u = require_login(); require_role('Admin', 'Lead Developer');
$title = 'O&M Report'; $active = 'omreport'; $f = omFilters($_GET); $d = omReportData($f);
$qs = http_build_query($_GET);
$projs = role() === 'Admin' ? rows('SELECT id,name FROM projects ORDER BY name') : rows('SELECT id,name FROM projects WHERE lead_id=? ORDER BY name', [$u['id']]);
$opt = fn(array $list) => array_combine($list, $list);
$idopt = fn(array $list) => array_column($list, 'name', 'id');
// Multi-select filter: native <details> dropdown with checkboxes (no Bootstrap JS dependency)
$ms = function (string $name, string $label, array $options, array $sel) {
    $n = count($sel); $btn = $n ? "$label ($n selected)" : "All $label";
    $h = '<label class="form-label small mb-0 text-muted">' . e($label) . '</label><details class="om-ms" data-label="' . e($label) . '"><summary class="btn btn-sm btn-outline-secondary w-100 text-start text-truncate">' . e($btn) . '</summary>'
        . '<div class="om-panel border rounded bg-white shadow p-2"><div class="small mb-1 pb-1 border-bottom"><a href="#" data-all>Select all</a> &middot; <a href="#" data-none>Clear</a></div>';
    foreach ($options as $v => $l) { $id = $name . '_' . md5((string)$v);
        $h .= '<div class="form-check"><input class="form-check-input" type="checkbox" name="' . $name . '[]" value="' . e($v) . '" id="' . $id . '"' . (in_array($v, $sel, false) ? ' checked' : '') . '><label class="form-check-label small w-100" for="' . $id . '">' . e(omStatusLabel((string)$l)) . '</label></div>'; }
    return $h . ($options ? '' : '<div class="small text-muted">No options</div>') . '</div></details>';
};
$dt = fn($n, $label) => '<label class="form-label small mb-0 text-muted">' . $label . '</label><input type="date" name="' . $n . '" class="form-control form-control-sm" value="' . e($f[$n]) . '">';
require __DIR__ . '/../includes/header.php'; ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3"><h5 class="mb-0">O&amp;M Report <small class="text-muted fw-normal">Consolidated Register of System Enhancements, Fixes and Feature Changes</small></h5>
<div><a class="btn btn-sm btn-success" href="om_export.php?format=xlsx&<?= e($qs) ?>"><i class="bi bi-file-earmark-excel"></i> Download Excel</a> <a class="btn btn-sm btn-danger" href="om_export.php?format=pdf&<?= e($qs) ?>"><i class="bi bi-file-earmark-pdf"></i> Download PDF</a></div></div>
<form class="card shadow-sm border-0 mb-3" method="get"><div class="card-body"><div class="row g-2">
<div class="col-md-3"><?= $ms('project_id', 'Project', $idopt($projs), $f['project_id']) ?></div>
<div class="col-md-3"><?= $ms('category', 'Type', $opt(CATEGORIES), $f['category']) ?></div>
<div class="col-md-3"><?= $ms('status', 'Status', $opt(STATUSES), $f['status']) ?></div>
<div class="col-md-3"><?= $ms('priority', 'Priority', $opt(PRIORITIES), $f['priority']) ?></div>
<div class="col-md-3"><?= $ms('developer_id', 'Developer', $idopt(usersByRole('Developer')), $f['developer_id']) ?></div>
<div class="col-md-3"><?= $ms('qa_id', 'QA Engineer', $idopt(usersByRole('QA Engineer')), $f['qa_id']) ?></div>
<div class="col-md-3"><label class="form-label small mb-0 text-muted">Search</label><input name="q" class="form-control form-control-sm" placeholder="Description / Task ID" value="<?= e($f['q']) ?>"></div>
<div class="col-md-3"><label class="form-label small mb-0 text-muted">Sort by</label><select name="sort" class="form-select form-select-sm"><?php foreach (OM_SORTS as $k => $l) echo '<option value="' . $k . '"' . ($k === $f['sort'] ? ' selected' : '') . '>' . e($l) . '</option>'; ?></select></div>
<div class="col-md-3"><?= $dt('from', 'Task added from') ?></div><div class="col-md-3"><?= $dt('to', 'Task added to') ?></div>
<div class="col-md-3"><?= $dt('sf', 'Status date from') ?></div><div class="col-md-3"><?= $dt('st', 'Status date to') ?></div>
<div class="col-12 d-flex flex-wrap align-items-center gap-3"><button class="btn btn-primary btn-sm">Generate</button> <a class="btn btn-light btn-sm" href="om_report.php">Reset</a>
<div class="form-check mb-0"><input class="form-check-input" type="checkbox" name="extra" value="1" id="extra"<?= $f['extra'] ? ' checked' : '' ?>><label class="form-check-label small" for="extra">Include Priority, Developer &amp; QA columns</label></div></div></div></div></form>
<div class="card shadow-sm border-0 mb-3"><div class="card-header"><?= e($d['title']) ?> <small class="text-muted fw-normal">&bull; <?= e($d['project']) ?> &bull; <?= e($d['range']) ?></small><br><small class="text-muted fw-normal">Filters: <?= e($d['filters']) ?></small></div>
<div class="table-responsive"><table class="table table-sm table-hover mb-0"><thead><tr><?php foreach ($d['cols'] as $c) echo '<th>' . e(colParse($c)[0]) . '</th>'; ?></tr></thead><tbody>
<?php foreach ($d['rows'] as $ri => $r) { echo '<tr>'; foreach ($r as $i => $v) { $x = e(cellText($v, colParse($d['cols'][$i])[1]));
    if ($i === 6) echo '<td class="text-center fw-bold" style="' . ($d['done'][$ri] ? 'background:#93c47d;color:#006100' : 'background:#ffc7ce;color:#9c0006') . '">' . $x . '</td>';
    else echo '<td' . ($i === 4 ? ' style="min-width:320px"' : (in_array($i, [0, 1, 2, 3, 5, 7], true) ? ' class="text-center"' : '')) . '>' . $x . '</td>'; } echo '</tr>'; } if (!$d['rows']) echo '<tr><td colspan="' . count($d['cols']) . '" class="text-center text-muted py-4">No records match the selected filters.</td></tr>'; ?></tbody></table></div>
<div class="card-body border-top"><div class="fw-semibold mb-1" style="color:#1f3864">Summary</div><table class="table table-sm table-bordered w-auto mb-0">
<?php $cl = ['', 'color:#006100', 'color:#9c0006']; foreach ($d['summary'] as $i => [$l, $v]) echo '<tr><th style="min-width:180px;' . $cl[$i] . '">' . e($l) . '</th><td style="min-width:60px">' . e($v) . '</td></tr>'; ?></table></div></div>
<style>.om-ms{position:relative}.om-ms>summary{list-style:none;cursor:pointer;display:block}.om-ms>summary::-webkit-details-marker{display:none}
.om-panel{position:absolute;z-index:1040;left:0;min-width:100%;width:max-content;max-width:320px;max-height:260px;overflow:auto;margin-top:2px}</style>
<script>
document.querySelectorAll('.om-ms').forEach(function (d) {
  var s = d.querySelector('summary'), lab = d.dataset.label;
  function upd() { var n = d.querySelectorAll('input:checked').length; s.textContent = n ? lab + ' (' + n + ' selected)' : 'All ' + lab; }
  d.addEventListener('change', upd);
  d.querySelector('[data-all]').addEventListener('click', function (e) { e.preventDefault(); d.querySelectorAll('input').forEach(function (i) { i.checked = true; }); upd(); });
  d.querySelector('[data-none]').addEventListener('click', function (e) { e.preventDefault(); d.querySelectorAll('input').forEach(function (i) { i.checked = false; }); upd(); });
  d.addEventListener('toggle', function () { if (d.open) document.querySelectorAll('.om-ms').forEach(function (o) { if (o !== d) o.open = false; }); });
});
document.addEventListener('click', function (e) { document.querySelectorAll('.om-ms[open]').forEach(function (o) { if (!o.contains(e.target)) o.open = false; }); });
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
