<?php
require_once __DIR__ . '/api_start.php';
require_once __DIR__ . '/api_login.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    send_json(405, ['ok' => false, 'error' => 'Use GET for this endpoint.']);
}

if (!in_array($_SESSION['role'] ?? '', ['Registration', 'Admin'], true)) {
    send_json(403, ['ok' => false, 'error' => 'Staff only.']);
}

$query = $_GET['q'] ?? '';
if (!is_string($query)) {
    send_json(400, ['ok' => false, 'error' => 'q must be text.']);
}

$query = trim($query);
if (mb_strlen($query) > 100) {
    send_json(400, ['ok' => false, 'error' => 'q must be 100 characters or fewer.']);
}

$students = [];
if ($query !== '') {
    $stmt = $pdo->prepare(
        'SELECT student_number, full_name
         FROM students
         WHERE student_number LIKE :number OR full_name LIKE :name
         ORDER BY full_name, student_number
         LIMIT 50'
    );
    $search = '%' . $query . '%';
    $stmt->execute([':number' => $search, ':name' => $search]);
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

send_json(200, [
    'ok' => true,
    'data' => $students,
    'meta' => ['total' => count($students)],
]);
