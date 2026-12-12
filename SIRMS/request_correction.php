<?php
// request_correction.php — Draft a correction for $_SESSION['student_id']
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
                <p class="text-muted mb-4">Only student accounts linked to a student profile can request record corrections.</p>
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

$allowedFields = ['full_name', 'email', 'mobile'];
$fieldName     = '';
$newValue      = '';
$reason        = '';
$error         = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require __DIR__ . '/includes/csrf_check.php';
    $fieldName = $_POST['field_name'] ?? '';
    $newValue  = trim($_POST['new_value'] ?? '');
    $reason    = trim($_POST['reason'] ?? '');

    if (!in_array($fieldName, $allowedFields, true)) {
        $error = 'Please choose a valid field.';
    } elseif ($newValue === '' || $reason === '') {
        $error = 'Both new value and reason are required.';
    } elseif (mb_strlen($reason) > 300) {
        $error = 'The reason must be 300 characters or fewer.';
    } elseif ($fieldName === 'email' && (mb_strlen($newValue) > 254 || !filter_var($newValue, FILTER_VALIDATE_EMAIL))) {
        $error = 'Enter a valid email address.';
    } elseif ($fieldName === 'full_name' && mb_strlen($newValue) > 150) {
        $error = 'Full name must be 150 characters or fewer.';
    } elseif ($fieldName === 'mobile' && mb_strlen($newValue) > 30) {
        $error = 'Mobile number must be 30 characters or fewer.';
    } else {
        $sql = 'INSERT INTO corrections (student_id, field_name, old_value, new_value, reason, status)
                VALUES (:sid, :field, :old, :new, :reason, :status)';
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':sid', (int) $student['student_id'], PDO::PARAM_INT);
        $stmt->bindValue(':field', $fieldName);
        $stmt->bindValue(':old', (string) ($student[$fieldName] ?? ''));
        $stmt->bindValue(':new', $newValue);
        $stmt->bindValue(':reason', $reason);
        $stmt->bindValue(':status', 'Draft');
        $stmt->execute();

        header('Location: my_corrections.php?saved=1');
        exit;
    }
}

$pageTitle = 'Request a Correction - SIRMS';
require_once __DIR__ . '/header.php';
?>

<style>
    /* ==========================================
       SIRMS - MIDNIGHT OBSIDIAN & ROSE-GOLD THEME
    ========================================== */

    .sirms-card .card-header i {
        color: var(--champagne, #f5d5c6);
    }

    .form-label {
        color: var(--obsidian-800, #22202e);
        font-size: 13.5px;
        font-weight: 700;
        margin-bottom: 8px;
    }

    .form-control,
    .form-select {
        border: 1.5px solid #e4d4dc;
        background-color: #ffffff;
        border-radius: 11px;
        padding: 12px 15px;
        color: var(--ink-dark, #1c1926);
        font-size: 14px;
        transition: all 0.25s ease;
    }

    .form-control::placeholder {
        color: #9e95ab;
    }

    .form-control:hover,
    .form-select:hover {
        border-color: rgba(212, 115, 108, 0.55);
    }

    .form-control:focus,
    .form-select:focus {
        background-color: #ffffff;
        border-color: var(--rose-gold, #d4736c);
        box-shadow: 0 0 0 4px rgba(212, 115, 108, 0.16);
        outline: none;
    }

    .btn-sirms-outline {
        background: #ffffff;
        color: var(--obsidian-800, #22202e);
        border: 1.5px solid #e4d4dc;
        border-radius: 12px;
        padding: 10px 20px;
        font-size: 14px;
        font-weight: 600;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: all 0.25s ease;
    }

    .btn-sirms-outline:hover {
        background: linear-gradient(120deg, var(--obsidian-900, #16161f), var(--plum-deep, #361d32));
        border-color: var(--obsidian-900, #16161f);
        color: var(--champagne, #f5d5c6);
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(22, 22, 31, 0.16);
    }

    .btn-sirms-link {
        background: rgba(255, 255, 255, 0.10) !important;
        backdrop-filter: blur(6px);
        color: #ffffff !important;
        border: 1px solid rgba(245, 213, 198, 0.34) !important;
        border-radius: 10px !important;
        padding: 7px 14px !important;
        font-size: 12.5px;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.25s ease;
    }

    .btn-sirms-link:hover {
        background: rgba(212, 115, 108, 0.26) !important;
        border-color: var(--champagne, #f5d5c6) !important;
        color: #ffffff !important;
    }

    .alert-danger {
        background: linear-gradient(110deg, #fff0f2, #fff7f8);
        color: #a63244;
        border: none;
        border-left: 5px solid #c94a5c;
        border-radius: 14px;
        padding: 15px 18px;
        font-size: 14px;
    }
</style>

<div class="row justify-content-center my-4">
    <div class="col-md-8 col-lg-6">

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger alert-dismissible fade show shadow-sm mb-4" role="alert">
                <i class="fa-solid fa-triangle-exclamation me-2"></i>
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="card sirms-card mb-5">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h5 class="card-title mb-0 fs-6 fw-bold">
                    <i class="fa-solid fa-pen-to-square me-2"></i>
                    Request a Correction (<?= htmlspecialchars($student['student_number'], ENT_QUOTES, 'UTF-8') ?>)
                </h5>

                <a href="my_corrections.php" class="btn-sirms-link">
                    <i class="fa-solid fa-list-check me-1"></i> My Corrections
                </a>
            </div>

            <div class="card-body p-4">
                <p class="text-muted small mb-4">
                    Select the field you need updated and provide the corrected value along with a brief reason. Saved requests start as a <strong>Draft</strong>.
                </p>

                <form action="request_correction.php" method="post" novalidate>
                    <?php include __DIR__ . '/includes/csrf_field.php'; ?>
                    <div class="inner-panel mb-4">
                        <div class="mb-3">
                            <label for="field_name" class="form-label">
                                Field to Correct <span class="text-danger">*</span>
                            </label>
                            <select class="form-select" id="field_name" name="field_name">
                                <option value="">-- Select field --</option>
                                <?php foreach ($allowedFields as $f): ?>
                                    <option value="<?= htmlspecialchars($f, ENT_QUOTES, 'UTF-8') ?>" <?= $fieldName === $f ? 'selected' : '' ?>>
                                        <?= htmlspecialchars(ucwords(str_replace('_', ' ', $f)), ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="new_value" class="form-label">
                                New Value <span class="text-danger">*</span>
                            </label>
                            <input type="text"
                                   class="form-control"
                                   id="new_value"
                                   name="new_value"
                                   placeholder="Enter the updated value"
                                   value="<?= htmlspecialchars($newValue, ENT_QUOTES, 'UTF-8') ?>">
                        </div>

                        <div class="mb-0">
                            <label for="reason" class="form-label">
                                Reason for Correction <span class="text-danger">*</span>
                            </label>
                            <textarea class="form-control"
                                      id="reason"
                                      name="reason"
                                      rows="3"
                                      maxlength="300"
                                      placeholder="Explain why this record needs to be updated..."><?= htmlspecialchars($reason, ENT_QUOTES, 'UTF-8') ?></textarea>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <a href="my_corrections.php" class="btn-sirms-outline">
                            <i class="fa-solid fa-xmark me-2"></i> Cancel
                        </a>
                        <button type="submit" class="btn btn-sirms">
                            <i class="fa-solid fa-floppy-disk me-2"></i> Save Draft
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>