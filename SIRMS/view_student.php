<?php
// view_student.php — staff may view any student; students may view only themselves.
require_once __DIR__ . '/includes/require_login.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/db_functions.php';

$number = trim($_GET['number'] ?? '');
if (($_SESSION['role'] ?? '') === 'Student') {
    $student = find_student_by_id($pdo, (int) ($_SESSION['student_id'] ?? 0));
    if ($student !== false) {
        $number = (string) $student['student_number'];
    }
} else {
    $student = find_student_by_number($pdo, $number);
}

if ($student !== false && ($_SESSION['role'] ?? '') === 'Student'
    && (int) $student['student_id'] !== (int) ($_SESSION['student_id'] ?? 0)) {
    http_response_code(403);
    exit('You can only view your own profile.');
}
if ($student === false) {
    http_response_code(404);
}

$profileErrors = [];
$profileSaved = isset($_GET['saved']) && $_GET['saved'] === '1';
$editingOwnProfile = ($_SESSION['role'] ?? '') === 'Student'
    && $student !== false
    && (int) $student['student_id'] === (int) ($_SESSION['student_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require __DIR__ . '/includes/csrf_check.php';
    if (!$editingOwnProfile) {
        http_response_code(403);
        exit('You can only update your own profile.');
    }

    $fullName = trim(is_string($_POST['full_name'] ?? null) ? $_POST['full_name'] : '');
    $email = trim(is_string($_POST['email'] ?? null) ? $_POST['email'] : '');
    $mobile = trim(is_string($_POST['mobile'] ?? null) ? $_POST['mobile'] : '');
    $guardianName = trim(is_string($_POST['guardian_name'] ?? null) ? $_POST['guardian_name'] : '');
    $guardianPhone = trim(is_string($_POST['guardian_phone'] ?? null) ? $_POST['guardian_phone'] : '');
    $lastSchool = trim(is_string($_POST['last_school_attended'] ?? null) ? $_POST['last_school_attended'] : '');
    $noContact = isset($_POST['no_contact']);

    if ($fullName === '' || mb_strlen($fullName) > 150) {
        $profileErrors[] = 'Full name is required and must be 150 characters or fewer.';
    }
    if ($email !== '' && (mb_strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL))) {
        $profileErrors[] = 'Enter a valid email address of 254 characters or fewer.';
    }
    if (mb_strlen($mobile) > 30) {
        $profileErrors[] = 'Mobile number must be 30 characters or fewer.';
    }
    if (($email !== '' || $mobile !== '') === $noContact) {
        $profileErrors[] = 'Provide an email or mobile, or tick “No direct contact available”, but not both.';
    }
    if (mb_strlen($guardianName) > 150 || mb_strlen($guardianPhone) > 30 || mb_strlen($lastSchool) > 150) {
        $profileErrors[] = 'Guardian name, guardian phone, or last school is longer than allowed.';
    }
    $photoPath = $student['profile_picture'] ?? null;
    $uploadedPhotoPath = null;
    $photo = $_FILES['profile_photo'] ?? null;
    if (!$profileErrors && is_array($photo) && ($photo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        if (($photo['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            $profileErrors[] = 'The photo upload did not complete. Please try again.';
        } elseif ((int) ($photo['size'] ?? 0) > 2 * 1024 * 1024) {
            $profileErrors[] = 'Profile photos must be 2 MB or smaller.';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mimeType = $finfo->file((string) $photo['tmp_name']);
            $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            if (!isset($extensions[$mimeType]) || @getimagesize((string) $photo['tmp_name']) === false) {
                $profileErrors[] = 'Choose a valid JPG, PNG, or WebP image.';
            } else {
                $photoDirectory = __DIR__ . '/uploads/profile_photos';
                if (!is_dir($photoDirectory) && !mkdir($photoDirectory, 0750, true) && !is_dir($photoDirectory)) {
                    $profileErrors[] = 'Profile photo storage is unavailable. Please contact an administrator.';
                } elseif (!is_writable($photoDirectory)) {
                    $profileErrors[] = 'The server cannot write to the profile photo folder. Contact the site administrator to fix its permissions; photo approval is not required.';
                } else {
                    $photoName = bin2hex(random_bytes(16)) . '.' . $extensions[$mimeType];
                    if (!move_uploaded_file((string) $photo['tmp_name'], $photoDirectory . '/' . $photoName)) {
                        error_log('Profile photo upload failed while moving the uploaded file to storage.');
                        $profileErrors[] = 'The server could not save the profile photo. Contact the site administrator to check the photo folder permissions.';
                    } else {
                        $uploadedPhotoPath = 'uploads/profile_photos/' . $photoName;
                        $photoPath = $photoName;
                    }
                }
            }
        }
    }

    if (!$profileErrors) {
        try {
            $stmt = $pdo->prepare(
                'UPDATE students
                 SET full_name = :full_name, email = :email, mobile = :mobile,
                     guardian_name = :guardian_name, guardian_phone = :guardian_phone,
                     last_school_attended = :last_school,
                     no_direct_contact = :no_direct_contact, profile_picture = :profile_picture
                 WHERE student_id = :student_id'
            );
            $stmt->execute([
                ':full_name' => $fullName,
                ':email' => $email !== '' ? $email : null,
                ':mobile' => $mobile !== '' ? $mobile : null,
                ':guardian_name' => $guardianName !== '' ? $guardianName : null,
                ':guardian_phone' => $guardianPhone !== '' ? $guardianPhone : null,
                ':last_school' => $lastSchool !== '' ? $lastSchool : null,
                ':no_direct_contact' => $noContact ? 1 : 0,
                ':profile_picture' => $photoPath,
                ':student_id' => (int) $student['student_id'],
            ]);
            header('Location: view_student.php?saved=1');
            exit;
        } catch (Throwable $e) {
            if ($uploadedPhotoPath !== null) {
                $newPhoto = __DIR__ . '/' . $uploadedPhotoPath;
                if (is_file($newPhoto)) {
                    unlink($newPhoto);
                }
            }
            throw $e;
        }
    }

    $student['full_name'] = $fullName;
    $student['email'] = $email !== '' ? $email : null;
    $student['mobile'] = $mobile !== '' ? $mobile : null;
    $student['guardian_name'] = $guardianName !== '' ? $guardianName : null;
    $student['guardian_phone'] = $guardianPhone !== '' ? $guardianPhone : null;
    $student['last_school_attended'] = $lastSchool !== '' ? $lastSchool : null;
    $student['no_direct_contact'] = $noContact ? 1 : 0;
}

$address = null;
$enrollment = null;
if ($student !== false && !empty($student['village_id'])) {
    $stmt = $pdo->prepare(
        'SELECT d.dzongkhag_name, g.gewog_name, v.village_name
         FROM villages v
         JOIN gewogs g ON g.gewog_id = v.gewog_id
         JOIN dzongkhags d ON d.dzongkhag_id = g.dzongkhag_id
         WHERE v.village_id = :village_id'
    );
    $stmt->execute([':village_id' => (int) $student['village_id']]);
    $address = $stmt->fetch(PDO::FETCH_ASSOC);
}
if ($student !== false) {
    $stmt = $pdo->prepare(
        'SELECT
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
         WHERE s.student_id = :student_id'
    );
    $stmt->execute([':student_id' => (int) $student['student_id']]);
    $enrollment = $stmt->fetch(PDO::FETCH_ASSOC);
}

$pageTitle = ($student !== false)
    ? htmlspecialchars($student['full_name'], ENT_QUOTES, 'UTF-8') . ' - SIRMS'
    : 'Student Not Found - SIRMS';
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

    .card-header h4 {
        color: #ffffff !important;
        font-weight: 700;
        letter-spacing: 0.4px;
    }

    .card-header i {
        color: var(--champagne);
    }

    /* ==========================================
       DETAIL BOXES & NOTICE
    ========================================== */

    .detail-box {
        background: linear-gradient(145deg, #ffffff 0%, var(--blush-soft) 100%);
        border: 1px solid var(--border-soft);
        border-radius: 16px;
        padding: 18px 22px;
        transition: all 0.25s ease;
    }

    .detail-box:hover {
        border-color: rgba(212, 115, 108, 0.55);
        box-shadow: 0 8px 22px rgba(212, 115, 108, 0.10);
    }

    .detail-label {
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.6px;
        color: var(--ink-muted);
        margin-bottom: 6px;
    }

    .detail-value {
        font-size: 15.5px;
        font-weight: 700;
        color: var(--obsidian-800);
    }

    .student-avatar {
        width: 84px;
        height: 84px;
        border-radius: 50%;
        object-fit: cover;
        border: 3px solid rgba(212, 115, 108, 0.55);
        background: var(--obsidian-900);
        color: var(--champagne);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 28px;
    }

    .notice {
        background: linear-gradient(110deg, #fdece9, #fff6f4);
        border-left: 5px solid #b84b59;
        color: #9c3846;
        padding: 14px 18px;
        border-radius: 12px;
        font-size: 14px;
        font-weight: 600;
    }

    /* ==========================================
       BUTTONS
    ========================================== */

    .btn-sirms {
        background: linear-gradient(115deg, #b84b59 0%, var(--rose-gold) 52%, var(--rose-warm) 100%) !important;
        color: #ffffff !important;
        border: none !important;
        border-radius: 12px !important;
        padding: 11px 22px !important;
        font-size: 14px;
        font-weight: 700;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        box-shadow: 0 8px 22px rgba(184, 75, 89, 0.30);
        transition: all 0.3s ease;
    }

    .btn-sirms:hover {
        transform: translateY(-2px);
        color: #ffffff !important;
        box-shadow: 0 12px 26px rgba(184, 75, 89, 0.40);
        filter: brightness(1.06);
    }

    .btn-sirms-secondary {
        background: #ffffff;
        color: var(--obsidian-800);
        border: 1.5px solid #e4d4dc;
        border-radius: 12px;
        padding: 11px 22px;
        font-size: 14px;
        font-weight: 700;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        transition: all 0.25s ease;
    }

    .btn-sirms-secondary:hover {
        background: linear-gradient(120deg, var(--obsidian-900), var(--plum-deep));
        border-color: var(--obsidian-900);
        color: var(--champagne);
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(22, 22, 31, 0.16);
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
</style>

<div class="row justify-content-center">
    <div class="col-md-8">

        <?php if ($student === false): ?>

            <div class="card shadow-sm border-0 mb-5">
                <div class="card-body p-5 text-center">
                    <i class="fa-solid fa-user-slash fa-3x mb-3" style="color: var(--rose-gold);"></i>
                    <h2 class="fw-bold mb-2" style="color: var(--obsidian-900);">Student not found</h2>
                    <p class="text-muted mb-4">No verified student record matches that student number.</p>
                    <a href="students.php" class="btn-sirms">
                        <i class="fa-solid fa-arrow-left me-2"></i> Back to the student list
                    </a>
                </div>
            </div>

        <?php else: ?>

            <div class="card shadow-sm border-0 mb-5">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h4 class="mb-0 fs-5">
                        <i class="fa-solid fa-id-card me-2"></i>
                        <?= htmlspecialchars($student['full_name'], ENT_QUOTES, 'UTF-8') ?>
                    </h4>

                    <a href="<?= $editingOwnProfile ? 'index.php' : 'students.php' ?>" class="btn-sirms-link">
                        <i class="fa-solid fa-arrow-left me-1"></i>
                        <?= $editingOwnProfile ? 'Back to Home' : 'Back to student list' ?>
                    </a>
                </div>

                <div class="card-body p-4">

                    <?php if ($profileSaved): ?>
                        <div class="alert alert-success" role="status">Your profile was updated successfully.</div>
                    <?php endif; ?>

                    <?php foreach ($profileErrors as $profileError): ?>
                        <div class="alert alert-danger py-2" role="alert">
                            <?= htmlspecialchars($profileError, ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    <?php endforeach; ?>

                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
                        <div class="d-flex align-items-center gap-3">
                            <?php if (!empty($student['profile_picture'])): ?>
                                <img class="student-avatar"
                                     src="profile_photo.php?id=<?= (int) $student['student_id'] ?>&amp;v=<?= rawurlencode((string) $student['profile_picture']) ?>"
                                     alt="Profile photo for <?= htmlspecialchars($student['full_name'], ENT_QUOTES, 'UTF-8') ?>">
                            <?php else: ?>
                                <span class="student-avatar" aria-hidden="true">
                                    <i class="fa-solid fa-user"></i>
                                </span>
                            <?php endif; ?>
                            <div>
                                <div class="detail-label">Student Number</div>
                                <div class="detail-value"><?= htmlspecialchars($student['student_number'], ENT_QUOTES, 'UTF-8') ?></div>
                            </div>
                        </div>
                        <?php if ($editingOwnProfile): ?>
                            <div class="d-flex align-items-center gap-2">
                                <?php if (isset($_GET['edit']) || $_SERVER['REQUEST_METHOD'] === 'POST'): ?>
                                    <button type="submit" form="profile-edit-form" class="btn-sirms">
                                        <i class="fa-solid fa-floppy-disk me-2"></i>Save profile
                                    </button>
                                <?php endif; ?>
                                <a class="btn-sirms-secondary" href="<?= isset($_GET['edit']) || $_SERVER['REQUEST_METHOD'] === 'POST' ? 'view_student.php' : 'view_student.php?edit=1' ?>">
                                    <i class="fa-solid fa-pen-to-square me-2"></i>
                                    <?= isset($_GET['edit']) || $_SERVER['REQUEST_METHOD'] === 'POST' ? 'Close editor' : 'Update profile' ?>
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php if ($editingOwnProfile && (isset($_GET['edit']) || $_SERVER['REQUEST_METHOD'] === 'POST')): ?>
                        <form id="profile-edit-form" action="view_student.php" method="post" enctype="multipart/form-data" class="border rounded p-3 mb-4">
                            <?php include __DIR__ . '/includes/csrf_field.php'; ?>
                            <h5 class="fw-bold mb-3">Update your profile</h5>
                            <div class="mb-3">
                                <label for="profile_photo" class="form-label fw-semibold">Profile photo</label>
                                <input class="form-control" type="file" id="profile_photo" name="profile_photo"
                                       accept="image/jpeg,image/png,image/webp">
                                <div class="form-text">Your photo is saved directly to your profile; no administrator approval is needed. JPG, PNG, or WebP, maximum 2 MB.</div>
                            </div>
                            <div class="mb-3">
                                <label for="full_name" class="form-label fw-semibold">Full name *</label>
                                <input class="form-control" type="text" id="full_name" name="full_name" maxlength="150"
                                       required value="<?= htmlspecialchars($student['full_name'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="email" class="form-label fw-semibold">Email address</label>
                                    <input class="form-control" type="email" id="email" name="email" maxlength="254"
                                           value="<?= htmlspecialchars((string) ($student['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                </div>
                                <div class="col-md-6">
                                    <label for="mobile" class="form-label fw-semibold">Mobile number</label>
                                    <input class="form-control" type="text" id="mobile" name="mobile" maxlength="30"
                                           value="<?= htmlspecialchars((string) ($student['mobile'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                </div>
                                <div class="col-md-6">
                                    <label for="guardian_name" class="form-label fw-semibold">Guardian name</label>
                                    <input class="form-control" type="text" id="guardian_name" name="guardian_name" maxlength="150"
                                           value="<?= htmlspecialchars((string) ($student['guardian_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                </div>
                                <div class="col-md-6">
                                    <label for="guardian_phone" class="form-label fw-semibold">Guardian phone</label>
                                    <input class="form-control" type="text" id="guardian_phone" name="guardian_phone" maxlength="30"
                                           value="<?= htmlspecialchars((string) ($student['guardian_phone'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                </div>
                            </div>
                            <div class="mt-3">
                                <label for="last_school_attended" class="form-label fw-semibold">Last school attended</label>
                                <input class="form-control" type="text" id="last_school_attended" name="last_school_attended" maxlength="150"
                                       value="<?= htmlspecialchars((string) ($student['last_school_attended'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                            <div class="mt-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="no_contact" name="no_contact"
                                           <?= (int) $student['no_direct_contact'] === 1 ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="no_contact">No direct contact available</label>
                                </div>
                            </div>
                            <div class="d-flex flex-wrap gap-2 mt-4">
                                <a href="request_correction.php?number=<?= urlencode($number) ?>" class="btn-sirms-secondary">Request a profile correction</a>
                            </div>
                        </form>
                    <?php endif; ?>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <div class="detail-box h-100">
                                <div class="detail-label">Student Number</div>
                                <div class="detail-value" style="color: var(--plum-deep);">
                                    <?= htmlspecialchars($student['student_number'], ENT_QUOTES, 'UTF-8') ?>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="detail-box h-100">
                                <div class="detail-label">Full Name</div>
                                <div class="detail-value">
                                    <?= htmlspecialchars($student['full_name'], ENT_QUOTES, 'UTF-8') ?>
                                </div>
                            </div>
                        </div>

                        <?php if ($enrollment !== false && $enrollment !== null): ?>
                            <?php if (!empty($enrollment['course_name'])): ?>
                                <div class="col-md-6">
                                    <div class="detail-box h-100">
                                        <div class="detail-label">Course</div>
                                        <div class="detail-value"><?= htmlspecialchars($enrollment['course_name'], ENT_QUOTES, 'UTF-8') ?></div>
                                    </div>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($enrollment['batch_name'])): ?>
                                <div class="col-md-6">
                                    <div class="detail-box h-100">
                                        <div class="detail-label">Batch</div>
                                        <div class="detail-value"><?= htmlspecialchars($enrollment['batch_name'], ENT_QUOTES, 'UTF-8') ?></div>
                                    </div>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>

                        <?php if (!empty($student['enrolment_period'])): ?>
                            <div class="col-md-6">
                                <div class="detail-box h-100">
                                    <div class="detail-label">Enrolment Period</div>
                                    <div class="detail-value"><?= htmlspecialchars($student['enrolment_period'], ENT_QUOTES, 'UTF-8') ?></div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if ($student['email'] !== null): ?>
                            <div class="col-md-6">
                                <div class="detail-box h-100">
                                    <div class="detail-label">Email Address</div>
                                    <div class="detail-value">
                                        <?= htmlspecialchars($student['email'], ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if ($student['mobile'] !== null): ?>
                            <div class="col-md-6">
                                <div class="detail-box h-100">
                                    <div class="detail-label">Mobile Number</div>
                                    <div class="detail-value">
                                        <?= htmlspecialchars($student['mobile'], ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($student['guardian_name']) || !empty($student['guardian_phone'])): ?>
                            <div class="col-md-6">
                                <div class="detail-box h-100">
                                    <div class="detail-label">Guardian Details</div>
                                    <div class="detail-value">
                                        <?= htmlspecialchars((string) ($student['guardian_name'] ?? 'Not provided'), ENT_QUOTES, 'UTF-8') ?>
                                        <?php if (!empty($student['guardian_phone'])): ?>
                                            <br><?= htmlspecialchars($student['guardian_phone'], ENT_QUOTES, 'UTF-8') ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($student['last_school_attended'])): ?>
                            <div class="col-md-6">
                                <div class="detail-box h-100">
                                    <div class="detail-label">Last School Attended</div>
                                    <div class="detail-value"><?= htmlspecialchars($student['last_school_attended'], ENT_QUOTES, 'UTF-8') ?></div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="col-md-6">
                            <div class="detail-box h-100">
                                <div class="detail-label">No Direct Contact Available</div>
                                <div class="detail-value"><?= (int) $student['no_direct_contact'] === 1 ? 'Yes' : 'No' ?></div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="detail-box h-100">
                                <div class="detail-label">Permanent Address</div>
                                <div class="detail-value">
                                    <?php if ($address !== false && $address !== null): ?>
                                        <?= htmlspecialchars(
                                            $address['village_name'] . ', ' . $address['gewog_name'] . ', ' . $address['dzongkhag_name'],
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    <?php else: ?>
                                        Not recorded yet.
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <?php if (!empty($student['created_at'])): ?>
                            <div class="col-md-6">
                                <div class="detail-box h-100">
                                    <div class="detail-label">Registered On</div>
                                    <div class="detail-value">
                                        <?= htmlspecialchars(date('M d, Y h:i A', strtotime($student['created_at'])), ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php if ((int) $student['no_direct_contact'] === 1): ?>
                        <p class="notice mb-4">
                            <i class="fa-solid fa-circle-info me-2"></i>
                            No direct contact available (declared).
                        </p>
                    <?php endif; ?>

                    <hr class="my-4" style="border-color: var(--border-soft);">

                    <div class="d-flex flex-wrap gap-2">
                        <a href="request_correction.php?number=<?= urlencode($number) ?>" class="btn-sirms">
                            <i class="fa-solid fa-pen-to-square me-2"></i> Request a correction
                        </a>

                        <a href="my_corrections.php?number=<?= urlencode($number) ?>" class="btn-sirms-secondary">
                            <i class="fa-solid fa-clock-rotate-left me-2"></i> My corrections
                        </a>
                    </div>

                </div>
            </div>

        <?php endif; ?>

    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>