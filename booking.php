<?php
require_once __DIR__ . '/config/connection.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Book a Tour | Visit Ethiopia';

$packages = [];
try {
    $packages = $dbconnection->query(
        "SELECT id, title, price, duration FROM packages WHERE status = 'active' ORDER BY title ASC"
    )->fetchAll();
} catch (PDOException $e) {}

$selectedPackageId = filter_input(INPUT_GET, 'package_id', FILTER_VALIDATE_INT) ?: '';
$customerName = '';
$email = '';
$phone = '';
$travelDate = date('Y-m-d', strtotime('+7 days'));
$numPeople = 1;
$error = '';
$successBooking = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customerName = trim($_POST['customer_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $selectedPackageId = filter_input(INPUT_POST, 'package_id', FILTER_VALIDATE_INT);
    $travelDate = trim($_POST['travel_date'] ?? '');
    $numPeople = filter_input(INPUT_POST, 'number_of_people', FILTER_VALIDATE_INT);

    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Security token expired. Please refresh and try again.';
    } elseif ($customerName === '' || $phone === '') {
        $error = 'Please enter your full name and phone number.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (!$selectedPackageId || $selectedPackageId <= 0) {
        $error = 'Please choose a tour package.';
    } elseif (!is_valid_date($travelDate) || $travelDate < date('Y-m-d')) {
        $error = 'Please choose today or a future travel date.';
    } elseif (!$numPeople || $numPeople < 1 || $numPeople > 100) {
        $error = 'Number of people must be between 1 and 100.';
    } else {
        try {
            $pkgStmt = $dbconnection->prepare("SELECT id, title, price FROM packages WHERE id = :id AND status = 'active'");
            $pkgStmt->execute([':id' => $selectedPackageId]);
            $pkg = $pkgStmt->fetch();

            if (!$pkg) {
                $error = 'The selected package is no longer available.';
            } else {
                // Authoritative server-side calculation
                $totalPrice = (float)$pkg['price'] * $numPeople;

                $ins = $dbconnection->prepare(
                    'INSERT INTO bookings
                     (customer_name, email, phone, package_id, travel_date,
                      number_of_people, total_price, booking_status)
                     VALUES
                     (:customer_name, :email, :phone, :package_id, :travel_date,
                      :number_of_people, :total_price, :booking_status)'
                );
                $ins->execute([
                    ':customer_name' => $customerName,
                    ':email' => $email,
                    ':phone' => $phone,
                    ':package_id' => $selectedPackageId,
                    ':travel_date' => $travelDate,
                    ':number_of_people' => $numPeople,
                    ':total_price' => number_format($totalPrice, 2, '.', ''),
                    ':booking_status' => 'Pending',
                ]);

                $successBooking = [
                    'id' => (int)$dbconnection->lastInsertId(),
                    'customer_name' => $customerName,
                    'package_title' => $pkg['title'],
                    'travel_date' => $travelDate,
                    'number_of_people' => $numPeople,
                    'total_price' => $totalPrice,
                ];

                // Clear form after successful booking
                $customerName = '';
                $email = '';
                $phone = '';
                $numPeople = 1;
            }
        } catch (PDOException $e) {
            $error = 'Unable to submit your booking right now. Please try again later.';
        }
    }
}

include __DIR__ . '/includes/public_header.php';
?>

<section class="page-banner">
    <div class="container">
        <h1 class="fw-bold mb-2">Book Your Ethiopian Adventure</h1>
        <p class="mb-0 text-white-75">Submit your booking request and our team will confirm your itinerary shortly.</p>
    </div>
</section>

<section class="py-5">
    <div class="container">
        <?php if ($successBooking): ?>
            <div class="alert alert-success p-4 shadow-sm mb-4">
                <h4 class="alert-heading"><i class="bi bi-check-circle me-2"></i>Booking Request Received!</h4>
                <p class="mb-2">
                    Thank you, <strong><?= e($successBooking['customer_name']) ?></strong>! Your booking reference is
                    <strong>#<?= $successBooking['id'] ?></strong>.
                </p>
                <ul class="mb-3">
                    <li><strong>Package:</strong> <?= e($successBooking['package_title']) ?></li>
                    <li><strong>Travel Date:</strong> <?= e($successBooking['travel_date']) ?></li>
                    <li><strong>Travelers:</strong> <?= (int)$successBooking['number_of_people'] ?></li>
                    <li><strong>Estimated Total:</strong> <?= e(format_price($successBooking['total_price'])) ?></li>
                    <li><strong>Status:</strong> Pending confirmation</li>
                </ul>
                <a href="packages.php" class="btn btn-success btn-sm">Explore More Packages</a>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card shadow-sm border-0">
                    <div class="card-body p-4">
                        <h4 class="section-title mb-3">Traveler &amp; Trip Details</h4>

                        <?php if ($error !== ''): ?>
                            <div class="alert alert-danger"><?= e($error) ?></div>
                        <?php endif; ?>

                        <?php if (empty($packages)): ?>
                            <div class="alert alert-warning mb-0">
                                There are currently no active packages available for booking. Please check back later.
                            </div>
                        <?php else: ?>
                            <form method="POST">
                                <?= csrf_field() ?>

                                <div class="mb-3">
                                    <label class="form-label fw-semibold" for="bookingPackage">Select Package</label>
                                    <select name="package_id" id="bookingPackage" class="form-select" required>
                                        <option value="" data-price="0">-- Choose a Tour Package --</option>
                                        <?php foreach ($packages as $pkg): ?>
                                            <option value="<?= (int)$pkg['id'] ?>"
                                                    data-price="<?= e((string)$pkg['price']) ?>"
                                                    <?= (string)$selectedPackageId === (string)$pkg['id'] ? 'selected' : '' ?>>
                                                <?= e($pkg['title']) ?> (<?= e($pkg['duration']) ?>) — <?= e(format_price($pkg['price'])) ?> / person
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-semibold">Full Name</label>
                                        <input type="text" name="customer_name" class="form-control"
                                               placeholder="Enter your full name"
                                               value="<?= e($customerName) ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-semibold">Email Address</label>
                                        <input type="email" name="email" class="form-control"
                                               placeholder="you@example.com"
                                               value="<?= e($email) ?>" required>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label fw-semibold">Phone Number</label>
                                        <input type="text" name="phone" class="form-control"
                                               placeholder="+251 9XX XXX XXX"
                                               value="<?= e($phone) ?>" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label fw-semibold">Preferred Travel Date</label>
                                        <input type="date" name="travel_date" class="form-control"
                                               min="<?= date('Y-m-d') ?>"
                                               value="<?= e($travelDate) ?>" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label fw-semibold" for="bookingPeople">Number of People</label>
                                        <input type="number" name="number_of_people" id="bookingPeople"
                                               class="form-control" min="1" max="100"
                                               value="<?= (int)$numPeople ?>" required>
                                    </div>
                                </div>

                                <button type="submit" class="btn btn-success btn-lg px-4 mt-2">
                                    <i class="bi bi-calendar-check me-1"></i> Submit Booking
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card shadow-sm border-0 sticky-top" style="top:90px;">
                    <div class="card-header bg-dark text-white">
                        <h5 class="mb-0">Price Summary</h5>
                    </div>
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="text-muted">Price per person:</span>
                            <span class="fw-semibold" id="bookingUnitPrice"><?= e(CURRENCY_SYMBOL) ?>0.00</span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-semibold">Estimated Total:</span>
                            <span class="fs-3 fw-bold text-success"
                                  id="bookingTotalPrice"
                                  data-currency="<?= e(CURRENCY_SYMBOL) ?>">
                                <?= e(CURRENCY_SYMBOL) ?>0.00
                            </span>
                        </div>
                        <p class="small text-muted mt-3 mb-0">
                            Final total is verified automatically on our server using the selected package price and number of travelers.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/public_footer.php'; ?>
