<?php
// Expects $u (current user), $title, $active. Call require_login() before including.
$notes = rows('SELECT * FROM notifications WHERE user_id=? ORDER BY id DESC LIMIT 8', [$u['id']]);
$unread = unreadCount(); $lastNotif = (int)val('SELECT COALESCE(MAX(id),0) FROM notifications WHERE user_id=?', [$u['id']]);
$menu = [
    ['Workspace', [['dashboard', 'Dashboard', 'bi-speedometer2', 'dashboard.php', ['Admin', 'Lead Developer', 'Developer', 'QA Engineer']],
        ['projects', 'Projects', 'bi-folder2-open', 'projects/index.php', ['Admin', 'Lead Developer']],
        ['mytasks', 'My Tasks', 'bi-list-check', 'developer/my_tasks.php', ['Developer']],
        ['qa', 'QA Tasks', 'bi-bug', 'qa/index.php', ['Admin', 'Lead Developer', 'QA Engineer']]]],
    ['Insights', [['reports', 'Reports', 'bi-bar-chart-line', 'reports/index.php', ['Admin', 'Lead Developer']],
        ['omreport', 'O&amp;M Report', 'bi-clipboard-data', 'reports/om_report.php', ['Admin', 'Lead Developer']]]],
    ['Administration', [['users', 'Users', 'bi-people', 'admin/users.php', ['Admin']],
        ['bcast', 'Notifications', 'bi-megaphone', 'admin/notifications.php', ['Admin']],
        ['logs', 'Activity Logs', 'bi-clock-history', 'admin/logs.php', ['Admin']]]],
    ['Account', [['settings', 'Settings', 'bi-gear', 'settings.php', ['Admin', 'Lead Developer', 'Developer', 'QA Engineer']]]],
];
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'PTMS') ?> - PTMS</title><meta name="csrf" content="<?= csrf() ?>"><meta name="theme-color" content="#0f548c"><script src="<?= url('assets/js/theme.js') ?>?v=1"></script>
<link href="<?= url('assets/vendor/css/bootstrap.min.css') ?>" rel="stylesheet"><link href="<?= url('assets/vendor/css/bootstrap-icons.min.css') ?>" rel="stylesheet">
<link href="<?= url('assets/css/style.css') ?>?v=6" rel="stylesheet"></head>
<body data-base="<?= e(BASE) ?>" data-uid="<?= (int)$u['id'] ?>" data-last-notif="<?= $lastNotif ?>" data-poll="<?= e(url('notifications/poll.php')) ?>">
<nav class="topbar">
  <div class="d-flex align-items-center gap-1">
    <button class="tb-btn d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#side" aria-label="Open menu"><i class="bi bi-list fs-4"></i></button>
    <button class="tb-btn d-none d-lg-inline-flex" id="sideToggle" type="button" aria-label="Collapse menu" aria-pressed="false"><i class="bi bi-layout-sidebar-inset"></i></button>
    <a class="brand" href="<?= url('dashboard.php') ?>"><span class="brand-logo"><i class="bi bi-kanban-fill"></i></span><span>PTMS</span><small>Project &amp; Task Management</small></a>
  </div>
  <form class="top-search d-none d-md-flex" role="search" method="get" action="<?= url('search.php') ?>"><i class="bi bi-search"></i><input type="search" name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="Search tasks<?= isMgr() ? ' and projects' : '' ?>..." aria-label="Search" maxlength="80" autocomplete="off"></form>
  <div class="d-flex align-items-center gap-1">
    <button class="tb-btn" id="themeToggle" type="button" aria-label="Switch to dark theme" title="Switch to dark theme"><i class="bi bi-moon-stars"></i></button>
    <a class="tb-btn d-md-none" href="<?= url('search.php') ?>" aria-label="Search"><i class="bi bi-search"></i></a>
    <div class="dropdown">
      <button class="tb-btn" id="bellBtn" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-label="Notifications" aria-expanded="false"><i class="bi bi-bell"></i><span class="bell-badge <?= $unread ? '' : 'd-none' ?>" id="bellBadge"><?= $unread > 99 ? '99+' : $unread ?></span></button>
      <div class="dropdown-menu dropdown-menu-end notif-menu">
        <div class="notif-head"><h6>Notifications</h6>
          <div class="notif-tools">
            <button type="button" class="icon-btn" id="soundBtn" title="Notification sound: on" aria-label="Toggle notification sound"><i class="bi bi-volume-up-fill"></i></button>
            <form method="post" action="<?= url('notifications/index.php') ?>" class="m-0"><?= csrf_field() ?><button class="icon-btn" title="Mark all as read" aria-label="Mark all as read"><i class="bi bi-check2-all"></i></button></form>
          </div></div>
        <div class="notif-list" id="notifList">
          <?php foreach ($notes as $n) echo notifItemHtml($n); ?>
          <div class="notif-empty" id="notifEmpty" <?= $notes ? 'hidden' : '' ?>><i class="bi bi-bell-slash"></i>You're all caught up</div>
        </div>
        <a class="notif-foot" href="<?= url('notifications/index.php') ?>">View all notifications</a>
      </div>
    </div>
    <div class="dropdown">
      <button class="user-btn" data-bs-toggle="dropdown" aria-label="Account menu"><span class="avatar"><?= e(initials($u['name'])) ?></span><span class="who d-none d-md-block"><b><?= e($u['name']) ?></b><span><?= e($u['role']) ?></span></span></button>
      <div class="dropdown-menu dropdown-menu-end" style="min-width:260px">
        <div class="profile-card"><span class="avatar lg"><?= e(initials($u['name'])) ?></span><div><b><?= e($u['name']) ?></b><span><?= e($u['role']) ?></span></div></div>
        <div class="dropdown-divider"></div>
        <div class="px-2 pb-1"><div class="small fw-semibold text-muted mb-1">Theme</div><div class="theme-seg" role="group" aria-label="Theme"><button type="button" class="btn btn-sm" data-theme-set="light"><i class="bi bi-sun"></i> Light</button><button type="button" class="btn btn-sm" data-theme-set="dark"><i class="bi bi-moon-stars"></i> Dark</button><button type="button" class="btn btn-sm" data-theme-set="auto"><i class="bi bi-circle-half"></i> System</button></div></div>
        <div class="dropdown-divider"></div>
        <a class="dropdown-item" href="<?= url('settings.php') ?>"><i class="bi bi-gear"></i>Settings</a>
        <a class="dropdown-item" href="<?= url('logout.php') ?>"><i class="bi bi-box-arrow-right"></i>Sign out</a>
      </div>
    </div>
  </div>
</nav>
<div class="offcanvas-lg offcanvas-start sidebar" tabindex="-1" id="side">
  <div class="offcanvas-header d-lg-none"><span class="fw-semibold"><i class="bi bi-kanban-fill text-primary"></i> PTMS</span><button class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#side" aria-label="Close"></button></div>
  <div class="nav flex-column">
    <?php foreach ($menu as [$grp, $items]): $vis = array_filter($items, fn($i) => in_array($u['role'], $i[4], true)); if (!$vis) continue; ?>
      <div class="nav-group"><?= e($grp) ?></div>
      <?php foreach ($vis as [$k, $label, $ic, $href]): ?>
        <a class="nav-link <?= ($active ?? '') === $k ? 'active' : '' ?>" href="<?= url($href) ?>" title="<?= strip_tags(html_entity_decode($label)) ?>"<?= ($active ?? '') === $k ? ' aria-current="page"' : '' ?>><i class="bi <?= $ic ?>"></i><span><?= $label ?></span></a>
      <?php endforeach; ?>
    <?php endforeach; ?>
  </div>
</div>
<main class="content"><div class="container-fluid px-0">
<?php foreach (flash() as [$ft, $fm]): ?><div class="alert alert-<?= e($ft) ?> alert-dismissible py-2 flash"><?= e($fm) ?><button class="btn-close py-2" data-bs-dismiss="alert"></button></div><?php endforeach; ?>
<?= isset($crumbs) ? crumbsHtml($crumbs) : '' ?>
