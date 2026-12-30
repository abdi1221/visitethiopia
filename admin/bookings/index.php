<?php
require_once __DIR__ . '/../../config/connection.php';
require_once __DIR__ . '/../../includes/functions.php';

require_admin_login();

$search = trim($_GET['search'] ?? '');
$statusFilter = $_GET['status'] ?? '';
$allowedStatuses = ['Pending', 'Confirmed', 'Cancelled', 'Completed'];

$where = [];
$params = [];

if ($search !== '') {
    $where[] = '(b.customer_name LIKE :search1 OR b.email LIKE :search2 OR b.phone LIKE :search3 OR p.title LIKE :search4)';
    $like = '%' . $search . '%';
    $params[':search1'] = $like;
    $params[':search2'] = $like;
    $params[':search3'] = $like;
    $params[':search4'] = $like;
}
if (in_array($statusFilter, $allowedStatuses, true)) {
    $where[] = 'b.booking_status = :status';
    $params[':status'] = $statusFilter;
}

$bookings = [];
$counts = ['Pending' => 0, 'Confirmed' => 0, 'Cancelled' => 0, 'Completed' => 0];
$tableError = '';

try {
    foreach ($dbconnection->query('SELECT booking_status, COUNT(*) AS cnt FROM bookings GROUP BY booking_status') as $row) {
        if (isset($counts[$row['booking_status']])) {
            $counts[$row['booking_status']] = (int)$row['cnt'];
        }
    }

    $sql = 'SELECT b.*, p.title AS package_title, p.price AS package_price
            FROM bookings b
            LEFT JOIN packages p ON p.id = b.package_id';
    if (!empty($where)) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY b.created_at DESC, b.id DESC';

    $stmt = $dbconnection->prepare($sql);
    $stmt->execute($params);
    $bookings = $stmt->fetchAll();
} catch (PDOException $e) {
    $tableError = 'Bookings table not found. Please import database/visit_ethiopia.sql in phpMyAdmin.';
}

$pageTitle = 'Manage Bookings';
include __DIR__ . '/../header.php';
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h3 class="mb-1">Manage Bookings</h3>
        <p class="text-muted mb-0">View, add, edit, confirm, cancel, complete, and manage customer bookings.</p>
    </div>
    <a href="add.php" class="btn btn-primary">
        <i class="bi bi-plus-circle"></i> Add Booking
    </a>
</div>

<?php if ($tableError !== ''): ?>
    <div class="alert alert-warning"><?= e($tableError) ?></div>
<?php endif; ?>

<!-- STATUS QUICK FILTERS -->
<div class="d-flex flex-wrap gap-2 mb-3">
    <a href="index.php" class="btn btn-sm <?= $statusFilter === '' ? 'btn-dark' : 'btn-outline-dark' ?>">
        All (<?= array_sum($counts) ?>)
    </a>
    <a href="index.php?status=Pending" class="btn btn-sm <?= $statusFilter === 'Pending' ? 'btn-warning' : 'btn-outline-warning text-dark' ?>">
        Pending (<?= $counts['Pending'] ?>)
    </a>
    <a href="index.php?status=Confirmed" class="btn btn-sm <?= $statusFilter === 'Confirmed' ? 'btn-success' : 'btn-outline-success' ?>">
        Confirmed (<?= $counts['Confirmed'] ?>)
    </a>
    <a href="index.php?status=Completed" class="btn btn-sm <?= $statusFilter === 'Completed' ? 'btn-primary' : 'btn-outline-primary' ?>">
        Completed (<?= $counts['Completed'] ?>)
    </a>
    <a href="index.php?status=Cancelled" class="btn btn-sm <?= $statusFilter === 'Cancelled' ? 'btn-danger' : 'btn-outline-danger' ?>">
        Cancelled (<?= $counts['Cancelled'] ?>)
    </a>
</div>

<!-- SEARCH & FILTER FORM -->
<div class="card shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-6">
                <label class="form-label small text-muted mb-1">Search</label>
                <input type="text" name="search" class="form-control"
                       placeholder="Search by customer, email, phone, or package..."
                       value="<?= e($search) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small text-muted mb-1">Booking Status</label>
                <select name="status" class="form-select">
                    <option value="">All Statuses</option>
                    <?php foreach ($allowedStatuses as $st): ?>
                        <option value="<?= e($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-dark flex-grow-1">
                    <i class="bi bi-search"></i> Search
                </button>
                <a href="index.php" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- BOOKINGS TABLE -->
<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h5 class="mb-0">All Bookings</h5>
        <span class="badge bg-secondary"><?= count($bookings) ?> found</span>
    </div>

    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th>ID</th>
                        <th>Customer</th>
                        <th>Package</th>
                        <th>Travel Date</th>
                        <th>People</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!empty($bookings)): ?>
                    <?php foreach ($bookings as $booking): ?>
                        <?php $bid = (int)$booking['id']; ?>
                        <tr>
                            <td><?= $bid ?></td>
                            <td>
                                <div class="fw-semibold"><?= e($booking['customer_name']) ?></div>
                                <small class="text-muted d-block"><?= e($booking['email']) ?></small>
                                <small class="text-muted"><?= e($booking['phone']) ?></small>
                            </td>
                            <td><?= e($booking['package_title'] ?? 'Removed Package') ?></td>
                            <td><?= e($booking['travel_date']) ?></td>
                            <td class="text-center"><?= (int)$booking['number_of_people'] ?></td>
                            <td class="fw-semibold"><?= e(format_price($booking['total_price'])) ?></td>
                            <td>
                                <span class="badge <?= booking_status_badge($booking['booking_status']) ?>">
                                    <?= e($booking['booking_status']) ?>
                                </span>
                            </td>
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    <a href="view.php?id=<?= $bid ?>" class="btn btn-sm btn-info text-white" title="View Details">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="edit.php?id=<?= $bid ?>" class="btn btn-sm btn-primary" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>

                                    <?php if ($booking['booking_status'] !== 'Confirmed'): ?>
                                        <form action="update_status.php" method="POST" class="d-inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= $bid ?>">
                                            <input type="hidden" name="booking_status" value="Confirmed">
                                            <button type="submit" class="btn btn-sm btn-success" title="Confirm">
                                                <i class="bi bi-check-lg"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>

                                    <?php if ($booking['booking_status'] !== 'Cancelled'): ?>
                                        <form action="update_status.php" method="POST" class="d-inline"
                                              onsubmit="return confirm('Cancel this booking?');">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= $bid ?>">
                                            <input type="hidden" name="booking_status" value="Cancelled">
                                            <button type="submit" class="btn btn-sm btn-warning" title="Cancel">
                                                <i class="bi bi-x-lg"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>

                                    <form action="delete.php" method="POST" class="d-inline"
                                          onsubmit="return confirm('Are you sure you want to permanently delete this booking?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= $bid ?>">
                                        <button type="submit" class="btn btn-sm btn-danger" title="Delete">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">
                            <i class="bi bi-calendar-check fs-2 d-block mb-1"></i>
                            No bookings found.
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../footer.php'; ?>
