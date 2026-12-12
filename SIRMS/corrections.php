<?php
// corrections.php - Staff queue for submitted student corrections
require_once __DIR__ . '/includes/require_login.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/require_staff.php';

if ($_SESSION['role'] !== 'Admin' && $_SESSION['role'] !== 'Registration') {
    http_response_code(403);
    exit('Only registration staff or administrators can review corrections.');
}

$sql = 'SELECT c.*, s.student_number, s.full_name
        FROM corrections c
        JOIN students s ON s.student_id = c.student_id
        ORDER BY
            CASE c.status
                WHEN "Submitted" THEN 1
                WHEN "Draft" THEN 2
                ELSE 3
            END,
            c.created_at DESC,
            c.correction_id DESC';
$corrections = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
$statusClasses = [
    'Submitted' => 'submitted',
    'Draft' => 'draft',
    'Approved' => 'approved',
    'Rejected' => 'rejected',
];

$pageTitle = 'Correction Requests - SIRMS';
require_once __DIR__ . '/header.php';

function esc($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>

<style>
    :root {
        --obsidian-950: #0d0d12;
        --obsidian-900: #16161f;
        --obsidian-800: #22202e;
        --plum-deep: #361d32;
        --rose-gold: #d4736c;
        --rose-warm: #e39682;
        --champagne: #f5d5c6;
        --blush-soft: #fdf6f4;
        --ivory-bg: #f7f4f6;
        --ink-dark: #1c1926;
        --ink-muted: #6b6478;
        --border-soft: #ebe1e6;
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
        color: var(--ink-dark);
    }

    .corrections-page {
        padding-top: 30px;
        padding-bottom: 30px;
    }

    .corrections-card {
        overflow: hidden;
        border: 1px solid rgba(212, 115, 108, 0.16) !important;
        border-radius: 20px !important;
        background: #ffffff;
        box-shadow: 0 14px 38px rgba(22, 22, 31, 0.09) !important;
    }

    .corrections-card > .card-header {
        padding: 20px 26px !important;
        border-bottom: 1px solid rgba(245, 213, 198, 0.18) !important;
        background:
            radial-gradient(circle at 88% 20%, rgba(212, 115, 108, 0.22), transparent 42%),
            linear-gradient(120deg, var(--obsidian-950) 0%, var(--obsidian-800) 55%, var(--plum-deep) 100%) !important;
        color: #ffffff;
    }

    .corrections-card .card-header h5 {
        color: #ffffff;
        font-size: 1.08rem;
        font-weight: 700;
        letter-spacing: 0.2px;
    }

    .corrections-card .card-header h5 i {
        color: var(--champagne);
    }

    .request-count {
        padding: 7px 12px;
        border: 1px solid rgba(245, 213, 198, 0.35);
        border-radius: 999px;
        background: rgba(212, 115, 108, 0.18);
        color: var(--champagne);
        font-size: 0.76rem;
        font-weight: 700;
    }

    .corrections-table {
        min-width: 900px;
        color: var(--ink-dark);
    }

    .corrections-table thead th {
        padding: 14px 15px;
        border-bottom: 1px solid var(--border-soft);
        background: #fcf8f8;
        color: var(--ink-muted);
        font-size: 0.72rem;
        font-weight: 800;
        letter-spacing: 0.055em;
        text-transform: uppercase;
        white-space: nowrap;
    }

    .corrections-table tbody td {
        padding: 15px;
        border-color: var(--border-soft);
        vertical-align: middle;
        font-size: 0.88rem;
    }

    .corrections-table tbody tr {
        transition: background-color 0.18s ease;
    }

    .corrections-table tbody tr:hover {
        background: #fff9f7;
    }

    .corrections-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .student-number {
        color: var(--plum-deep);
        font-weight: 800;
    }

    .student-name,
    .no-action {
        color: var(--ink-muted);
    }

    .reason-cell {
        min-width: 150px;
        max-width: 260px;
        color: var(--ink-muted);
        line-height: 1.5;
        overflow-wrap: anywhere;
    }

    .status-badge {
        display: inline-flex;
        align-items: center;
        padding: 6px 10px;
        border: 1px solid transparent;
        border-radius: 999px;
        font-size: 0.72rem;
        font-weight: 800;
        white-space: nowrap;
    }

    .status-submitted {
        border-color: rgba(212, 115, 108, 0.28);
        background: #fbe9e6;
        color: #8c3c42;
    }

    .status-draft {
        border-color: #e4dfe2;
        background: #f3f0f2;
        color: #625968;
    }

    .status-approved {
        border-color: #c9e2d4;
        background: #e9f4ed;
        color: #346448;
    }

    .status-rejected,
    .status-neutral {
        border-color: #ead0d4;
        background: #f8ecee;
        color: #81404a;
    }

    .btn-correction-approve,
    .btn-correction-reject {
        border-radius: 9px;
        padding: 6px 11px;
        font-size: 0.76rem;
        font-weight: 700;
        transition: all 0.2s ease;
    }

    .btn-correction-approve {
        border: 1px solid transparent;
        background: linear-gradient(115deg, #b84b59 0%, var(--rose-gold) 55%, var(--rose-warm) 100%);
        color: #ffffff;
    }

    .btn-correction-approve:hover {
        box-shadow: 0 5px 13px rgba(184, 75, 89, 0.24);
        color: #ffffff;
        transform: translateY(-1px);
    }

    .btn-correction-reject {
        border: 1px solid #e2c5ca;
        background: #ffffff;
        color: #75434b;
    }

    .btn-correction-reject:hover {
        border-color: var(--rose-gold);
        background: #fff4f1;
        color: #6b3039;
    }

    .corrections-alert {
        border: 1px solid var(--border-soft);
        border-radius: 14px;
        box-shadow: 0 8px 22px rgba(22, 22, 31, 0.06);
    }

    .corrections-empty {
        padding: 56px 20px;
        color: var(--ink-muted);
        text-align: center;
    }

    .corrections-empty i {
        display: block;
        margin-bottom: 12px;
        color: var(--rose-gold);
        font-size: 2rem;
    }

    @media (max-width: 575.98px) {
        .corrections-page {
            padding-top: 18px;
            padding-bottom: 22px;
        }

        .corrections-card > .card-header {
            padding: 17px 18px !important;
        }

        .corrections-table {
            min-width: 820px;
        }
    }
</style>

<div class="row justify-content-center corrections-page">
    <div class="col-lg-11">
        <?php if (isset($_GET['approved'])): ?>
            <div class="alert alert-success corrections-alert">Correction approved and the student record updated.</div>
        <?php elseif (isset($_GET['rejected'])): ?>
            <div class="alert alert-warning corrections-alert">Correction rejected.</div>
        <?php endif; ?>

        <div class="card corrections-card mb-5">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fa-solid fa-file-circle-check me-2"></i>Correction Requests</h5>
                <span class="request-count"><?= count($corrections) ?> request(s)</span>
            </div>
            <div class="card-body p-0">
                <?php if (empty($corrections)): ?>
                    <div class="corrections-empty">
                        <i class="fa-solid fa-inbox" aria-hidden="true"></i>
                        <div>No correction requests found.</div>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0 corrections-table">
                            <thead>
                                <tr>
                                    <th>Student</th>
                                    <th>Field</th>
                                    <th>Current</th>
                                    <th>Requested</th>
                                    <th>Reason</th>
                                    <th>Status</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($corrections as $row): ?>
                                    <tr>
                                        <td>
                                            <strong class="student-number"><?= esc($row['student_number']) ?></strong><br>
                                            <span class="small student-name"><?= esc($row['full_name']) ?></span>
                                        </td>
                                        <td><?= esc(ucwords(str_replace('_', ' ', $row['field_name']))) ?></td>
                                        <td><?= esc($row['old_value']) ?></td>
                                        <td class="fw-bold"><?= esc($row['new_value']) ?></td>
                                        <td class="reason-cell"><?= esc($row['reason']) ?></td>
                                        <td>
                                            <span class="status-badge status-<?= esc($statusClasses[$row['status']] ?? 'neutral') ?>">
                                                <?= esc($row['status']) ?>
                                            </span>
                                        </td>
                                        <td class="text-end">
                                            <?php if ($row['status'] === 'Submitted'): ?>
                                                <form action="review_correction.php" method="post" class="d-inline">
                                                    <?php include __DIR__ . '/includes/csrf_field.php'; ?>
                                                    <input type="hidden" name="id" value="<?= (int) $row['correction_id'] ?>">
                                                    <button type="submit" name="action" value="approve" class="btn-correction-approve">
                                                        Approve
                                                    </button>
                                                    <button type="submit" name="action" value="reject" class="btn-correction-reject">
                                                        Reject
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <span class="no-action small">No action</span>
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
