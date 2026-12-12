<?php
require_once __DIR__ . '/includes/require_login.php';
require_once __DIR__ . '/includes/db.php';

$studentId = $_GET['id'] ?? '';
if (!is_string($studentId) || !ctype_digit($studentId) || (int) $studentId < 1) {
    http_response_code(400);
    exit('A valid student ID is required.');
}

$role = $_SESSION['role'] ?? '';
if (!in_array($role, ['Student', 'Registration', 'Admin'], true)) {
    http_response_code(403);
    exit('You are not allowed to view this photo.');
}
if ($role === 'Student' && (int) $studentId !== (int) ($_SESSION['student_id'] ?? 0)) {
    http_response_code(403);
    exit('You can only view your own profile photo.');
}

$stmt = $pdo->prepare('SELECT profile_picture FROM students WHERE student_id = :id');
$stmt->execute([':id' => (int) $studentId]);
$photoName = $stmt->fetchColumn();
if (
    !is_string($photoName) ||
    $photoName !== basename($photoName) ||
    !preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{0,39}$/', $photoName)
) {
    http_response_code(404);
    exit('Profile photo not found.');
}

$photoDirectory = realpath(__DIR__ . '/uploads/profile_photos');
$photoFile = realpath(__DIR__ . '/uploads/profile_photos/' . $photoName);
if (
    $photoDirectory === false ||
    $photoFile === false ||
    strncmp($photoFile, $photoDirectory . DIRECTORY_SEPARATOR, strlen($photoDirectory . DIRECTORY_SEPARATOR)) !== 0 ||
    !is_file($photoFile)
) {
    http_response_code(404);
    exit('Profile photo not found.');
}

$contentTypes = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
$extension = pathinfo($photoFile, PATHINFO_EXTENSION);
header('Content-Type: ' . $contentTypes[$extension]);
header('Content-Length: ' . (string) filesize($photoFile));
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
readfile($photoFile);
