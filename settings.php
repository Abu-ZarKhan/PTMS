<?php require __DIR__ . '/includes/functions.php'; $u = require_login(); $title = 'Settings'; $active = 'settings';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check(); $me = row('SELECT * FROM users WHERE id=?', [$u['id']]);
    if (($_POST['act'] ?? '') === 'profile') {
        $n = trim($_POST['name'] ?? ''); $em = trim($_POST['email'] ?? '') ?: null;
        if ($n === '' || ($em && !filter_var($em, FILTER_VALIDATE_EMAIL))) flash('Valid name and email required.', 'danger');
        else { q('UPDATE users SET name=?,email=? WHERE id=?', [$n, $em, $u['id']]); flash('Profile updated.'); }
    } else {
        if (!password_verify($_POST['current'] ?? '', $me['password'])) flash('Current password is incorrect.', 'danger');
        elseif (strlen($_POST['new'] ?? '') < 8 || $_POST['new'] !== ($_POST['confirm'] ?? '')) flash('New password must be at least 8 characters and match the confirmation.', 'danger');
        else { q('UPDATE users SET password=? WHERE id=?', [password_hash($_POST['new'], PASSWORD_DEFAULT), $u['id']]); logAct('password_changed'); flash('Password changed.'); }
    }
    redirect('settings.php');
}
$me = row('SELECT * FROM users WHERE id=?', [$u['id']]);
require __DIR__ . '/includes/header.php'; ?>
<h5 class="mb-3">Settings</h5><div class="row g-3">
<div class="col-md-6"><div class="card shadow-sm border-0"><div class="card-header">My Profile</div><div class="card-body"><form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="profile">
<div class="mb-2"><label class="form-label">Username</label><input class="form-control" value="<?= e($me['username']) ?>" disabled></div>
<div class="mb-2"><label class="form-label">Full Name</label><input class="form-control" name="name" value="<?= e($me['name']) ?>" required></div>
<div class="mb-3"><label class="form-label">Email</label><input type="email" class="form-control" name="email" value="<?= e($me['email']) ?>"></div><button class="btn btn-primary">Save Profile</button></form></div></div></div>
<div class="col-md-6"><div class="card shadow-sm border-0"><div class="card-header">Change Password</div><div class="card-body"><form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="pw">
<div class="mb-2"><label class="form-label">Current Password</label><input type="password" class="form-control" name="current" required></div>
<div class="mb-2"><label class="form-label">New Password</label><input type="password" class="form-control" name="new" minlength="8" required></div>
<div class="mb-3"><label class="form-label">Confirm New Password</label><input type="password" class="form-control" name="confirm" required></div><button class="btn btn-primary">Change Password</button></form></div></div></div><div class="col-md-6"><div class="card shadow-sm border-0"><div class="card-header">Appearance</div><div class="card-body"><p class="text-muted small mb-2">Choose how PTMS looks on this device. &ldquo;System&rdquo; follows your device&rsquo;s light or dark setting.</p><div class="theme-seg" role="group" aria-label="Theme"><button type="button" class="btn btn-sm" data-theme-set="light"><i class="bi bi-sun"></i> Light</button><button type="button" class="btn btn-sm" data-theme-set="dark"><i class="bi bi-moon-stars"></i> Dark</button><button type="button" class="btn btn-sm" data-theme-set="auto"><i class="bi bi-circle-half"></i> System</button></div></div></div></div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
