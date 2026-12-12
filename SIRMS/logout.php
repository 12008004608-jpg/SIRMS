<?php
// logout.php — Week 8/9: POST + CSRF token, then destroy the session.
require_once __DIR__ . '/includes/session.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Please use the Log out button.');
}
require __DIR__ . '/includes/csrf_check.php';

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'] ?? '', $params['secure'], $params['httponly']);
}
session_destroy();
header('Location: login.php?loggedout=1');
exit;
