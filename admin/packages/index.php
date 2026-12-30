<?php
require_once __DIR__ . '/../../config/connection.php';
require_once __DIR__ . '/../../includes/functions.php';

require_admin_login();

// Handle quick status toggle (Active <-> Inactive)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle_status') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('danger', 'Invalid security token. Please try again.');
    } else {
        $toggleId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $newStatus = $_POST['new_status'] ?? '';
        if ($toggleId && in_array($newStatus, ['active', 'inactive'], true)) {
            $stmt = $dbconnection->prepare('UPDATE packages SET status = :status WHERE id = :id');
            $stmt->execute([':status' => $newStatus, ':id' => $toggleId]);
            set_flash('success', 'Package status updated to ' . ucfirst($newStatus) . '.');
        }
    }
    header('Location: index.php');
    exit();
}

// Keep backward compatibility with old ?success= / ?deleted= query params
if (isset($_GET['success'])) {
    $msgs = [
        'added' => 'Package added successfully!',
        'updated' => 'Package updated successfully!',
        'deleted' => 'Package deleted successfully!',
    ];
    if (isset($msgs[$_GET['success']])) {
        set_flash('success', $msgs[$_GET['success']]);
    }
} elseif (isset($_GET['deleted'])) {
    set_flash('success', 'Package deleted successfully!');
}

// Search and filter parameters
$search = trim($_GET['search'] ?? '');
$statusFilter = $_GET['status'] ?? '';

$where = [];
$params = [];

if ($search !== '') {
    $where[] = '(p.title LIKE :search1 OR p.description LIKE :search2 OR p.duration LIKE :search3)';
    $like = '%' . $search . '%';
    $params[':search1'] = $like;
    $params[':search2'] = $like;
    $params[':search3'] = $like;
}

if (in_array($statusFilter, ['active', 'inactive'], true)) {
    $where[] = 'p.status = :status';
    $params[':status'] = $statusFilter;
}

$sql = 'SELECT p.* FROM packages p';
if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY p.created_at DESC, p.id DESC';

$statement = $dbconnection->prepare($sql);
$statement->execute($params);
$packages = $statement->fetchAll();

// Map linked destinations, adventures, and bookings counts safely
$advCounts = [];
$destCounts = [];
$bookingCounts = [];
try {
    foreach ($dbconnection->query('SELECT package_id, COUNT(*) AS cnt FROM package_adventures GROUP BY package_id') as $r) {
        $advCounts[(int)$r['package_id']] = (int)$r['cnt'];
    }
    foreach ($dbconnection->query('SELECT package_id, COUNT(*) AS cnt FROM package_destinations GROUP BY package_id') as $r) {
        $destCounts[(int)$r['package_id']] = (int)$r['cnt'];
    }
} catch (PDOException $e) {
    // Junction tables optional until SQL script is imported
}
try {
    foreach ($dbconnection->query('SELECT package_id, COUNT(*) AS cnt FROM bookings GROUP BY package_id') as $r) {
        $bookingCounts[(int)$r['package_id']] = (int)$r['cnt'];
    }
} catch (PDOException $e) {
    // Bookings table optional until SQL script is imported
}

$pageTitle = 'Manage Packages';
include __DIR__ . '/../header.php';
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h3 class="mb-1">Manage Packages</h3>
        <p class="text-muted mb-0">Add, search, view, edit, activate/deactivate, and delete tour packages.</p>
    </div>
    <a href="add.php" class="btn btn-primary">
        <i class="bi bi-plus-circle"></i> Add New Package
    </a>
</div>

<!-- SEARCH & FILTER BAR -->
<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-6">
                <label class="form-label small text-muted mb-1">Search</label>
                <input type="text" name="search" class="form-control"
                       placeholder="Search by title, description, or duration..."
                       value="<?= e($search) ?>">
            </div>
            <div class="col-md-3">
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

<!-- PACKAGES TABLE -->
<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h5 class="mb-0">All Tour Packages</h5>
        <span class="badge bg-secondary"><?= count($packages) ?> found</span>
    </div>

    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th>ID</th>
                        <th>Image</th>
                        <th>Package Name</th>
                        <th>Price</th>
                        <th>Duration</th>
                        <th>Links</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>
                <?php if (!empty($packages)): ?>
                    <?php foreach ($packages as $package): ?>
                        <?php
                        $pid = (int)$package['id'];
                        $imgUrl = upload_url($package['image'] ?? '', 'packages');
                        $isActive = ($package['status'] === 'active');
                        ?>
                        <tr>
                            <td><?= $pid ?></td>
                            <td>
                                <?php if ($imgUrl !== ''): ?>
                                    <img src="<?= e($imgUrl) ?>" class="table-thumb" alt="<?= e($package['title']) ?>">
                                <?php else: ?>
                                    <span class="text-muted small">No image</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="fw-semibold"><?= e($package['title']) ?></div>
                                <small class="text-muted"><?= e(excerpt($package['description'], 60)) ?></small>
                            </td>
                            <td class="fw-semibold"><?= e(format_price($package['price'])) ?></td>
                            <td><?= e($package['duration']) ?></td>
                            <td class="small">
                                <div><i class="bi bi-compass text-success"></i> <?= $advCounts[$pid] ?? 0 ?> adv</div>
                                <div><i class="bi bi-geo-alt text-warning"></i> <?= $destCounts[$pid] ?? 0 ?> dest</div>
                                <div><i class="bi bi-calendar-check text-primary"></i> <?= $bookingCounts[$pid] ?? 0 ?> book</div>
                            </td>
                            <td>
                                <form method="POST" class="d-inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="toggle_status">
                                    <input type="hidden" name="id" value="<?= $pid ?>">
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
                                            data-bs-target="#pkgModal<?= $pid ?>">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                    <a href="edit.php?id=<?= $pid ?>" class="btn btn-sm btn-primary">
                                        <i class="bi bi-pencil"></i> Edit
                                    </a>
                                    <form action="delete.php" method="POST"
                                          onsubmit="return confirm('Are you sure you want to delete this package?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= $pid ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>

                                <!-- DETAILS MODAL -->
                                <div class="modal fade" id="pkgModal<?= $pid ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-lg modal-dialog-centered">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title"><?= e($package['title']) ?></h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <?php if ($imgUrl !== ''): ?>
                                                    <img src="<?= e($imgUrl) ?>" class="img-fluid rounded mb-3 w-100"
                                                         style="max-height:280px;object-fit:cover;" alt="<?= e($package['title']) ?>">
                                                <?php endif; ?>
                                                <div class="row mb-3">
                                                    <div class="col-4"><strong>Price:</strong> <?= e(format_price($package['price'])) ?></div>
                                                    <div class="col-4"><strong>Duration:</strong> <?= e($package['duration']) ?></div>
                                                    <div class="col-4"><strong>Status:</strong> <?= $isActive ? 'Active' : 'Inactive' ?></div>
                                                </div>
                                                <p class="mb-2" style="white-space:pre-line;"><?= e($package['description']) ?></p>
                                                <small class="text-muted">Created: <?= e($package['created_at']) ?></small>
                                            </div>
                                            <div class="modal-footer">
                                                <a href="<?= BASE_URL ?>/package-details.php?id=<?= $pid ?>" target="_blank" class="btn btn-outline-success">
                                                    View Public Page
                                                </a>
                                                <a href="edit.php?id=<?= $pid ?>" class="btn btn-primary">Edit Package</a>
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
                        <td colspan="8" class="text-center text-muted py-4">
                            <i class="bi bi-box-seam fs-2 d-block mb-1"></i>
                            No packages found.
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../footer.php'; ?>
