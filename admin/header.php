<?php
require_once __DIR__ . '/../includes/functions.php';

// Protect all admin pages that include header.php
require_admin_login();

$currentScript = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$isDashboard = preg_match('~/admin/index\.php$~', $currentScript) === 1;
$flash = get_flash();

// Determine readable navbar title
$pageTitle = $pageTitle ?? 'Admin Dashboard';
if ($pageTitle === 'Admin Dashboard') {
    if (str_contains($currentScript, '/admin/packages/')) {
        $pageTitle = 'Manage Packages';
    } elseif (str_contains($currentScript, '/admin/adventures/')) {
        $pageTitle = 'Manage Adventures';
    } elseif (str_contains($currentScript, '/admin/destinations/')) {
        $pageTitle = 'Manage Destinations';
    } elseif (str_contains($currentScript, '/admin/bookings/')) {
        $pageTitle = 'Manage Bookings';
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= e($pageTitle) ?> | Visit Ethiopia Admin</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/admin/css/admin.css">
</head>

<body>

<div class="dashboard-wrapper<?= $isDashboard ? '' : ' no-sidebar' ?>">

    <?php if ($isDashboard): ?>
        <?php include __DIR__ . '/sidebar.php'; ?>
    <?php endif; ?>

    <!-- MAIN CONTENT -->
    <main class="main-content">

        <!-- TOP NAVIGATION -->
        <nav class="top-navbar">

            <div class="d-flex align-items-center gap-3 flex-wrap">
                <?php if (!$isDashboard): ?>
                    <a href="<?= BASE_URL ?>/admin/index.php"
                       class="btn btn-outline-primary btn-sm">
                        <i class="bi bi-arrow-left"></i> Dashboard
                    </a>
                <?php endif; ?>

                <h5 class="mb-0"><?= e($pageTitle) ?></h5>
            </div>

            <div class="d-flex align-items-center gap-3 flex-wrap">
                <?php if (!$isDashboard): ?>
                    <div class="management-nav d-none d-lg-flex gap-2">
                        <a href="<?= BASE_URL ?>/admin/packages/index.php"
                           class="btn btn-sm <?= str_contains($currentScript, '/admin/packages/') ? 'btn-primary' : 'btn-light border' ?>">
                            Packages
                        </a>
                        <a href="<?= BASE_URL ?>/admin/adventures/index.php"
                           class="btn btn-sm <?= str_contains($currentScript, '/admin/adventures/') ? 'btn-primary' : 'btn-light border' ?>">
                            Adventures
                        </a>
                        <a href="<?= BASE_URL ?>/admin/destinations/index.php"
                           class="btn btn-sm <?= str_contains($currentScript, '/admin/destinations/') ? 'btn-primary' : 'btn-light border' ?>">
                            Destinations
                        </a>
                        <a href="<?= BASE_URL ?>/admin/bookings/index.php"
                           class="btn btn-sm <?= str_contains($currentScript, '/admin/bookings/') ? 'btn-primary' : 'btn-light border' ?>">
                            Bookings
                        </a>
                    </div>
                <?php endif; ?>

                <div class="admin-info">
                    <i class="bi bi-person-circle"></i>
                    <span class="d-none d-sm-inline"><?= e($_SESSION['admin_name'] ?? 'Administrator') ?></span>
                    <?php if (!$isDashboard): ?>
                        <a href="<?= BASE_URL ?>/admin/logout.php"
                           class="btn btn-outline-danger btn-sm ms-2"
                           title="Logout">
                            <i class="bi bi-box-arrow-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </div>

        </nav>

        <!-- PAGE CONTENT STARTS HERE -->
        <div class="content-area">

            <?php if ($flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert">
                    <?= e($flash['message']) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
