<?php
require_once __DIR__ . '/config/connection.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Destinations | Visit Ethiopia';
$search = trim($_GET['search'] ?? '');
$regionFilter = trim($_GET['region'] ?? '');

$destinations = [];
$regions = [];

try {
    $regions = $dbconnection->query(
        "SELECT DISTINCT region FROM destinations WHERE status = 'active' ORDER BY region ASC"
    )->fetchAll(PDO::FETCH_COLUMN);

    $where = ["status = 'active'"];
    $params = [];
    if ($search !== '') {
        $where[] = '(name LIKE :s1 OR region LIKE :s2 OR description LIKE :s3)';
        $like = '%' . $search . '%';
        $params[':s1'] = $like;
        $params[':s2'] = $like;
        $params[':s3'] = $like;
    }
    if ($regionFilter !== '') {
        $where[] = 'region = :r';
        $params[':r'] = $regionFilter;
    }

    $sql = 'SELECT * FROM destinations WHERE ' . implode(' AND ', $where) . ' ORDER BY name ASC';
    $stmt = $dbconnection->prepare($sql);
    $stmt->execute($params);
    $destinations = $stmt->fetchAll();
} catch (PDOException $e) {}

include __DIR__ . '/includes/public_header.php';
?>

<section class="page-banner">
    <div class="container">
        <h1 class="fw-bold mb-2">Explore Destinations</h1>
        <p class="mb-0 text-white-75">Discover Lalibela, Simien Mountains, Bale Mountains, Omo Valley, Lake Tana, Axum, Harar, and more.</p>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <form method="GET" class="row g-2 mb-4">
            <div class="col-md-6">
                <input type="text" name="search" class="form-control"
                       placeholder="Search destinations..."
                       value="<?= e($search) ?>">
            </div>
            <div class="col-md-3">
                <select name="region" class="form-select">
                    <option value="">All Regions</option>
                    <?php foreach ($regions as $region): ?>
                        <option value="<?= e($region) ?>" <?= $regionFilter === $region ? 'selected' : '' ?>>
                            <?= e($region) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-success flex-grow-1">Filter</button>
                <a href="destinations.php" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>

        <div class="row g-4">
            <?php if (!empty($destinations)): ?>
                <?php foreach ($destinations as $destination): ?>
                    <?php $img = upload_url($destination['image'] ?? '', 'destinations') ?: placeholder_image($destination['name']); ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card tour-card">
                            <img src="<?= e($img) ?>" class="tour-card-img" alt="<?= e($destination['name']) ?>">
                            <div class="card-body d-flex flex-column">
                                <span class="badge bg-warning text-dark align-self-start mb-2">
                                    <i class="bi bi-geo-alt me-1"></i><?= e($destination['region']) ?>
                                </span>
                                <h5 class="card-title"><?= e($destination['name']) ?></h5>
                                <p class="card-text small text-secondary flex-grow-1">
                                    <?= e(excerpt($destination['description'], 120)) ?>
                                </p>
                                <a href="destination-details.php?id=<?= (int)$destination['id'] ?>" class="btn btn-outline-success btn-sm mt-2">
                                    Explore Destination
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="alert alert-light border text-center py-5">
                        <h5>No destinations found</h5>
                        <p class="text-muted mb-0">Try adjusting your search filter or check back soon.</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/public_footer.php'; ?>
