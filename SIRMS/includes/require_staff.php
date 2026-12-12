<?php
// Staff pages: Registration and Admin only.
require_once __DIR__ . '/require_login.php';
if (!in_array($_SESSION['role'] ?? '', ['Registration', 'Admin'], true)) {
    http_response_code(403);
    exit('Sorry, only Registration staff can open this page.');
}
