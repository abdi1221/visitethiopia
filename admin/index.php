<?php
require_once __DIR__ . '/../config/connection.php';
require_once __DIR__ . '/../includes/functions.php';

require_admin_login();

$pageTitle = 'Admin Dashboard';

// Default counters in case a table has not been created yet
$totalPackages = 0;
$totalAdventures = 0;
$totalDestinations = 0;
$totalBookings = 0;

$bookingStats = [
    'Pending' => 0,
    'Confirmed' => 0,
    'Cancelled' => 0,
    'Completed' => 0,
];
$totalRevenue = 0.0;

$recentPackages = [];
$recentAdventures = [];
$recentDestinations = [];
$recentBookings = [];
$dbWarning = '';

try {
    $totalPackages = (int)$dbconnection->query('SELECT COUNT(*) FROM packages')->fetchColumn();
    $totalAdventures = (int)$dbconnection->query('SELECT COUNT(*) FROM adventures')->fetchColumn();

    $recentPackages = $dbconnection->query(
        'SELECT id, title, price, duration, status, created_at
         FROM packages
         ORDER BY created_at DESC, id DESC
         LIMIT 5'
    )->fetchAll();

    $recentAdventures = $dbconnection->query(
        'SELECT id, title, location, difficulty, price, status, created_at
         FROM adventures
         ORDER BY created_at DESC, id DESC
         LIMIT 5'
    )->fetchAll();
} catch (PDOException $e) {
    $dbWarning = 'Some existing tables could not be queried. Please check your database setup.';
}

try {
    $totalDestinations = (int)$dbconnection->query('SELECT COUNT(*) FROM destinations')->fetchColumn();
    $recentDestinations = $dbconnection->query(
        'SELECT id, name, region, status, created_at
         FROM destinations
         ORDER BY created_at DESC, id DESC
         LIMIT 5'
    )->fetchAll();
} catch (PDOException $e) {
    $dbWarning = 'Import database/visit_ethiopia.sql in phpMyAdmin to enable Destinations and Bookings tables.';
}

try {
    $totalBookings = (int)$dbconnection->query('SELECT COUNT(*) FROM bookings')->fetchColumn();

    $statusRows = $dbconnection->query(
        'SELECT booking_status, COUNT(*) AS cnt, COALESCE(SUM(total_price), 0) AS revenue
         FROM bookings
         GROUP BY booking_status'
    )->fetchAll();

    foreach ($statusRows as $row) {
        $st = $row['booking_status'];
        if (isset($bookingStats[$st])) {
            $bookingStats[$st] = (int)$row['cnt'];
        }
        if ($st === 'Confirmed' || $st === 'Completed') {
            $totalRevenue += (float)$row['revenue'];
        }
    }

    $recentBookings = $dbconnection->query(
        'SELECT b.id, b.customer_name, b.travel_date, b.number_of_people,
                b.total_price, b.booking_status, p.title AS package_title
         FROM bookings b
         LEFT JOIN packages p ON p.id = b.package_id
         ORDER BY b.created_at DESC, b.id DESC
         LIMIT 5'
    )->fetchAll();
} catch (PDOException $e) {
    $dbWarning = 'Import database/visit_ethiopia.sql in phpMyAdmin to enable Destinations and Bookings tables.';
}

include __DIR__ . '/header.php';
?>

<!-- DASHBOARD TITLE -->
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h3 class="mb-1">Welcome to Visit Ethiopia</h3>
        <p class="text-muted mb-0">
            Manage packages, adventures, destinations, and bookings from one place.
        </p>
    </div>
    <a href="<?= BASE_URL ?>/index.php" target="_blank" rel="noopener" class="btn btn-outline-success btn-sm">
        <i class="bi bi-box-arrow-up-right"></i> Open Public Website
    </a>
</div>

<?php if ($dbWarning !== ''): ?>
    <div class="alert alert-warning">
        <i class="bi bi-exclamation-triangle me-1"></i> <?= e($dbWarning) ?>
    </div>
<?php endif; ?>

<!-- MAIN STATISTICS CARDS -->
<div class="row g-3 mb-4">

    <div class="col-md-3 col-sm-6">
        <a href="packages/index.php" class="text-decoration-none">
            <div class="card stat-card bg-primary text-white shadow-sm h-100">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-white-50 mb-1">Total Packages</h6>
                        <h2 class="mb-0"><?= $totalPackages ?></h2>
                    </div>
                    <i class="bi bi-box-seam stat-icon"></i>
                </div>
            </div>
        </a>
    </div>

    <div class="col-md-3 col-sm-6">
        <a href="adventures/index.php" class="text-decoration-none">
            <div class="card stat-card bg-success text-white shadow-sm h-100">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-white-50 mb-1">Total Adventures</h6>
                        <h2 class="mb-0"><?= $totalAdventures ?></h2>
                    </div>
                    <i class="bi bi-compass stat-icon"></i>
                </div>
            </div>
        </a>
    </div>

    <div class="col-md-3 col-sm-6">
        <a href="destinations/index.php" class="text-decoration-none">
            <div class="card stat-card bg-warning text-dark shadow-sm h-100">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-dark text-opacity-75 mb-1">Total Destinations</h6>
                        <h2 class="mb-0"><?= $totalDestinations ?></h2>
                    </div>
                    <i class="bi bi-geo-alt stat-icon"></i>
                </div>
            </div>
        </a>
    </div>

    <div class="col-md-3 col-sm-6">
        <a href="bookings/index.php" class="text-decoration-none">
            <div class="card stat-card bg-danger text-white shadow-sm h-100">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-white-50 mb-1">Total Bookings</h6>
                        <h2 class="mb-0"><?= $totalBookings ?></h2>
                    </div>
                    <i class="bi bi-calendar-check stat-icon"></i>
                </div>
            </div>
        </a>
    </div>

</div>

<!-- BOOKING STATISTICS SUMMARY -->
<div class="card shadow-sm mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><i class="bi bi-bar-chart-line me-2 text-primary"></i>Booking Statistics</h5>
        <span class="fw-semibold text-success">
            Confirmed/Completed Revenue: <?= e(format_price($totalRevenue)) ?>
        </span>
    </div>
    <div class="card-body">
        <div class="row g-3 text-center">
            <div class="col-md-3 col-6">
                <div class="border rounded p-3 bg-light">
                    <span class="badge bg-warning text-dark mb-1">Pending</span>
                    <h4 class="mb-0"><?= $bookingStats['Pending'] ?></h4>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="border rounded p-3 bg-light">
                    <span class="badge bg-success mb-1">Confirmed</span>
                    <h4 class="mb-0"><?= $bookingStats['Confirmed'] ?></h4>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="border rounded p-3 bg-light">
                    <span class="badge bg-primary mb-1">Completed</span>
                    <h4 class="mb-0"><?= $bookingStats['Completed'] ?></h4>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="border rounded p-3 bg-light">
                    <span class="badge bg-danger mb-1">Cancelled</span>
                    <h4 class="mb-0"><?= $bookingStats['Cancelled'] ?></h4>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- RECENT PACKAGES & RECENT BOOKINGS -->
<div class="row g-4 mb-4">

    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Recent Packages</h5>
                <a href="packages/index.php" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Package</th>
                                <th>Price</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (!empty($recentPackages)): ?>
                            <?php foreach ($recentPackages as $package): ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold"><?= e($package['title']) ?></div>
                                        <small class="text-muted"><?= e($package['duration']) ?></small>
                                    </td>
                                    <td><?= e(format_price($package['price'])) ?></td>
                                    <td>
                                        <span class="badge <?= $package['status'] === 'active' ? 'bg-success' : 'bg-secondary' ?>">
                                            <?= $package['status'] === 'active' ? 'Active' : 'Inactive' ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="packages/edit.php?id=<?= (int)$package['id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="4" class="text-center text-muted py-3">No packages available yet.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Recent Bookings</h5>
                <a href="bookings/index.php" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Customer</th>
                                <th>Package</th>
                                <th>Total</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (!empty($recentBookings)): ?>
                            <?php foreach ($recentBookings as $booking): ?>
                                <tr>
                                    <td>
                                        <a href="bookings/view.php?id=<?= (int)$booking['id'] ?>" class="text-decoration-none fw-semibold">
                                            <?= e($booking['customer_name']) ?>
                                        </a>
                                        <div class="small text-muted"><?= e($booking['travel_date']) ?> (<?= (int)$booking['number_of_people'] ?> ppl)</div>
                                    </td>
                                    <td><?= e($booking['package_title'] ?? 'Removed Package') ?></td>
                                    <td><?= e(format_price($booking['total_price'])) ?></td>
                                    <td>
                                        <span class="badge <?= booking_status_badge($booking['booking_status']) ?>">
                                            <?= e($booking['booking_status']) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="4" class="text-center text-muted py-3">No bookings yet.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

</div>

<!-- RECENT ADVENTURES & RECENT DESTINATIONS -->
<div class="row g-4">

    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Recent Adventures</h5>
                <a href="adventures/index.php" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Adventure</th>
                                <th>Difficulty</th>
                                <th>Price</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (!empty($recentAdventures)): ?>
                            <?php foreach ($recentAdventures as $adventure): ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold"><?= e($adventure['title']) ?></div>
                                        <small class="text-muted"><?= e($adventure['location']) ?></small>
                                    </td>
                                    <td>
                                        <span class="badge <?= difficulty_badge($adventure['difficulty']) ?>">
                                            <?= e($adventure['difficulty']) ?>
                                        </span>
                                    </td>
                                    <td><?= e(format_price($adventure['price'])) ?></td>
                                    <td>
                                        <span class="badge <?= $adventure['status'] === 'active' ? 'bg-success' : 'bg-secondary' ?>">
                                            <?= $adventure['status'] === 'active' ? 'Active' : 'Inactive' ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="4" class="text-center text-muted py-3">No adventures yet.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Recent Destinations</h5>
                <a href="destinations/index.php" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Destination</th>
                                <th>Region</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (!empty($recentDestinations)): ?>
                            <?php foreach ($recentDestinations as $destination): ?>
                                <tr>
                                    <td class="fw-semibold"><?= e($destination['name']) ?></td>
                                    <td><?= e($destination['region']) ?></td>
                                    <td>
                                        <span class="badge <?= $destination['status'] === 'active' ? 'bg-success' : 'bg-secondary' ?>">
                                            <?= $destination['status'] === 'active' ? 'Active' : 'Inactive' ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="destinations/edit.php?id=<?= (int)$destination['id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="4" class="text-center text-muted py-3">No destinations yet.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

</div>

<?php include __DIR__ . '/footer.php'; ?>
