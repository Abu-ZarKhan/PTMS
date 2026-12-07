<?php require __DIR__ . '/../includes/functions.php'; $u = require_login(); require_role('Admin'); csrf_check();
try {
    $act = $_POST['act'] ?? ''; $id = (int)($_POST['id'] ?? 0); $pw = $_POST['password'] ?? '';
    if ($act === 'save') {
        $name = trim($_POST['name'] ?? ''); $un = trim($_POST['username'] ?? ''); $rid = (int)($_POST['role_id'] ?? 0); $em = trim($_POST['email'] ?? '') ?: null;
        if ($name === '' || !preg_match('/^[A-Za-z0-9_.\-]{3,50}$/', $un) || !val('SELECT COUNT(*) FROM roles WHERE id=?', [$rid])) fail('Name, a valid username (3-50 letters/digits) and role are required.');
        if ($em && !filter_var($em, FILTER_VALIDATE_EMAIL)) fail('Invalid email address.');
        if (val('SELECT COUNT(*) FROM users WHERE username=? AND id<>?', [$un, $id])) fail('Username already exists.');
        if ($id) {
            if ($id === $u['id'] && $rid !== 1) fail('You cannot change your own role.');
            q('UPDATE users SET name=?,username=?,email=?,role_id=? WHERE id=?', [$name, $un, $em, $rid, $id]);
            if ($pw !== '') { if (strlen($pw) < 8) fail('Password must be at least 8 characters.'); q('UPDATE users SET password=? WHERE id=?', [password_hash($pw, PASSWORD_DEFAULT), $id]); }
            logAct('user_updated', $un); flash('User updated.');
        } else {
            if (strlen($pw) < 8) fail('Password must be at least 8 characters.');
            q('INSERT INTO users(name,username,email,password,role_id) VALUES(?,?,?,?,?)', [$name, $un, $em, password_hash($pw, PASSWORD_DEFAULT), $rid]);
            logAct('user_created', $un); flash('User created.');
        }
    } elseif ($act === 'toggle') {
        if ($id === $u['id']) fail('You cannot deactivate your own account.');
        q('UPDATE users SET is_active=1-is_active WHERE id=?', [$id]); logAct('user_toggled', "user #$id"); flash('User status updated.');
    } elseif ($act === 'reset') {
        if (strlen($pw) < 8) fail('Password must be at least 8 characters.');
        q('UPDATE users SET password=? WHERE id=?', [password_hash($pw, PASSWORD_DEFAULT), $id]); logAct('password_reset', trim($_POST['who'] ?? "user #$id")); flash('Password reset.');
    } else fail('Invalid request.');
    json_out(['ok' => true]);
} catch (PDOException $e) { fail('Database error. Please check your input.'); }
