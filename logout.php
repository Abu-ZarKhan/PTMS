<?php require __DIR__ . '/includes/functions.php';
if (me()) logAct('logout', me()['username']);
$_SESSION = []; if (ini_get('session.use_cookies')) { $p = session_get_cookie_params(); setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']); }
session_destroy(); session_start(); flash('You have been signed out.', 'info'); redirect('auth/login.php');
