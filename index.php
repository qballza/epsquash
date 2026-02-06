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
    <title>EP Squash - Home</title>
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
        <section class="hero">
            <h1>Eastern Province Squash Union</h1>
            <p>The official governing body for squash in the Eastern Province of South Africa. Promoting excellence, community, and growth in squash.</p>
            <div class="hero-stats">
                <div class="stat">
                    <h3>792+</h3>
                    <p>Followers</p>
                </div>
                <div class="stat">
                    <h3>15+</h3>
                    <p>Clubs</p>
                </div>
                <div class="stat">
                    <h3>2026</h3>
                    <p>Season</p>
                </div>
            </div>
            <a href="about.php" class="btn">Learn More About Us</a>
        </section>
        <section class="features">
            <div class="feature">
                <h2>Competitive Leagues</h2>
                <p>Official tournaments and leagues for all skill levels, from beginners to professionals.</p>
            </div>
            <div class="feature">
                <h2>Player Development</h2>
                <p>Coaching programs, training camps, and pathways for aspiring squash players.</p>
            </div>
            <div class="feature">
                <h2>Community Engagement</h2>
                <p>Events, social gatherings, and initiatives to grow squash participation across the province.</p>
            </div>
        </section>
        <section class="news">
            <h2>Latest News</h2>
            <div class="news-item">
                <h3>EP Squash Tournament Success</h3>
                <p>Our first official tournament (Barton Driscoll 2026) had a great turnout. Thanks to all participants and supporters!</p>
            </div>
            <div class="news-item">
                <h3>South Africa at Squash World Cup</h3>
                <p>Proud to support Team SA at the 2025 Squash World Cup in India. Watch the Green and Gold in action!</p>
            </div>
            <div class="news-item">
                <h3>ASSORE Series Boost for SA Squash</h3>
                <p>Exciting news: Top players can now earn ranking points in their own backyard through the ASSORE Series.</p>
            </div>
        </section>
        <section class="events">
            <h2>Upcoming Events</h2>
            <div class="event-grid">
                <div class="event">
                    <h3>Barton Driscoll Tournament 2026</h3>
                    <p>Date: January 2026</p>
                    <p>Location: Port Elizabeth</p>
                    <a href="contact.html" class="btn">Register</a>
                </div>
                <div class="event">
                    <h3>Squash World Cup Support</h3>
                    <p>Watch Team SA in India</p>
                    <p>December 2025</p>
                    <a href="https://www.facebook.com/epsquash" target="_blank" class="btn">Follow Updates</a>
                </div>
            </div>
        </section>
    </main>
    <footer>
        <div class="footer-content">
            <div class="footer-section">
                <h3>EP Squash Union</h3>
                <p>Governing squash in the Eastern Province</p>
                <p>Email: <a href="mailto:epsquash@worldonline.co.za">epsquash@worldonline.co.za</a></p>
            </div>
            <div class="footer-section">
                <h3>Quick Links</h3>
                <ul>
                    <li><a href="about.php">About Us</a></li>
                    <li><a href="rankings.php">Rankings</a></li>
                    <li><a href="contact.php">Contact</a></li>
                    <li><a href="https://www.facebook.com/epsquash" target="_blank">Facebook</a></li>
                </ul>
            </div>
            <div class="footer-section">
                <h3>Follow Us</h3>
                <p>Stay updated with the latest news and events.</p>
                <a href="https://www.facebook.com/epsquash" target="_blank" class="btn">Visit Facebook</a>
            </div>
        </div>
        <p>&copy; 2026 EP Squash Union. All rights reserved.</p>
    </footer>
    <script src="script.js"></script>
</body>
</html>
