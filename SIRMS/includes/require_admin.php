<?php
// Administrator-only pages.
require_once __DIR__ . '/require_login.php';
if (($_SESSION['role'] ?? '') !== 'Admin') {
    http_response_code(403);
    exit('Sorry, only an administrator can open this page.');
}
