<?php
require_once __DIR__ . '/auth.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SwiftCoach - Passenger Ticket Booking System</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<header class="navbar">
    <div class="nav-container">
        <a href="index.php" class="brand">
            <span class="brand-badge">SC</span>
            <span>SWIFTCOACH</span>
        </a>
        <nav class="nav-links">
            <a href="index.php">Home</a>
            <a href="about.php">About</a>
            <a href="print_ticket.php">Print Ticket</a>
            <a href="contact.php">Contact Us</a>
            <?php if ($userRole === 'admin'): ?>
                <a href="admin_dashboard.php" style="color:#ea580c; font-weight:700;">Admin</a>
            <?php endif; ?>
            <?php if ($isLoggedIn): ?>
                <a href="my_bookings.php">My Bookings</a>
                <a href="logout.php" class="btn-account">Logout (<?= htmlspecialchars($userName) ?>)</a>
            <?php else: ?>
                <a href="login.php" class="btn-account">My Account</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
