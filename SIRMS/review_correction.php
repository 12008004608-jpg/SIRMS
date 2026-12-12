<?php
// review_correction.php - Approve or reject a submitted correction
require_once __DIR__ . '/includes/require_staff.php';
require_once __DIR__ . '/includes/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: corrections.php');
    exit;
}
require __DIR__ . '/includes/csrf_check.php';

$action = $_POST['action'] ?? '';
$correctionId = (int) ($_POST['id'] ?? 0);

if (!in_array($action, ['approve', 'reject'], true) || $correctionId < 1) {
    header('Location: corrections.php');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT * FROM corrections
     WHERE correction_id = :id AND status = "Submitted"'
);
$stmt->execute(['id' => $correctionId]);
$correction = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$correction) {
    header('Location: corrections.php');
    exit;
}

if ($action === 'approve') {
    $allowedColumns = [
        'full_name' => 'full_name',
        'email' => 'email',
        'mobile' => 'mobile',
    ];

    $fieldName = $correction['field_name'];
    if (!isset($allowedColumns[$fieldName])) {
        header('Location: corrections.php');
        exit;
    }

    $column = $allowedColumns[$fieldName];
    $pdo->beginTransaction();
    try {
        $updateStudent = $pdo->prepare(
            "UPDATE students SET {$column} = :value WHERE student_id = :sid"
        );
        $updateStudent->execute([
            'value' => $correction['new_value'],
            'sid' => (int) $correction['student_id'],
        ]);

        $updateCorrection = $pdo->prepare(
            'UPDATE corrections SET status = "Approved" WHERE correction_id = :id'
        );
        $updateCorrection->execute(['id' => $correctionId]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    header('Location: corrections.php?approved=1');
    exit;
}

$updateCorrection = $pdo->prepare(
    'UPDATE corrections SET status = "Rejected" WHERE correction_id = :id'
);
$updateCorrection->execute(['id' => $correctionId]);

header('Location: corrections.php?rejected=1');
exit;
