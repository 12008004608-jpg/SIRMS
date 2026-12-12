<?php
require_once __DIR__ . '/includes/require_staff.php';

$pageTitle = 'Student and Corrections Report - SIRMS';
require_once __DIR__ . '/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-10">
        <div class="card sirms-card">
            <div class="card-header">
                <h1 class="h5 mb-0"><i class="fa-solid fa-chart-column me-2"></i>SIRMS Report</h1>
            </div>
            <div class="card-body p-4">
                <div class="report-total-card mb-4">
                    <span class="report-total-label">Total students</span>
                    <strong class="report-total-value" id="total" aria-live="polite">Loading…</strong>
                    <small>Student profiles in SIRMS</small>
                </div>

                <section class="report-chart-panel">
                    <h2><i class="fa-solid fa-graduation-cap me-2"></i>Students by programme</h2>
                    <div id="by-programme" class="chart" aria-live="polite"></div>
                </section>

                <section class="report-chart-panel">
                    <h2><i class="fa-solid fa-users me-2"></i>Students by cohort / batch</h2>
                    <div id="by-cohort" class="chart" aria-live="polite"></div>
                </section>

                <section class="report-chart-panel">
                    <h2><i class="fa-solid fa-file-circle-check me-2"></i>Corrections by status</h2>
                    <div id="by-status" class="chart" aria-live="polite"></div>
                </section>

                <div class="d-flex align-items-center gap-3 mt-4">
                    <button type="button" class="btn btn-sirms" id="refresh">Refresh</button>
                    <span id="message" class="report-message" role="status" aria-live="polite"></span>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .report-total-card {
        display: flex;
        flex-direction: column;
        gap: 4px;
        width: min(100%, 300px);
        padding: 18px 20px;
        border: 1px solid rgba(212, 115, 108, 0.18);
        border-radius: 16px;
        background: linear-gradient(145deg, #ffffff 0%, #fdf6f4 100%);
        box-shadow: 0 8px 22px rgba(22, 22, 31, 0.06);
    }

    .report-total-label {
        color: #6b6478;
        font-size: 0.8rem;
        font-weight: 700;
    }

    .report-total-value {
        width: fit-content;
        background: linear-gradient(120deg, #16161f, #361d32, #d4736c);
        background-clip: text;
        -webkit-background-clip: text;
        color: transparent;
        -webkit-text-fill-color: transparent;
        font-size: 2rem;
        line-height: 1.2;
    }

    .report-total-card small,
    .report-message {
        color: #6b6478;
    }

    .report-chart-panel {
        margin-top: 18px;
        padding: 20px;
        border: 1px solid #ebe1e6;
        border-radius: 16px;
        background: linear-gradient(145deg, #ffffff 0%, #fdf6f4 100%);
    }

    .report-chart-panel h2 {
        margin: 0 0 16px;
        padding-bottom: 12px;
        border-bottom: 1px solid #ebe1e6;
        color: #22202e;
        font-size: 1rem;
        font-weight: 700;
    }

    .report-chart-panel h2 i {
        color: #d4736c;
    }

    .chart {
        max-width: 760px;
        color: #6b6478;
    }

    .bar-row {
        display: grid;
        grid-template-columns: minmax(8rem, 11rem) minmax(0, 1fr) auto;
        align-items: center;
        gap: 12px;
        margin: 10px 0;
    }

    .bar-label {
        color: #1c1926;
        font-size: 0.84rem;
        overflow-wrap: anywhere;
    }

    .bar {
        height: 13px;
        min-width: 2px;
        border-radius: 999px;
        background: linear-gradient(115deg, #b84b59 0%, #d4736c 55%, #e39682 100%);
        box-shadow: 0 3px 9px rgba(184, 75, 89, 0.18);
        transition: width 0.35s ease;
    }

    .bar-value {
        min-width: 1.5rem;
        color: #361d32;
        font-weight: 800;
        text-align: right;
    }

    @media (max-width: 575.98px) {
        .report-chart-panel {
            padding: 16px;
        }

        .bar-row {
            grid-template-columns: minmax(6rem, 8rem) minmax(0, 1fr) auto;
            gap: 8px;
        }
    }
</style>

<script src="js/report.js"></script>
<?php require_once __DIR__ . '/footer.php'; ?>
