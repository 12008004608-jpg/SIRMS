</div> <!-- Close .container from header.php -->
</main> <!-- Close main -->

<!-- ==========================================
     SIRMS MIDNIGHT OBSIDIAN & ROSE-GOLD FOOTER
========================================== -->

<footer class="pt-4 pb-3 mt-auto border-top border-2 sirms-footer">

    <div class="container">

        <div class="row gy-4">

            <!-- ==================================
                 COLUMN 1: SYSTEM DETAILS
            =================================== -->
            <div class="col-md-4">

                <div class="d-flex align-items-center gap-2 mb-3">
                    <i class="fa-solid fa-graduation-cap fs-4 footer-icon"></i>
                    <h5 class="mb-0 text-uppercase fw-bold text-white">
                        SIRMS Portal
                    </h5>
                </div>

                <p class="small mb-0 footer-description">
                    Student Information and Registration Management System —
                    providing streamlined digital profile registration,
                    academic record verification, and administrative handling.
                </p>

            </div>

            <!-- ==================================
                 COLUMN 2: QUICK NAVIGATION
            =================================== -->
            <div class="col-md-3 offset-md-1">

                <h6 class="text-uppercase fw-bold mb-3 footer-heading">
                    Quick Navigation
                </h6>

                <ul class="list-unstyled small mb-0">
                    <li class="mb-2">
                        <a href="index.php" class="footer-link">
                            <i class="fa-solid fa-angle-right me-2 footer-icon"></i>
                            Home
                        </a>
                    </li>

                    <li class="mb-2">
                        <a href="search.php" class="footer-link">
                            <i class="fa-solid fa-angle-right me-2 footer-icon"></i>
                            Add Student
                        </a>
                    </li>

                    <li class="mb-2">
                        <a href="courses.php" class="footer-link">
                            <i class="fa-solid fa-angle-right me-2 footer-icon"></i>
                            Course Catalogue
                        </a>
                    </li>

                    <li class="mb-2">
                        <a href="notices.php" class="footer-link">
                            <i class="fa-solid fa-angle-right me-2 footer-icon"></i>
                            Notices
                        </a>
                    </li>

                    <li class="mb-2">
                        <a href="contact.php" class="footer-link">
                            <i class="fa-solid fa-angle-right me-2 footer-icon"></i>
                            Contact Support
                        </a>
                    </li>
                </ul>

            </div>

            <!-- ==================================
                 COLUMN 3: HELP DESK
            =================================== -->
            <div class="col-md-4">

                <h6 class="text-uppercase fw-bold mb-3 footer-heading">
                    Registration Help Desk
                </h6>

                <p class="small mb-2 footer-description">
                    <i class="fa-solid fa-building me-2 footer-icon"></i>
                    Academic Affairs Office
                </p>

                <p class="small mb-2 footer-description">
                    <i class="fa-solid fa-envelope me-2 footer-icon"></i>
                    registration@sirms.edu
                </p>

                <p class="small mb-2 footer-description">
                    <i class="fa-solid fa-phone me-2 footer-icon"></i>
                    +975-2-321000
                </p>

                <p class="small mb-0 footer-description">
                    <i class="fa-solid fa-shield-halved me-2 footer-icon"></i>
                    Server-Validated System
                </p>

            </div>

        </div>

        <!-- ==================================
             FOOTER DIVIDER
        =================================== -->
        <hr class="my-4 footer-divider">

        <!-- ==================================
             COPYRIGHT SECTION
        =================================== -->
        <div class="row align-items-center gy-2">

            <div class="col-md-6 text-center text-md-start">
                <p class="small mb-0 footer-bottom-text">
                    &copy; <?= date('Y') ?>
                    <strong class="text-white">
                        Student Information and Registration Management System
                    </strong>.
                    All rights reserved.
                </p>
            </div>

            <div class="col-md-6 text-center text-md-end">
                <p class="small mb-0 footer-bottom-text">
                    Full Stack Web Development | DIT
                </p>
            </div>

        </div>

    </div>

</footer>

<!-- ==========================================
     FOOTER CUSTOM CSS
========================================== -->
<style>
.sirms-footer {
    background:
        radial-gradient(circle at 12% 15%, rgba(212, 115, 108, 0.20), transparent 40%),
        linear-gradient(120deg, #0d0d12 0%, #22202e 55%, #361d32 100%);
    border-color: rgba(212, 115, 108, 0.55) !important;
    color: #ffffff;
}

/* Footer links */
.footer-link {
    color: rgba(255, 255, 255, 0.78);
    text-decoration: none;
    display: inline-block;
    transition: all 0.25s ease;
}

.footer-link:hover {
    color: #f5d5c6;
    padding-left: 6px;
}

/* Footer icons */
.footer-icon {
    color: #e39682;
}

/* Footer headings */
.footer-heading {
    color: #f5d5c6;
    font-size: 0.85rem;
    letter-spacing: 0.7px;
}

/* Footer descriptions */
.footer-description {
    color: rgba(255, 255, 255, 0.75);
    line-height: 1.7;
}

/* Divider */
.footer-divider {
    border-color: rgba(245, 213, 198, 0.25);
    opacity: 1;
}

/* Bottom copyright text */
.footer-bottom-text {
    color: rgba(255, 255, 255, 0.68);
    line-height: 1.7;
}

/* Responsive design */
@media (max-width: 768px) {
    .sirms-footer {
        text-align: left;
    }

    .footer-bottom-text {
        font-size: 12px;
    }
}
</style>

<!-- ==========================================
     BOOTSTRAP 5 JAVASCRIPT
========================================== -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>