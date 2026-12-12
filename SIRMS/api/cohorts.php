<?php
require_once __DIR__ . '/api_start.php';
require_once __DIR__ . '/api_login.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    send_json(405, ['ok' => false, 'error' => 'Use POST to add a cohort.']);
}

if (!in_array($_SESSION['role'] ?? '', ['Registration', 'Admin'], true)) {
    send_json(403, ['ok' => false, 'error' => 'Staff only.']);
}

$input = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($input)) {
    send_json(400, ['ok' => false, 'error' => 'Invalid request.']);
}

$sentToken = $input['csrf_token'] ?? '';
if (!is_string($sentToken) || !isset($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $sentToken)) {
    send_json(403, ['ok' => false, 'error' => 'This form has expired. Refresh the page and try again.']);
}

$programmeId = filter_var($input['programme_id'] ?? null, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);
$batchNumber = trim((string) ($input['batch_number'] ?? ''));

if ($programmeId === false) {
    send_json(422, ['ok' => false, 'error' => 'Choose a course.']);
}
if (!preg_match('/^\d+$/', $batchNumber) || (int) $batchNumber < 1) {
    send_json(422, ['ok' => false, 'error' => 'Enter a positive batch number.']);
}

$batchNumber = (string) (int) $batchNumber;
$programmeStmt = $pdo->prepare(
    'SELECT programme_code FROM programmes
     WHERE programme_id = :programme_id AND is_available = 1'
);
$programmeStmt->execute([':programme_id' => $programmeId]);
$programmeCode = $programmeStmt->fetchColumn();
if ($programmeCode === false) {
    send_json(422, ['ok' => false, 'error' => 'That course is not available.']);
}

$cohortCode = strtoupper(trim((string) $programmeCode)) . ' Batch ' . $batchNumber;
if (strlen($cohortCode) > 20) {
    send_json(422, ['ok' => false, 'error' => 'That batch number is too large.']);
}

$intakeYear = (int) date('Y');
$startDate = $intakeYear . '-01-01';

$existingStmt = $pdo->prepare(
    'SELECT cohort_id, cohort_code, intake_year
     FROM cohorts
     WHERE programme_id = :programme_id
       AND cohort_code = :cohort_code
       AND intake_year = :intake_year'
);
$existingStmt->execute([
    ':programme_id' => $programmeId,
    ':cohort_code' => $cohortCode,
    ':intake_year' => $intakeYear,
]);
$existing = $existingStmt->fetch(PDO::FETCH_ASSOC);

if ($existing === false) {
    $insertStmt = $pdo->prepare(
        'INSERT INTO cohorts (programme_id, cohort_code, intake_year, start_date)
         VALUES (:programme_id, :cohort_code, :intake_year, :start_date)'
    );
    $insertStmt->execute([
        ':programme_id' => $programmeId,
        ':cohort_code' => $cohortCode,
        ':intake_year' => $intakeYear,
        ':start_date' => $startDate,
    ]);
    $cohortId = (int) $pdo->lastInsertId();
} else {
    $cohortId = (int) $existing['cohort_id'];
}

send_json(200, [
    'ok' => true,
    'cohort' => [
        'cohort_id' => $cohortId,
        'programme_id' => (int) $programmeId,
        'cohort_code' => $cohortCode,
        'intake_year' => $intakeYear,
    ],
]);
