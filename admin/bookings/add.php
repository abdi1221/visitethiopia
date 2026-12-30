<?php
require_once __DIR__ . '/../../config/connection.php';
require_once __DIR__ . '/../../includes/functions.php';

require_admin_login();

$packages = $dbconnection->query(
    'SELECT id, title, price, duration, status FROM packages ORDER BY title ASC'
)->fetchAll();

$error = '';
$customerName = '';
$email = '';
$phone = '';
$packageId = '';
$travelDate = date('Y-m-d', strtotime('+7 days'));
$numPeople = 1;
$bookingStatus = 'Pending';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customerName = trim($_POST['customer_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $packageId = filter_input(INPUT_POST, 'package_id', FILTER_VALIDATE_INT);
    $travelDate = trim($_POST['travel_date'] ?? '');
    $numPeople = filter_input(INPUT_POST, 'number_of_people', FILTER_VALIDATE_INT);
    $bookingStatus = $_POST['booking_status'] ?? 'Pending';

    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Security token expired. Please refresh and try again.';
    } elseif ($customerName === '' || $phone === '') {
        $error = 'Customer name and phone number are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (!$packageId || $packageId <= 0) {
        $error = 'Please select a valid tour package.';
    } elseif (!is_valid_date($travelDate)) {
        $error = 'Please choose a valid travel date.';
    } elseif (!$numPeople || $numPeople < 1 || $numPeople > 100) {
        $error = 'Number of people must be between 1 and 100.';
    } elseif (!in_array($bookingStatus, ['Pending', 'Confirmed', 'Cancelled', 'Completed'], true)) {
        $error = 'Invalid booking status.';
    } else {
        // Look up package price on the server (never trust client-submitted totals!)
        $pkgStmt = $dbconnection->prepare('SELECT id, price FROM packages WHERE id = :id');
        $pkgStmt->execute([':id' => $packageId]);
        $pkg = $pkgStmt->fetch();

        if (!$pkg) {
            $error = 'Selected package does not exist.';
        } else {
            $totalPrice = (float)$pkg['price'] * $numPeople;

            try {
                $sql = 'INSERT INTO bookings
                        (customer_name, email, phone, package_id, travel_date,
                         number_of_people, total_price, booking_status)
                        VALUES
                        (:customer_name, :email, :phone, :package_id, :travel_date,
                         :number_of_people, :total_price, :booking_status)';
                $stmt = $dbconnection->prepare($sql);
                $stmt->execute([
                    ':customer_name' => $customerName,
                    ':email' => $email,
                    ':phone' => $phone,
                    ':package_id' => $packageId,
                    ':travel_date' => $travelDate,
                    ':number_of_people' => $numPeople,
                    ':total_price' => number_format($totalPrice, 2, '.', ''),
                    ':booking_status' => $bookingStatus,
                ]);

                set_flash('success', 'Booking created successfully! Total: ' . format_price($totalPrice));
                header('Location: index.php');
                exit();
            } catch (PDOException $e) {
                $error = 'Database error. Unable to save booking.';
            }
        }
    }
}

$pageTitle = 'Add New Booking';
include __DIR__ . '/../header.php';
?>

<div class="mb-4">
    <h3 class="mb-1">Add New Booking</h3>
    <p class="text-muted mb-0">Total price is calculated automatically from the package price and number of people.</p>
</div>

<div class="card shadow-sm">
    <div class="card-header bg-white">
        <h5 class="mb-0">Booking Information</h5>
    </div>
    <div class="card-body">
        <?php if ($error !== ''): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" id="adminBookingForm">
            <?= csrf_field() ?>

            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">Customer Name</label>
                    <input type="text" name="customer_name" class="form-control"
                           value="<?= e($customerName) ?>" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Email Address</label>
                    <input type="email" name="email" class="form-control"
                           value="<?= e($email) ?>" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Phone Number</label>
                    <input type="text" name="phone" class="form-control"
                           placeholder="+251 9XX XXX XXX"
                           value="<?= e($phone) ?>" required>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Tour Package</label>
                    <select name="package_id" id="packageSelect" class="form-select" required>
                        <option value="" data-price="0">-- Select a Package --</option>
                        <?php foreach ($packages as $pkg): ?>
                            <option value="<?= (int)$pkg['id'] ?>"
                                    data-price="<?= e((string)$pkg['price']) ?>"
                                    <?= (string)$packageId === (string)$pkg['id'] ? 'selected' : '' ?>>
                                <?= e($pkg['title']) ?> — <?= e(format_price($pkg['price'])) ?> / person
                                <?= $pkg['status'] === 'inactive' ? ' (Inactive)' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-3 mb-3">
                    <label class="form-label">Travel Date</label>
                    <input type="date" name="travel_date" class="form-control"
                           value="<?= e($travelDate) ?>" required>
                </div>

                <div class="col-md-3 mb-3">
                    <label class="form-label">Number of People</label>
                    <input type="number" name="number_of_people" id="peopleInput" class="form-control"
                           min="1" max="100" value="<?= (int)$numPeople ?>" required>
                </div>
            </div>

            <div class="row align-items-center mb-4">
                <div class="col-md-4 mb-3 mb-md-0">
                    <label class="form-label">Booking Status</label>
                    <select name="booking_status" class="form-select">
                        <?php foreach (['Pending', 'Confirmed', 'Cancelled', 'Completed'] as $st): ?>
                            <option value="<?= e($st) ?>" <?= $bookingStatus === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-8">
                    <div class="p-3 bg-light border rounded d-flex justify-content-between align-items-center">
                        <span class="text-muted">Estimated Total Price (Auto-calculated on save)</span>
                        <span class="fs-4 fw-bold text-success" id="totalPreview"><?= e(CURRENCY_SYMBOL) ?>0.00</span>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn btn-primary">
                <i class="bi bi-save"></i> Save Booking
            </button>
            <a href="index.php" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
</div>

<script>
(function () {
    const pkgSelect = document.getElementById('packageSelect');
    const peopleInput = document.getElementById('peopleInput');
    const totalPreview = document.getElementById('totalPreview');
    const currency = <?= json_encode(CURRENCY_SYMBOL) ?>;

    function updateTotal() {
        const option = pkgSelect.options[pkgSelect.selectedIndex];
        const price = parseFloat(option ? option.getAttribute('data-price') : '0') || 0;
        const people = Math.max(0, parseInt(peopleInput.value, 10) || 0);
        totalPreview.textContent = currency + (price * people).toFixed(2);
    }

    pkgSelect.addEventListener('change', updateTotal);
    peopleInput.addEventListener('input', updateTotal);
    updateTotal();
})();
</script>

<?php include __DIR__ . '/../footer.php'; ?>
