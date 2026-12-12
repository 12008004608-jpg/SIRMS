<?php
// Include at the start of every POST handler, before reading or changing data.
require_once __DIR__ . '/session.php';
$sentToken = $_POST['csrf_token'] ?? '';
if (!is_string($sentToken) || !hash_equals($_SESSION['csrf_token'], $sentToken)) {
    http_response_code(403);
    exit('This form has expired. Go back, refresh the page and try again.');
}
