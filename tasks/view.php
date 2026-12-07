<?php require __DIR__ . '/../includes/functions.php'; require __DIR__ . '/../includes/workflow.php'; $u = require_login();
$t = taskRow((int)($_GET['id'] ?? 0)); if (!$t) { http_response_code(404); exit('Task not found or access denied.'); }
$id = (int)$t['id']; $title = $t['task_code']; $active = $u['role'] === 'Developer' ? 'mytasks' : (in_array($u['role'], ['QA Engineer']) ? 'qa' : 'projects');
$hist = rows('SELECT h.*, u.name uname FROM task_status_history h JOIN users u ON u.id=h.changed_by WHERE h.task_id=? ORDER BY h.id DESC', [$id]);
$reviews = rows('SELECT r.*, u.name uname FROM task_qa_reviews r JOIN users u ON u.id=r.qa_id WHERE r.task_id=? ORDER BY r.id DESC', [$id]);
$deps = rows('SELECT d.*, u.name uname FROM deployments d JOIN users u ON u.id=d.deployed_by WHERE d.task_id=? ORDER BY d.id DESC', [$id]);
$cmts = rows('SELECT c.*, u.name uname FROM task_comments c JOIN users u ON u.id=c.user_id WHERE c.task_id=? ORDER BY c.id ASC', [$id]);
$atts = rows('SELECT a.*, u.name uname FROM task_attachments a JOIN users u ON u.id=a.uploaded_by WHERE a.task_id=? ORDER BY a.id DESC', [$id]);
$byParent = []; $cById = [];
foreach ($cmts as $c) { $cById[$c['id']] = $c; $byParent[(int)($c['parent_id'] ?? 0)][] = $c; }
if (isset($byParent[0])) $byParent[0] = array_reverse($byParent[0]);   // top-level: newest first, replies: oldest first
function renderComment(array $c, array $byParent, array $cById, int $depth = 0): string {
    $kids = $byParent[(int)$c['id']] ?? [];
    $to = $c['parent_id'] && isset($cById[$c['parent_id']]) ? '<small class="text-muted"><i class="bi bi-reply-fill"></i> replying to ' . e($cById[$c['parent_id']]['uname']) . '</small> ' : '';
    $h = '<div class="cmt' . ($depth ? ' cmt-reply' : '') . '" id="comment-' . (int)$c['id'] . '"><div class="cmt-main"><strong>' . e($c['uname']) . '</strong> <small class="text-muted">' . fdate($c['created_at'], true) . '</small> ' . $to
        . '<div class="cmt-text">' . nl2br(e($c['comment'])) . '</div><button type="button" class="btn btn-link btn-sm p-0 cmt-reply-btn" data-cid="' . (int)$c['id'] . '" data-name="' . e($c['uname']) . '"><i class="bi bi-reply"></i> Reply</button><div class="cmt-reply-slot"></div></div>';
    if ($kids) { $h .= '<div class="cmt-children' . ($depth >= 3 ? ' flat' : '') . '">'; foreach ($kids as $k) $h .= renderComment($k, $byParent, $cById, $depth + 1); $h .= '</div>'; }
    return $h . '</div>';
}
$asg = rows('SELECT a.*, x.name toname, y.name byname FROM task_assignments a JOIN users x ON x.id=a.assigned_to JOIN users y ON y.id=a.assigned_by WHERE a.task_id=? ORDER BY a.id DESC', [$id]);
require __DIR__ . '/../includes/header.php';
$back = isMgr() ? url('projects/view.php?id=' . $t['project_id'] . '&tab=tasks') : url($u['role'] === 'Developer' ? 'developer/my_tasks.php' : 'qa/index.php'); ?>
<nav class="small mb-2"><a href="<?= $back ?>">&lsaquo; Back</a></nav>
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3"><div><h5 class="mb-1"><?= e($t['task_code']) ?> &ndash; <?= e($t['title']) ?></h5><?= badge($t['status']) ?> <?= badge($t['priority']) ?> <span class="badge text-bg-light border"><?= e($t['category']) ?></span></div><div><?= taskActions($t) ?></div></div>
<div class="row g-3"><div class="col-lg-8">
<div class="card shadow-sm border-0 mb-3"><div class="card-header">Task Information</div><div class="card-body"><div class="row small g-2">
<div class="col-md-4"><span class="text-muted">Project</span><br><?= e($t['project_name']) ?> (<?= e($t['project_code']) ?>)</div><div class="col-md-4"><span class="text-muted">Developer</span><br><?= e($t['dev_name'] ?? '-') ?></div><div class="col-md-4"><span class="text-muted">QA Engineer</span><br><?= e($t['qa_name'] ?? '-') ?></div>
<div class="col-md-4"><span class="text-muted">Created</span><br><?= fdate($t['created_at'], true) ?> by <?= e($t['creator_name']) ?></div><div class="col-md-4"><span class="text-muted">Due Date</span><br><span class="<?= dueClass($t['due_date'], $t['status']) ?>"><?= fdate($t['due_date']) ?></span></div><div class="col-md-4"><span class="text-muted">Development</span><br>Started <?= fdate($t['dev_started_at'], true) ?><br>Completed <?= fdate($t['dev_completed_at'], true) ?></div>
<div class="col-md-4"><span class="text-muted">QA Approval</span><br><?= fdate($t['qa_approved_at'], true) ?></div>
<div class="col-md-4"><span class="text-muted">Initial Deployment Date</span><br><?= fdate($t['initial_deploy_date']) ?> <?php if (isMgr() && $t['qa_approved_at']) echo '<button class="btn btn-link btn-sm p-0 task-act" data-act="set_initial" data-id="' . $id . '" data-code="' . e($t['task_code']) . '"><i class="bi bi-pencil"></i></button>'; ?></div>
<div class="col-md-4"><span class="text-muted">Actual Production Deployment</span><br><?= $deps ? fdate($deps[0]['deployed_at'], true) : '-' ?></div></div>
<?php if ($t['description']) echo '<hr><div class="text-muted small">Description</div><p class="mb-0">' . nl2br(e($t['description'])) . '</p>'; ?></div></div>

<div class="card shadow-sm border-0 mb-3"><div class="card-header">Comments (<?= count($cmts) ?>)</div><div class="card-body">
<form class="ajax mb-3" method="post" action="action.php"><?= csrf_field() ?><input type="hidden" name="act" value="comment"><input type="hidden" name="id" value="<?= $id ?>"><div class="form-msg"></div><div class="input-group"><textarea class="form-control" name="comment" rows="2" placeholder="Add a comment..." required></textarea><button class="btn btn-primary">Post</button></div></form>
<?php foreach ($byParent[0] ?? [] as $c) echo renderComment($c, $byParent, $cById); if (!$cmts) echo '<span class="text-muted">No comments yet.</span>'; ?>
<template id="tpl-reply"><form class="ajax cmt-reply-form mt-2" method="post" action="action.php"><?= csrf_field() ?><input type="hidden" name="act" value="comment"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="parent_id" value=""><div class="form-msg"></div><textarea class="form-control form-control-sm" name="comment" rows="2" required></textarea><div class="mt-1 d-flex gap-2"><button class="btn btn-primary btn-sm">Reply</button><button type="button" class="btn btn-light btn-sm cmt-reply-cancel">Cancel</button></div></form></template>
</div></div>

<div class="card shadow-sm border-0 mb-3"><div class="card-header">QA History</div><?php if ($reviews): ?><div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>#</th><th>QA Engineer</th><th>Result</th><th>Remarks</th><th>Date</th></tr></thead><tbody>
<?php foreach ($reviews as $r) echo '<tr><td>' . $r['cycle_no'] . '</td><td>' . e($r['uname']) . '</td><td>' . ($r['result'] === 'Passed' ? '<span class="badge text-bg-success">Passed</span>' : '<span class="badge text-bg-danger">Rejected</span>') . '</td><td>' . nl2br(e($r['remarks'])) . '</td><td class="text-nowrap">' . fdate($r['created_at'], true) . '</td></tr>'; ?></tbody></table></div><?php else: ?><div class="card-body text-muted small">No QA reviews yet.</div><?php endif; ?></div>

<div class="card shadow-sm border-0"><div class="card-header">Deployment History</div><?php if ($deps): ?><div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Version</th><th>Environment</th><th>Deployed By</th><th>Date/Time</th><th>Status</th><th>Remarks</th></tr></thead><tbody>
<?php foreach ($deps as $d) echo '<tr><td>' . e($d['version'] ?: '-') . '</td><td>' . e($d['environment']) . '</td><td>' . e($d['uname']) . '</td><td>' . fdate($d['deployed_at'], true) . '</td><td>' . e($d['status']) . '</td><td>' . e($d['remarks']) . '</td></tr>'; ?></tbody></table></div><?php else: ?><div class="card-body text-muted small">Not deployed yet.</div><?php endif; ?></div>
</div>
<div class="col-lg-4">
<div class="card shadow-sm border-0 mb-3"><div class="card-header">Status Timeline</div><div class="card-body timeline ms-2 small">
<?php foreach ($hist as $h) echo '<div><strong>' . e($h['new_status']) . '</strong>' . ($h['old_status'] ? ' <span class="text-muted">from ' . e($h['old_status']) . '</span>' : '') . '<br>' . e($h['uname']) . ' &bull; ' . fdate($h['created_at'], true) . ($h['remarks'] ? '<br><em>' . e($h['remarks']) . '</em>' : '') . '</div>'; ?></div></div>
<div class="card shadow-sm border-0 mb-3"><div class="card-header">Assignment History</div><ul class="list-group list-group-flush small">
<?php foreach ($asg as $a) echo '<li class="list-group-item">' . e($a['assign_type']) . ': <strong>' . e($a['toname']) . '</strong><br><span class="text-muted">by ' . e($a['byname']) . ' &bull; ' . fdate($a['assigned_at'], true) . '</span></li>'; ?></ul></div>
<div class="card shadow-sm border-0"><div class="card-header">Attachments</div><ul class="list-group list-group-flush small">
<?php foreach ($atts as $a) echo '<li class="list-group-item"><a href="download.php?id=' . $a['id'] . '"><i class="bi bi-paperclip"></i> ' . e($a['original_name']) . '</a><br><span class="text-muted">' . e($a['uname']) . ' &bull; ' . round($a['file_size'] / 1024) . ' KB &bull; ' . fdate($a['created_at']) . '</span></li>'; if (!$atts) echo '<li class="list-group-item text-muted">No attachments.</li>'; ?>
<li class="list-group-item"><form class="ajax" method="post" action="upload.php" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><div class="form-msg"></div><div class="input-group input-group-sm"><input type="file" class="form-control" name="attachment" required><button class="btn btn-outline-primary">Upload</button></div></form></li></ul></div>
</div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
