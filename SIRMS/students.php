<?php
// students.php — Live Student Records Display
require_once __DIR__ . '/includes/require_staff.php';
require_once __DIR__ . '/includes/db.php';
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$dbErrorMsg = '';

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

try {
    $stmtFetch = $pdo->query(
        'SELECT s.*,
                COALESCE(NULLIF(p.programme_name, \'\'), NULLIF(s.programme_code, \'\')) AS course_name,
                c.cohort_code AS batch_name
         FROM students s
         LEFT JOIN (
             SELECT student_id, MAX(enrolment_id) AS enrolment_id
             FROM enrolments
             GROUP BY student_id
         ) latest ON latest.student_id = s.student_id
         LEFT JOIN enrolments e ON e.enrolment_id = latest.enrolment_id
         LEFT JOIN cohorts c ON c.cohort_id = e.cohort_id
         LEFT JOIN programmes p ON p.programme_id = c.programme_id
         ORDER BY s.created_at DESC'
    );
    $students = $stmtFetch->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Database fetch error: " . $e->getMessage());
    $students = [];
    $dbErrorMsg = "Fetch error: " . $e->getMessage();
}

$pageTitle = "Student Records - SIRMS";
require_once __DIR__ . '/header.php';
?>

<style>
    /* ==========================================
       SIRMS - MIDNIGHT OBSIDIAN & ROSE-GOLD THEME
    ========================================== */

    :root {
        --obsidian-950: #0d0d12;
        --obsidian-900: #16161f;
        --obsidian-800: #22202e;
        --plum-deep:    #361d32;
        --rose-gold:    #d4736c;
        --rose-warm:    #e39682;
        --champagne:    #f5d5c6;
        --blush-soft:   #fdf6f4;
        --ivory-bg:     #f7f4f6;
        --ink-dark:     #1c1926;
        --ink-muted:    #6b6478;
        --border-soft:  #ebe1e6;
    }

    body {
        background-color: var(--ivory-bg);
        background-image:
            radial-gradient(circle at 8% 10%, rgba(212, 115, 108, 0.16), transparent 36%),
            radial-gradient(circle at 92% 88%, rgba(54, 29, 50, 0.14), transparent 34%),
            linear-gradient(135deg, #faf7f8 0%, #f3edf2 52%, #f9f2ef 100%);
        background-attachment: fixed;
        background-repeat: no-repeat;
        background-size: cover;
        font-family: 'Segoe UI', Arial, sans-serif;
        color: var(--ink-dark);
    }

    .container { max-width: 1200px; }

    /* ==========================================
       CARDS & HEADER
    ========================================== */

    .card {
        border: 1px solid rgba(212, 115, 108, 0.14) !important;
        border-radius: 20px !important;
        overflow: hidden;
        background: #ffffff;
        box-shadow: 0 14px 38px rgba(22, 22, 31, 0.08) !important;
        transition: all 0.3s ease;
    }

    .card:hover {
        box-shadow: 0 20px 48px rgba(22, 22, 31, 0.13) !important;
    }

    .card-header {
        background:
            radial-gradient(circle at 88% 20%, rgba(212, 115, 108, 0.22), transparent 42%),
            linear-gradient(120deg, var(--obsidian-950) 0%, var(--obsidian-800) 55%, var(--plum-deep) 100%) !important;
        color: #ffffff !important;
        padding: 23px 28px !important;
        border-bottom: 1px solid rgba(245, 213, 198, 0.15) !important;
    }

    .card-header h5 {
        color: #ffffff !important;
        font-weight: 700;
        letter-spacing: 0.4px;
    }

    .card-header i {
        color: var(--champagne);
    }

    .card-header .badge.bg-secondary {
        background: rgba(212, 115, 108, 0.18) !important;
        color: var(--champagne);
        border: 1px solid rgba(245, 213, 198, 0.35);
        padding: 8px 14px;
        border-radius: 30px;
        font-size: 12px;
        font-weight: 600;
    }

    /* ==========================================
       BUTTONS & LINKS
    ========================================== */

    .btn-sirms {
        background: linear-gradient(115deg, #b84b59 0%, var(--rose-gold) 52%, var(--rose-warm) 100%) !important;
        color: #ffffff !important;
        border: none !important;
        border-radius: 12px !important;
        padding: 11px 22px !important;
        font-size: 13.5px;
        font-weight: 700;
        text-decoration: none;
        display: inline-block;
        box-shadow: 0 8px 22px rgba(184, 75, 89, 0.30);
        transition: all 0.3s ease;
    }

    .btn-sirms:hover {
        transform: translateY(-2px);
        color: #ffffff !important;
        box-shadow: 0 12px 26px rgba(184, 75, 89, 0.40);
        filter: brightness(1.06);
    }

    .btn-sirms-link {
        background: rgba(255, 255, 255, 0.10) !important;
        backdrop-filter: blur(6px);
        color: #ffffff !important;
        border: 1px solid rgba(245, 213, 198, 0.34) !important;
        border-radius: 10px !important;
        padding: 8px 16px !important;
        font-size: 13px;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.25s ease;
    }

    .btn-sirms-link:hover {
        background: rgba(212, 115, 108, 0.26) !important;
        border-color: var(--champagne) !important;
        color: #ffffff !important;
    }

    .btn-view-student {
        background: var(--blush-soft);
        color: var(--plum-deep);
        border: 1px solid #e4d4dc;
        border-radius: 9px;
        padding: 6px 14px;
        font-size: 12px;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.25s ease;
        display: inline-flex;
        align-items: center;
    }

    .btn-view-student:hover {
        background: linear-gradient(120deg, var(--obsidian-900), var(--plum-deep));
        border-color: var(--obsidian-900);
        color: var(--champagne);
        box-shadow: 0 5px 14px rgba(22, 22, 31, 0.16);
    }

    .student-name-link {
        color: var(--obsidian-800);
        text-decoration: none;
        transition: color 0.2s ease;
    }

    .student-name-link:hover {
        color: var(--rose-gold);
        text-decoration: underline;
    }

    /* ==========================================
       TABLE & BADGES
    ========================================== */

    .table { margin-bottom: 0; font-size: 14px; }

    .table thead th {
        background: #faf4f6;
        color: var(--obsidian-800);
        font-size: 13px;
        font-weight: 700;
        padding: 18px;
        border-bottom: 1.5px solid var(--border-soft);
        white-space: nowrap;
    }

    .table tbody td {
        padding: 17px 18px;
        color: var(--ink-dark);
        border-bottom: 1px solid #f2eaee;
        vertical-align: middle;
    }

    .table tbody tr:nth-child(even) { background: #fdfbfc; }
    .table tbody tr:hover { background: #fdf6f7; }

    .table .badge.bg-primary {
        background: #f3eaf5 !important;
        color: var(--plum-deep) !important;
        border: 1px solid rgba(54, 29, 50, 0.16);
        padding: 7px 12px;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 700;
        transition: all 0.2s ease;
    }

    .table .badge.bg-primary:hover {
        background: var(--plum-deep) !important;
        color: var(--champagne) !important;
    }

    /* ==========================================
       ALERTS
    ========================================== */

    .alert {
        border: none;
        border-radius: 14px;
        padding: 16px 19px;
        font-size: 14px;
    }

    .alert-danger {
        background: linear-gradient(110deg, #fff0f2, #fff7f8);
        color: #a63244;
        border-left: 5px solid #c94a5c;
    }

    .alert-success {
        background: linear-gradient(110deg, #f6eef7, #fbf7fc);
        color: #361d32;
        border-left: 5px solid var(--rose-gold);
    }
</style>

<div class="row justify-content-center">
    <div class="col-md-10">

        <?php if (isset($_GET['saved']) && $_GET['saved'] === '1'): ?>
            <div class="alert alert-success alert-dismissible fade show shadow-sm mb-4" role="alert">
                <i class="fa-solid fa-circle-check me-2"></i>
                <strong>Form Submitted!</strong> Student profile saved successfully.
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if ($dbErrorMsg !== ''): ?>
            <div class="alert alert-danger alert-dismissible fade show shadow-sm mb-4" role="alert">
                <i class="fa-solid fa-triangle-exclamation me-2"></i>
                <strong>Database Error:</strong> <?= e($dbErrorMsg) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="card shadow-sm border-0 mb-5">
            <div class="card-header py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="d-flex align-items-center gap-3">
                    <h5 class="card-title mb-0 fs-6">
                        <i class="fa-solid fa-table-list me-2"></i>
                        Students
                    </h5>
                    <span class="badge bg-secondary">
                        <?= count($students) ?> Total Students
                    </span>
                </div>

                <a href="search.php" class="btn-sirms-link">
                    <i class="fa-solid fa-user-plus me-1"></i>
                    Add Student
                </a>
            </div>

            <div class="card-body p-0">
                <?php if (empty($students)): ?>
                    <div class="p-5 text-center text-muted">
                        <i class="fa-solid fa-inbox fa-2x mb-2 d-block" style="color: var(--rose-gold);"></i>
                        No student records found in the database yet.<br>
                        <a href="search.php" class="btn btn-sirms mt-3">
                            <i class="fa-solid fa-user-plus me-1"></i>
                            Add First Student
                        </a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Student #</th>
                                    <th>Full Name</th>
                                    <th>Course</th>
                                    <th>Batch</th>
                                    <th>Email</th>
                                    <th>Mobile</th>
                                    <th>Created At</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($students as $row): ?>
                                    <tr>
                                        <td>
                                            <a href="<?= htmlspecialchars('view_student.php?number=' . rawurlencode((string) $row['student_number']), ENT_QUOTES, 'UTF-8') ?>" class="text-decoration-none">
                                                <span class="badge bg-primary">
                                                    <?= e($row['student_number'] ?? 'N/A') ?>
                                                </span>
                                            </a>
                                        </td>

                                        <td class="fw-bold">
                                            <a href="<?= htmlspecialchars('view_student.php?number=' . rawurlencode((string) $row['student_number']), ENT_QUOTES, 'UTF-8') ?>" class="student-name-link">
                                                <?= e($row['full_name'] ?? 'N/A') ?>
                                            </a>
                                        </td>

                                        <td><?= e($row['course_name'] ?? $row['programme_code'] ?? 'N/A') ?></td>

                                        <td><?= e($row['batch_name'] ?? 'N/A') ?></td>

                                        <td>
                                            <?= !empty($row['email'])
                                                ? e($row['email'])
                                                : '<span class="text-muted small">N/A</span>' ?>
                                        </td>

                                        <td>
                                            <?= !empty($row['mobile'])
                                                ? e($row['mobile'])
                                                : '<span class="text-muted small">N/A</span>' ?>
                                        </td>

                                        <td class="small text-muted">
                                            <?= !empty($row['created_at'])
                                                ? e(date('M d, Y h:i A', strtotime($row['created_at'])))
                                                : 'N/A' ?>
                                        </td>

                                        <td class="text-end">
                                            <a href="<?= htmlspecialchars('view_student.php?number=' . rawurlencode((string) $row['student_number']), ENT_QUOTES, 'UTF-8') ?>" class="btn-view-student">
                                                <i class="fa-solid fa-eye me-1"></i> View
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>