<?php
if (!isset($_SESSION['user_id'])) {
    send_json(401, ['ok' => false, 'error' => 'Please log in first.']);
}

$maxIdle = 30 * 60;
if (isset($_SESSION['last_activity']) && time() - (int) $_SESSION['last_activity'] > $maxIdle) {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'] ?? '', $params['secure'], $params['httponly']);
    }
    session_destroy();
    send_json(401, ['ok' => false, 'error' => 'Your session timed out. Please log in again.']);
}

$_SESSION['last_activity'] = time();
