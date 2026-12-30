<?php
require_once __DIR__ . '/../../config/connection.php';
require_once __DIR__ . '/../../includes/functions.php';

require_admin_login();

// Handle quick status toggle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_status') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('danger', 'Invalid security token. Please try again.');
    } else {
        $toggleId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $newStatus = $_POST['new_status'] ?? '';
        if ($toggleId && in_array($newStatus, ['active', 'inactive'], true)) {
            $stmt = $dbconnection->prepare('UPDATE destinations SET status = :status WHERE id = :id');
            $stmt->execute([':status' => $newStatus, ':id' => $toggleId]);
            set_flash('success', 'Destination status updated to ' . ucfirst($newStatus) . '.');
        }
    }
    header('Location: index.php');
    exit();
}

$search = trim($_GET['search'] ?? '');
$regionFilter = trim($_GET['region'] ?? '');
$statusFilter = $_GET['status'] ?? '';

$where = [];
$params = [];

if ($search !== '') {
    $where[] = '(name LIKE :search1 OR region LIKE :search2 OR description LIKE :search3)';
    $like = '%' . $search . '%';
    $params[':search1'] = $like;
    $params[':search2'] = $like;
    $params[':search3'] = $like;
}
if ($regionFilter !== '') {
    $where[] = 'region = :region';
    $params[':region'] = $regionFilter;
}
if (in_array($statusFilter, ['active', 'inactive'], true)) {
    $where[] = 'status = :status';
    $params[':status'] = $statusFilter;
}

$destinations = [];
$regions = [];
$tableError = '';

try {
    $regions = $dbconnection->query('SELECT DISTINCT region FROM destinations ORDER BY region ASC')->fetchAll(PDO::FETCH_COLUMN);

    $sql = 'SELECT * FROM destinations';
    if (!empty($where)) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY created_at DESC, id DESC';

    $statement = $dbconnection->prepare($sql);
    $statement->execute($params);
    $destinations = $statement->fetchAll();
} catch (PDOException $e) {
    $tableError = 'Destinations table not found. Please import database/visit_ethiopia.sql in phpMyAdmin.';
}

$pageTitle = 'Manage Destinations';
include __DIR__ . '/../header.php';
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h3 class="mb-1">Manage Destinations</h3>
        <p class="text-muted mb-0">Manage Ethiopian destinations such as Lalibela, Simien Mountains, Bale Mountains, and more.</p>
    </div>
    <a href="add.php" class="btn btn-primary">
        <i class="bi bi-plus-circle"></i> Add Destination
    </a>
</div>

<?php if ($tableError !== ''): ?>
    <div class="alert alert-warning"><?= e($tableError) ?></div>
<?php endif; ?>

<!-- SEARCH & FILTER BAR -->
<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label small text-muted mb-1">Search</label>
                <input type="text" name="search" class="form-control"
                       placeholder="Search by name, region, or description..."
                       value="<?= e($search) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small text-muted mb-1">Region</label>
                <select name="region" class="form-select">
                    <option value="">All Regions</option>
                    <?php foreach ($regions as $region): ?>
                        <option value="<?= e($region) ?>" <?= $regionFilter === $region ? 'selected' : '' ?>>
                            <?= e($region) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small text-muted mb-1">Status</label>
                <select name="status" class="form-select">
                    <option value="">All Statuses</option>
                    <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-dark flex-grow-1">
                    <i class="bi bi-search"></i> Filter
                </button>
                <a href="index.php" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- DESTINATIONS TABLE -->
<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h5 class="mb-0">All Destinations</h5>
        <span class="badge bg-secondary"><?= count($destinations) ?> found</span>
    </div>

    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th>ID</th>
                        <th>Image</th>
                        <th>Destination Name</th>
                        <th>Region</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!empty($destinations)): ?>
                    <?php foreach ($destinations as $destination): ?>
                        <?php
                        $did = (int)$destination['id'];
                        $imgUrl = upload_url($destination['image'] ?? '', 'destinations');
                        $isActive = ($destination['status'] === 'active');
                        ?>
                        <tr>
                            <td><?= $did ?></td>
                            <td>
                                <?php if ($imgUrl !== ''): ?>
                                    <img src="<?= e($imgUrl) ?>" class="table-thumb" alt="<?= e($destination['name']) ?>">
                                <?php else: ?>
                                    <span class="text-muted small">No image</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="fw-semibold"><?= e($destination['name']) ?></div>
                                <small class="text-muted"><?= e(excerpt($destination['description'], 70)) ?></small>
                            </td>
                            <td><?= e($destination['region']) ?></td>
                            <td>
                                <form method="POST" class="d-inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="toggle_status">
                                    <input type="hidden" name="id" value="<?= $did ?>">
                                    <input type="hidden" name="new_status" value="<?= $isActive ? 'inactive' : 'active' ?>">
                                    <button type="submit"
                                            class="btn btn-sm <?= $isActive ? 'btn-success' : 'btn-secondary' ?>"
                                            title="Click to <?= $isActive ? 'deactivate' : 'activate' ?>">
                                        <?= $isActive ? 'Active' : 'Inactive' ?>
                                    </button>
                                </form>
                            </td>
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    <button type="button"
                                            class="btn btn-sm btn-info text-white"
                                            data-bs-toggle="modal"
                                            data-bs-target="#destModal<?= $did ?>">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                    <a href="edit.php?id=<?= $did ?>" class="btn btn-sm btn-primary">
                                        <i class="bi bi-pencil"></i> Edit
                                    </a>
                                    <form action="delete.php" method="POST"
                                          onsubmit="return confirm('Are you sure you want to delete this destination?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= $did ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>

                                <!-- DETAILS MODAL -->
                                <div class="modal fade" id="destModal<?= $did ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-lg modal-dialog-centered">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title"><?= e($destination['name']) ?></h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <?php if ($imgUrl !== ''): ?>
                                                    <img src="<?= e($imgUrl) ?>" class="img-fluid rounded mb-3 w-100"
                                                         style="max-height:280px;object-fit:cover;" alt="<?= e($destination['name']) ?>">
                                                <?php endif; ?>
                                                <p class="mb-2">
                                                    <strong>Region:</strong> <?= e($destination['region']) ?>
                                                    &nbsp;|&nbsp;
                                                    <strong>Status:</strong> <?= $isActive ? 'Active' : 'Inactive' ?>
                                                </p>
                                                <p class="mb-2" style="white-space:pre-line;"><?= e($destination['description']) ?></p>
                                                <small class="text-muted">Created: <?= e($destination['created_at']) ?></small>
                                            </div>
                                            <div class="modal-footer">
                                                <a href="<?= BASE_URL ?>/destination-details.php?id=<?= $did ?>" target="_blank" class="btn btn-outline-success">
                                                    View Public Page
                                                </a>
                                                <a href="edit.php?id=<?= $did ?>" class="btn btn-primary">Edit Destination</a>
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">
                            <i class="bi bi-geo-alt fs-2 d-block mb-1"></i>
                            No destinations found.
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../footer.php'; ?>
