<!-- SIDEBAR (Displayed ONLY on admin/index.php) -->
<aside class="sidebar">

    <div class="sidebar-brand">
        <h4>Visit Ethiopia</h4>
        <small>Admin Panel</small>
    </div>

    <ul class="sidebar-menu">

        <li>
            <a href="<?= BASE_URL ?>/admin/index.php" class="active">
                <i class="bi bi-speedometer2"></i>
                Dashboard
            </a>
        </li>

        <li>
            <a href="<?= BASE_URL ?>/admin/packages/index.php">
                <i class="bi bi-box-seam"></i>
                Manage Packages
            </a>
        </li>

        <li>
            <a href="<?= BASE_URL ?>/admin/adventures/index.php">
                <i class="bi bi-compass"></i>
                Manage Adventures
            </a>
        </li>

        <li>
            <a href="<?= BASE_URL ?>/admin/destinations/index.php">
                <i class="bi bi-geo-alt"></i>
                Manage Destinations
            </a>
        </li>

        <li>
            <a href="<?= BASE_URL ?>/admin/bookings/index.php">
                <i class="bi bi-calendar-check"></i>
                Manage Bookings
            </a>
        </li>

        <li>
            <a href="<?= BASE_URL ?>/index.php" target="_blank" rel="noopener">
                <i class="bi bi-globe2"></i>
                View Website
            </a>
        </li>

        <li>
            <a href="<?= BASE_URL ?>/admin/logout.php" class="logout-link">
                <i class="bi bi-box-arrow-right"></i>
                Logout
            </a>
        </li>

    </ul>

</aside>
