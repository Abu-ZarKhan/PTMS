</div></main>
<div class="toast-stack" id="toastStack" aria-live="polite" aria-atomic="false"></div>
<?php $devs = isMgr() ? usersByRole('Developer') : []; $qas = (isMgr() || role() === 'Developer') ? usersByRole('QA Engineer') : []; ?>
<div class="modal fade" id="actModal" tabindex="-1"><div class="modal-dialog"><form class="modal-content ajax" method="post" action="<?= url('tasks/action.php') ?>">
  <?= csrf_field() ?><input type="hidden" name="act"><input type="hidden" name="id">
  <div class="modal-header"><h6 class="modal-title"></h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body"><div class="form-msg"></div><div class="fields"></div></div>
  <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Confirm</button></div></form></div></div>

<div class="modal fade" id="editModal" tabindex="-1"><div class="modal-dialog"><form class="modal-content ajax" method="post" action="<?= url('tasks/action.php') ?>">
  <?= csrf_field() ?><input type="hidden" name="act" value="edit"><input type="hidden" name="id">
  <div class="modal-header"><h6 class="modal-title">Edit Task</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body"><div class="form-msg"></div>
    <div class="mb-2"><label class="form-label">Title *</label><input class="form-control" name="title" required maxlength="200"></div>
    <div class="row g-2 mb-2"><div class="col"><label class="form-label">Category</label><select class="form-select" name="category"><?php foreach (CATEGORIES as $c) echo '<option>' . e($c) . '</option>'; ?></select></div>
    <div class="col"><label class="form-label">Priority</label><select class="form-select" name="priority"><?php foreach (PRIORITIES as $c) echo '<option>' . e($c) . '</option>'; ?></select></div></div>
    <div class="mb-2"><label class="form-label">Due Date</label><input type="date" class="form-control" name="due_date"></div>
    <div><label class="form-label">Description</label><textarea class="form-control" name="description" rows="3"></textarea></div></div>
  <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save</button></div></form></div></div>

<div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-sm"><div class="modal-content">
  <div class="modal-body p-4"><div class="d-flex gap-3"><span class="notif-ico tone-warning flex-none"><i class="bi bi-question-lg"></i></span><div><h6 class="mb-1" id="confirmTitle">Please confirm</h6><div class="text-muted" id="confirmMsg"></div></div></div></div>
  <div class="modal-footer border-0 pt-0"><button type="button" class="btn btn-light" data-bs-dismiss="modal" id="confirmNo">Cancel</button><button type="button" class="btn btn-primary" id="confirmYes">Confirm</button></div></div></div></div>

<div class="d-none">
<?php $opt = fn($l) => implode('', array_map(fn($x) => '<option value="' . $x['id'] . '">' . e($x['name']) . '</option>', $l)); $rm = fn($req, $ph = 'Remarks') => '<label class="form-label">' . $ph . ($req ? ' *' : ' (optional)') . '</label><textarea class="form-control" name="remarks" rows="3"' . ($req ? ' required' : '') . '></textarea>'; ?>
<div id="tpl-assign_dev" data-title="Assign Developer"><label class="form-label">Developer *</label><select class="form-select mb-2" name="user_id" required><option value="">Select developer</option><?= $opt($devs) ?></select><label class="form-label">Due Date (optional)</label><input type="date" class="form-control" name="due_date"></div>
<div id="tpl-assign_qa" data-title="Assign QA Engineer"><label class="form-label">QA Engineer *</label><select class="form-select" name="user_id" required><option value="">Select QA engineer</option><?= $opt($qas) ?></select></div>
<div id="tpl-submit" data-title="Submit for QA"><label class="form-label">QA Engineer</label><select class="form-select mb-2" name="user_id"><option value="">Keep already assigned QA</option><?= $opt($qas) ?></select><?= $rm(false, 'Notes for QA') ?></div>
<div id="tpl-qa_pass" data-title="Pass Task"><?= $rm(false, 'QA remarks') ?></div>
<div id="tpl-qa_reject" data-title="Reject / Send for Rework"><?= $rm(true, 'QA remarks (what failed)') ?></div>
<div id="tpl-hold" data-title="Put Task On Hold"><?= $rm(false, 'Reason') ?></div>
<div id="tpl-deploy" data-title="Production Deployment"><div class="row g-2 mb-2"><div class="col"><label class="form-label">Version (optional)</label><input class="form-control" name="version" maxlength="50"></div><div class="col"><label class="form-label">Environment</label><select class="form-select" name="environment"><option>Production</option><option>Staging</option><option>UAT</option></select></div></div><?= $rm(false, 'Deployment remarks') ?></div>
<div id="tpl-close" data-title="Close Task"><?= $rm(false, 'Closing remarks') ?></div>
<div id="tpl-ready" data-title="Mark Ready for Deployment"><p class="mb-0">Mark this task as ready for deployment?</p></div>
<div id="tpl-resume" data-title="Resume Task"><p class="mb-0">Resume this task from its previous status?</p></div>
<div id="tpl-start" data-title="Start"><p class="mb-0">Start working on this task now?</p></div>
<div id="tpl-qa_start" data-title="Start Testing"><p class="mb-0">Start testing this task now?</p></div>
<div id="tpl-set_initial" data-title="Initial Deployment Date"><input type="date" class="form-control" name="initial_date" required></div>
</div>
<script src="<?= url('assets/vendor/js/bootstrap.bundle.min.js') ?>"></script><script src="<?= url('assets/js/app.js') ?>?v=3"></script>
</body></html>
