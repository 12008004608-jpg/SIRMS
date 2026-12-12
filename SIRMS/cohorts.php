<?php
require_once __DIR__ . '/includes/require_admin.php';
require_once __DIR__ . '/includes/db.php';

$programmeId = '';
$batchNumber = '';
$intakeYear = '';
$startDate = '';
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require __DIR__ . '/includes/csrf_check.php';

    $programmeId = trim((string) ($_POST['programme_id'] ?? ''));
    $batchNumber = trim((string) ($_POST['batch_number'] ?? ''));
    $intakeYear = trim((string) ($_POST['intake_year'] ?? ''));
    $startDate = trim((string) ($_POST['start_date'] ?? ''));

    if (!ctype_digit($programmeId) || (int) $programmeId < 1) {
        $error = 'Choose a programme.';
    } elseif (!preg_match('/^(?:batch\s*)?(\d+)$/i', $batchNumber, $batchMatches) || (int) $batchMatches[1] < 1) {
        $error = 'Enter any positive batch number, for example 1, 2, 4, or 7.';
    } elseif (!preg_match('/^\d{4}$/', $intakeYear)) {
        $error = 'Enter a valid four-digit intake year.';
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
        $error = 'Choose a start date.';
    } else {
        $stmt = $pdo->prepare(
            'SELECT programme_code FROM programmes
             WHERE programme_id = :programme_id AND is_available = 1'
        );
        $stmt->execute([':programme_id' => (int) $programmeId]);
        $programmeCode = $stmt->fetchColumn();

        if ($programmeCode === false) {
            $error = 'That programme is not available.';
        } else {
            $batchNumber = (string) (int) $batchMatches[1];
            $cohortCode = strtoupper(trim((string) $programmeCode)) . ' Batch ' . $batchNumber;
            if (strlen($cohortCode) > 20) {
                $error = 'That batch number is too large for the database.';
            } else {
                $existing = $pdo->prepare(
                    'SELECT cohort_id FROM cohorts
                     WHERE programme_id = :programme_id
                       AND cohort_code = :cohort_code
                       AND intake_year = :intake_year'
                );
                $existing->execute([
                    ':programme_id' => (int) $programmeId,
                    ':cohort_code' => $cohortCode,
                    ':intake_year' => (int) $intakeYear,
                ]);
                if ($existing->fetchColumn() !== false) {
                    $error = 'That batch is already configured for this course and intake year.';
                } else {
                    try {
                        $insert = $pdo->prepare(
                            'INSERT INTO cohorts (programme_id, cohort_code, intake_year, start_date)
                             VALUES (:programme_id, :cohort_code, :intake_year, :start_date)'
                        );
                        $insert->execute([
                            ':programme_id' => (int) $programmeId,
                            ':cohort_code' => $cohortCode,
                            ':intake_year' => (int) $intakeYear,
                            ':start_date' => $startDate,
                        ]);
                        $success = $cohortCode . ' was configured successfully.';
                        $batchNumber = '';
                        $intakeYear = '';
                        $startDate = '';
                    } catch (PDOException $exception) {
                        error_log('Could not save cohort: ' . $exception->getMessage());
                        $error = 'Could not save this batch. Please check the database and try again.';
                    }
                }
            }
        }
    }
}

$programmes = $pdo->query(
    'SELECT programme_id, programme_code, programme_name
     FROM programmes WHERE is_available = 1 ORDER BY programme_name'
)->fetchAll(PDO::FETCH_ASSOC);

$cohorts = $pdo->query(
    'SELECT c.cohort_id, c.cohort_code, c.intake_year, c.start_date,
            p.programme_code, p.programme_name
     FROM cohorts c
     JOIN programmes p ON p.programme_id = c.programme_id
     ORDER BY p.programme_name, c.intake_year DESC, c.cohort_code'
)->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Cohorts / Batches - SIRMS';
require_once __DIR__ . '/header.php';
?>

<div class="row justify-content-center my-4">
    <div class="col-lg-9">
        <?php if ($success !== ''): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <div class="card sirms-card mb-4">
            <div class="card-header">
                <h1 class="h5 mb-0"><i class="fa-solid fa-layer-group me-2"></i>Add Cohort / Batch</h1>
            </div>
            <div class="card-body p-4">
                <form method="post">
                    <?php require __DIR__ . '/includes/csrf_field.php'; ?>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="programme_id" class="form-label fw-semibold">Course / Programme</label>
                            <select class="form-select" id="programme_id" name="programme_id" required>
                                <option value="">-- Choose a course --</option>
                                <?php foreach ($programmes as $programme): ?>
                                    <option value="<?= (int) $programme['programme_id'] ?>"
                                        <?= $programmeId === (string) $programme['programme_id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($programme['programme_name'], ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="batch_number" class="form-label fw-semibold">Batch number</label>
                            <input class="form-control" type="text" id="batch_number" name="batch_number"
                                   value="<?= htmlspecialchars($batchNumber, ENT_QUOTES, 'UTF-8') ?>"
                                   placeholder="For example, 2, 4, 7, or Batch 7" required>
                            <div class="form-text">The course code is added automatically.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="intake_year" class="form-label fw-semibold">Intake year</label>
                            <input class="form-control" type="number" id="intake_year" name="intake_year"
                                   min="2000" max="2100" value="<?= htmlspecialchars($intakeYear, ENT_QUOTES, 'UTF-8') ?>"
                                   placeholder="For example, 2026" required>
                        </div>
                        <div class="col-md-6">
                            <label for="start_date" class="form-label fw-semibold">Start date</label>
                            <input class="form-control" type="date" id="start_date" name="start_date"
                                   value="<?= htmlspecialchars($startDate, ENT_QUOTES, 'UTF-8') ?>" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-sirms mt-4">
                        <i class="fa-solid fa-plus me-2"></i>Add Batch
                    </button>
                </form>
            </div>
        </div>

        <div class="card sirms-card">
            <div class="card-header">
                <h2 class="h6 mb-0">Configured Cohorts / Batches</h2>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-striped align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Course</th>
                                <th>Cohort / Batch</th>
                                <th>Intake Year</th>
                                <th>Start Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cohorts as $cohort): ?>
                                <tr>
                                    <td><?= htmlspecialchars($cohort['programme_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($cohort['cohort_code'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= (int) $cohort['intake_year'] ?></td>
                                    <td><?= htmlspecialchars($cohort['start_date'], ENT_QUOTES, 'UTF-8') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
