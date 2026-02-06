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
    <title>EP Squash - Contact</title>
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
                    <?php if ($user['role'] === 'admin'): ?>
                        <li class="user-menu admin">
                            <a href="#" onclick="toggleAdminMenu()">Admin ▼</a>
                            <ul class="admin-submenu" id="adminMenu">
                                <li><a href="admin.php">Record Match</a></li>
                                <li><a href="add_player.php">Add Player</a></li>
                                <li><a href="tournament_types.php">Tournament Types</a></li>
                            </ul>
                        </li>
                    <?php endif; ?>
                    <?php if ($user['role'] === 'superuser'): ?>
                        <li class="user-menu superuser">
                            <a href="#" onclick="toggleSuperuserMenu()">Superuser ▼</a>
                            <ul class="superuser-submenu" id="superuserMenu">
                                <li><a href="superuser.php">User Management</a></li>
                                <li><a href="admin.php">Record Match</a></li>
                                <li><a href="add_player.php">Add Player</a></li>
                                <li><a href="tournament_types.php">Tournament Types</a></li>
                                <li><a href="#" onclick="confirmDeleteAllPoints()">Delete All Points</a></li>
                            </ul>
                        </li>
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
        <section class="contact">
            <h1>Contact Us</h1>
            <p>Get in touch with EP Squash for inquiries, memberships, or event details.</p>
            <p>Email: <a href="mailto:epsquash@worldonline.co.za">epsquash@worldonline.co.za</a></p>
            <p>Phone: <a href="tel:+27411234567">+27 41 123 4567</a></p>
            <p>Address: 123 Squash Lane, Port Elizabeth, South Africa</p>
            <p>Facebook: <a href="https://www.facebook.com/epsquash" target="_blank">@epsquash</a></p>
        </section>
    </main>
    <footer>
        <p>&copy; 2023 EP Squash. All rights reserved.</p>
    </footer>
    <script src="script.js"></script>
</body>
</html>
