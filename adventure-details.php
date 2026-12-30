<?php
require_once __DIR__ . '/config/connection.php';
require_once __DIR__ . '/includes/functions.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id <= 0) {
    header('Location: adventures.php');
    exit();
}

$stmt = $dbconnection->prepare("SELECT * FROM adventures WHERE id = :id AND status = 'active'");
$stmt->execute([':id' => $id]);
$adventure = $stmt->fetch();

if (!$adventure) {
    $pageTitle = 'Adventure Not Found | Visit Ethiopia';
    include __DIR__ . '/includes/public_header.php';
    echo '<div class="container py-5"><div class="alert alert-warning">This adventure is not available. <a href="adventures.php">Browse all adventures</a>.</div></div>';
    include __DIR__ . '/includes/public_footer.php';
    exit();
}

// Find packages that include this adventure
$relatedPackages = [];
try {
    $pStmt = $dbconnection->prepare(
        "SELECT p.*
         FROM packages p
         INNER JOIN package_adventures pa ON pa.package_id = p.id
         WHERE pa.adventure_id = :aid AND p.status = 'active'
         ORDER BY p.title ASC"
    );
    $pStmt->execute([':aid' => $id]);
    $relatedPackages = $pStmt->fetchAll();
} catch (PDOException $e) {}

$img = upload_url($adventure['image'] ?? '', 'adventures') ?: placeholder_image($adventure['title']);
$pageTitle = $adventure['title'] . ' | Visit Ethiopia';
include __DIR__ . '/includes/public_header.php';
?>

<section class="py-5">
    <div class="container">
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                <li class="breadcrumb-item"><a href="adventures.php">Adventures</a></li>
                <li class="breadcrumb-item active"><?= e($adventure['title']) ?></li>
            </ol>
        </nav>

        <div class="row g-4">
            <div class="col-lg-8">
                <img src="<?= e($img) ?>" class="detail-hero-img shadow-sm mb-4" alt="<?= e($adventure['title']) ?>">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="badge <?= difficulty_badge($adventure['difficulty']) ?> fs-6">
                        <?= e($adventure['difficulty']) ?>
                    </span>
                    <span class="text-muted"><i class="bi bi-geo-alt me-1"></i><?= e($adventure['location']) ?></span>
                </div>
                <h1 class="section-title mb-3"><?= e($adventure['title']) ?></h1>
                <p style="white-space:pre-line;line-height:1.8;font-size:1.05rem;">
                    <?= e($adventure['description']) ?>
                </p>

                <?php if (!empty($relatedPackages)): ?>
                    <hr class="my-4">
                    <h4 class="section-title mb-3">Packages Including This Adventure</h4>
                    <div class="row g-3">
                        <?php foreach ($relatedPackages as $pkg): ?>
                            <div class="col-md-6">
                                <div class="card border h-100">
                                    <div class="card-body">
                                        <h6 class="fw-bold mb-1"><?= e($pkg['title']) ?></h6>
                                        <p class="small text-muted mb-2"><?= e($pkg['duration']) ?> &bull; <?= e(format_price($pkg['price'])) ?></p>
                                        <a href="package-details.php?id=<?= (int)$pkg['id'] ?>" class="btn btn-outline-success btn-sm">View Package</a>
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
                        <span class="text-muted small d-block">Adventure Price</span>
                        <h2 class="text-success fw-bold mb-3"><?= e(format_price($adventure['price'])) ?></h2>
                        <ul class="list-unstyled small d-grid gap-2 mb-4">
                            <li><i class="bi bi-geo-alt text-success me-2"></i><strong>Location:</strong> <?= e($adventure['location']) ?></li>
                            <li><i class="bi bi-speedometer text-success me-2"></i><strong>Difficulty:</strong> <?= e($adventure['difficulty']) ?></li>
                            <li><i class="bi bi-clock text-success me-2"></i><strong>Duration:</strong> <?= e($adventure['duration']) ?></li>
                        </ul>
                        <?php if (!empty($relatedPackages)): ?>
                            <a href="booking.php?package_id=<?= (int)$relatedPackages[0]['id'] ?>" class="btn btn-success w-100 mb-2">
                                Book Related Package
                            </a>
                        <?php else: ?>
                            <a href="booking.php" class="btn btn-success w-100 mb-2">Book a Package</a>
                        <?php endif; ?>
                        <a href="adventures.php" class="btn btn-outline-secondary w-100">Back to Adventures</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/public_footer.php'; ?>
