<?php require __DIR__ . '/../includes/functions.php';
if (me()) redirect('dashboard.php');
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $_SESSION['csrf_ok'] = hash_equals(csrf(), (string)($_POST['csrf'] ?? ''));
    $lock = $_SESSION['lock'] ?? 0; $tries = $_SESSION['tries'] ?? 0;
    if (!$_SESSION['csrf_ok']) $err = 'Session expired. Please try again.';
    elseif ($lock > time()) $err = 'Too many failed attempts. Try again in a few minutes.';
    else {
        $un = trim($_POST['username'] ?? '');
        $u = row('SELECT u.*, r.name role FROM users u JOIN roles r ON r.id=u.role_id WHERE u.username=?', [$un]);
        if ($u && $u['is_active'] && password_verify($_POST['password'] ?? '', $u['password'])) {
            session_regenerate_id(true);
            $_SESSION = ['user' => ['id' => (int)$u['id'], 'name' => $u['name'], 'username' => $u['username'], 'role' => $u['role'], 'is_active' => 1], 'last' => time(), 'ua' => md5($_SERVER['HTTP_USER_AGENT'] ?? '')];
            q('UPDATE users SET last_login=NOW() WHERE id=?', [$u['id']]);
            if (password_needs_rehash($u['password'], PASSWORD_DEFAULT)) q('UPDATE users SET password=? WHERE id=?', [password_hash($_POST['password'], PASSWORD_DEFAULT), $u['id']]);
            logAct('login', $un); redirect('dashboard.php');
        }
        $tries++; $_SESSION['tries'] = $tries; if ($tries >= 5) { $_SESSION['lock'] = time() + 300; $_SESSION['tries'] = 0; }
        $err = $u && !$u['is_active'] ? 'This account is inactive. Contact the administrator.' : 'Invalid username or password.';
        usleep(400000);
    }
}
?><!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Sign in - PTMS</title><meta name="theme-color" content="#0f548c"><script src="<?= url('assets/js/theme.js') ?>?v=1"></script>
<link href="<?= url('assets/vendor/css/bootstrap.min.css') ?>" rel="stylesheet"><link href="<?= url('assets/vendor/css/bootstrap-icons.min.css') ?>" rel="stylesheet"><link href="<?= url('assets/css/style.css') ?>?v=6" rel="stylesheet"></head>
<body><button class="tb-btn login-theme" id="themeToggle" type="button" aria-label="Switch to dark theme" title="Switch to dark theme"><i class="bi bi-moon-stars"></i></button><div class="login-wrap"><main class="signin">
<div class="logo"><span class="brand-logo"><i class="bi bi-kanban-fill"></i></span><span>PTMS</span></div>
<h1>Sign in</h1><p class="lead2">to continue to Project &amp; Task Management</p>
<?php foreach (flash() as [$t, $m]) echo '<div class="alert alert-' . e($t) . ' py-2">' . e($m) . '</div>'; ?>
<?php if ($err) echo '<div class="alert alert-danger py-2"><i class="bi bi-exclamation-circle-fill me-1"></i>' . e($err) . '</div>'; ?>
<form method="post" autocomplete="off"><?= csrf_field() ?>
<div class="field"><label for="un">Username</label><input id="un" class="form-control" name="username" required autofocus autocomplete="username" value="<?= e($_POST['username'] ?? '') ?>"></div>
<div class="field"><label for="pw">Password</label><input id="pw" type="password" class="form-control" name="password" required autocomplete="current-password"><button type="button" class="peek" id="peek" aria-label="Show password"><i class="bi bi-eye"></i></button></div>
<div class="d-flex justify-content-end mt-4"><button class="btn btn-primary">Sign in</button></div></form>
<div class="signin-foot">&copy; <?= date('Y') ?> PTMS &middot; Project &amp; Task Management System</div>
</main></div>
<script>document.getElementById('peek').addEventListener('click',function(){var i=document.getElementById('pw'),s=i.type==='password';i.type=s?'text':'password';this.innerHTML='<i class="bi bi-'+(s?'eye-slash':'eye')+'"></i>';this.setAttribute('aria-label',s?'Hide password':'Show password')});</script>
</body></html>
