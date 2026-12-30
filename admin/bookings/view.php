<?php
require_once __DIR__ . '/../../config/connection.php';
require_once __DIR__ . '/../../includes/functions.php';

require_admin_login();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id <= 0) {
    set_flash('danger', 'Invalid booking ID.');
    header('Location: index.php');
    exit();
}

$sql = 'SELECT b.*, p.title AS package_title, p.price AS package_price, p.duration AS package_duration
        FROM bookings b
        LEFT JOIN packages p ON p.id = b.package_id
        WHERE b.id = :id';
$stmt = $dbconnection->prepare($sql);
$stmt->execute([':id' => $id]);
$booking = $stmt->fetch();

if (!$booking) {
    set_flash('danger', 'Booking not found.');
    header('Location: index.php');
    exit();
}

$pageTitle = 'Booking Details #' . (int)$booking['id'];
include __DIR__ . '/../header.php';
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h3 class="mb-1">Booking #<?= (int)$booking['id'] ?></h3>
        <p class="text-muted mb-0">Submitted on <?= e($booking['created_at']) ?></p>
    </div>
    <div class="d-flex gap-2">
        <a href="edit.php?id=<?= (int)$booking['id'] ?>" class="btn btn-primary btn-sm">
            <i class="bi bi-pencil"></i> Edit Booking
        </a>
        <a href="index.php" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left"></i> Back to Bookings
        </a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Booking Information</h5>
                <span class="badge <?= booking_status_badge($booking['booking_status']) ?> fs-6">
                    <?= e($booking['booking_status']) ?>
                </span>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="text-muted small">Customer Name</label>
                        <div class="fw-semibold fs-6"><?= e($booking['customer_name']) ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted small">Email</label>
                        <div><a href="mailto:<?= e($booking['email']) ?>"><?= e($booking['email']) ?></a></div>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted small">Phone</label>
                        <div><?= e($booking['phone']) ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted small">Travel Date</label>
                        <div class="fw-semibold"><?= e($booking['travel_date']) ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted small">Selected Package</label>
                        <div class="fw-semibold"><?= e($booking['package_title'] ?? 'Removed Package') ?></div>
                        <?php if (!empty($booking['package_duration'])): ?>
                            <small class="text-muted"><?= e($booking['package_duration']) ?></small>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-3">
                        <label class="text-muted small">People</label>
                        <div class="fw-semibold"><?= (int)$booking['number_of_people'] ?></div>
                    </div>
                    <div class="col-md-3">
                        <label class="text-muted small">Price / Person</label>
                        <div><?= e(format_price($booking['package_price'] ?? 0)) ?></div>
                    </div>
                </div>

                <hr class="my-4">

                <div class="d-flex justify-content-between align-items-center">
                    <span class="fs-5 text-muted">Total Booking Price</span>
                    <span class="fs-3 fw-bold text-success"><?= e(format_price($booking['total_price'])) ?></span>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card shadow-sm mb-3">
            <div class="card-header bg-white">
                <h5 class="mb-0">Update Status</h5>
            </div>
            <div class="card-body">
                <form action="update_status.php" method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int)$booking['id'] ?>">
                    <input type="hidden" name="redirect" value="view">

                    <div class="mb-3">
                        <label class="form-label">Booking Status</label>
                        <select name="booking_status" class="form-select">
                            <?php foreach (['Pending', 'Confirmed', 'Cancelled', 'Completed'] as $st): ?>
                                <option value="<?= e($st) ?>" <?= $booking['booking_status'] === $st ? 'selected' : '' ?>>
                                    <?= e($st) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Save Status</button>
                </form>

                <hr>

                <div class="d-grid gap-2">
                    <form action="update_status.php" method="POST">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int)$booking['id'] ?>">
                        <input type="hidden" name="booking_status" value="Confirmed">
                        <input type="hidden" name="redirect" value="view">
                        <button type="submit" class="btn btn-success w-100">
                            <i class="bi bi-check-circle"></i> Confirm Booking
                        </button>
                    </form>

                    <form action="update_status.php" method="POST"
                          onsubmit="return confirm('Cancel this booking?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int)$booking['id'] ?>">
                        <input type="hidden" name="booking_status" value="Cancelled">
                        <input type="hidden" name="redirect" value="view">
                        <button type="submit" class="btn btn-outline-warning text-dark w-100">
                            <i class="bi bi-x-circle"></i> Cancel Booking
                        </button>
                    </form>

                    <form action="delete.php" method="POST"
                          onsubmit="return confirm('Permanently delete this booking?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int)$booking['id'] ?>">
                        <button type="submit" class="btn btn-outline-danger w-100">
                            <i class="bi bi-trash"></i> Delete Booking
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../footer.php'; ?>
