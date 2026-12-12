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

$totalStudents = (int) $pdo->query('SELECT COUNT(*) FROM students')->fetchColumn();

$programmeStmt = $pdo->query(
    "SELECT COALESCE(NULLIF(TRIM(p.programme_name), ''), NULLIF(TRIM(s.programme_code), ''), 'Unassigned') AS label,
            COUNT(*) AS how_many
     FROM students s
     LEFT JOIN (
         SELECT student_id, MAX(enrolment_id) AS enrolment_id
         FROM enrolments
         GROUP BY student_id
     ) latest ON latest.student_id = s.student_id
     LEFT JOIN enrolments e ON e.enrolment_id = latest.enrolment_id
     LEFT JOIN cohorts c ON c.cohort_id = e.cohort_id
     LEFT JOIN programmes p ON p.programme_id = c.programme_id
     GROUP BY COALESCE(NULLIF(TRIM(p.programme_name), ''), NULLIF(TRIM(s.programme_code), ''), 'Unassigned')
     ORDER BY label"
);
$studentsByProgramme = [];
while ($row = $programmeStmt->fetch(PDO::FETCH_ASSOC)) {
    $studentsByProgramme[] = [
        'label' => $row['label'],
        'count' => (int) $row['how_many'],
    ];
}

$cohortStmt = $pdo->query(
    "SELECT COALESCE(
                NULLIF(TRIM(c.cohort_code), ''),
                CONCAT(COALESCE(NULLIF(TRIM(p.programme_code), ''), NULLIF(TRIM(s.programme_code), ''), 'Unassigned'), ' - No batch')
            ) AS label,
            COUNT(*) AS how_many
     FROM students s
     LEFT JOIN (
         SELECT student_id, MAX(enrolment_id) AS enrolment_id
         FROM enrolments
         GROUP BY student_id
     ) latest ON latest.student_id = s.student_id
     LEFT JOIN enrolments e ON e.enrolment_id = latest.enrolment_id
     LEFT JOIN cohorts c ON c.cohort_id = e.cohort_id
     LEFT JOIN programmes p ON p.programme_id = c.programme_id
     GROUP BY label
     ORDER BY label"
);
$studentsByCohort = [];
while ($row = $cohortStmt->fetch(PDO::FETCH_ASSOC)) {
    $studentsByCohort[] = [
        'label' => $row['label'],
        'count' => (int) $row['how_many'],
    ];
}

$statusStmt = $pdo->query(
    'SELECT status AS label, COUNT(*) AS how_many
     FROM corrections
     GROUP BY status
     ORDER BY status'
);
$correctionsByStatus = [];
while ($row = $statusStmt->fetch(PDO::FETCH_ASSOC)) {
    $correctionsByStatus[] = [
        'label' => $row['label'],
        'count' => (int) $row['how_many'],
    ];
}

send_json(200, [
    'ok' => true,
    'data' => [
        'total_students' => $totalStudents,
        'students_by_programme' => $studentsByProgramme,
        'students_by_cohort' => $studentsByCohort,
        'corrections_by_status' => $correctionsByStatus,
    ],
]);
