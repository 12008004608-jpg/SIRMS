<?php
// create_account.php — Administrators only
require_once __DIR__ . '/includes/require_admin.php';
require_once __DIR__ . '/includes/db.php';

$username      = '';
$role          = 'Student';
$number        = '';
$usernameError = '';
$passwordError = '';
$roleError     = '';
$numberError   = '';
$studentId     = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require __DIR__ . '/includes/csrf_check.php';
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role     = $_POST['role'] ?? '';
    $number   = trim($_POST['student_number'] ?? '');

    if (!ctype_alnum($username) || mb_strlen($username) < 3 || mb_strlen($username) > 50) {
        $usernameError = 'Username: 3 to 50 letters or digits, no spaces.';
    }
    if (mb_strlen($password) < 8) {
        $passwordError = 'Password must be at least 8 characters.';
    }
    if ($role !== 'Student' && $role !== 'Registration' && $role !== 'Admin') {
        $roleError = 'Choose a role from the list.';
    }

    if ($role === 'Student') {
        $sql  = 'SELECT student_id FROM students WHERE student_number = :number';
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':number', $number);
        $stmt->execute();
        $studentId = $stmt->fetchColumn();

        if ($studentId === false) {
            $numberError = 'No student has that number.';
            $studentId   = null;
        }
    }

    if ($usernameError === '' && $passwordError === '' && $roleError === '' && $numberError === '') {
        $sql = 'INSERT INTO users (username, password_hash, role, student_id, is_active)
                VALUES (:username, :hash, :role, :sid, 1)';
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':username', $username);
        $stmt->bindValue(':hash', password_hash($password, PASSWORD_DEFAULT));
        $stmt->bindValue(':role', $role);
        $stmt->bindValue(':sid', $studentId);

        try {
            $stmt->execute();
            header('Location: create_account.php?created=1');
            exit;
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $usernameError = 'That username is already taken.';
            } else {
                throw $e;
            }
        }
    }
}

$pageTitle = 'Create Account - SIRMS';
require_once __DIR__ . '/header.php';
?>

<div class="row justify-content-center my-5">
    <div class="col-md-6 col-lg-5">

        <?php if (isset($_GET['created'])): ?>
            <div class="alert alert-success shadow-sm mb-4">
                <i class="fa-solid fa-circle-check me-2"></i>
                Account created. Give the user their password in person.
            </div>
        <?php endif; ?>

        <div class="card sirms-card mb-5">
            <div class="card-header">
                <h5 class="card-title mb-0 fs-6 fw-bold">
                    <i class="fa-solid fa-user-shield me-2" style="color: #f4d6b8;"></i>
                    Create User Account
                </h5>
            </div>

            <div class="card-body p-4">
                <form action="create_account.php" method="post" novalidate>
                    <?php include __DIR__ . '/includes/csrf_field.php'; ?>
                    <div class="inner-panel mb-4">
                        <div class="mb-3">
                            <label for="username" class="form-label fw-bold small">Username *</label>
                            <input type="text" class="form-control" id="username" name="username"
                                   value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>">
                            <?php if ($usernameError !== ''): ?>
                                <div class="text-danger small mt-1"><?= htmlspecialchars($usernameError, ENT_QUOTES, 'UTF-8') ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label fw-bold small">Starting password * (at least 8 characters)</label>
                            <input type="password" class="form-control" id="password" name="password">
                            <?php if ($passwordError !== ''): ?>
                                <div class="text-danger small mt-1"><?= htmlspecialchars($passwordError, ENT_QUOTES, 'UTF-8') ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label for="role" class="form-label fw-bold small">Role *</label>
                            <select class="form-select" id="role" name="role">
                                <option value="Student" <?= $role === 'Student' ? 'selected' : '' ?>>Student</option>
                                <option value="Registration" <?= $role === 'Registration' ? 'selected' : '' ?>>Registration</option>
                                <option value="Admin" <?= $role === 'Admin' ? 'selected' : '' ?>>Admin</option>
                            </select>
                            <?php if ($roleError !== ''): ?>
                                <div class="text-danger small mt-1"><?= htmlspecialchars($roleError, ENT_QUOTES, 'UTF-8') ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-0">
                            <label for="student_number" class="form-label fw-bold small">Student number (Student accounts only)</label>
                            <input type="text" class="form-control" id="student_number" name="student_number"
                                   placeholder="e.g. T003"
                                   value="<?= htmlspecialchars($number, ENT_QUOTES, 'UTF-8') ?>">
                            <?php if ($numberError !== ''): ?>
                                <div class="text-danger small mt-1"><?= htmlspecialchars($numberError, ENT_QUOTES, 'UTF-8') ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="d-grid">
                        <button type="submit" class="btn btn-sirms">Create Account</button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>