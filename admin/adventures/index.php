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
            $stmt = $dbconnection->prepare('UPDATE adventures SET status = :status WHERE id = :id');
            $stmt->execute([':status' => $newStatus, ':id' => $toggleId]);
            set_flash('success', 'Adventure status updated to ' . ucfirst($newStatus) . '.');
        }
    }
    header('Location: index.php');
    exit();
}

if (isset($_GET['success'])) {
    $msgs = [
        'added' => 'Adventure added successfully!',
        'updated' => 'Adventure updated successfully!',
        'deleted' => 'Adventure deleted successfully!',
    ];
    if (isset($msgs[$_GET['success']])) {
        set_flash('success', $msgs[$_GET['success']]);
    }
}

$search = trim($_GET['search'] ?? '');
$difficultyFilter = $_GET['difficulty'] ?? '';
$statusFilter = $_GET['status'] ?? '';

$where = [];
$params = [];

if ($search !== '') {
    $where[] = '(title LIKE :search1 OR location LIKE :search2 OR description LIKE :search3)';
    $like = '%' . $search . '%';
    $params[':search1'] = $like;
    $params[':search2'] = $like;
    $params[':search3'] = $like;
}
if (in_array($difficultyFilter, ['Easy', 'Moderate', 'Hard'], true)) {
    $where[] = 'difficulty = :difficulty';
    $params[':difficulty'] = $difficultyFilter;
}
if (in_array($statusFilter, ['active', 'inactive'], true)) {
    $where[] = 'status = :status';
    $params[':status'] = $statusFilter;
}

$sql = 'SELECT * FROM adventures';
if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY created_at DESC, id DESC';

$statement = $dbconnection->prepare($sql);
$statement->execute($params);
$adventures = $statement->fetchAll();

$pageTitle = 'Manage Adventures';
include __DIR__ . '/../header.php';
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h3 class="mb-1">Manage Adventures</h3>
        <p class="text-muted mb-0">Add, search, view, edit, activate/deactivate, and delete adventure activities.</p>
    </div>
    <a href="add.php" class="btn btn-primary">
        <i class="bi bi-plus-circle"></i> Add Adventure
    </a>
</div>

<!-- SEARCH & FILTER BAR -->
<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label small text-muted mb-1">Search</label>
                <input type="text" name="search" class="form-control"
                       placeholder="Search by title, location, or description..."
                       value="<?= e($search) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label small text-muted mb-1">Difficulty</label>
                <select name="difficulty" class="form-select">
                    <option value="">All Levels</option>
                    <option value="Easy" <?= $difficultyFilter === 'Easy' ? 'selected' : '' ?>>Easy</option>
                    <option value="Moderate" <?= $difficultyFilter === 'Moderate' ? 'selected' : '' ?>>Moderate</option>
                    <option value="Hard" <?= $difficultyFilter === 'Hard' ? 'selected' : '' ?>>Hard</option>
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

<!-- ADVENTURES TABLE -->
<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h5 class="mb-0">All Adventures</h5>
        <span class="badge bg-secondary"><?= count($adventures) ?> found</span>
    </div>

    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th>ID</th>
                        <th>Image</th>
                        <th>Adventure</th>
                        <th>Location</th>
                        <th>Difficulty</th>
                        <th>Duration</th>
                        <th>Price</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>
                <?php if (!empty($adventures)): ?>
                    <?php foreach ($adventures as $adventure): ?>
                        <?php
                        $aid = (int)$adventure['id'];
                        $imgUrl = upload_url($adventure['image'] ?? '', 'adventures');
                        $isActive = ($adventure['status'] === 'active');
                        ?>
                        <tr>
                            <td><?= $aid ?></td>
                            <td>
                                <?php if ($imgUrl !== ''): ?>
                                    <img src="<?= e($imgUrl) ?>" class="table-thumb" alt="<?= e($adventure['title']) ?>">
                                <?php else: ?>
                                    <span class="text-muted small">No image</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="fw-semibold"><?= e($adventure['title']) ?></div>
                                <small class="text-muted"><?= e(excerpt($adventure['description'], 55)) ?></small>
                            </td>
                            <td><?= e($adventure['location']) ?></td>
                            <td>
                                <span class="badge <?= difficulty_badge($adventure['difficulty']) ?>">
                                    <?= e($adventure['difficulty']) ?>
                                </span>
                            </td>
                            <td><?= e($adventure['duration']) ?></td>
                            <td class="fw-semibold"><?= e(format_price($adventure['price'])) ?></td>
                            <td>
                                <form method="POST" class="d-inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="toggle_status">
                                    <input type="hidden" name="id" value="<?= $aid ?>">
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
                                            data-bs-target="#advModal<?= $aid ?>">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                    <a href="edit.php?id=<?= $aid ?>" class="btn btn-warning btn-sm">
                                        <i class="bi bi-pencil"></i> Edit
                                    </a>
                                    <form action="delete.php" method="POST"
                                          onsubmit="return confirm('Are you sure you want to delete this adventure?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= $aid ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>

                                <!-- DETAILS MODAL -->
                                <div class="modal fade" id="advModal<?= $aid ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-lg modal-dialog-centered">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title"><?= e($adventure['title']) ?></h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <?php if ($imgUrl !== ''): ?>
                                                    <img src="<?= e($imgUrl) ?>" class="img-fluid rounded mb-3 w-100"
                                                         style="max-height:280px;object-fit:cover;" alt="<?= e($adventure['title']) ?>">
                                                <?php endif; ?>
                                                <div class="row mb-3">
                                                    <div class="col-md-3"><strong>Location:</strong> <?= e($adventure['location']) ?></div>
                                                    <div class="col-md-3"><strong>Difficulty:</strong> <?= e($adventure['difficulty']) ?></div>
                                                    <div class="col-md-3"><strong>Duration:</strong> <?= e($adventure['duration']) ?></div>
                                                    <div class="col-md-3"><strong>Price:</strong> <?= e(format_price($adventure['price'])) ?></div>
                                                </div>
                                                <p class="mb-2" style="white-space:pre-line;"><?= e($adventure['description']) ?></p>
                                                <small class="text-muted">Created: <?= e($adventure['created_at']) ?></small>
                                            </div>
                                            <div class="modal-footer">
                                                <a href="<?= BASE_URL ?>/adventure-details.php?id=<?= $aid ?>" target="_blank" class="btn btn-outline-success">
                                                    View Public Page
                                                </a>
                                                <a href="edit.php?id=<?= $aid ?>" class="btn btn-primary">Edit Adventure</a>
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
                        <td colspan="9" class="text-center text-muted py-4">
                            <i class="bi bi-compass fs-2 d-block mb-1"></i>
                            No adventures found.
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../footer.php'; ?>
