<?php require __DIR__ . '/../includes/functions.php'; $u = require_login(); require_role('Admin', 'Lead Developer');
$title = 'Projects'; $active = 'projects';
$w = role() === 'Admin' ? '1=1' : 'p.lead_id=' . (int)$u['id'];
$ps = rows("SELECT p.*, l.name lead_name, COUNT(t.id) total, SUM(t.status IN ('Production Deployed','Closed')) done FROM projects p JOIN users l ON l.id=p.lead_id LEFT JOIN tasks t ON t.project_id=p.id WHERE $w GROUP BY p.id ORDER BY p.id DESC");
$leads = usersByRole('Lead Developer');
require __DIR__ . '/../includes/header.php'; ?>
<div class="d-flex justify-content-between align-items-center mb-3"><h5 class="mb-0">Projects</h5>
<div class="d-flex gap-2"><input class="form-control form-control-sm table-search" data-table="#pt" placeholder="Search projects...">
<?php if (role() === 'Admin'): ?><button class="btn btn-primary btn-sm text-nowrap" data-bs-toggle="modal" data-bs-target="#projModal" onclick="document.querySelector('#projModal form').reset();document.querySelector('#projModal [name=id]').value=''"><i class="bi bi-plus-lg"></i> Create Project</button><?php endif; ?></div></div>
<div class="card shadow-sm border-0"><div class="table-responsive"><table class="table table-hover align-middle mb-0" id="pt"><thead><tr><th>Code</th><th>Project Name</th><th>Lead Developer</th><th>Tasks</th><th>Status</th><th style="width:150px">Progress</th><th>Start Date</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($ps as $p): ?><tr><td><?= e($p['code']) ?></td><td><a class="fw-semibold text-decoration-none" href="view.php?id=<?= $p['id'] ?>"><?= e($p['name']) ?></a></td><td><?= e($p['lead_name']) ?></td><td><?= (int)$p['total'] ?></td><td><?= badge($p['status']) ?></td><td><?= progressBar(pct((int)$p['done'], (int)$p['total'])) ?></td><td><?= fdate($p['start_date']) ?></td>
<td class="text-nowrap"><a class="btn btn-sm btn-outline-primary" href="view.php?id=<?= $p['id'] ?>" title="View"><i class="bi bi-eye"></i></a>
<?php if (role() === 'Admin'): ?> <button class="btn btn-sm btn-outline-secondary" title="Edit" data-target="#projModal" data-fill='<?= e(json_encode(['id' => $p['id'], 'name' => $p['name'], 'code' => $p['code'], 'description' => $p['description'], 'lead_id' => $p['lead_id'], 'start_date' => $p['start_date'], 'expected_end' => $p['expected_end'], 'status' => $p['status']])) ?>'><i class="bi bi-pencil"></i></button><?php endif; ?>
<a class="btn btn-sm btn-outline-secondary" href="view.php?id=<?= $p['id'] ?>&tab=reports" title="Reports"><i class="bi bi-bar-chart"></i></a></td></tr><?php endforeach; ?>
<?php if (!$ps) echo '<tr><td colspan="8" class="text-center text-muted py-4">No projects yet.</td></tr>'; ?></tbody></table></div></div>
<?php if (role() === 'Admin'): ?>
<div class="modal fade" id="projModal" tabindex="-1"><div class="modal-dialog"><form class="modal-content ajax" method="post" action="save.php"><?= csrf_field() ?><input type="hidden" name="act" value="save"><input type="hidden" name="id">
<div class="modal-header"><h6 class="modal-title">Project</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><div class="form-msg"></div>
<div class="row g-2 mb-2"><div class="col-8"><label class="form-label">Project Name *</label><input class="form-control" name="name" required maxlength="150"></div><div class="col-4"><label class="form-label">Code *</label><input class="form-control text-uppercase" name="code" required maxlength="30" pattern="[A-Za-z0-9_\-]+"></div></div>
<div class="mb-2"><label class="form-label">Lead Developer *</label><select class="form-select" name="lead_id" required><option value="">Select lead developer</option><?php foreach ($leads as $l) echo '<option value="' . $l['id'] . '">' . e($l['name']) . '</option>'; ?></select></div>
<div class="row g-2 mb-2"><div class="col"><label class="form-label">Start Date *</label><input type="date" class="form-control" name="start_date" required value="<?= date('Y-m-d') ?>"></div><div class="col"><label class="form-label">Expected Completion</label><input type="date" class="form-control" name="expected_end"></div></div>
<div class="mb-2"><label class="form-label">Status</label><select class="form-select" name="status"><?php foreach (PROJECT_STATUSES as $s) echo '<option' . ($s === 'Active' ? ' selected' : '') . '>' . $s . '</option>'; ?></select></div>
<div><label class="form-label">Description</label><textarea class="form-control" name="description" rows="2"></textarea></div></div>
<div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save Project</button></div></form></div></div>
<?php endif; require __DIR__ . '/../includes/footer.php'; ?>
