<?php
require_once 'config.php';
startSession();
$pdo = getDBConnection();
$isLoggedIn = checkAuth($pdo);
$user = $isLoggedIn ? getCurrentUser($pdo) : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EP Squash - Access Denied</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <header>
        <nav>
            <div class="logo">
                <img src="epsquash.png" alt="EP Squash Logo" style="height: 50px; vertical-align: middle; margin-right: 10px;">
                EP Squash Union
            </div>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="about.php">About</a></li>
                <li><a href="rankings.php">Rankings</a></li>
                <li><a href="contact.php">Contact</a></li>
                <?php if ($isLoggedIn): ?>
                    <li class="user-menu profile"><a href="profile.php">Profile</a></li>
                    <?php if (in_array($user['role'], ['admin', 'superuser'])): ?>
                        <li class="user-menu admin"><a href="admin.php">Admin</a></li>
                    <?php endif; ?>
                    <li class="user-menu logout"><a href="logout.php">Logout (<?php echo htmlspecialchars($user['username']); ?>)</a></li>
                <?php else: ?>
                    <li><a href="login.php">Login</a></li>
                <?php endif; ?>
            </ul>
            <div class="hamburger">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </nav>
    </header>
    <main>
        <section class="unauthorized">
            <h1>Access Denied</h1>
            <p>You don't have permission to access this page.</p>
            <p>Please contact an administrator if you believe this is an error.</p>
            <a href="index.php" class="btn-primary">Return to Home</a>
        </section>
    </main>
    <footer>
        <p>&copy; 2024 EP Squash Union. All rights reserved.</p>
    </footer>
    <script src="script.js"></script>
</body>
</html>