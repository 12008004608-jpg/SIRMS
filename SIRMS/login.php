<?php
// login.php — Check username and password, start session, and redirect
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/db.php';

if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'Student') {
        header('Location: view_student.php');
    } else {
        header('Location: students.php');
    }
    exit;
}

$username   = '';
$loginError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require __DIR__ . '/includes/csrf_check.php';
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    try {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE username = :username');
        $stmt->bindValue(':username', $username);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user === false) {
            $stmt = $pdo->prepare(
                'SELECT u.*
                 FROM users u
                 INNER JOIN students s ON s.student_id = u.student_id
                 WHERE s.student_number = :student_number
                   AND u.role = \'Student\'
                 LIMIT 2'
            );
            $stmt->bindValue(':student_number', $username);
            $stmt->execute();
            $matchingStudents = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $user = count($matchingStudents) === 1 ? $matchingStudents[0] : false;
        }
    } catch (PDOException $e) {
        if ($e->getCode() === '42S02' || $e->getCode() === '42S22') {
            error_log('Login requires a database schema update: ' . $e->getMessage());
            $loginError = 'The configured database is missing a required sign-in table or column. Verify that SIRMS is using the correct database and schema.';
            $user = false;
        } else {
            throw $e;
        }
    }

    $passwordOk = false;
    if ($user !== false && (int) $user['is_active'] === 1) {
        $passwordOk = password_verify($password, $user['password_hash']);
    }

    if ($passwordOk) {
        session_regenerate_id(true);
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['last_activity'] = time();
        $_SESSION['user_id']    = $user['user_id'];
        $_SESSION['username']   = $user['username'];
        $_SESSION['role']       = $user['role'];
        $_SESSION['student_id'] = $user['student_id'];

        if ($user['role'] === 'Student') {
            header('Location: view_student.php');
        } else {
            header('Location: students.php');
        }
        exit;
    }

    if ($loginError === '') {
        $loginError = 'Username or password is incorrect.';
    }
}

$pageTitle = 'Sign In - SIRMS';
require_once __DIR__ . '/header.php';
?>

<div class="row justify-content-center my-5">
    <div class="col-md-5 col-lg-4">

        <?php if (isset($_GET['timeout'])): ?>
            <div class="alert alert-info shadow-sm mb-4" role="alert">You were logged out after 30 minutes without activity.</div>
        <?php endif; ?>

        <?php if (isset($_GET['loggedout'])): ?>
            <div class="alert alert-success shadow-sm mb-4" role="alert">
                <i class="fa-solid fa-circle-check me-2"></i>
                You have logged out.
            </div>
        <?php endif; ?>

        <?php if ($loginError !== ''): ?>
            <div class="alert alert-danger shadow-sm mb-4" role="alert">
                <i class="fa-solid fa-triangle-exclamation me-2"></i>
                <?= htmlspecialchars($loginError, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <div class="card sirms-card mb-5">
            <div class="card-header">
                <h5 class="card-title mb-0 fs-6 fw-bold">
                    <i class="fa-solid fa-right-to-bracket me-2" style="color: #f4d6b8;"></i>
                    Account Sign In
                </h5>
            </div>

            <div class="card-body p-4">
                <p class="text-muted small mb-3">
                    Fields marked with an asterisk (<span class="text-danger">*</span>) are required.
                </p>

                <form action="login.php" method="post">
                    <?php include __DIR__ . '/includes/csrf_field.php'; ?>
                    <div class="inner-panel mb-4">
                        <div class="mb-3">
                            <label for="username" class="form-label fw-bold small">
                                Username <span class="text-danger">*</span>
                            </label>
                            <input type="text"
                                   class="form-control"
                                   id="username"
                                   name="username"
                                   placeholder="e.g. t001"
                                   value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>"
                                   required
                                   autofocus>
                        </div>

                        <div class="mb-0">
                            <label for="password" class="form-label fw-bold small">
                                Password <span class="text-danger">*</span>
                            </label>
                            <input type="password"
                                   class="form-control"
                                   id="password"
                                   name="password"
                                   placeholder="Enter your password"
                                   required>
                        </div>
                    </div>

                    <div class="d-grid">
                        <button type="submit" class="btn btn-sirms">
                            <i class="fa-solid fa-lock-open me-2"></i>
                            Sign In
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>