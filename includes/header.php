<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../includes/functions.php';

$currentPage = getCurrentPage();
$flashMessage = getMessage();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restaurant Menu & Ordering System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <div class="nav-brand">
                <a href="index.php">
                    <i class="fas fa-utensils"></i> Restaurant
                </a>
            </div>
            <ul class="nav-menu">
                <li><a href="index.php" class="<?= $currentPage === 'index.php' ? 'active' : '' ?>">
                    <i class="fas fa-home"></i> Home
                </a></li>
                <li><a href="menu.php" class="<?= $currentPage === 'menu.php' ? 'active' : '' ?>">
                    <i class="fas fa-book-open"></i> Menu
                </a></li>
                <li><a href="search.php" class="<?= $currentPage === 'search.php' ? 'active' : '' ?>">
                    <i class="fas fa-search"></i> Search
                </a></li>
                
                <?php if (isLoggedIn()): ?>
                    <li><a href="my_orders.php" class="<?= $currentPage === 'my_orders.php' ? 'active' : '' ?>">
                        <i class="fas fa-receipt"></i> My Orders
                    </a></li>
                    <li><a href="cart.php" class="<?= $currentPage === 'cart.php' ? 'active' : '' ?>">
                        <i class="fas fa-shopping-cart"></i> Cart
                        <?php if (isset($_SESSION['cart']) && count(value: $_SESSION['cart']) > 0): ?>
                            <span class="cart-badge"><?= count(value: $_SESSION['cart']) ?></span>
                        <?php endif; ?>
                    </a></li>
                    
                    <?php if (isAdmin()): ?>
                        <li class="dropdown">
                            <a href="#" class="dropbtn">
                                <i class="fas fa-cog"></i> Admin <i class="fas fa-caret-down"></i>
                            </a>
                            <div class="dropdown-content">
                                <a href="admin_menu.php"><i class="fas fa-list"></i> Manage Menu</a>
                                <a href="admin_orders.php"><i class="fas fa-clipboard-list"></i> Manage Orders</a>  
                            </div>
                        </li>
                    <?php endif; ?>
                    
                    <li class="dropdown">
                        <a href="#" class="dropbtn">
                            <i class="fas fa-user"></i> <?= sanitize(data: $_SESSION['username']) ?> <i class="fas fa-caret-down"></i>
                        </a>
                        <div class="dropdown-content">
                            <a href="profile.php"><i class="fas fa-id-card"></i> Profile</a>
                            <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                        </div>
                    </li>
                <?php else: ?>
                    <li><a href="login.php" class="<?= $currentPage === 'login.php' ? 'active' : '' ?>">
                        <i class="fas fa-sign-in-alt"></i> Login
                    </a></li>
                    <li><a href="register.php" class="<?= $currentPage === 'register.php' ? 'active' : '' ?>">
                        <i class="fas fa-user-plus"></i> Register
                    </a></li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>

    <?php if ($flashMessage): ?>
        <div class="alert alert-<?= $flashMessage['type'] ?>" id="flashMessage">
            <?= sanitize(data: $flashMessage['message']) ?>
            <span class="close-alert" onclick="this.parentElement.style.display='none';">&times;</span>
        </div>
    <?php endif; ?>

    <main class="main-content">
        <div class="container">