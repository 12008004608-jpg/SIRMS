<?php
// my_corrections.php — Shows corrections belonging only to $_SESSION['student_id']
require_once __DIR__ . '/includes/require_login.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/db_functions.php';

$student = find_student_by_id($pdo, $_SESSION['student_id']);

if (!$student) {
    $pageTitle = 'No Student Profile - SIRMS';
    require_once __DIR__ . '/header.php';
    ?>
    <div class="row justify-content-center my-5">
        <div class="col-md-7 col-lg-6">
            <div class="card sirms-card text-center p-5">
                <i class="fa-solid fa-user-lock fa-3x mb-3" style="color: #d4736c;"></i>
                <h2 class="fw-bold mb-2" style="color: #16161f;">No Student Profile</h2>
                <p class="text-muted mb-4">Only student accounts linked to a student profile can access correction requests.</p>
                <div>
                    <a href="index.php" class="btn btn-sirms">
                        <i class="fa-solid fa-arrow-left me-2"></i> Return to Home
                    </a>
                </div>
            </div>
        </div>
    </div>
    <?php
    require_once __DIR__ . '/footer.php';
    exit;
}

$corrections = get_student_corrections($pdo, (int) $student['student_id']);
$studentName = $student['full_name']
    ?? $student['name']
    ?? trim(($student['first_name'] ?? '') . ' ' . ($student['last_name'] ?? ''));

$pageTitle = 'My Corrections - SIRMS';
require_once __DIR__ . '/header.php';
?>

<style>
    /* ==========================================
       SIRMS - MIDNIGHT OBSIDIAN & ROSE-GOLD THEME
    ========================================== */

    .page-title-bar h2 {
        color: var(--obsidian-900, #16161f);
        letter-spacing: 0.2px;
    }

    .student-number-pill {
        display: inline-block;
        background: #f3eaf5;
        color: var(--plum-deep, #361d32);
        border: 1px solid rgba(54, 29, 50, 0.16);
        font-size: 0.85rem;
        font-weight: 700;
        padding: 4px 12px;
        border-radius: 999px;
        vertical-align: middle;
        margin-left: 6px;
    }

    .sirms-card .card-header i {
        color: var(--champagne, #f5d5c6);
    }

    .sirms-card .badge-count {
        background: rgba(212, 115, 108, 0.18);
        color: var(--champagne, #f5d5c6);
        border: 1px solid rgba(245, 213, 198, 0.35);
        padding: 6px 13px;
        border-radius: 30px;
        font-size: 12px;
        font-weight: 600;
    }

    /* ==========================================
       TABLE & STATUS BADGES
    ========================================== */

    .table {
        color: var(--ink-dark, #1c1926);
        font-size: 14px;
    }

    .table thead th {
        background-color: #faf4f6;
        color: var(--obsidian-800, #22202e);
        font-size: 13px;
        font-weight: 700;
        border-bottom: 1.5px solid var(--border-soft, #ebe1e6);
        padding: 15px 16px;
        white-space: nowrap;
    }

    .table tbody td {
        padding: 15px 16px;
        border-bottom: 1px solid #f2eaee;
        vertical-align: middle;
    }

    .table tbody tr:nth-child(even) {
        background-color: #fdfbfc;
    }

    .table tbody tr:hover {
        background-color: #fdf6f7;
    }

    .field-pill {
        background: #f3eaf5;
        color: var(--plum-deep, #361d32);
        border: 1px solid rgba(54, 29, 50, 0.14);
        font-weight: 700;
        font-size: 12.5px;
        padding: 5px 11px;
        border-radius: 8px;
        display: inline-block;
    }

    .badge-status-draft {
        background: #fdece9;
        color: #b84b59;
        border: 1px solid rgba(184, 75, 89, 0.24);
        font-weight: 700;
        font-size: 12px;
        padding: 6px 12px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    .badge-status-submitted {
        background: linear-gradient(120deg, var(--obsidian-900, #16161f), var(--plum-deep, #361d32));
        color: var(--champagne, #f5d5c6);
        border: 1px solid rgba(245, 213, 198, 0.25);
        font-weight: 700;
        font-size: 12px;
        padding: 6px 12px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    /* ==========================================
       ACTION BUTTONS
    ========================================== */

    .btn-submit-draft {
        background: linear-gradient(115deg, #b84b59 0%, var(--rose-gold, #d4736c) 52%, var(--rose-warm, #e39682) 100%);
        color: #ffffff;
        border: none;
        border-radius: 9px;
        padding: 6px 14px;
        font-size: 12.5px;
        font-weight: 700;
        box-shadow: 0 4px 12px rgba(184, 75, 89, 0.26);
        transition: all 0.2s ease;
    }

    .btn-submit-draft:hover {
        color: #ffffff;
        transform: translateY(-1px);
        box-shadow: 0 6px 16px rgba(184, 75, 89, 0.36);
        filter: brightness(1.06);
    }

    .btn-delete-draft {
        background: #ffffff;
        color: #a63244;
        border: 1.5px solid #f2c6ce;
        border-radius: 9px;
        padding: 5px 13px;
        font-size: 12.5px;
        font-weight: 600;
        transition: all 0.2s ease;
    }

    .btn-delete-draft:hover {
        background: #a63244;
        border-color: #a63244;
        color: #ffffff;
    }

    .locked-pill {
        color: var(--ink-muted, #6b6478);
        font-size: 12.5px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    /* ==========================================
       ALERTS & EMPTY STATE
    ========================================== */

    .alert {
        border: none;
        border-radius: 14px;
        padding: 15px 19px;
        font-size: 14px;
    }

    .alert-success {
        background: linear-gradient(110deg, #f6eef7, #fbf7fc);
        color: var(--plum-deep, #361d32);
        border-left: 5px solid var(--rose-gold, #d4736c);
    }

    .alert-info {
        background: linear-gradient(110deg, #fdf6f4, #ffffff);
        color: var(--obsidian-800, #22202e);
        border-left: 5px solid var(--obsidian-800, #22202e);
    }

    .empty-state-box {
        background: linear-gradient(145deg, #ffffff 0%, var(--blush-soft, #fdf6f4) 100%);
        border: 1px solid var(--border-soft, #ebe1e6);
        border-radius: 16px;
        padding: 36px 24px;
        text-align: center;
    }
</style>

<div class="row justify-content-center my-4">
    <div class="col-md-11 col-lg-10">

        <!-- Page Header -->
        <div class="page-title-bar d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
            <div>
                <h2 class="h4 fw-bold mb-1">
                    Corrections for <?= htmlspecialchars($studentName, ENT_QUOTES, 'UTF-8') ?>
                    <span class="student-number-pill">
                        <?= htmlspecialchars($student['student_number'], ENT_QUOTES, 'UTF-8') ?>
                    </span>
                </h2>
                <p class="text-muted small mb-0">Draft, submit, or remove your profile correction requests.</p>
            </div>

            <a href="request_correction.php" class="btn btn-sirms">
                <i class="fa-solid fa-plus me-1"></i> Request a correction
            </a>
        </div>

        <!-- Status Alerts -->
        <?php if (isset($_GET['saved'])): ?>
            <div class="alert alert-success alert-dismissible fade show shadow-sm mb-4" role="alert">
                <i class="fa-solid fa-circle-check me-2" style="color: var(--rose-gold, #d4736c);"></i>
                Draft saved. Review it below and submit when ready.
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['submitted'])): ?>
            <div class="alert alert-success alert-dismissible fade show shadow-sm mb-4" role="alert">
                <i class="fa-solid fa-paper-plane me-2" style="color: var(--rose-gold, #d4736c);"></i>
                Correction request submitted for review.
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['deleted'])): ?>
            <div class="alert alert-info alert-dismissible fade show shadow-sm mb-4" role="alert">
                <i class="fa-solid fa-trash-can me-2" style="color: var(--rose-gold, #d4736c);"></i>
                Draft deleted.
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <!-- Corrections Table Card -->
        <div class="card sirms-card mb-5">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h5 class="card-title mb-0 fs-6 fw-bold">
                    <i class="fa-solid fa-list-check me-2"></i>
                    My Correction Requests
                </h5>
                <span class="badge-count">
                    <?= count($corrections) ?> Request<?= count($corrections) === 1 ? '' : 's' ?>
                </span>
            </div>

            <div class="card-body p-4">
                <?php if (empty($corrections)): ?>
                    <div class="empty-state-box">
                        <i class="fa-solid fa-file-pen fa-2x mb-3 d-block" style="color: var(--rose-gold, #d4736c);"></i>
                        <h6 class="fw-bold mb-1" style="color: var(--obsidian-900, #16161f);">No Correction Requests Yet</h6>
                        <p class="text-muted small mb-3">You have not drafted or submitted any profile corrections yet.</p>
                        <a href="request_correction.php" class="btn btn-sirms">
                            <i class="fa-solid fa-plus me-1"></i> Create First Request
                        </a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Field</th>
                                    <th>New Value</th>
                                    <th>Reason</th>
                                    <th>Status</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($corrections as $row): ?>
                                    <tr>
                                        <td>
                                            <span class="field-pill">
                                                <?= htmlspecialchars(ucwords(str_replace('_', ' ', $row['field_name'])), ENT_QUOTES, 'UTF-8') ?>
                                            </span>
                                        </td>
                                        <td class="fw-semibold">
                                            <?= htmlspecialchars($row['new_value'], ENT_QUOTES, 'UTF-8') ?>
                                        </td>
                                        <td class="text-muted">
                                            <?= htmlspecialchars($row['reason'], ENT_QUOTES, 'UTF-8') ?>
                                        </td>
                                        <td>
                                            <?php if ($row['status'] === 'Draft'): ?>
                                                <span class="badge-status-draft">
                                                    <i class="fa-solid fa-pen-ruler"></i>
                                                    <?= htmlspecialchars($row['status'], ENT_QUOTES, 'UTF-8') ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="badge-status-submitted">
                                                    <i class="fa-solid fa-circle-check"></i>
                                                    <?= htmlspecialchars($row['status'], ENT_QUOTES, 'UTF-8') ?>
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end">
                                            <?php if ($row['status'] === 'Draft'): ?>
                                                <div class="d-inline-flex gap-2">
                                                    <form action="submit_correction.php" method="post" class="d-inline">
                                                        <?php include __DIR__ . '/includes/csrf_field.php'; ?>
                                                        <input type="hidden" name="id" value="<?= (int) $row['correction_id'] ?>">
                                                        <button type="submit" class="btn btn-submit-draft">
                                                            <i class="fa-solid fa-paper-plane me-1"></i> Submit
                                                        </button>
                                                    </form>
                                                    <form action="delete_draft.php" method="post" class="d-inline"
                                                          onsubmit="return confirm('Delete this draft correction request?');">
                                                        <?php include __DIR__ . '/includes/csrf_field.php'; ?>
                                                        <input type="hidden" name="id" value="<?= (int) $row['correction_id'] ?>">
                                                        <button type="submit" class="btn btn-delete-draft">
                                                            <i class="fa-solid fa-trash-can me-1"></i> Delete
                                                        </button>
                                                    </form>
                                                </div>
                                            <?php else: ?>
                                                <span class="locked-pill">
                                                    <i class="fa-solid fa-lock"></i> Locked
                                                </span>
                                            <?php endif; ?>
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