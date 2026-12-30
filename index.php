<?php
require_once __DIR__ . '/config/connection.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Visit Ethiopia | Explore the Land of Origins';

$packages = [];
$adventures = [];
$destinations = [];

try {
    $packages = $dbconnection->query(
        "SELECT * FROM packages WHERE status = 'active' ORDER BY created_at DESC LIMIT 6"
    )->fetchAll();
} catch (PDOException $e) {}

try {
    $adventures = $dbconnection->query(
        "SELECT * FROM adventures WHERE status = 'active' ORDER BY created_at DESC LIMIT 3"
    )->fetchAll();
} catch (PDOException $e) {}

try {
    $destinations = $dbconnection->query(
        "SELECT * FROM destinations WHERE status = 'active' ORDER BY created_at DESC LIMIT 4"
    )->fetchAll();
} catch (PDOException $e) {}

include __DIR__ . '/includes/public_header.php';
?>

<!-- HERO SECTION -->
<section class="hero-section">
    <div class="container">
        <div class="row align-items-center g-4">
            <div class="col-lg-8">
                <span class="hero-eyebrow d-inline-block mb-2">Land of Origins</span>
                <h1 class="display-4 fw-bold mb-3">Discover the Timeless Beauty of Ethiopia</h1>
                <p class="lead text-white-75 mb-4">
                    Explore UNESCO heritage sites, trek breathtaking mountain ranges, experience vibrant cultures,
                    and book curated tour packages with confidence.
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="packages.php" class="btn btn-ve-gold btn-lg px-4">
                        Explore Packages
                    </a>
                    <a href="booking.php" class="btn btn-outline-light btn-lg px-4">
                        Book Your Trip
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- FEATURED TOUR PACKAGES -->
<section class="py-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-end mb-4">
            <div>
                <h2 class="section-title mb-1">Featured Tour Packages</h2>
                <p class="text-muted mb-0">Handcrafted Ethiopian journeys ready for booking.</p>
            </div>
            <a href="packages.php" class="btn btn-outline-success btn-sm">View All Packages</a>
        </div>

        <div class="row g-4">
            <?php if (!empty($packages)): ?>
                <?php foreach ($packages as $package): ?>
                    <?php
                    $img = upload_url($package['image'] ?? '', 'packages') ?: placeholder_image($package['title']);
                    ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card tour-card">
                            <img src="<?= e($img) ?>" class="tour-card-img" alt="<?= e($package['title']) ?>">
                            <div class="card-body d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <h5 class="card-title mb-0"><?= e($package['title']) ?></h5>
                                    <span class="price-tag ms-2"><?= e(format_price($package['price'])) ?></span>
                                </div>
                                <p class="text-muted small mb-2">
                                    <i class="bi bi-clock me-1"></i><?= e($package['duration']) ?>
                                </p>
                                <p class="card-text small text-secondary flex-grow-1">
                                    <?= e(excerpt($package['description'], 110)) ?>
                                </p>
                                <div class="d-flex gap-2 mt-3">
                                    <a href="package-details.php?id=<?= (int)$package['id'] ?>" class="btn btn-outline-success btn-sm flex-grow-1">
                                        View Details
                                    </a>
                                    <a href="booking.php?package_id=<?= (int)$package['id'] ?>" class="btn btn-success btn-sm flex-grow-1">
                                        Book Now
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="alert alert-light border text-center py-4">
                        Active tour packages will appear here once added from the admin dashboard.
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- POPULAR DESTINATIONS -->
<section class="py-5 bg-white">
    <div class="container">
        <div class="d-flex justify-content-between align-items-end mb-4">
            <div>
                <h2 class="section-title mb-1">Top Destinations</h2>
                <p class="text-muted mb-0">Iconic places across Ethiopia waiting to be explored.</p>
            </div>
            <a href="destinations.php" class="btn btn-outline-success btn-sm">View All Destinations</a>
        </div>

        <div class="row g-4">
            <?php if (!empty($destinations)): ?>
                <?php foreach ($destinations as $destination): ?>
                    <?php
                    $img = upload_url($destination['image'] ?? '', 'destinations') ?: placeholder_image($destination['name']);
                    ?>
                    <div class="col-md-6 col-lg-3">
                        <div class="card tour-card">
                            <img src="<?= e($img) ?>" class="tour-card-img" style="height:175px;" alt="<?= e($destination['name']) ?>">
                            <div class="card-body d-flex flex-column">
                                <span class="badge bg-warning text-dark align-self-start mb-2">
                                    <i class="bi bi-geo-alt me-1"></i><?= e($destination['region']) ?>
                                </span>
                                <h5 class="card-title mb-2"><?= e($destination['name']) ?></h5>
                                <p class="card-text small text-secondary flex-grow-1">
                                    <?= e(excerpt($destination['description'], 85)) ?>
                                </p>
                                <a href="destination-details.php?id=<?= (int)$destination['id'] ?>" class="btn btn-outline-success btn-sm mt-2">
                                    Explore
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="alert alert-light border text-center py-4">
                        Active destinations will appear here once added from the admin dashboard.
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- FEATURED ADVENTURES -->
<section class="py-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-end mb-4">
            <div>
                <h2 class="section-title mb-1">Thrilling Adventures</h2>
                <p class="text-muted mb-0">Trek, climb, and explore Ethiopia's wildest landscapes.</p>
            </div>
            <a href="adventures.php" class="btn btn-outline-success btn-sm">View All Adventures</a>
        </div>

        <div class="row g-4">
            <?php if (!empty($adventures)): ?>
                <?php foreach ($adventures as $adventure): ?>
                    <?php
                    $img = upload_url($adventure['image'] ?? '', 'adventures') ?: placeholder_image($adventure['title']);
                    ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card tour-card">
                            <img src="<?= e($img) ?>" class="tour-card-img" alt="<?= e($adventure['title']) ?>">
                            <div class="card-body d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="badge <?= difficulty_badge($adventure['difficulty']) ?>">
                                        <?= e($adventure['difficulty']) ?>
                                    </span>
                                    <span class="price-tag"><?= e(format_price($adventure['price'])) ?></span>
                                </div>
                                <h5 class="card-title"><?= e($adventure['title']) ?></h5>
                                <p class="text-muted small mb-2">
                                    <i class="bi bi-geo-alt me-1"></i><?= e($adventure['location']) ?>
                                    &nbsp;|&nbsp;
                                    <i class="bi bi-clock me-1"></i><?= e($adventure['duration']) ?>
                                </p>
                                <p class="card-text small text-secondary flex-grow-1">
                                    <?= e(excerpt($adventure['description'], 100)) ?>
                                </p>
                                <a href="adventure-details.php?id=<?= (int)$adventure['id'] ?>" class="btn btn-outline-success btn-sm mt-2">
                                    View Adventure
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="alert alert-light border text-center py-4">
                        Active adventures will appear here once added from the admin dashboard.
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/public_footer.php'; ?>
