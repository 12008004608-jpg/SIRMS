<?php
require_once __DIR__ . '/includes/require_staff.php';

$pageTitle = 'Search Student - SIRMS';
require_once __DIR__ . '/header.php';
?>

<div class="row justify-content-center live-search-page">
    <div class="col-lg-10">
        <div class="card sirms-card">
            <div class="card-header">
                <h1 class="h5 mb-0"><i class="fa-solid fa-magnifying-glass me-2"></i>Search Student</h1>
            </div>
            <div class="card-body p-4">
                <p class="search-description">Find a registered student by student number or name.</p>
                <label for="q" class="form-label fw-bold">Student number or name</label>
                <input type="search" class="form-control mb-3" id="q" autocomplete="off"
                       placeholder="Type a student number or part of a name">
                <p id="message" class="search-status" role="status" aria-live="polite">Start typing to search.</p>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr><th>Student Number</th><th>Full Name</th></tr>
                        </thead>
                        <tbody id="results"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .live-search-page {
        padding-top: 30px;
        padding-bottom: 30px;
    }

    .search-description {
        margin-bottom: 20px;
        color: #6b6478;
    }

    .search-status {
        padding: 10px 13px;
        border-left: 3px solid #d4736c;
        border-radius: 0 10px 10px 0;
        background: #fdf6f4;
        color: #6b6478;
        font-size: 0.88rem;
    }

    #results:empty {
        display: none;
    }

    @media (max-width: 575.98px) {
        .live-search-page {
            padding-top: 18px;
            padding-bottom: 22px;
        }
    }
</style>

<script src="js/live_search.js"></script>
<?php require_once __DIR__ . '/footer.php'; ?>
