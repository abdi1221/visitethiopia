<?php
require_once __DIR__ . '/../../config/connection.php';
require_once __DIR__ . '/../../includes/functions.php';

require_admin_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit();
}

if (!verify_csrf($_POST['csrf_token'] ?? '')) {
    set_flash('danger', 'Invalid security token. Please try again.');
    header('Location: index.php');
    exit();
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$status = $_POST['booking_status'] ?? '';
$redirect = $_POST['redirect'] ?? 'index';
$allowedStatuses = ['Pending', 'Confirmed', 'Cancelled', 'Completed'];

if (!$id || $id <= 0 || !in_array($status, $allowedStatuses, true)) {
    set_flash('danger', 'Invalid booking ID or status.');
    header('Location: index.php');
    exit();
}

try {
    $stmt = $dbconnection->prepare(
        'UPDATE bookings SET booking_status = :status WHERE id = :id'
    );
    $stmt->execute([
        ':status' => $status,
        ':id' => $id,
    ]);

    set_flash('success', "Booking #{$id} marked as {$status}.");
} catch (PDOException $e) {
    set_flash('danger', 'Unable to update booking status.');
}

if ($redirect === 'view') {
    header('Location: view.php?id=' . $id);
} else {
    header('Location: index.php');
}
exit();
