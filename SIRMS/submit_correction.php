<?php
// submit_correction.php — Submit a Draft correction belonging to $_SESSION['student_id']
require_once __DIR__ . '/includes/require_login.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/db_functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: my_corrections.php');
    exit;
}

require __DIR__ . '/includes/csrf_check.php';

$student = find_student_by_id($pdo, $_SESSION['student_id']);
if (!$student) {
    exit('Not allowed.');
}

$correctionId = (int) ($_POST['id'] ?? 0);

$sql = "UPDATE corrections
        SET status = 'Submitted'
        WHERE correction_id = :cid
          AND student_id = :sid
          AND status = 'Draft'";
$stmt = $pdo->prepare($sql);
$stmt->bindValue(':cid', $correctionId, PDO::PARAM_INT);
$stmt->bindValue(':sid', (int) $student['student_id'], PDO::PARAM_INT);
$stmt->execute();

header('Location: my_corrections.php?submitted=1');
exit;