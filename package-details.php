<?php
require_once __DIR__ . '/config/connection.php';
require_once __DIR__ . '/includes/functions.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id <= 0) {
    header('Location: packages.php');
    exit();
}

$stmt = $dbconnection->prepare("SELECT * FROM packages WHERE id = :id AND status = 'active'");
$stmt->execute([':id' => $id]);
$package = $stmt->fetch();

if (!$package) {
    $pageTitle = 'Package Not Found | Visit Ethiopia';
    include __DIR__ . '/includes/public_header.php';
    echo '<div class="container py-5"><div class="alert alert-warning">This package is no longer available. <a href="packages.php">Browse all packages</a>.</div></div>';
    include __DIR__ . '/includes/public_footer.php';
    exit();
}

// Load linked destinations and adventures via junction tables
$linkedDestinations = [];
$linkedAdventures = [];

try {
    $dStmt = $dbconnection->prepare(
        "SELECT d.*
         FROM destinations d
         INNER JOIN package_destinations pd ON pd.destination_id = d.id
         WHERE pd.package_id = :pid AND d.status = 'active'
         ORDER BY d.name ASC"
    );
    $dStmt->execute([':pid' => $id]);
    $linkedDestinations = $dStmt->fetchAll();
} catch (PDOException $e) {}

try {
    $aStmt = $dbconnection->prepare(
        "SELECT a.*
         FROM adventures a
         INNER JOIN package_adventures pa ON pa.adventure_id = a.id
         WHERE pa.package_id = :pid AND a.status = 'active'
         ORDER BY a.title ASC"
    );
    $aStmt->execute([':pid' => $id]);
    $linkedAdventures = $aStmt->fetchAll();
} catch (PDOException $e) {}

$img = upload_url($package['image'] ?? '', 'packages') ?: placeholder_image($package['title']);
$pageTitle = $package['title'] . ' | Visit Ethiopia';
include __DIR__ . '/includes/public_header.php';
?>

<section class="py-5">
    <div class="container">
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item"><a href="packages.php">Packages</a></li>
                <li class="breadcrumb-item active"><?= e($package['title']) ?></li>
            </ol>
        </nav>

        <div class="row g-4">
            <div class="col-lg-8">
                <img src="<?= e($img) ?>" class="detail-hero-img shadow-sm mb-4" alt="<?= e($package['title']) ?>">
                <h1 class="section-title mb-3"><?= e($package['title']) ?></h1>
                <p class="lead" style="white-space:pre-line;font-size:1.05rem;line-height:1.8;">
                    <?= e($package['description']) ?>
                </p>

                <?php if (!empty($linkedDestinations)): ?>
                    <hr class="my-4">
                    <h4 class="section-title mb-3"><i class="bi bi-geo-alt me-1"></i>Included Destinations</h4>
                    <div class="row g-3">
                        <?php foreach ($linkedDestinations as $dest): ?>
                            <div class="col-md-6">
                                <div class="card border h-100">
                                    <div class="card-body">
                                        <h6 class="fw-bold mb-1"><?= e($dest['name']) ?></h6>
                                        <small class="text-muted d-block mb-2"><?= e($dest['region']) ?></small>
                                        <p class="small mb-2"><?= e(excerpt($dest['description'], 80)) ?></p>
                                        <a href="destination-details.php?id=<?= (int)$dest['id'] ?>" class="small text-success fw-semibold">View destination &rarr;</a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($linkedAdventures)): ?>
                    <hr class="my-4">
                    <h4 class="section-title mb-3"><i class="bi bi-compass me-1"></i>Included Adventures</h4>
                    <div class="row g-3">
                        <?php foreach ($linkedAdventures as $adv): ?>
                            <div class="col-md-6">
                                <div class="card border h-100">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <h6 class="fw-bold mb-0"><?= e($adv['title']) ?></h6>
                                            <span class="badge <?= difficulty_badge($adv['difficulty']) ?>"><?= e($adv['difficulty']) ?></span>
                                        </div>
                                        <small class="text-muted d-block mb-2"><?= e($adv['location']) ?> &bull; <?= e($adv['duration']) ?></small>
                                        <a href="adventure-details.php?id=<?= (int)$adv['id'] ?>" class="small text-success fw-semibold">View adventure &rarr;</a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="col-lg-4">
                <div class="card shadow-sm border-0 sticky-top" style="top:90px;">
                    <div class="card-body p-4">
                        <span class="text-muted small d-block">Price per person</span>
                        <h2 class="text-success fw-bold mb-3"><?= e(format_price($package['price'])) ?></h2>
                        <ul class="list-unstyled small d-grid gap-2 mb-4">
                            <li><i class="bi bi-clock text-success me-2"></i><strong>Duration:</strong> <?= e($package['duration']) ?></li>
                            <li><i class="bi bi-geo-alt text-success me-2"></i><strong>Destinations:</strong> <?= count($linkedDestinations) ?></li>
                            <li><i class="bi bi-compass text-success me-2"></i><strong>Adventures:</strong> <?= count($linkedAdventures) ?></li>
                            <li><i class="bi bi-check-circle text-success me-2"></i>Instant online booking request</li>
                        </ul>
                        <a href="booking.php?package_id=<?= (int)$package['id'] ?>" class="btn btn-success btn-lg w-100 mb-2">
                            <i class="bi bi-calendar-check me-1"></i> Book This Package
                        </a>
                        <a href="packages.php" class="btn btn-outline-secondary w-100">Back to Packages</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/public_footer.php'; ?>
