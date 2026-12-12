<?php
require_once __DIR__ . '/includes/session.php';

if (!isset($pageTitle)) {
    $pageTitle = "SIRMS - Student Information and Registration Management System";
}

$currentPage = basename($_SERVER['PHP_SELF']);
$isLoggedIn  = isset($_SESSION['user_id']);
$username    = $_SESSION['username'] ?? '';
$role        = $_SESSION['role'] ?? '';
$studentId   = $_SESSION['student_id'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">

    <!-- Plus Jakarta Sans Font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        /* ==========================================
           SIRMS - TWO-TIER TOP RIBBON & PILL NAVBAR
        ========================================== */
        :root {
            --slate-950:   #090d16;
            --slate-900:   #0f172a;
            --slate-800:   #1e293b;
            --slate-700:   #334155;
            --slate-500:   #64748b;
            --slate-200:   #e2e8f0;
            --canvas-bg:   #f1f5f9;
            --indigo-600:  #4f46e5;
            --indigo-500:  #6366f1;
            --cyan-500:    #06b6d4;
            --indigo-soft: #eef2ff;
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
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            margin: 0;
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

        main {
            flex: 1;
        }

        /* ==========================================
           TIER 1: SLIM DARK UTILITY RIBBON
        ========================================== */
        .sirms-utility-bar {
            background: linear-gradient(90deg, var(--slate-950) 0%, var(--slate-900) 60%, #172554 100%);
            color: #cbd5e1;
            font-size: 0.78rem;
            padding: 8px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }

        .utility-tag {
            color: #94a3b8;
            font-weight: 500;
        }

        .utility-tag i {
            color: var(--cyan-500);
        }

        .sirms-user-badge {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(56, 189, 248, 0.35);
            color: #e0f2fe;
            font-size: 0.75rem;
            font-weight: 600;
            padding: 4px 12px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-utility-logout {
            background: transparent;
            color: #f8fafc;
            border: 1px solid rgba(255, 255, 255, 0.22);
            font-size: 0.74rem;
            font-weight: 600;
            padding: 3px 12px;
            border-radius: 999px;
            transition: all 0.2s ease;
        }

        .btn-utility-logout:hover {
            background: #ef4444;
            border-color: #ef4444;
            color: #ffffff;
        }

        /* ==========================================
           TIER 2: FLOATING GLASS PILL NAVBAR
        ========================================== */
        .sirms-main-nav {
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--slate-200);
            padding: 12px 0;
            position: sticky;
            top: 0;
            z-index: 1030;
            box-shadow: 0 6px 24px rgba(15, 23, 42, 0.04);
        }

        .sirms-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
        }

        .sirms-logo-icon {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            background: linear-gradient(135deg, var(--indigo-600) 0%, var(--cyan-500) 100%);
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            box-shadow: 0 6px 16px rgba(79, 70, 229, 0.28);
            transition: transform 0.25s ease;
        }

        .sirms-brand:hover .sirms-logo-icon {
            transform: rotate(-4deg) scale(1.04);
        }

        .sirms-brand-title {
            font-size: 1.15rem;
            font-weight: 800;
            letter-spacing: 0.5px;
            color: var(--slate-900);
            line-height: 1.1;
            display: block;
        }

        .sirms-brand-sub {
            font-size: 0.72rem;
            font-weight: 500;
            color: var(--slate-500);
            display: block;
        }

        /* Pill Navigation Group */
        .nav-pill-rack {
            background: #f8fafc;
            border: 1px solid var(--slate-200);
            border-radius: 999px;
            padding: 5px;
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .nav-pill-rack .nav-link {
            color: var(--slate-700) !important;
            font-size: 0.85rem;
            font-weight: 600;
            padding: 8px 16px !important;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            transition: all 0.2s ease;
        }

        .nav-pill-rack .nav-link i {
            font-size: 0.82rem;
            color: var(--slate-500);
            transition: color 0.2s ease;
        }

        .nav-pill-rack .nav-link:hover {
            background-color: #ffffff;
            color: var(--indigo-600) !important;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.05);
        }

        .nav-pill-rack .nav-link:hover i {
            color: var(--indigo-600);
        }

        .nav-pill-rack .nav-link.active {
            background: linear-gradient(135deg, var(--indigo-600) 0%, var(--indigo-500) 100%);
            color: #ffffff !important;
            box-shadow: 0 4px 12px rgba(79, 70, 229, 0.30);
        }

        .nav-pill-rack .nav-link.active i {
            color: #ffffff;
        }

        /* ==========================================
           SHARED COMPONENT OVERRIDES (CARDS & BUTTONS)
        ========================================== */
        .sirms-card,
        .card {
            border: 1px solid rgba(212, 115, 108, 0.14) !important;
            border-radius: 20px !important;
            background: #ffffff;
            box-shadow: 0 14px 38px rgba(22, 22, 31, 0.08) !important;
            overflow: hidden;
        }

        .sirms-card .card-header,
        .card-header {
            background:
                radial-gradient(circle at 88% 20%, rgba(212, 115, 108, 0.22), transparent 42%),
                linear-gradient(120deg, var(--obsidian-950) 0%, var(--obsidian-800) 55%, var(--plum-deep) 100%) !important;
            color: #ffffff !important;
            border-bottom: 1px solid rgba(245, 213, 198, 0.15) !important;
            padding: 20px 26px !important;
        }

        .sirms-card .card-header h4,
        .sirms-card .card-header h5,
        .card-header h4,
        .card-header h5 {
            color: #ffffff !important;
            font-weight: 700;
        }

        .sirms-card .card-header i,
        .card-header i {
            color: var(--champagne) !important;
        }

        .inner-panel {
            background: linear-gradient(145deg, #ffffff 0%, var(--blush-soft) 100%);
            border: 1px solid var(--border-soft);
            border-radius: 16px;
            padding: 20px;
        }

        .btn-sirms {
            background: linear-gradient(115deg, #b84b59 0%, var(--rose-gold) 52%, var(--rose-warm) 100%) !important;
            color: #ffffff !important;
            border: none !important;
            border-radius: 12px !important;
            padding: 11px 22px !important;
            font-size: 0.875rem;
            font-weight: 700;
            box-shadow: 0 8px 22px rgba(184, 75, 89, 0.30);
            transition: all 0.3s ease;
        }

        .btn-sirms:hover {
            transform: translateY(-3px);
            box-shadow: 0 14px 28px rgba(184, 75, 89, 0.40);
            color: #ffffff !important;
            filter: brightness(1.05);
        }

        .form-control,
        .form-select {
            border: 1px solid #e4d4dc;
            border-radius: 11px;
            color: var(--ink-dark);
        }

        .form-control:focus,
        .form-select:focus {
            border-color: var(--rose-gold);
            box-shadow: 0 0 0 4px rgba(212, 115, 108, 0.16);
        }

        .sirms-card .table thead th {
            padding: 13px 15px;
            border-bottom: 1px solid var(--border-soft);
            background: #fcf8f8;
            color: var(--ink-muted);
            font-size: 0.74rem;
            font-weight: 800;
            letter-spacing: 0.045em;
            text-transform: uppercase;
        }

        .sirms-card .table tbody td {
            padding: 14px 15px;
            border-color: var(--border-soft);
        }

        .sirms-card .table-hover tbody tr:hover {
            --bs-table-accent-bg: #fff9f7;
            background-color: #fff9f7;
        }

        @media (max-width: 991.98px) {
            .nav-pill-rack {
                border-radius: 16px;
                flex-direction: column;
                align-items: stretch;
                margin-top: 12px;
                padding: 8px;
            }
            .nav-pill-rack .nav-link {
                border-radius: 10px;
                justify-content: flex-start;
            }
        }
    </style>
</head>

<body>

<!-- ==========================================
     TIER 1: TOP UTILITY RIBBON
========================================== -->
<div class="sirms-utility-bar">
    <div class="container d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="utility-tag">
            <i class="fa-solid fa-shield-halved me-1"></i>
            Academic Portal &bull; <?= date('l, F j, Y') ?>
        </div>

        <div class="d-flex align-items-center gap-2">
            <?php if ($isLoggedIn): ?>
                <span class="sirms-user-badge">
                    <i class="fa-solid fa-circle-user"></i>
                    <?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>
                    <span class="opacity-75">(<?= htmlspecialchars($role, ENT_QUOTES, 'UTF-8') ?>)</span>
                </span>

                <form action="logout.php" method="post" class="d-inline m-0">
                    <?php include __DIR__ . '/includes/csrf_field.php'; ?>
                    <button type="submit" class="btn-utility-logout">
                        <i class="fa-solid fa-right-from-bracket me-1"></i> Log out
                    </button>
                </form>
            <?php else: ?>
                <span class="utility-tag">Guest Visitor</span>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- ==========================================
     TIER 2: FLOATING PILL TOP NAVBAR
========================================== -->
<header class="sirms-main-nav">
    <nav class="navbar navbar-expand-lg p-0">
        <div class="container">

            <a class="sirms-brand" href="index.php">
                <div class="sirms-logo-icon">
                    <i class="fa-solid fa-graduation-cap"></i>
                </div>
                <div>
                    <span class="sirms-brand-title">SIRMS</span>
                    <span class="sirms-brand-sub d-none d-sm-block">
                        Student Information &amp; Registration Management System
                    </span>
                </div>
            </a>

            <button class="navbar-toggler border-0 shadow-none"
                    type="button"
                    data-bs-toggle="collapse"
                    data-bs-target="#sirmsNavbar"
                    aria-controls="sirmsNavbar"
                    aria-expanded="false"
                    aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse justify-content-end" id="sirmsNavbar">
                <ul class="navbar-nav nav-pill-rack">

                    <li class="nav-item">
                        <a class="nav-link <?= ($currentPage === 'index.php') ? 'active' : '' ?>" href="index.php">
                            <i class="fa-solid fa-house"></i>
                            <span>Home</span>
                        </a>
                    </li>

                    <?php if ($isLoggedIn): ?>

                        <?php if ($role === 'Admin' || $role === 'Registration'): ?>
                            <li class="nav-item">
                                <a class="nav-link <?= ($currentPage === 'students.php' || $currentPage === 'view_student.php') ? 'active' : '' ?>" href="students.php">
                                    <i class="fa-solid fa-users"></i><span>Students</span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link <?= ($currentPage === 'search.php') ? 'active' : '' ?>" href="search.php">
                                    <i class="fa-solid fa-user-plus"></i><span>Add Student</span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link <?= ($currentPage === 'corrections.php') ? 'active' : '' ?>" href="corrections.php">
                                    <i class="fa-solid fa-file-circle-check"></i><span>Corrections</span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link <?= ($currentPage === 'live_search.php') ? 'active' : '' ?>" href="live_search.php">
                                    <i class="fa-solid fa-magnifying-glass"></i><span>Search Student</span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link <?= ($currentPage === 'report.php') ? 'active' : '' ?>" href="report.php">
                                    <i class="fa-solid fa-chart-column"></i><span>Report</span>
                                </a>
                            </li>
                        <?php endif; ?>

                        <?php if ($role === 'Admin'): ?>
                            <li class="nav-item">
                                <a class="nav-link <?= ($currentPage === 'cohorts.php') ? 'active' : '' ?>" href="cohorts.php">
                                    <i class="fa-solid fa-layer-group"></i><span>Cohorts / Batches</span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link <?= ($currentPage === 'create_account.php') ? 'active' : '' ?>" href="create_account.php">
                                    <i class="fa-solid fa-user-shield"></i><span>Create Account</span>
                                </a>
                            </li>
                        <?php endif; ?>

                        <?php if ($studentId !== null): ?>
                            <li class="nav-item">
                                <a class="nav-link <?= ($currentPage === 'view_student.php') ? 'active' : '' ?>" href="view_student.php">
                                    <i class="fa-solid fa-id-card"></i><span>My Profile</span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link <?= ($currentPage === 'my_corrections.php') ? 'active' : '' ?>" href="my_corrections.php">
                                    <i class="fa-solid fa-list-check"></i><span>My Corrections</span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link <?= ($currentPage === 'request_correction.php') ? 'active' : '' ?>" href="request_correction.php">
                                    <i class="fa-solid fa-pen-to-square"></i><span>Request Correction</span>
                                </a>
                            </li>
                        <?php endif; ?>

                    <?php else: ?>

                        <li class="nav-item">
                            <a class="nav-link <?= ($currentPage === 'search.php') ? 'active' : '' ?>" href="search.php">
                                <i class="fa-solid fa-user-pen"></i>
                                <span>Add Student</span>
                            </a>
                        </li>

                        <li class="nav-item">
                            <a class="nav-link <?= ($currentPage === 'login.php') ? 'active' : '' ?>" href="login.php">
                                <i class="fa-solid fa-right-to-bracket"></i>
                                <span>Sign In</span>
                            </a>
                        </li>

                    <?php endif; ?>

                </ul>
            </div>

        </div>
    </nav>
</header>

<main class="py-4">
    <div class="container">