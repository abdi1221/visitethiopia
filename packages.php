<?php
require_once __DIR__ . '/config/connection.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Tour Packages | Visit Ethiopia';
$search = trim($_GET['search'] ?? '');
$packages = [];

try {
    if ($search !== '') {
        $stmt = $dbconnection->prepare(
            "SELECT * FROM packages
             WHERE status = 'active' AND (title LIKE :s1 OR description LIKE :s2 OR duration LIKE :s3)
             ORDER BY created_at DESC"
        );
        $like = '%' . $search . '%';
        $stmt->execute([
            ':s1' => $like,
            ':s2' => $like,
            ':s3' => $like,
        ]);
        $packages = $stmt->fetchAll();
    } else {
        $packages = $dbconnection->query(
            "SELECT * FROM packages WHERE status = 'active' ORDER BY created_at DESC"
        )->fetchAll();
    }
} catch (PDOException $e) {}

include __DIR__ . '/includes/public_header.php';
?>

<section class="page-banner">
    <div class="container">
        <h1 class="fw-bold mb-2">Tour Packages</h1>
        <p class="mb-0 text-white-75">Explore all available Ethiopia tour packages and book your next journey.</p>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <form method="GET" class="row g-2 mb-4">
            <div class="col-md-9">
                <input type="text" name="search" class="form-control"
                       placeholder="Search packages by name, destination, or duration..."
                       value="<?= e($search) ?>">
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-success flex-grow-1">Search</button>
                <?php if ($search !== ''): ?>
                    <a href="packages.php" class="btn btn-outline-secondary">Reset</a>
                <?php endif; ?>
            </div>
        </form>

        <div class="row g-4">
            <?php if (!empty($packages)): ?>
                <?php foreach ($packages as $package): ?>
                    <?php $img = upload_url($package['image'] ?? '', 'packages') ?: placeholder_image($package['title']); ?>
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
                                    <?= e(excerpt($package['description'], 125)) ?>
                                </p>
                                <div class="d-flex gap-2 mt-3">
                                    <a href="package-details.php?id=<?= (int)$package['id'] ?>" class="btn btn-outline-success btn-sm flex-grow-1">
                                        Details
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
                    <div class="alert alert-light border text-center py-5">
                        <h5>No tour packages found</h5>
                        <p class="text-muted mb-0">Try another search or check back soon for new packages.</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/public_footer.php'; ?>
