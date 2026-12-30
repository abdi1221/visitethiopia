<?php
require_once __DIR__ . '/functions.php';

$pageTitle = $pageTitle ?? 'Visit Ethiopia | Explore the Land of Origins';
$currentPage = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Public Stylesheet -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark ve-navbar sticky-top">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="<?= BASE_URL ?>/index.php">
            <i class="bi bi-compass fs-4"></i>
            <span>Visit Ethiopia</span>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#veNav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="veNav">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1">
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'index.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>/index.php">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= in_array($currentPage, ['packages.php', 'package-details.php'], true) ? 'active' : '' ?>" href="<?= BASE_URL ?>/packages.php">Packages</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= in_array($currentPage, ['adventures.php', 'adventure-details.php'], true) ? 'active' : '' ?>" href="<?= BASE_URL ?>/adventures.php">Adventures</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= in_array($currentPage, ['destinations.php', 'destination-details.php'], true) ? 'active' : '' ?>" href="<?= BASE_URL ?>/destinations.php">Destinations</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $currentPage === 'contact.php' ? 'active' : '' ?>" href="<?= BASE_URL ?>/contact.php">Contact</a>
                </li>
                <li class="nav-item ms-lg-2">
                    <a class="btn btn-ve-gold btn-sm px-3 py-2" href="<?= BASE_URL ?>/booking.php">
                        <i class="bi bi-calendar-check me-1"></i> Book Now
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<main>
