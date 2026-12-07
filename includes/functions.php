<?php
$cfg = require __DIR__ . '/../config/database.php';
define('BASE', rtrim($cfg['base_url'], '/'));
define('ROOT', dirname(__DIR__));
date_default_timezone_set($cfg['timezone']);
ini_set('display_errors', '0');
session_name('PTMSSESS');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'path' => '/']);
session_start();

const STATUSES = ['Open','Assigned','In Progress','Development Completed','QA Pending','QA In Progress','QA Rejected / Rework','QA Passed','Ready for Deployment','Production Deployed','Closed','On Hold'];
const CATEGORIES = ['New Feature','Enhancement','Bug','Change Request','Maintenance','Other'];
const PRIORITIES = ['Low','Medium','High','Critical'];
const PROJECT_STATUSES = ['Planning','Active','On Hold','Completed','Cancelled'];
const DONE = "('Production Deployed','Closed')";

function db(): PDO {
    static $pdo;
    if (!$pdo) {
        global $cfg;
        try {
            $pdo = new PDO("mysql:host={$cfg['host']};dbname={$cfg['name']};charset=utf8mb4", $cfg['user'], $cfg['pass'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]);
            $pdo->exec("SET time_zone='" . date('P') . "'");
        } catch (PDOException $e) { http_response_code(500); exit('Database connection failed. Check config/database.php'); }
    }
    return $pdo;
}
function q(string $sql, array $p = []): PDOStatement { $s = db()->prepare($sql); $s->execute($p); return $s; }
function rows(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function row(string $sql, array $p = []): ?array { return q($sql, $p)->fetch() ?: null; }
function val(string $sql, array $p = []) { return q($sql, $p)->fetchColumn(); }

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function url(string $p = ''): string { return BASE . '/' . ltrim($p, '/'); }
function redirect(string $p): never { header('Location: ' . (str_starts_with($p, 'http') || str_starts_with($p, '/') ? $p : url($p))); exit; }
function flash(?string $m = null, string $t = 'success') {
    if ($m !== null) { $_SESSION['flash'][] = [$t, $m]; return; }
    $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f;
}
function fdate($d, bool $time = false): string { return $d ? date($time ? 'd M Y, h:i A' : 'd M Y', strtotime($d)) : '-'; }
function validDate($d): ?string { return ($d && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d)) ? $d : null; }
function json_out(array $d, int $code = 200): never { http_response_code($code); header('Content-Type: application/json'); echo json_encode($d); exit; }

// ---- CSRF ----
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf() . '">'; }
function csrf_check(): void {
    $t = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!hash_equals(csrf(), (string)$t)) { fail('Security token expired. Please refresh the page.', 419); }
}
function fail(string $m, int $code = 400): never {
    if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch') json_out(['ok' => false, 'msg' => $m], $code);
    http_response_code($code); exit(e($m));
}

// ---- Auth ----
function me(): ?array { return $_SESSION['user'] ?? null; }
function require_login(): array {
    $u = me();
    if (!$u) redirect('auth/login.php');
    if (time() - ($_SESSION['last'] ?? 0) > 3600 || ($_SESSION['ua'] ?? '') !== md5($_SERVER['HTTP_USER_AGENT'] ?? '')) { session_unset(); session_destroy(); session_start(); flash('Session expired. Please sign in again.', 'warning'); redirect('auth/login.php'); }
    $_SESSION['last'] = time();
    $f = row('SELECT u.id,u.name,u.username,u.is_active,r.name role FROM users u JOIN roles r ON r.id=u.role_id WHERE u.id=?', [$u['id']]);
    if (!$f || !$f['is_active']) { session_unset(); session_destroy(); session_start(); flash('Account is inactive.', 'danger'); redirect('auth/login.php'); }
    $_SESSION['user'] = $f;
    return $f;
}
function role(): string { return me()['role'] ?? ''; }
function require_role(string ...$roles): void { if (!in_array(role(), $roles, true)) { http_response_code(403); fail('Access denied: you do not have permission for this action.', 403); } }
function isMgr(): bool { return in_array(role(), ['Admin', 'Lead Developer'], true); }

function projectAccess(int $pid): ?array {
    $p = row('SELECT p.*, u.name lead_name FROM projects p JOIN users u ON u.id=p.lead_id WHERE p.id=?', [$pid]);
    if (!$p) return null;
    return (role() === 'Admin' || (role() === 'Lead Developer' && (int)$p['lead_id'] === me()['id'])) ? $p : null;
}
function taskRow(int $id): ?array {
    $t = row('SELECT t.*, p.lead_id, p.name project_name, p.code project_code, d.name dev_name, qa.name qa_name, c.name creator_name
      FROM tasks t JOIN projects p ON p.id=t.project_id LEFT JOIN users d ON d.id=t.developer_id LEFT JOIN users qa ON qa.id=t.qa_id JOIN users c ON c.id=t.created_by WHERE t.id=?', [$id]);
    if (!$t) return null;
    $u = me();
    $ok = match ($u['role']) { 'Admin' => true, 'Lead Developer' => (int)$t['lead_id'] === $u['id'], 'Developer' => (int)$t['developer_id'] === $u['id'], 'QA Engineer' => (int)$t['qa_id'] === $u['id'], default => false };
    return $ok ? $t : null;
}
// WHERE fragment limiting tasks (alias t, projects alias p) to what the current user may see
function scope(): array {
    $u = me();
    return match ($u['role']) { 'Admin' => ['1=1', []], 'Lead Developer' => ['p.lead_id=?', [$u['id']]], 'Developer' => ['t.developer_id=?', [$u['id']]], default => ['t.qa_id=?', [$u['id']]] };
}
function usersByRole(string $role): array {
    return rows('SELECT u.id,u.name FROM users u JOIN roles r ON r.id=u.role_id WHERE r.name=? AND u.is_active=1 ORDER BY u.name', [$role]);
}
function stats(string $w = '1=1', array $p = []): array {
    $r = row("SELECT COUNT(*) total, SUM(t.status IN ('Open','Assigned')) open_t, SUM(t.status='Assigned') new_t, SUM(t.status='In Progress') inprog, SUM(t.status='QA Rejected / Rework') rework,
      SUM(t.status IN ('Development Completed','QA Pending')) qa_pending, SUM(t.status='QA Pending') qa_wait, SUM(t.status='QA In Progress') qa_prog, SUM(t.status IN ('QA Passed','Ready for Deployment')) qa_passed,
      SUM(t.status IN ('Production Deployed','Closed')) deployed, SUM(t.status NOT IN ('Production Deployed','Closed')) active_t, SUM(t.status IN ('Open','Assigned','In Progress','QA Rejected / Rework')) dev_pending,
      SUM(t.due_date<CURDATE() AND t.status NOT IN ('Production Deployed','Closed')) overdue
      FROM tasks t JOIN projects p ON p.id=t.project_id WHERE $w", $p);
    return array_map('intval', $r);
}

// ---- UI helpers ----
function badge(string $s): string {
    $c = ['Open' => 'secondary', 'Assigned' => 'info', 'In Progress' => 'primary', 'Development Completed' => 'primary', 'QA Pending' => 'warning', 'QA In Progress' => 'warning', 'QA Rejected / Rework' => 'danger',
        'QA Passed' => 'success', 'Ready for Deployment' => 'success', 'Production Deployed' => 'success', 'Closed' => 'dark', 'On Hold' => 'secondary',
        'Planning' => 'secondary', 'Active' => 'primary', 'Completed' => 'success', 'Cancelled' => 'danger',
        'Low' => 'secondary', 'Medium' => 'info', 'High' => 'warning', 'Critical' => 'danger'][$s] ?? 'secondary';
    return "<span class=\"badge bg-$c-subtle text-$c-emphasis border border-$c-subtle\">" . e($s) . '</span>';
}
function progressBar(int $pct): string { return "<div class=\"d-flex align-items-center gap-2\"><div class=\"progress flex-grow-1\" style=\"height:8px;min-width:70px\"><div class=\"progress-bar\" style=\"width:$pct%\"></div></div><small class=\"text-muted\">$pct%</small></div>"; }
function pct(int $a, int $b): int { return $b ? (int)round($a * 100 / $b) : 0; }
function dueClass($d, $st): string { return ($d && $d < date('Y-m-d') && !in_array($st, ['Production Deployed', 'Closed'], true)) ? 'text-danger fw-semibold' : ''; }
function statCard(string $label, $n, string $icon = 'bi-list-task', string $color = 'primary', string $href = ''): string {
    $in = '<div class="card stat border-0 shadow-sm h-100"><div class="card-body"><span class="ico tone-' . e($color) . '"><i class="bi ' . e($icon) . '"></i></span><div><div class="n">' . (int)$n . '</div><div class="l">' . e($label) . '</div></div>' . ($href ? '<i class="bi bi-chevron-right go"></i>' : '') . '</div></div>';
    return '<div class="col-6 col-md-4 col-xl-3">' . ($href ? '<a href="' . e($href) . '" class="stat-link text-body d-block h-100">' . $in . '</a>' : $in) . '</div>';
}
function initials(string $name): string {
    $p = preg_split('/\s+/', trim($name)) ?: [];
    $a = mb_substr($p[0] ?? '?', 0, 1) . (count($p) > 1 ? mb_substr(end($p), 0, 1) : '');
    return mb_strtoupper($a);
}
function ago($d): string {
    $t = strtotime((string)$d); if (!$t) return '-'; $s = time() - $t;
    if ($s < 60) return 'Just now'; if ($s < 3600) return floor($s / 60) . ' min ago'; if ($s < 86400) return floor($s / 3600) . ' hr ago';
    if ($s < 172800) return 'Yesterday'; return date('d M Y', $t);
}
// Admin broadcast types: icon + tone
const NOTIF_TYPES = ['General Announcement' => ['bi-megaphone-fill', 'primary'], 'Urgent Notice' => ['bi-exclamation-triangle-fill', 'danger'],
    'Maintenance' => ['bi-tools', 'warning'], 'Policy Update' => ['bi-file-earmark-text-fill', 'info'], 'Reminder' => ['bi-alarm-fill', 'secondary']];
// Task comment notifications: icon + tone (shown as a chip on the notifications page)
const COMMENT_NOTIF_TYPES = ['Comment Reply' => ['bi-reply-fill', 'info'], 'New Comment' => ['bi-chat-left-text-fill', 'primary']];
// icon + colour tone for a notification (admin broadcasts use their type, task events use the message text)
function notifMeta(string $m, ?string $type = null): array {
    if ($type !== null && isset(NOTIF_TYPES[$type])) return NOTIF_TYPES[$type];
    if ($type !== null && isset(COMMENT_NOTIF_TYPES[$type])) return COMMENT_NOTIF_TYPES[$type];
    $l = strtolower($m);
    if (str_contains($l, 'rejected')) return ['bi-x-octagon-fill', 'danger'];
    if (str_contains($l, 'passed')) return ['bi-patch-check-fill', 'success'];
    if (str_contains($l, 'deployed')) return ['bi-rocket-takeoff-fill', 'success'];
    if (str_contains($l, 'hold')) return ['bi-pause-circle-fill', 'secondary'];
    if (str_contains($l, 'qa')) return ['bi-bug-fill', 'warning'];
    if (str_contains($l, 'assigned') || str_contains($l, 'reassigned')) return ['bi-person-check-fill', 'primary'];
    return ['bi-bell-fill', 'primary'];
}
function notifItemHtml(array $n): string {
    [$ic, $tone] = notifMeta($n['message'], $n['notification_type'] ?? null);
    return '<a class="notif-item ' . ($n['is_read'] ? '' : 'unread') . '" data-id="' . (int)$n['id'] . '" href="' . e(url('notifications/index.php?go=' . $n['id'])) . '"><span class="notif-ico tone-' . $tone . '"><i class="bi ' . $ic . '"></i></span><span class="notif-body"><div class="notif-msg">' . e($n['message']) . '</div><div class="notif-time">' . e(ago($n['created_at'])) . '</div></span></a>';
}

// ---- Logging / notifications ----
function logAct(string $action, string $details = '', ?int $pid = null, ?int $tid = null): void {
    q('INSERT INTO activity_logs(user_id,project_id,task_id,action,details,ip_address) VALUES(?,?,?,?,?,?)', [me()['id'] ?? null, $pid, $tid, $action, mb_substr($details, 0, 500), $_SERVER['REMOTE_ADDR'] ?? null]);
}
function notify(?int $uid, ?int $tid, string $msg, ?string $type = null, ?int $commentId = null): void {
    if ($uid && $uid !== (me()['id'] ?? 0)) q('INSERT INTO notifications(user_id,task_id,comment_id,notification_type,message) VALUES(?,?,?,?,?)', [$uid, $tid, $commentId, $type, mb_substr($msg, 0, 255)]);
}
function unreadCount(): int { return (int)val('SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0', [me()['id']]); }

// ---- Uploads ----
function saveUpload(array $f, int $tid): void {
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return;
    if ($f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('File upload failed.');
    if ($f['size'] > 5 * 1048576) throw new RuntimeException('Attachment must be 5 MB or smaller.');
    $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'png', 'jpg', 'jpeg', 'gif', 'txt', 'csv', 'zip'], true)) throw new RuntimeException('File type not allowed.');
    $name = bin2hex(random_bytes(16)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], ROOT . '/uploads/' . $name)) throw new RuntimeException('Could not save file.');
    q('INSERT INTO task_attachments(task_id,original_name,stored_name,file_size,uploaded_by) VALUES(?,?,?,?,?)', [$tid, mb_substr(basename($f['name']), 0, 255), $name, $f['size'], me()['id']]);
}

// ---- Admin broadcasts / shared UI helpers ----
function oneLine(string $s, int $max = 80): string {
    $s = trim(preg_replace('/\s+/u', ' ', $s) ?? '');
    return mb_strlen($s) > $max ? rtrim(mb_substr($s, 0, $max - 1)) . '…' : $s;
}
function emptyState(string $icon, string $title, string $sub = '', string $action = ''): string {
    return '<div class="empty-state"><i class="bi ' . e($icon) . '"></i><div class="es-title">' . e($title) . '</div>' . ($sub !== '' ? '<div class="es-sub">' . e($sub) . '</div>' : '') . ($action !== '' ? '<div class="mt-3">' . $action . '</div>' : '') . '</div>';
}
// $crumbs = [['Home','dashboard.php'], ['Page', null]]; last item (null link) is the current page
function crumbsHtml(array $crumbs): string {
    if (count($crumbs) < 2) return '';
    $o = '<nav aria-label="breadcrumb" class="crumbs"><ol class="breadcrumb">';
    foreach ($crumbs as $i => [$label, $href]) {
        $o .= ($href && $i < count($crumbs) - 1) ? '<li class="breadcrumb-item"><a href="' . e(url($href)) . '">' . e($label) . '</a></li>' : '<li class="breadcrumb-item active" aria-current="page">' . e($label) . '</li>';
    }
    return $o . '</ol></nav>';
}
function notifSetRead(int $uid, int $nid): void { q('UPDATE notifications SET is_read=1, read_at=COALESCE(read_at,NOW()) WHERE id=? AND user_id=?', [$nid, $uid]); }
// One notification the current user may open (broadcast or task event); null if it is not theirs
function notifOwn(int $uid, int $nid): ?array {
    return row('SELECT n.*, b.title b_title, b.body b_body, b.notification_type b_type, b.created_at b_created, b.audience b_audience, a.name b_from
        FROM notifications n LEFT JOIN admin_notifications b ON b.id=n.broadcast_id LEFT JOIN users a ON a.id=b.created_by WHERE n.id=? AND n.user_id=?', [$nid, $uid]);
}
function notifView(array $n): array {
    [$ic, $tone] = notifMeta((string)($n['b_title'] ?? $n['message']), $n['b_type'] ?? $n['notification_type'] ?? null);
    return ['icon' => $ic, 'tone' => $tone, 'type' => $n['b_type'] ?? 'Notification', 'title' => $n['b_title'] ?? $n['message'], 'body' => $n['b_body'] ?? '', 'from' => $n['b_from'] ?? 'System', 'when' => $n['b_created'] ?? $n['created_at']];
}
// Active users that an audience selection resolves to. $audience: all | role | users
function broadcastRecipients(string $audience, array $roles = [], array $userIds = []): array {
    if ($audience === 'all') return rows('SELECT id,name FROM users WHERE is_active=1 ORDER BY name');
    if ($audience === 'role') {
        $roles = array_values(array_intersect($roles, ['Admin', 'Lead Developer', 'Developer', 'QA Engineer']));
        if (!$roles) return [];
        return rows('SELECT u.id,u.name FROM users u JOIN roles r ON r.id=u.role_id WHERE u.is_active=1 AND r.name IN (' . implode(',', array_fill(0, count($roles), '?')) . ') ORDER BY u.name', $roles);
    }
    $ids = array_values(array_unique(array_filter(array_map('intval', $userIds))));
    if (!$ids) return [];
    return rows('SELECT id,name FROM users WHERE is_active=1 AND id IN (' . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY name', $ids);
}
// Only same-site relative paths are allowed for ?back= style parameters (prevents open redirects)
function safeBack(?string $p, string $fallback): string {
    return ($p && preg_match('#^[A-Za-z0-9_\-./]+(\?[A-Za-z0-9_\-=&%.]*)?$#', $p) && !str_contains($p, '..') && !str_starts_with($p, '/')) ? $p : $fallback;
}
