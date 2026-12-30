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
    set_flash('danger', 'Invalid package ID.');
    header('Location: index.php');
    exit();
}

try {
    // Check if package exists
    $stmt = $dbconnection->prepare('SELECT image FROM packages WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $package = $stmt->fetch();

    if (!$package) {
        set_flash('danger', 'Package not found.');
        header('Location: index.php');
        exit();
    }

    // Check if package has existing bookings (safe deletion protection)
    try {
        $chk = $dbconnection->prepare('SELECT COUNT(*) FROM bookings WHERE package_id = :id');
        $chk->execute([':id' => $id]);
        if ((int)$chk->fetchColumn() > 0) {
            set_flash('warning', 'Cannot delete this package because it has existing bookings. Set it to Inactive instead.');
            header('Location: index.php');
            exit();
        }
    } catch (PDOException $e) {
        // Bookings table may not exist yet
    }

    $del = $dbconnection->prepare('DELETE FROM packages WHERE id = :id');
    $del->execute([':id' => $id]);

    delete_uploaded_image($package['image'] ?? '', 'packages');

    set_flash('success', 'Package deleted successfully!');
    header('Location: index.php');
    exit();
} catch (PDOException $e) {
    set_flash('danger', 'Unable to delete package. It may be linked to existing records.');
    header('Location: index.php');
    exit();
}
