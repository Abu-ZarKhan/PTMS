<?php require __DIR__ . '/../includes/functions.php'; $u = require_login(); require_role('Admin');
$title = 'Notifications'; $active = 'bcast'; $crumbs = [['Home', 'dashboard.php'], ['Administration', null], ['Notifications', null]];
$q = trim((string)($_GET['q'] ?? '')); $ft = (string)($_GET['type'] ?? ''); $fa = (string)($_GET['aud'] ?? '');
$from = validDate($_GET['from'] ?? ''); $to = validDate($_GET['to'] ?? ''); $unr = !empty($_GET['unread']);
$w = ['1=1']; $p = [];
if ($q !== '') { $w[] = '(b.title LIKE ? OR b.body LIKE ?)'; $like = '%' . addcslashes($q, '%_\\') . '%'; array_push($p, $like, $like); }
if (isset(NOTIF_TYPES[$ft])) { $w[] = 'b.notification_type=?'; $p[] = $ft; }
if (in_array($fa, ['all', 'role', 'users'], true)) { $w[] = 'b.audience=?'; $p[] = $fa; }
if ($from) { $w[] = 'DATE(b.created_at)>=?'; $p[] = $from; }
if ($to) { $w[] = 'DATE(b.created_at)<=?'; $p[] = $to; }
if ($unr) $w[] = 'EXISTS (SELECT 1 FROM notifications n WHERE n.broadcast_id=b.id AND n.is_read=0)';
$hist = rows('SELECT b.*, s.name sender, (SELECT COUNT(*) FROM notifications n WHERE n.broadcast_id=b.id AND n.is_read=1) read_cnt FROM admin_notifications b LEFT JOIN users s ON s.id=b.created_by WHERE ' . implode(' AND ', $w) . ' ORDER BY b.id DESC LIMIT 200', $p);
$users = rows('SELECT u.id,u.name,r.name role FROM users u JOIN roles r ON r.id=u.role_id WHERE u.is_active=1 ORDER BY u.name');
$filtered = $q !== '' || $ft !== '' || $fa !== '' || $from || $to || $unr;
require __DIR__ . '/../includes/header.php'; ?>
<div class="page-head"><h5>Notifications</h5><div class="sub">Send announcements to your team and track who has read them.</div></div>
<div class="row g-3">
<div class="col-xl-5"><div class="card shadow-sm border-0"><div class="card-header"><i class="bi bi-send me-1"></i> New notification</div>
<form class="card-body ajax" method="post" action="<?= e(url('admin/notification_save.php')) ?>" data-confirm="Send this notification now? It cannot be recalled."><?= csrf_field() ?><div class="form-msg"></div>
  <div class="mb-2"><label class="form-label" for="nt">Type *</label><select class="form-select" id="nt" name="notification_type"><?php foreach (NOTIF_TYPES as $t => $_) echo '<option>' . e($t) . '</option>'; ?></select></div>
  <div class="mb-2"><label class="form-label" for="nti">Title *</label><input class="form-control" id="nti" name="title" maxlength="150" required></div>
  <div class="mb-2"><label class="form-label" for="nb">Message *</label><textarea class="form-control" id="nb" name="body" rows="5" maxlength="5000" required></textarea></div>
  <div class="mb-2"><label class="form-label d-block">Send to *</label>
    <div class="btn-group w-100" role="group" aria-label="Audience">
      <input type="radio" class="btn-check aud-radio" name="audience" id="aud1" value="all" checked><label class="btn btn-outline-primary btn-sm" for="aud1">Everyone</label>
      <input type="radio" class="btn-check aud-radio" name="audience" id="aud2" value="role"><label class="btn btn-outline-primary btn-sm" for="aud2">By role</label>
      <input type="radio" class="btn-check aud-radio" name="audience" id="aud3" value="users"><label class="btn btn-outline-primary btn-sm" for="aud3">Specific people</label></div></div>
  <div class="mb-3 aud-box" data-aud="role" hidden><?php foreach (['Admin', 'Lead Developer', 'Developer', 'QA Engineer'] as $i => $r): ?><div class="form-check"><input class="form-check-input" type="checkbox" name="roles[]" value="<?= e($r) ?>" id="rl<?= $i ?>"><label class="form-check-label" for="rl<?= $i ?>"><?= e($r) ?></label></div><?php endforeach; ?></div>
  <div class="mb-3 aud-box" data-aud="users" hidden><input class="form-control form-control-sm mb-2 pick-filter" placeholder="Find a person..." aria-label="Find a person"><div class="pick-list">
    <?php foreach ($users as $x): ?><div class="form-check"><input class="form-check-input" type="checkbox" name="users[]" value="<?= (int)$x['id'] ?>" id="pu<?= (int)$x['id'] ?>"><label class="form-check-label" for="pu<?= (int)$x['id'] ?>"><?= e($x['name']) ?> <small class="text-muted">&middot; <?= e($x['role']) ?></small></label></div><?php endforeach; ?></div></div>
  <button class="btn btn-primary"><i class="bi bi-send"></i> Send notification</button>
</form></div></div>
<div class="col-xl-7"><div class="card shadow-sm border-0"><div class="card-header d-flex justify-content-between align-items-center"><span><i class="bi bi-clock-history me-1"></i> History</span><small class="text-muted"><?= count($hist) ?> shown</small></div>
<form method="get" class="card-body border-bottom pb-3 auto-filter"><div class="row g-2">
  <div class="col-12 col-md-6"><input class="form-control form-control-sm" name="q" value="<?= e($q) ?>" placeholder="Search title or message..." aria-label="Search"></div>
  <div class="col-6 col-md-3"><select class="form-select form-select-sm" name="type" aria-label="Type"><option value="">All types</option><?php foreach (NOTIF_TYPES as $t => $_) echo '<option' . ($ft === $t ? ' selected' : '') . '>' . e($t) . '</option>'; ?></select></div>
  <div class="col-6 col-md-3"><select class="form-select form-select-sm" name="aud" aria-label="Audience"><option value="">Any audience</option><?php foreach (['all' => 'Everyone', 'role' => 'By role', 'users' => 'Specific people'] as $k => $l) echo '<option value="' . $k . '"' . ($fa === $k ? ' selected' : '') . '>' . $l . '</option>'; ?></select></div>
  <div class="col-6 col-md-3"><input type="date" class="form-control form-control-sm" name="from" value="<?= e($from ?? '') ?>" aria-label="From date"></div>
  <div class="col-6 col-md-3"><input type="date" class="form-control form-control-sm" name="to" value="<?= e($to ?? '') ?>" aria-label="To date"></div>
  <div class="col-12 col-md-6 d-flex align-items-center justify-content-between gap-2"><div class="form-check mb-0"><input class="form-check-input" type="checkbox" name="unread" value="1" id="fu"<?= $unr ? ' checked' : '' ?>><label class="form-check-label small" for="fu">Not yet read by everyone</label></div>
    <div class="d-flex gap-2"><button class="btn btn-sm btn-primary">Apply</button><?php if ($filtered): ?><a class="btn btn-sm btn-light" href="notifications.php">Clear</a><?php endif; ?></div></div></div></form>
<?php if ($hist): ?><div class="table-responsive"><table class="table table-hover align-middle mb-0 sortable"><thead><tr><th>Notification</th><th>Audience</th><th data-sort="num">Read</th><th>Sent</th></tr></thead><tbody>
<?php foreach ($hist as $b): [$ic, $tone] = NOTIF_TYPES[$b['notification_type']] ?? ['bi-bell-fill', 'primary']; $rc = (int)$b['read_cnt']; $tc = (int)$b['recipient_count']; ?>
<tr><td><div class="d-flex align-items-center gap-2"><span class="notif-ico tone-<?= $tone ?>"><i class="bi <?= $ic ?>"></i></span><div class="min-w-0"><a class="fw-semibold text-decoration-none" href="notification_view.php?id=<?= (int)$b['id'] ?>"><?= e(oneLine($b['title'], 60)) ?></a><div class="small text-muted"><?= e($b['notification_type']) ?> &middot; by <?= e($b['sender'] ?? 'Unknown') ?></div></div></div></td>
<td class="small"><?= e($b['audience_detail']) ?><div class="text-muted"><?= $tc ?> recipient<?= $tc === 1 ? '' : 's' ?></div></td>
<td data-v="<?= pct($rc, $tc) ?>"><?= progressBar(pct($rc, $tc)) ?><small class="text-muted"><?= $rc ?>/<?= $tc ?></small></td><td class="small text-nowrap" data-v="<?= e(strtotime($b['created_at'])) ?>"><?= e(fdate($b['created_at'], true)) ?></td></tr>
<?php endforeach; ?></tbody></table></div>
<?php else: echo emptyState('bi-megaphone', $filtered ? 'No notifications match these filters' : 'Nothing sent yet', $filtered ? 'Try clearing a filter.' : 'Notifications you send will be listed here.', $filtered ? '<a class="btn btn-sm btn-light" href="notifications.php">Clear filters</a>' : ''); endif; ?>
</div></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
