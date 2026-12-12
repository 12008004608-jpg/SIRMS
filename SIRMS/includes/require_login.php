<?php
// includes/require_login.php — Week 8 authentication + Week 9 idle timeout.
require_once __DIR__ . '/session.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Automatically end sessions after 30 minutes without activity.
$maxIdle = 30 * 60;
if (isset($_SESSION['last_activity']) && time() - (int) $_SESSION['last_activity'] > $maxIdle) {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'] ?? '', $params['secure'], $params['httponly']);
    }
    session_destroy();
    header('Location: login.php?timeout=1');
    exit;
}
$_SESSION['last_activity'] = time();
