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
if (!$id || $id <= 0) {
    set_flash('danger', 'Invalid booking ID.');
    header('Location: index.php');
    exit();
}

try {
    $stmt = $dbconnection->prepare('DELETE FROM bookings WHERE id = :id');
    $stmt->execute([':id' => $id]);

    set_flash('success', 'Booking deleted successfully!');
} catch (PDOException $e) {
    set_flash('danger', 'Unable to delete booking. Please try again.');
}

header('Location: index.php');
exit();
