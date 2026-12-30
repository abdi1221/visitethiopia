<?php
require_once __DIR__ . '/config/connection.php';
require_once __DIR__ . '/includes/functions.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id <= 0) {
    header('Location: destinations.php');
    exit();
}

$destination = null;
try {
    $stmt = $dbconnection->prepare("SELECT * FROM destinations WHERE id = :id AND status = 'active'");
    $stmt->execute([':id' => $id]);
    $destination = $stmt->fetch();
} catch (PDOException $e) {}

if (!$destination) {
    $pageTitle = 'Destination Not Found | Visit Ethiopia';
    include __DIR__ . '/includes/public_header.php';
    echo '<div class="container py-5"><div class="alert alert-warning">This destination is not available. <a href="destinations.php">Browse all destinations</a>.</div></div>';
    include __DIR__ . '/includes/public_footer.php';
    exit();
}

$relatedPackages = [];
try {
    $pStmt = $dbconnection->prepare(
        "SELECT p.*
         FROM packages p
         INNER JOIN package_destinations pd ON pd.package_id = p.id
         WHERE pd.destination_id = :did AND p.status = 'active'
         ORDER BY p.title ASC"
    );
    $pStmt->execute([':did' => $id]);
    $relatedPackages = $pStmt->fetchAll();
} catch (PDOException $e) {}

$img = upload_url($destination['image'] ?? '', 'destinations') ?: placeholder_image($destination['name']);
$pageTitle = $destination['name'] . ' | Visit Ethiopia';
include __DIR__ . '/includes/public_header.php';
?>

<section class="py-5">
    <div class="container">
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item"><a href="destinations.php">Destinations</a></li>
                <li class="breadcrumb-item active"><?= e($destination['name']) ?></li>
            </ol>
        </nav>

        <div class="row g-4">
            <div class="col-lg-8">
                <img src="<?= e($img) ?>" class="detail-hero-img shadow-sm mb-4" alt="<?= e($destination['name']) ?>">
                <span class="badge bg-warning text-dark mb-2 fs-6">
                    <i class="bi bi-geo-alt me-1"></i><?= e($destination['region']) ?>
                </span>
                <h1 class="section-title mb-3"><?= e($destination['name']) ?></h1>
                <p style="white-space:pre-line;line-height:1.8;font-size:1.05rem;">
                    <?= e($destination['description']) ?>
                </p>

                <?php if (!empty($relatedPackages)): ?>
                    <hr class="my-4">
                    <h4 class="section-title mb-3">Tour Packages Visiting <?= e($destination['name']) ?></h4>
                    <div class="row g-3">
                        <?php foreach ($relatedPackages as $pkg): ?>
                            <div class="col-md-6">
                                <div class="card border h-100">
                                    <div class="card-body d-flex flex-column">
                                        <h6 class="fw-bold mb-1"><?= e($pkg['title']) ?></h6>
                                        <p class="small text-muted mb-2"><?= e($pkg['duration']) ?> &bull; <?= e(format_price($pkg['price'])) ?></p>
                                        <div class="mt-auto d-flex gap-2">
                                            <a href="package-details.php?id=<?= (int)$pkg['id'] ?>" class="btn btn-outline-success btn-sm flex-grow-1">Details</a>
                                            <a href="booking.php?package_id=<?= (int)$pkg['id'] ?>" class="btn btn-success btn-sm flex-grow-1">Book</a>
                                        </div>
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
                        <h5 class="section-title mb-3">Plan Your Visit</h5>
                        <p class="small text-muted">
                            Ready to experience <?= e($destination['name']) ?> in the <?= e($destination['region']) ?> region?
                            Choose one of our curated packages or contact our team.
                        </p>
                        <a href="packages.php" class="btn btn-success w-100 mb-2">Browse Tour Packages</a>
                        <a href="booking.php" class="btn btn-outline-success w-100 mb-2">Book Now</a>
                        <a href="destinations.php" class="btn btn-outline-secondary w-100">Back to Destinations</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/public_footer.php'; ?>
