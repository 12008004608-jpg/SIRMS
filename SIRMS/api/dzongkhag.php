<?php
// api/dzongkhag.php - all dzongkhags, as JSON.
require_once __DIR__ . '/api_start.php';
require_once __DIR__ . '/api_login.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    send_json(405, ['ok' => false, 'error' => 'Use GET for this endpoint.']);
}

if (!in_array($_SESSION['role'] ?? '', ['Registration', 'Admin'], true)) {
    send_json(403, ['ok' => false, 'error' => 'Staff only.']);
}

$stmt = $pdo->query('SELECT dzongkhag_id, dzongkhag_name FROM dzongkhags ORDER BY dzongkhag_name');
$dzongkhags = [];
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $dzongkhags[] = ['id' => (int) $row['dzongkhag_id'], 'name' => $row['dzongkhag_name']];
}

if ($dzongkhags === []) {
    send_json(404, ['ok' => false, 'error' => 'No dzongkhags found.']);
}
send_json(200, ['ok' => true, 'data' => $dzongkhags, 'meta' => ['count' => count($dzongkhags)]]);
