<?php
// search.php — Add Student
require_once __DIR__ . '/includes/require_staff.php';
require_once __DIR__ . '/includes/db.php';

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$fullName = '';
$fullNameError = '';
$email = '';
$emailError = '';
$mobile = '';
$mobileError = '';
$noContact = false;
$contactError = '';
$guardianName = '';
$guardianPhone = '';
$lastSchool = '';
$programmeId = '';
$cohortId = '';
$enrollmentPeriod = '';
$enrollmentError = '';
$guardianError = '';
$dzongkhagId = '';
$gewogId = '';
$villageId = '';
$addressError = '';
$dbErrorMsg = '';

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require __DIR__ . '/includes/csrf_check.php';

    $fullName = trim(is_string($_POST['full_name'] ?? null) ? $_POST['full_name'] : '');
    $email = trim(is_string($_POST['email'] ?? null) ? $_POST['email'] : '');
    $mobile = trim(is_string($_POST['mobile'] ?? null) ? $_POST['mobile'] : '');
    $guardianName = trim(is_string($_POST['guardian_name'] ?? null) ? $_POST['guardian_name'] : '');
    $guardianPhone = trim(is_string($_POST['guardian_phone'] ?? null) ? $_POST['guardian_phone'] : '');
    $lastSchool = trim(is_string($_POST['last_school_attended'] ?? null) ? $_POST['last_school_attended'] : '');
    $programmeId = is_string($_POST['programme_id'] ?? null) ? trim($_POST['programme_id']) : '';
    $cohortId = is_string($_POST['cohort_id'] ?? null) ? trim($_POST['cohort_id']) : '';
    $enrollmentPeriod = trim(is_string($_POST['enrolment_period'] ?? null) ? $_POST['enrolment_period'] : '');
    $noContact = isset($_POST['no_contact']);
    $dzongkhagId = is_string($_POST['dzongkhag_id'] ?? null) ? trim($_POST['dzongkhag_id']) : '';
    $gewogId = is_string($_POST['gewog_id'] ?? null) ? trim($_POST['gewog_id']) : '';
    $villageId = is_string($_POST['village_id'] ?? null) ? trim($_POST['village_id']) : '';

        if ($fullName === '') {
            $fullNameError = 'Please enter the student’s full name.';
        } elseif (mb_strlen($fullName) > 150) {
            $fullNameError = 'Full name must be 150 characters or fewer.';
        }

        if ($email !== '') {
            if (mb_strlen($email) > 254) {
                $emailError = 'Email must be 254 characters or fewer.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $emailError = 'Enter an email like name@example.com.';
            }
        }
        if (mb_strlen($mobile) > 30) {
            $mobileError = 'Mobile must be 30 characters or fewer.';
        }
        $hasContact = ($email !== '' || $mobile !== '');
        if (!$hasContact && !$noContact) {
            $contactError = 'Give an email or mobile, or tick the box.';
        } elseif ($hasContact && $noContact) {
            $contactError = 'You gave a contact, so untick the box.';
        }

        if (mb_strlen($guardianName) > 150 || mb_strlen($guardianPhone) > 30) {
            $guardianError = 'Guardian name must be 150 characters or fewer and phone 30 characters or fewer.';
        }
        if (mb_strlen($lastSchool) > 150) {
            $guardianError = 'Last school attended must be 150 characters or fewer.';
        }
        if ($enrollmentPeriod !== '' && !preg_match('/^\d{4}\/\d{4}$/', $enrollmentPeriod)) {
            $enrollmentError = 'Use the enrolment period format YYYY/YYYY, for example 2026/2028.';
        }

        if (!ctype_digit($programmeId) || (int) $programmeId < 1 || !ctype_digit($cohortId) || (int) $cohortId < 1) {
            $enrollmentError = 'Choose a programme and cohort.';
        } else {
            $stmt = $pdo->prepare(
                'SELECT p.programme_code, p.programme_name, c.cohort_code
                 FROM programmes p
                 JOIN cohorts c ON c.programme_id = p.programme_id
                 WHERE p.programme_id = :programme_id
                   AND c.cohort_id = :cohort_id
                   AND p.is_available = 1'
            );
            $stmt->execute([':cohort_id' => (int) $cohortId, ':programme_id' => (int) $programmeId]);
            $selectedEnrollment = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($selectedEnrollment === false) {
                $enrollmentError = 'Choose a cohort belonging to the selected available programme.';
            }
        }

        if (
            !ctype_digit($dzongkhagId) || (int) $dzongkhagId < 1 ||
            !ctype_digit($gewogId) || (int) $gewogId < 1 ||
            !ctype_digit($villageId) || (int) $villageId < 1
        ) {
            $addressError = 'Choose a Dzongkhag, Gewog, and Village.';
        } else {
            $stmt = $pdo->prepare(
                'SELECT v.village_id
                 FROM villages v
                 JOIN gewogs g ON g.gewog_id = v.gewog_id
                 WHERE v.village_id = :village_id
                   AND g.gewog_id = :gewog_id
                   AND g.dzongkhag_id = :dzongkhag_id'
            );
            $stmt->execute([
                ':village_id' => (int) $villageId,
                ':gewog_id' => (int) $gewogId,
                ':dzongkhag_id' => (int) $dzongkhagId,
            ]);
            if ($stmt->fetchColumn() === false) {
                $addressError = 'That address does not exist. Please choose again.';
            }
        }

        if (
            $fullNameError === '' && $emailError === '' && $mobileError === '' &&
            $contactError === '' && $guardianError === '' && $enrollmentError === '' &&
            $addressError === ''
        ) {
            try {
                $nextCount = (int) $pdo->query('SELECT COUNT(*) FROM students')->fetchColumn() + 1;
                $studentNumber = 'T' . str_pad((string) $nextCount, 3, '0', STR_PAD_LEFT);
                $pdo->beginTransaction();
                $stmt = $pdo->prepare(
                    'INSERT INTO students
                     (student_number, full_name, programme_code, enrolment_period,
                      guardian_name, guardian_phone, last_school_attended, email, mobile,
                      village_id, no_direct_contact, created_at)
                     VALUES
                     (:student_number, :full_name, :programme_code, :enrolment_period,
                      :guardian_name, :guardian_phone, :last_school, :email, :mobile,
                      :village_id, :no_direct_contact, NOW())'
                );
                $stmt->execute([
                    ':student_number' => $studentNumber,
                    ':full_name' => $fullName,
                    ':programme_code' => $selectedEnrollment['programme_code'],
                    ':enrolment_period' => $enrollmentPeriod !== '' ? $enrollmentPeriod : null,
                    ':guardian_name' => $guardianName !== '' ? $guardianName : null,
                    ':guardian_phone' => $guardianPhone !== '' ? $guardianPhone : null,
                    ':last_school' => $lastSchool !== '' ? $lastSchool : null,
                    ':email' => $email !== '' ? $email : null,
                    ':mobile' => $mobile !== '' ? $mobile : null,
                    ':village_id' => (int) $villageId,
                    ':no_direct_contact' => $noContact ? 1 : 0,
                ]);
                $studentId = (int) $pdo->lastInsertId();

                $stmt = $pdo->prepare(
                    'SELECT setting_value
                     FROM sirms_settings
                     WHERE setting_key = :setting_key'
                );
                $stmt->execute([':setting_key' => 'local_student_password_hash']);
                $studentPasswordHash = $stmt->fetchColumn();
                if (!is_string($studentPasswordHash) || $studentPasswordHash === '') {
                    throw new PDOException('Student default password hash is not configured.');
                }

                $stmt = $pdo->prepare(
                    'INSERT INTO users (username, password_hash, role, student_id, is_active)
                     VALUES (:username, :password_hash, \'Student\', :student_id, 1)'
                );
                $stmt->execute([
                    ':username' => $studentNumber,
                    ':password_hash' => $studentPasswordHash,
                    ':student_id' => $studentId,
                ]);

                $stmt = $pdo->prepare(
                    'INSERT INTO enrolments (student_id, cohort_id, status)
                     VALUES (:student_id, :cohort_id, \'Registered\')'
                );
                $stmt->execute([':student_id' => $studentId, ':cohort_id' => (int) $cohortId]);
                $pdo->commit();
                header('Location: students.php?saved=1');
                exit;
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Student insert failed: ' . $e->getMessage());
                $dbErrorMsg = 'The student could not be saved. Please try again.';
            }
        }
}

$programmes = $pdo->query(
    'SELECT programme_id, programme_code, programme_name
     FROM programmes WHERE is_available = 1 ORDER BY programme_name'
)->fetchAll(PDO::FETCH_ASSOC);
$allCohorts = $pdo->query(
    'SELECT c.cohort_id, c.programme_id, c.cohort_code, c.intake_year,
            p.programme_code
     FROM cohorts c
     JOIN programmes p ON p.programme_id = c.programme_id
     ORDER BY c.intake_year DESC, c.cohort_code'
)->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Add Student - SIRMS';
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

    .container {
        max-width: 1200px;
    }

    /* ==========================================
       REGISTRATION CARD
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

    .card-header h4,
    .card-header h5 {
        color: #ffffff !important;
        font-weight: 700;
        letter-spacing: 0.4px;
    }

    .card-header i {
        color: var(--champagne);
    }

    /* ==========================================
       FORM BODY
    ========================================== */

    .card-body {
        padding: 32px !important;
    }

    .card-body > p {
        color: var(--ink-muted) !important;
        font-size: 13px;
    }

    .form-label {
        color: var(--obsidian-800);
        font-size: 14px;
        font-weight: 600;
        margin-bottom: 10px;
    }

    .form-control {
        border: 1.5px solid #e4d4dc;
        background: #ffffff;
        border-radius: 11px;
        padding: 13px 16px;
        color: var(--ink-dark);
        font-size: 14px;
        transition: all 0.3s ease;
    }

    .form-control::placeholder {
        color: #9e95ab;
    }

    .form-control:hover {
        border-color: rgba(212, 115, 108, 0.55);
    }

    .form-control:focus {
        background: #ffffff;
        border-color: var(--rose-gold);
        box-shadow: 0 0 0 4px rgba(212, 115, 108, 0.16);
        outline: none;
    }

    /* ==========================================
       FORM SECTION BOXES
    ========================================== */

    .border.rounded.p-3 {
        background: linear-gradient(145deg, #ffffff 0%, var(--blush-soft) 100%) !important;
        border: 1px solid var(--border-soft) !important;
        border-radius: 16px !important;
        padding: 24px !important;
        position: relative;
        transition: all 0.3s ease;
    }

    .border.rounded.p-3:hover {
        border-color: rgba(212, 115, 108, 0.55) !important;
        box-shadow: 0 10px 26px rgba(212, 115, 108, 0.12);
    }

    .border.rounded h6 {
        color: var(--obsidian-800) !important;
        font-size: 15px;
        font-weight: 700;
        padding-bottom: 14px;
        border-bottom: 1px solid var(--border-soft);
        display: flex;
        align-items: center;
    }

    .border.rounded h6 i {
        color: var(--rose-gold);
        font-size: 17px;
    }

    /* ==========================================
       CHECKBOXES
    ========================================== */

    .form-check {
        margin-top: 13px;
    }

    .form-check-input {
        width: 17px;
        height: 17px;
        border: 1.5px solid #cbb9c2;
        cursor: pointer;
        margin-top: 3px;
    }

    .form-check-input:checked {
        background-color: var(--rose-gold);
        border-color: var(--rose-gold);
    }

    .form-check-input:focus {
        box-shadow: 0 0 0 4px rgba(212, 115, 108, 0.16);
    }

    .form-check-label {
        color: var(--ink-muted) !important;
        font-size: 13px;
        cursor: pointer;
        margin-left: 4px;
    }

    /* ==========================================
       BUTTONS
    ========================================== */

    .btn-sirms {
        background: linear-gradient(115deg, #b84b59 0%, var(--rose-gold) 52%, var(--rose-warm) 100%) !important;
        color: #ffffff !important;
        border: none !important;
        border-radius: 12px !important;
        padding: 13px 28px !important;
        font-size: 14px;
        font-weight: 700;
        letter-spacing: 0.35px;
        box-shadow: 0 8px 22px rgba(184, 75, 89, 0.32);
        transition: all 0.3s ease;
    }

    .btn-sirms:hover {
        transform: translateY(-3px);
        box-shadow: 0 14px 28px rgba(184, 75, 89, 0.42);
        color: #ffffff !important;
        filter: brightness(1.06);
    }

    .btn-sirms:active {
        transform: scale(0.98);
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

    /* ==========================================
       ALERTS & VALIDATION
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

    .form-control.is-invalid {
        border-color: #c94a5c;
        background-image: none;
    }

    .invalid-feedback {
        color: #a63244;
        font-size: 12px;
        margin-top: 7px;
    }

    /* ==========================================
       RESPONSIVE DESIGN
    ========================================== */

    @media (max-width: 768px) {
        .card-body {
            padding: 20px !important;
        }

        .card-header {
            padding: 19px !important;
        }

        .border.rounded.p-3 {
            padding: 17px !important;
        }

        .btn-sirms {
            width: 100%;
        }
    }
</style>

<!-- ==========================================
     SECTION A: STUDENT REGISTRATION FORM
========================================== -->

<div class="row justify-content-center">
    <div class="col-md-10">

        <!-- Database Error Message -->
        <?php if ($dbErrorMsg !== ''): ?>
            <div class="alert alert-danger alert-dismissible fade show shadow-sm mb-4" role="alert">
                <i class="fa-solid fa-triangle-exclamation me-2"></i>
                <strong>Database Error:</strong> <?= e($dbErrorMsg) ?>
                <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                    aria-label="Close">
                </button>
            </div>
        <?php endif; ?>
        <!-- Registration Card -->
        <div class="card shadow-sm border-0 mb-5">

            <div class="card-header bg-sirms text-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h4 class="card-title mb-0 fs-5">
                    <i class="fa-solid fa-user-pen me-2"></i>
                    Add Student
                </h4>

                <a href="students.php" class="btn-sirms-link">
                    <i class="fa-solid fa-table-list me-1"></i>
                    View Student Records
                </a>
            </div>

            <div class="card-body p-4">

                <p class="text-muted small mb-4">
                    Fields marked with an asterisk
                    (<span class="text-danger">*</span>) are required.
                </p>

                <form action="search.php" method="post" novalidate>
                    <?php include __DIR__ . '/includes/csrf_field.php'; ?>

                    <!-- 1. Full Name -->
                    <div class="mb-4">
                        <label for="full_name" class="form-label fw-bold">
                            Full Name <span class="text-danger">*</span>
                        </label>

                        <input type="text"
                            class="form-control <?= $fullNameError !== '' ? 'is-invalid' : '' ?>"
                            id="full_name"
                            name="full_name"
                            value="<?= e($fullName) ?>"
                            placeholder="e.g. Sonam Dema">

                        <?php if ($fullNameError !== ''): ?>
                            <div class="invalid-feedback d-block">
                                <?= e($fullNameError) ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- ADDRESS -->
                    <div class="border rounded p-3 mb-4 bg-light">
                        <h6 class="fw-bold mb-3 text-dark">
                            <i class="fa-solid fa-location-dot me-2"></i>
                            Permanent address
                        </h6>

                        <?php if ($addressError !== ''): ?>
                            <div class="alert alert-danger py-2 px-3 small mb-3" role="alert">
                                <?= e($addressError) ?>
                            </div>
                        <?php endif; ?>

                        <div id="address-loading-error" class="alert alert-danger py-2 px-3 small mb-3 d-none" role="alert"></div>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label for="dzongkhag_id" class="form-label fw-semibold">Dzongkhag <span class="text-danger">*</span></label>
                                <select class="form-select" id="dzongkhag_id" name="dzongkhag_id"
                                        data-selected="<?= e($dzongkhagId) ?>" required>
                                    <option value="">Loading Dzongkhags...</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="gewog_id" class="form-label fw-semibold">Gewog <span class="text-danger">*</span></label>
                                <select class="form-select" id="gewog_id" name="gewog_id"
                                        data-selected="<?= e($gewogId) ?>" disabled required>
                                    <option value="">Select a Dzongkhag first</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="village_id" class="form-label fw-semibold">Village <span class="text-danger">*</span></label>
                                <select class="form-select" id="village_id" name="village_id"
                                        data-selected="<?= e($villageId) ?>" disabled required>
                                    <option value="">Select a Gewog first</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <fieldset class="border rounded p-3 mb-4 bg-light">
                        <legend class="float-none w-auto px-1 fs-6 fw-bold">Guardian details <small class="text-muted">(Optional)</small></legend>
                        <div class="mb-3">
                            <label for="guardian_name" class="form-label fw-semibold">Guardian name</label>
                            <input class="form-control" type="text" id="guardian_name" name="guardian_name"
                                   maxlength="150" value="<?= e($guardianName) ?>">
                        </div>
                        <div class="mb-0">
                            <label for="guardian_phone" class="form-label fw-semibold">Guardian phone</label>
                            <input class="form-control" type="text" id="guardian_phone" name="guardian_phone"
                                   maxlength="30" value="<?= e($guardianPhone) ?>">
                        </div>
                        <?php if ($guardianError !== ''): ?>
                            <div class="invalid-feedback d-block"><?= e($guardianError) ?></div>
                        <?php endif; ?>
                    </fieldset>

                    <fieldset class="border rounded p-3 mb-4 bg-light">
                        <legend class="float-none w-auto px-1 fs-6 fw-bold">Enrolment details</legend>
                        <?php if ($enrollmentError !== ''): ?>
                            <div class="alert alert-danger py-2 px-3 small" role="alert"><?= e($enrollmentError) ?></div>
                        <?php endif; ?>
                        <div class="mb-3">
                            <label for="programme_id" class="form-label fw-semibold">Programme <span class="text-danger">*</span></label>
                            <select class="form-select" id="programme_id" name="programme_id"
                                    data-selected="<?= e($programmeId) ?>" required>
                                <option value="">-- Choose a programme --</option>
                                <?php foreach ($programmes as $programme): ?>
                                    <option value="<?= (int) $programme['programme_id'] ?>"
                                        data-code="<?= e($programme['programme_code']) ?>"
                                        <?= $programmeId === (string) $programme['programme_id'] ? 'selected' : '' ?>>
                                        <?= e($programme['programme_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (!$programmes): ?>
                                <div class="form-text">No available programmes have been configured.</div>
                            <?php endif; ?>
                        </div>
                        <div class="mb-3">
                            <label for="cohort_id" class="form-label fw-semibold">Cohort / Batch <span class="text-danger">*</span></label>
                            <select class="form-select" id="cohort_id" name="cohort_id"
                                    data-selected="<?= e($cohortId) ?>" required>
                                <option value="">-- Choose a programme first --</option>
                            </select>
                            <div class="form-text" id="cohort-help" role="status">
                                Choose a programme to see its available cohorts.
                            </div>
                            <div class="border rounded p-3 mt-3" id="new-cohort-panel">
                                <label for="new_batch_number" class="form-label fw-semibold small">Add a new batch</label>
                                <div class="input-group">
                                    <span class="input-group-text" id="batch-prefix">Course</span>
                                    <input type="text" class="form-control" id="new_batch_number"
                                           inputmode="numeric" placeholder="Enter batch number">
                                    <button type="button" class="btn btn-outline-primary" id="add-cohort">
                                        <i class="fa-solid fa-plus me-1"></i>Add
                                    </button>
                                </div>
                                <div class="form-text" id="batch-preview">Choose a course first.</div>
                                <div class="small mt-1" id="batch-message" role="status"></div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="enrolment_period" class="form-label fw-semibold">Enrolment period</label>
                            <input class="form-control <?= $enrollmentError !== '' && $enrollmentPeriod !== '' ? 'is-invalid' : '' ?>"
                                   type="text" id="enrolment_period" name="enrolment_period"
                                   value="<?= e($enrollmentPeriod) ?>" placeholder="For example, 2026/2028">
                            <div class="form-text">Enter the period that applies to the selected course.</div>
                        </div>
                        <div class="mb-0">
                            <label for="last_school_attended" class="form-label fw-semibold">Last school attended <small class="text-muted">(Optional)</small></label>
                            <input class="form-control" type="text" id="last_school_attended"
                                   name="last_school_attended" maxlength="150" value="<?= e($lastSchool) ?>">
                        </div>
                    </fieldset>

                    <!-- CONTACT INFORMATION -->
                    <div class="border rounded p-3 mb-4 bg-light">
                        <h6 class="fw-bold mb-3 text-dark">
                            <i class="fa-solid fa-address-card me-2"></i>
                            Contact Information
                        </h6>

                        <?php if ($contactError !== ''): ?>
                            <div class="alert alert-danger py-2 px-3 small mb-3">
                                <i class="fa-solid fa-triangle-exclamation me-1"></i>
                                <?= e($contactError) ?>
                            </div>
                        <?php endif; ?>

                        <!-- 2. Email -->
                        <div class="mb-3">
                            <label for="email" class="form-label fw-semibold">
                                Email Address
                                <small class="text-muted">(Optional)</small>
                            </label>

                            <input type="email"
                                class="form-control <?= $emailError !== '' ? 'is-invalid' : '' ?>"
                                id="email"
                                name="email"
                                value="<?= e($email) ?>"
                                placeholder="name@gmail.com">

                            <?php if ($emailError !== ''): ?>
                                <div class="invalid-feedback d-block">
                                    <?= e($emailError) ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- 3. Mobile Number -->
                        <div class="mb-3">
                            <label for="mobile" class="form-label fw-semibold">
                                Mobile Number
                                <small class="text-muted">(Optional)</small>
                            </label>

                            <input type="text"
                                class="form-control <?= $mobileError !== '' ? 'is-invalid' : '' ?>"
                                id="mobile"
                                name="mobile"
                                value="<?= e($mobile) ?>"
                                placeholder="0017000001">

                            <?php if ($mobileError !== ''): ?>
                                <div class="invalid-feedback d-block">
                                    <?= e($mobileError) ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- 4. No Contact Checkbox -->
                        <div class="form-check mt-2">
                            <input class="form-check-input"
                                type="checkbox"
                                id="no_contact"
                                name="no_contact"
                                <?= $noContact ? 'checked' : '' ?>>

                            <label class="form-check-label text-secondary small"
                                for="no_contact">
                                No direct contact available
                            </label>
                        </div>
                    </div>

                    <!-- SUBMIT BUTTON -->
                    <div class="d-grid gap-2 d-md-flex justify-md-end">
                        <button type="submit" class="btn btn-sirms px-4 py-2">
                            <i class="fa-solid fa-user-plus me-1"></i>
                            Add Student
                        </button>
                    </div>

                </form>

            </div>
        </div>

    </div>
</div>

<script type="application/json" id="programme-cohort-data"><?= json_encode($allCohorts, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?></script>
<script>
(() => {
    const programme = document.getElementById('programme_id');
    const cohort = document.getElementById('cohort_id');
    const cohortHelp = document.getElementById('cohort-help');
    const batchNumber = document.getElementById('new_batch_number');
    const batchPrefix = document.getElementById('batch-prefix');
    const batchPreview = document.getElementById('batch-preview');
    const batchMessage = document.getElementById('batch-message');
    const addCohortButton = document.getElementById('add-cohort');
    const csrfToken = document.querySelector('input[name="csrf_token"]')?.value || '';
    const cohorts = JSON.parse(document.getElementById('programme-cohort-data').textContent);

    function selectedProgrammeCode() {
        const selected = programme.options[programme.selectedIndex];
        return selected ? (selected.dataset.code || '') : '';
    }

    function updateBatchPreview() {
        const code = selectedProgrammeCode();
        const number = batchNumber.value.trim();
        batchPrefix.textContent = code || 'Course';
        batchPreview.textContent = code
            ? (number ? `${code} Batch ${number}` : `${code} Batch [number]`)
            : 'Choose a course first.';
    }

    function updateCohorts(programmeId, selectedCohort = '') {
        const available = cohorts.filter((item) => String(item.programme_id) === programmeId);
        const placeholder = !programmeId
            ? '-- Choose a programme first --'
            : available.length
                ? '-- Choose a cohort / batch --'
                : '-- No cohort / batch configured yet --';
        cohort.replaceChildren(new Option(placeholder, ''));
        available.forEach((item) => {
            const label = item.cohort_code || `${item.programme_code} Batch`;
            cohort.add(new Option(`${label} (${item.intake_year})`, String(item.cohort_id)));
        });
        cohort.disabled = !programmeId || available.length === 0;
        cohortHelp.textContent = !programmeId
            ? 'Choose a programme to see its available cohorts.'
            : available.length
                ? 'Choose the cohort or batch that applies to this student.'
                : 'No cohort or batch is set up for this programme yet, so student registration is not available.';
        if (selectedCohort) {
            cohort.value = selectedCohort;
        }
        batchNumber.value = '';
        batchMessage.textContent = '';
        updateBatchPreview();
    }

    async function addCohort() {
        const number = batchNumber.value.trim();
        if (!programme.value) {
            batchMessage.className = 'small mt-1 text-danger';
            batchMessage.textContent = 'Choose a course first.';
            return;
        }
        if (!/^\d+$/.test(number) || Number(number) < 1) {
            batchMessage.className = 'small mt-1 text-danger';
            batchMessage.textContent = 'Enter a positive batch number.';
            return;
        }

        addCohortButton.disabled = true;
        batchMessage.textContent = 'Adding batch…';
        try {
            const response = await fetch('api/cohorts.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json'
                },
                credentials: 'same-origin',
                body: JSON.stringify({
                    csrf_token: csrfToken,
                    programme_id: programme.value,
                    batch_number: number
                })
            });
            const answer = await response.json();
            if (!response.ok || answer.ok !== true) {
                throw new Error(answer.error || 'Could not add the batch.');
            }

            cohorts.push(answer.cohort);
            batchNumber.value = '';
            batchMessage.className = 'small mt-1 text-success';
            batchMessage.textContent = `${answer.cohort.cohort_code} added successfully.`;
            updateCohorts(programme.value, String(answer.cohort.cohort_id));
        } catch (error) {
            batchMessage.className = 'small mt-1 text-danger';
            batchMessage.textContent = error.message;
        } finally {
            addCohortButton.disabled = false;
        }
    }

    programme.addEventListener('change', () => updateCohorts(programme.value));
    batchNumber.addEventListener('input', updateBatchPreview);
    addCohortButton.addEventListener('click', addCohort);
    updateCohorts(programme.value, cohort.dataset.selected || '');

    const dzongkhag = document.getElementById('dzongkhag_id');
    const gewog = document.getElementById('gewog_id');
    const village = document.getElementById('village_id');
    const loadError = document.getElementById('address-loading-error');
    let gewogRequest = 0;
    let villageRequest = 0;

    function showError(message) {
        loadError.textContent = message;
        loadError.classList.remove('d-none');
    }

    function clearError() {
        loadError.textContent = '';
        loadError.classList.add('d-none');
    }

    function resetSelect(select, prompt) {
        select.replaceChildren(new Option(prompt, ''));
        select.disabled = true;
    }

    async function loadOptions(select, url, prompt, selectedValue, isCurrent) {
        resetSelect(select, 'Loading...');
        const response = await fetch(url, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        });
        const result = await response.json();
        if (!isCurrent()) {
            return false;
        }

        if (response.status === 404 && result.ok === false) {
            resetSelect(select, 'No options available');
            return false;
        }
        if (!response.ok || result.ok !== true || !Array.isArray(result.data)) {
            throw new Error(result.error || 'Could not load address options.');
        }

        resetSelect(select, prompt);
        result.data.forEach((item) => {
            select.add(new Option(item.name, String(item.id)));
        });
        select.disabled = result.data.length === 0;
        if (selectedValue) {
            select.value = selectedValue;
        }
        return selectedValue !== '' && select.value === selectedValue;
    }

    async function loadGewogs(selectedValue, requestId) {
        const loaded = await loadOptions(
            gewog,
            'api/gewog.php?dzongkhag_id=' + encodeURIComponent(dzongkhag.value),
            'Select a Gewog',
            selectedValue,
            () => requestId === gewogRequest
        );
        if (requestId !== gewogRequest) {
            return false;
        }
        resetSelect(village, loaded ? 'Select a Gewog' : 'Select a Gewog first');
        return loaded;
    }

    async function loadVillages(selectedValue, requestId) {
        return loadOptions(
            village,
            'api/village.php?gewog_id=' + encodeURIComponent(gewog.value),
            'Select a Village',
            selectedValue,
            () => requestId === villageRequest
        );
    }

    dzongkhag.addEventListener('change', async () => {
        const requestId = ++gewogRequest;
        villageRequest++;
        clearError();
        resetSelect(gewog, 'Loading...');
        resetSelect(village, 'Select a Gewog first');
        if (!dzongkhag.value) {
            resetSelect(gewog, 'Select a Dzongkhag first');
            return;
        }
        try {
            await loadGewogs('', requestId);
        } catch (error) {
            if (requestId === gewogRequest) {
                showError(error.message);
            }
        }
    });

    gewog.addEventListener('change', async () => {
        const requestId = ++villageRequest;
        clearError();
        resetSelect(village, 'Loading...');
        if (!gewog.value) {
            resetSelect(village, 'Select a Gewog first');
            return;
        }
        try {
            await loadVillages('', requestId);
        } catch (error) {
            if (requestId === villageRequest) {
                showError(error.message);
            }
        }
    });

    async function initialize() {
        try {
            const selectedDzongkhag = dzongkhag.dataset.selected || '';
            const selectedGewog = gewog.dataset.selected || '';
            const selectedVillage = village.dataset.selected || '';
            const gewogId = ++gewogRequest;
            const loaded = await loadOptions(
                dzongkhag,
                'api/dzongkhag.php',
                'Select a Dzongkhag',
                selectedDzongkhag,
                () => true
            );
            if (loaded && await loadGewogs(selectedGewog, gewogId)) {
                const villageId = ++villageRequest;
                await loadVillages(selectedVillage, villageId);
            }
        } catch (error) {
            showError(error.message);
        }
    }

    initialize();
})();
</script>

<?php
// 6. Include Footer
require_once __DIR__ . '/footer.php';
?>