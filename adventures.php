<?php
require_once __DIR__ . '/config/connection.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Adventures | Visit Ethiopia';
$search = trim($_GET['search'] ?? '');
$difficulty = $_GET['difficulty'] ?? '';

$where = ["status = 'active'"];
$params = [];

if ($search !== '') {
    $where[] = '(title LIKE :s1 OR location LIKE :s2 OR description LIKE :s3)';
    $like = '%' . $search . '%';
    $params[':s1'] = $like;
    $params[':s2'] = $like;
    $params[':s3'] = $like;
}
if (in_array($difficulty, ['Easy', 'Moderate', 'Hard'], true)) {
    $where[] = 'difficulty = :d';
    $params[':d'] = $difficulty;
}

$adventures = [];
try {
    $sql = 'SELECT * FROM adventures WHERE ' . implode(' AND ', $where) . ' ORDER BY created_at DESC';
    $stmt = $dbconnection->prepare($sql);
    $stmt->execute($params);
    $adventures = $stmt->fetchAll();
} catch (PDOException $e) {}

include __DIR__ . '/includes/public_header.php';
?>

<section class="page-banner">
    <div class="container">
        <h1 class="fw-bold mb-2">Ethiopia Adventures</h1>
        <p class="mb-0 text-white-75">From easy cultural walks to high-altitude mountain treks.</p>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <form method="GET" class="row g-2 mb-4">
            <div class="col-md-6">
                <input type="text" name="search" class="form-control"
                       placeholder="Search adventures by name or location..."
                       value="<?= e($search) ?>">
            </div>
            <div class="col-md-3">
                <select name="difficulty" class="form-select">
                    <option value="">All Difficulty Levels</option>
                    <option value="Easy" <?= $difficulty === 'Easy' ? 'selected' : '' ?>>Easy</option>
                    <option value="Moderate" <?= $difficulty === 'Moderate' ? 'selected' : '' ?>>Moderate</option>
                    <option value="Hard" <?= $difficulty === 'Hard' ? 'selected' : '' ?>>Hard</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-success flex-grow-1">Filter</button>
                <a href="adventures.php" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>

        <div class="row g-4">
            <?php if (!empty($adventures)): ?>
                <?php foreach ($adventures as $adventure): ?>
                    <?php $img = upload_url($adventure['image'] ?? '', 'adventures') ?: placeholder_image($adventure['title']); ?>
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
                                    <?= e(excerpt($adventure['description'], 115)) ?>
                                </p>
                                <a href="adventure-details.php?id=<?= (int)$adventure['id'] ?>" class="btn btn-outline-success btn-sm mt-2">
                                    View Details
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="alert alert-light border text-center py-5">
                        <h5>No adventures found</h5>
                        <p class="text-muted mb-0">Try changing your filters or check back soon.</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/public_footer.php'; ?>
