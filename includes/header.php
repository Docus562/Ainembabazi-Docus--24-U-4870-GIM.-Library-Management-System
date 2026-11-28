<?php
if (session_status() === PHP_SESSION_NONE) session_start();
$sitePrefix = basename(dirname($_SERVER['SCRIPT_NAME'] ?? '')) === 'manage' ? '../' : '';
if (isset($pdo) && $pdo instanceof PDO && function_exists('log_activity') && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
    log_activity($pdo, 'Page Viewed', 'Opened ' . basename($_SERVER['SCRIPT_NAME'] ?? 'page') . '.');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LibraTrack — Library Management System</title>
    <link rel="stylesheet" href="<?= $sitePrefix ?>assests/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

<!-- Top mini bar -->
<div class="topbar">
    <div class="container topbar-inner">
        <div class="topbar-left">
            <span><i class="fa-solid fa-phone"></i> 0789215421</span>
            <span><i class="fa-solid fa-envelope"></i> info@libratrack.com</span>
        </div>
        <div class="topbar-right">
            <span><i class="fa-regular fa-clock"></i> Mon – Sat: 8:00 AM – 9:00 PM</span>
            
        </div>
    </div>
</div>

<!-- Main navbar -->
<header class="navbar" id="navbar">
    <div class="container nav-container">
        <a href="<?= $sitePrefix ?>index.php" class="logo">
            <span class="logo-icon"><i class="fa-solid fa-book-open-reader"></i></span>
            <span class="logo-text">Libra<span>Track</span></span>
        </a>

        <nav class="nav-links" id="navLinks">
            <a href="<?= $sitePrefix ?>index.php" class="active">Home</a>
            <a href="<?= $sitePrefix ?>books.php">Books</a>
            <a href="<?= $sitePrefix ?>categories.php">Categories</a>
            <a href="<?= $sitePrefix ?>about.php">About</a>
            <a href="<?= $sitePrefix ?>contact.php">Contact</a>
        </nav>

        <div class="nav-actions">
            <?php if (isset($_SESSION['member_id'])): ?>
                <span class="user-greeting">
                    <i class="fa-solid fa-user-circle"></i>
                    Hi, <?= htmlspecialchars($_SESSION['firstname']) ?>
                </span>
                <a href="<?= $sitePrefix ?>dashboard.php" class="btn btn-outline">Dashboard</a>
                <a href="<?= $sitePrefix ?>logout.php" class="btn btn-primary">Logout</a>
            <?php elseif (isset($_SESSION['user_id']) && in_array($_SESSION['role'] ?? '', ['admin', 'librarian'], true)): ?>
                <span class="user-greeting">
                    <i class="fa-solid fa-user-shield"></i>
                    Hi, <?= htmlspecialchars($_SESSION['firstname'] ?? 'Staff') ?>
                </span>
                <a href="<?= $sitePrefix ?><?= $_SESSION['role'] === 'admin' ? 'admin_dashboard.php' : 'librarian_dashboard.php' ?>" class="btn btn-outline">Staff Dashboard</a>
                <a href="<?= $sitePrefix ?>logout.php" class="btn btn-primary">Logout</a>
            <?php else: ?>
                <a href="<?= $sitePrefix ?>login.php" class="btn btn-outline">
                    <i class="fa-solid fa-right-to-bracket"></i> Login
                </a>
                <a href="<?= $sitePrefix ?>register.php" class="btn btn-primary">
                    <i class="fa-solid fa-user-plus"></i> Register
                </a>
            <?php endif; ?>
        </div>

        <button class="menu-toggle" id="menuToggle" aria-label="Menu">
            <i class="fa-solid fa-bars"></i>
        </button>
    </div>
</header>

<div class="page-controls">
    <a class="page-refresh" href="<?= htmlspecialchars($_SERVER['REQUEST_URI'] ?? '/', ENT_QUOTES, 'UTF-8') ?>" aria-label="Refresh page" title="Refresh page">
        <i class="fa-solid fa-rotate-right" aria-hidden="true"></i>
    </a>
    <button id="backToTop" class="back-to-top" aria-label="Back to top" title="Back to top">
        <i class="fa-solid fa-arrow-up" aria-hidden="true"></i>
    </button>
</div>

<main></main>