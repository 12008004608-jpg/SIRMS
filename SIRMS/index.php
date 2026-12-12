<?php
// index.php — SIRMS Home Page (Public Landing & Role-Aware Dashboard)

require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/db.php';

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Check login & role state matching header.php
$isLoggedIn = isset($_SESSION['user_id']);
$username   = $_SESSION['username'] ?? '';
$role       = $_SESSION['role'] ?? '';
$studentId  = $_SESSION['student_id'] ?? null;

$totalStudents   = 0;
$withContact     = 0;
$noContactCount  = 0;
$registeredToday = 0;
$recentStudents  = [];
$dbErrorMsg      = '';

if ($isLoggedIn && in_array($role, ['Admin', 'Registration'], true)) {
    try {
        $totalStudents   = (int) $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
        $noContactCount  = (int) $pdo->query("SELECT COUNT(*) FROM students WHERE no_direct_contact = 1")->fetchColumn();
        $withContact     = $totalStudents - $noContactCount;
        $registeredToday = (int) $pdo->query("SELECT COUNT(*) FROM students WHERE DATE(created_at) = CURDATE()")->fetchColumn();

        $stmtRecent = $pdo->query(
            "SELECT student_number, full_name, email, mobile, no_direct_contact, created_at
             FROM students
             ORDER BY created_at DESC
             LIMIT 5"
        );
        $recentStudents = $stmtRecent->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Database error on index.php: " . $e->getMessage());
        $dbErrorMsg = "Database error: " . $e->getMessage();
    }
}

$pageTitle = "Home - SIRMS";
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
       CARDS & HERO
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
        background: linear-gradient(120deg, var(--obsidian-950) 0%, var(--obsidian-800) 55%, var(--plum-deep) 100%) !important;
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

    .card-body {
        padding: 32px !important;
    }

    .hero-banner {
        background:
            radial-gradient(circle at 85% 18%, rgba(212, 115, 108, 0.32), transparent 45%),
            linear-gradient(125deg, var(--obsidian-950) 0%, var(--obsidian-800) 52%, var(--plum-deep) 100%);
        border: 1px solid rgba(245, 213, 198, 0.18);
        border-radius: 22px;
        padding: 44px 38px;
        color: #ffffff;
        box-shadow: 0 18px 44px rgba(22, 22, 31, 0.24);
        position: relative;
        overflow: hidden;
    }

    .hero-banner h1 {
        font-weight: 700;
        letter-spacing: 0.3px;
        color: #ffffff;
    }

    .hero-banner p {
        color: rgba(255, 255, 255, 0.84);
        font-size: 15px;
        max-width: 700px;
    }

    .hero-badge {
        display: inline-block;
        background: rgba(212, 115, 108, 0.18);
        border: 1px solid rgba(245, 213, 198, 0.35);
        color: var(--champagne);
        font-size: 12px;
        font-weight: 600;
        padding: 6px 14px;
        border-radius: 50px;
        margin-bottom: 14px;
        letter-spacing: 0.6px;
    }

    .hero-meta-strip {
        margin-top: 26px;
        padding-top: 20px;
        border-top: 1px solid rgba(245, 213, 198, 0.16);
        display: flex;
        flex-wrap: wrap;
        gap: 20px;
        font-size: 13px;
        color: rgba(255, 255, 255, 0.78);
    }

    .hero-meta-strip i {
        color: var(--rose-warm);
    }

    /* ==========================================
       SECTION BOXES, STEPS & STAT CARDS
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
        transform: translateY(-3px);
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

    .step-pill {
        width: 34px;
        height: 34px;
        border-radius: 10px;
        background: linear-gradient(135deg, var(--obsidian-900), var(--plum-deep));
        color: var(--champagne);
        font-weight: 700;
        font-size: 14px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 12px;
        border: 1px solid rgba(212, 115, 108, 0.35);
    }

    .stat-number {
        font-size: 32px;
        font-weight: 700;
        background: linear-gradient(120deg, var(--obsidian-900), var(--plum-deep), var(--rose-gold));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        line-height: 1.2;
    }

    .stat-label {
        color: var(--ink-muted);
        font-size: 13px;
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
        padding: 13px 28px !important;
        font-size: 14px;
        font-weight: 700;
        letter-spacing: 0.35px;
        box-shadow: 0 8px 22px rgba(184, 75, 89, 0.32);
        transition: all 0.3s ease;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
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
        border-radius: 12px !important;
        padding: 12px 22px !important;
        font-size: 14px;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.25s ease;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .btn-sirms-link:hover {
        background: rgba(212, 115, 108, 0.26) !important;
        border-color: var(--champagne) !important;
        color: #ffffff !important;
        transform: translateY(-2px);
    }

    .btn-sirms-outline {
        background: #ffffff;
        color: var(--obsidian-800);
        border: 1.5px solid #e4d4dc;
        border-radius: 11px;
        padding: 11px 22px;
        font-size: 14px;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.25s ease;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .btn-sirms-outline:hover {
        background: linear-gradient(120deg, var(--obsidian-900), var(--plum-deep));
        border-color: var(--obsidian-900);
        color: var(--champagne);
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(22, 22, 31, 0.16);
    }

    /* ==========================================
       TABLE & BADGES
    ========================================== */

    .table {
        color: var(--ink-dark);
        margin-bottom: 0;
    }

    .table thead th {
        background-color: #faf4f6;
        color: var(--obsidian-800);
        font-size: 13px;
        font-weight: 700;
        border-bottom: 1.5px solid var(--border-soft);
        padding: 14px 16px;
    }

    .table tbody td {
        padding: 14px 16px;
        font-size: 14px;
        vertical-align: middle;
        border-bottom: 1px solid #f2eaee;
    }

    .table tbody tr:hover {
        background-color: #fdf8f9;
    }

    .student-id-cell {
        color: var(--plum-deep);
        font-weight: 700;
    }

    .badge-sage {
        background-color: #f3eaf5;
        color: var(--plum-deep);
        border: 1px solid rgba(54, 29, 50, 0.14);
        font-weight: 600;
        padding: 6px 12px;
        border-radius: 8px;
        font-size: 12px;
    }

    .badge-terracotta {
        background-color: #fdece9;
        color: #b84b59;
        border: 1px solid rgba(184, 75, 89, 0.2);
        font-weight: 600;
        padding: 6px 12px;
        border-radius: 8px;
        font-size: 12px;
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

    @media (max-width: 768px) {
        .hero-banner {
            padding: 28px 22px;
        }
        .card-body {
            padding: 20px !important;
        }
        .card-header {
            padding: 19px !important;
        }
        .border.rounded.p-3 {
            padding: 17px !important;
        }
        .btn-sirms,
        .btn-sirms-link {
            width: 100%;
        }
    }
</style>

<div class="row justify-content-center">
    <div class="col-md-11 col-lg-10">

        <!-- Logout Confirmation Message -->
        <?php if (isset($_GET['loggedout'])): ?>
            <div class="alert alert-success alert-dismissible fade show shadow-sm mb-4" role="alert">
                <i class="fa-solid fa-circle-check me-2"></i>
                You have been logged out successfully.
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <!-- Database Error Message -->
        <?php if ($dbErrorMsg !== ''): ?>
            <div class="alert alert-danger alert-dismissible fade show shadow-sm mb-4" role="alert">
                <i class="fa-solid fa-triangle-exclamation me-2"></i>
                <strong>Database Error:</strong> <?= e($dbErrorMsg) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if (!$isLoggedIn): ?>
            <!-- ==========================================
                 PUBLIC LANDING PAGE (LOGGED OUT)
            ========================================== -->
            <div class="hero-banner mb-4">
                <span class="hero-badge">
                    <i class="fa-solid fa-school me-1"></i>
                    STUDENT INFORMATION &amp; REGISTRATION MANAGEMENT SYSTEM
                </span>

                <h1 class="fs-2 mb-3">
                    Welcome to SIRMS
                </h1>

                <p class="mb-4">
                    A centralized academic portal for digital student registration, verified record management, and streamlined profile correction workflows. Registration staff can sign in to add students; students can sign in to view and update their profiles.
                </p>

                <div class="d-flex flex-wrap gap-3">
                    <a href="search.php" class="btn-sirms">
                        <i class="fa-solid fa-user-pen me-2"></i>
                        Add Student
                    </a>

                    <a href="login.php" class="btn-sirms-link">
                        <i class="fa-solid fa-right-to-bracket me-2"></i>
                        Sign In to Portal
                    </a>
                </div>

                <div class="hero-meta-strip">
                    <span><i class="fa-solid fa-id-card me-2"></i>Automated Student Numbering</span>
                    <span><i class="fa-solid fa-shield-halved me-2"></i>Role-Based Account Security</span>
                    <span><i class="fa-solid fa-file-circle-check me-2"></i>Verified Record Corrections</span>
                </div>
            </div>

            <!-- Getting Started Cards -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header">
                    <h4 class="card-title mb-0 fs-5">
                        <i class="fa-solid fa-layer-group me-2"></i>
                        Getting Started
                    </h4>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="border rounded p-3 h-100 d-flex flex-column justify-content-between">
                                <div>
                                    <h6>
                                        <i class="fa-solid fa-user-plus me-2"></i>
                                        Add a Student
                                    </h6>
                                    <p class="text-muted small mb-3">
                                        Enter the student’s personal, guardian, address, schooling, and enrolment details.
                                    </p>
                                </div>
                                <div>
                                    <a href="search.php" class="btn-sirms-outline">
                                        <i class="fa-solid fa-arrow-right me-2"></i>
                                        Open Add Student
                                    </a>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="border rounded p-3 h-100 d-flex flex-column justify-content-between">
                                <div>
                                    <h6>
                                        <i class="fa-solid fa-shield-halved me-2"></i>
                                        Student &amp; Staff Account Portal
                                    </h6>
                                    <p class="text-muted small mb-3">
                                        Already have an account? Sign in to browse registered student profiles, manage user accounts, or submit record correction requests.
                                    </p>
                                </div>
                                <div>
                                    <a href="login.php" class="btn-sirms-outline">
                                        <i class="fa-solid fa-arrow-right me-2"></i>
                                        Sign In Now
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- How SIRMS Works (3-Step Process) -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header">
                    <h4 class="card-title mb-0 fs-5">
                        <i class="fa-solid fa-route me-2"></i>
                        How Registration Works
                    </h4>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <div class="border rounded p-3 h-100">
                                <div class="step-pill">1</div>
                                <h6>
                                    <i class="fa-solid fa-pen-to-square me-2"></i>
                                    Add Student Details
                                </h6>
                                <p class="text-muted small mb-0">
                                    Fill in the student’s personal information, contact details, and academic background.
                                </p>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="border rounded p-3 h-100">
                                <div class="step-pill">2</div>
                                <h6>
                                    <i class="fa-solid fa-fingerprint me-2"></i>
                                    Receive Student ID
                                </h6>
                                <p class="text-muted small mb-0">
                                    Your profile is validated and assigned a unique SIRMS student number in the academic directory.
                                </p>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="border rounded p-3 h-100">
                                <div class="step-pill">3</div>
                                <h6>
                                    <i class="fa-solid fa-user-lock me-2"></i>
                                    Manage &amp; Update Records
                                </h6>
                                <p class="text-muted small mb-0">
                                    Log in with your assigned credentials anytime to review your record or request profile updates.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Academic Resources & Support -->
            <div class="card shadow-sm border-0 mb-5">
                <div class="card-header">
                    <h4 class="card-title mb-0 fs-5">
                        <i class="fa-solid fa-compass me-2"></i>
                        Academic Resources &amp; Support
                    </h4>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <div class="border rounded p-3 h-100 d-flex flex-column justify-content-between">
                                <div>
                                    <h6>
                                        <i class="fa-solid fa-book-open me-2"></i>
                                        Course Catalogue
                                    </h6>
                                    <p class="text-muted small mb-3">
                                        Explore available academic programmes, department codes, and enrollment requirements.
                                    </p>
                                </div>
                                <div>
                                    <a href="courses.php" class="btn-sirms-outline w-100">
                                        Browse Courses
                                    </a>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="border rounded p-3 h-100 d-flex flex-column justify-content-between">
                                <div>
                                    <h6>
                                        <i class="fa-solid fa-bullhorn me-2"></i>
                                        Registration Notices
                                    </h6>
                                    <p class="text-muted small mb-3">
                                        Check important registration deadlines, verification schedules, and campus announcements.
                                    </p>
                                </div>
                                <div>
                                    <a href="notices.php" class="btn-sirms-outline w-100">
                                        View Notices
                                    </a>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="border rounded p-3 h-100 d-flex flex-column justify-content-between">
                                <div>
                                    <h6>
                                        <i class="fa-solid fa-headset me-2"></i>
                                        Help Desk Support
                                    </h6>
                                    <p class="text-muted small mb-3">
                                        Need assistance with your student account or registration details? Contact Academic Affairs.
                                    </p>
                                </div>
                                <div>
                                    <a href="contact.php" class="btn-sirms-outline w-100">
                                        Contact Support
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <!-- ==========================================
                 AUTHENTICATED DASHBOARD (ALL ACCOUNTS)
            ========================================== -->
            <div class="hero-banner mb-4">
                <span class="hero-badge">
                    <i class="fa-solid fa-user-check me-1"></i>
                    <?= strtoupper(e($role)) ?> ACCOUNT
                </span>

                <h1 class="fs-2 mb-3">
                    Welcome back, <?= e($username) ?>
                </h1>

                <p class="mb-4">
                    <?php if ($studentId !== null && !in_array($role, ['Admin', 'Registration'], true)): ?>
                        View your student record, update your profile, and manage correction requests.
                    <?php else: ?>
                        Access student records, monitor registration activity, and manage your account actions from one centralized dashboard.
                    <?php endif; ?>
                </p>

                <div class="d-flex flex-wrap gap-3">
                    <?php if (in_array($role, ['Admin', 'Registration'], true)): ?>
                        <a href="students.php" class="btn-sirms">
                            <i class="fa-solid fa-table-list me-2"></i>
                            View Student Records
                        </a>
                        <a href="search.php" class="btn-sirms-link">
                            <i class="fa-solid fa-user-plus me-2"></i>
                            Add Student
                        </a>
                    <?php elseif ($studentId !== null): ?>
                        <a href="view_student.php" class="btn-sirms">
                            <i class="fa-solid fa-id-card me-2"></i>
                            My Profile
                        </a>
                    <?php endif; ?>

                    <?php if ($role === 'Admin'): ?>
                        <a href="create_account.php" class="btn-sirms-link">
                            <i class="fa-solid fa-user-gear me-2"></i>
                            Create Account
                        </a>
                    <?php endif; ?>

                    <?php if ($studentId !== null): ?>
                        <a href="my_corrections.php" class="btn-sirms-link">
                            <i class="fa-solid fa-list-check me-2"></i>
                            My Corrections
                        </a>
                        <a href="request_correction.php" class="btn-sirms-link">
                            <i class="fa-solid fa-file-pen me-2"></i>
                            Request a Correction
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (in_array($role, ['Admin', 'Registration'], true)): ?>
            <!-- System Overview Card -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h4 class="card-title mb-0 fs-5">
                        <i class="fa-solid fa-chart-pie me-2"></i>
                        System Overview
                    </h4>
                    <span class="small" style="color: #f5d5c6;">
                        <i class="fa-regular fa-calendar me-1"></i>
                        <?= date('F j, Y') ?>
                    </span>
                </div>

                <div class="card-body">
                    <div class="row g-3 mb-4">
                        <div class="col-sm-6 col-lg-3">
                            <div class="border rounded p-3 h-100">
                                <h6>
                                    <i class="fa-solid fa-users me-2"></i>
                                    Total Registered
                                </h6>
                                <div class="stat-number mt-2"><?= e($totalStudents) ?></div>
                                <div class="stat-label mt-1">Active student profiles</div>
                            </div>
                        </div>

                        <div class="col-sm-6 col-lg-3">
                            <div class="border rounded p-3 h-100">
                                <h6>
                                    <i class="fa-solid fa-calendar-day me-2"></i>
                                    Added Today
                                </h6>
                                <div class="stat-number mt-2"><?= e($registeredToday) ?></div>
                                <div class="stat-label mt-1">New registrations today</div>
                            </div>
                        </div>

                        <div class="col-sm-6 col-lg-3">
                            <div class="border rounded p-3 h-100">
                                <h6>
                                    <i class="fa-solid fa-address-book me-2"></i>
                                    Direct Contact
                                </h6>
                                <div class="stat-number mt-2"><?= e($withContact) ?></div>
                                <div class="stat-label mt-1">Email or mobile available</div>
                            </div>
                        </div>

                        <div class="col-sm-6 col-lg-3">
                            <div class="border rounded p-3 h-100">
                                <h6>
                                    <i class="fa-solid fa-user-shield me-2"></i>
                                    No Direct Contact
                                </h6>
                                <div class="stat-number mt-2"><?= e($noContactCount) ?></div>
                                <div class="stat-label mt-1">Flagged on registration</div>
                            </div>
                        </div>
                    </div>

                    <!-- Role-Specific Quick Action Cards -->
                    <div class="row g-3">
                        <div class="col-md-4">
                            <div class="border rounded p-3 h-100 d-flex flex-column justify-content-between">
                                <div>
                                    <h6>
                                        <i class="fa-solid fa-folder-open me-2"></i>
                                        Student Directory
                                    </h6>
                                    <p class="text-muted small mb-3">
                                        Browse all saved student profiles, view assigned student numbers, and check contact statuses.
                                    </p>
                                </div>
                                <div>
                                    <a href="students.php" class="btn-sirms-outline w-100">
                                        <i class="fa-solid fa-arrow-right me-2"></i>
                                        Open Students List
                                    </a>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="border rounded p-3 h-100 d-flex flex-column justify-content-between">
                                <div>
                                    <h6>
                                        <i class="fa-solid fa-user-pen me-2"></i>
                                        Profile Registration
                                    </h6>
                                    <p class="text-muted small mb-3">
                                        Add a new student record to the system with automated student ID generation and validation.
                                    </p>
                                </div>
                                <div>
                                    <a href="search.php" class="btn-sirms-outline w-100">
                                        <i class="fa-solid fa-arrow-right me-2"></i>
                                        New Student Form
                                    </a>
                                </div>
                            </div>
                        </div>

                        <?php if ($role === 'Admin'): ?>
                            <div class="col-md-4">
                                <div class="border rounded p-3 h-100 d-flex flex-column justify-content-between">
                                    <div>
                                        <h6>
                                            <i class="fa-solid fa-user-gear me-2"></i>
                                            Account Management
                                        </h6>
                                        <p class="text-muted small mb-3">
                                            Create new Admin or Student user accounts and assign system access permissions.
                                        </p>
                                    </div>
                                    <div>
                                        <a href="create_account.php" class="btn-sirms-outline w-100">
                                            <i class="fa-solid fa-arrow-right me-2"></i>
                                            Create New Account
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php elseif ($studentId !== null): ?>
                            <div class="col-md-4">
                                <div class="border rounded p-3 h-100 d-flex flex-column justify-content-between">
                                    <div>
                                        <h6>
                                            <i class="fa-solid fa-file-pen me-2"></i>
                                            Profile Corrections
                                        </h6>
                                        <p class="text-muted small mb-3">
                                            Submit a correction request for your record or track the status of previous submissions.
                                        </p>
                                    </div>
                                    <div class="d-flex flex-wrap gap-2">
                                        <a href="request_correction.php" class="btn-sirms-outline flex-fill">
                                            Request
                                        </a>
                                        <a href="my_corrections.php" class="btn-sirms-outline flex-fill">
                                            My Requests
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="col-md-4">
                                <div class="border rounded p-3 h-100 d-flex flex-column justify-content-between">
                                    <div>
                                        <h6>
                                            <i class="fa-solid fa-book-open me-2"></i>
                                            Course Catalogue
                                        </h6>
                                        <p class="text-muted small mb-3">
                                            Review available programmes, academic notices, and registration help desk details.
                                        </p>
                                    </div>
                                    <div>
                                        <a href="courses.php" class="btn-sirms-outline w-100">
                                            <i class="fa-solid fa-arrow-right me-2"></i>
                                            View Courses
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Recently Registered Students -->
            <div class="card shadow-sm border-0 mb-5">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h4 class="card-title mb-0 fs-5">
                        <i class="fa-solid fa-clock-rotate-left me-2"></i>
                        Recently Registered Students
                    </h4>

                    <a href="students.php" class="btn-sirms-link py-2 px-3" style="font-size: 13px;">
                        View All
                    </a>
                </div>

                <div class="card-body">
                    <?php if (empty($recentStudents)): ?>
                        <div class="border rounded p-3 text-center">
                            <p class="text-muted mb-3">No students have been registered yet.</p>
                            <a href="search.php" class="btn-sirms">
                                <i class="fa-solid fa-user-plus me-2"></i>
                                Add First Student
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table align-middle">
                                <thead>
                                    <tr>
                                        <th>Student No.</th>
                                        <th>Full Name</th>
                                        <th>Contact Details</th>
                                        <th>Registered</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentStudents as $student): ?>
                                        <tr>
                                            <td class="student-id-cell">
                                                <?= e($student['student_number']) ?>
                                            </td>
                                            <td class="fw-semibold">
                                                <?= e($student['full_name']) ?>
                                            </td>
                                            <td class="text-muted small">
                                                <?php if (!empty($student['email'])): ?>
                                                    <div><i class="fa-regular fa-envelope me-1"></i> <?= e($student['email']) ?></div>
                                                <?php endif; ?>
                                                <?php if (!empty($student['mobile'])): ?>
                                                    <div><i class="fa-solid fa-phone me-1"></i> <?= e($student['mobile']) ?></div>
                                                <?php endif; ?>
                                                <?php if (empty($student['email']) && empty($student['mobile'])): ?>
                                                    <span>—</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-muted small">
                                                <?= !empty($student['created_at']) ? e(date('M j, Y', strtotime($student['created_at']))) : '—' ?>
                                            </td>
                                            <td>
                                                <?php if ((int) $student['no_direct_contact'] === 1): ?>
                                                    <span class="badge-terracotta">No Direct Contact</span>
                                                <?php else: ?>
                                                    <span class="badge-sage">Contact Verified</span>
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
            <?php endif; ?>
        <?php endif; ?>

    </div>
</div>

<?php
require_once __DIR__ . '/footer.php';
?>