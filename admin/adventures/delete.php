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
    set_flash('danger', 'Invalid adventure ID.');
    header('Location: index.php');
    exit();
}

try {
    $stmt = $dbconnection->prepare('SELECT image FROM adventures WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $adventure = $stmt->fetch();

    if (!$adventure) {
        set_flash('danger', 'Adventure not found.');
        header('Location: index.php');
        exit();
    }

    $del = $dbconnection->prepare('DELETE FROM adventures WHERE id = :id');
    $del->execute([':id' => $id]);

    delete_uploaded_image($adventure['image'] ?? '', 'adventures');

    set_flash('success', 'Adventure deleted successfully!');
    header('Location: index.php');
    exit();
} catch (PDOException $e) {
    set_flash('danger', 'Error deleting adventure. Please try again.');
    header('Location: index.php');
    exit();
}
