<?php
require_once 'config.php';
startSession();

// Require authentication with admin or superuser role
requireAuth(getDBConnection(), ['admin', 'superuser']);

$pdo = getDBConnection();
$user = getCurrentUser($pdo);

// Handle form submissions
$message = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_player'])) {
        try {
            $stmt = $pdo->prepare("INSERT INTO players (name, email, phone) VALUES (?, ?, ?)");
            $stmt->execute([$_POST['name'], $_POST['email'], $_POST['phone']]);
            $message = "Player added successfully!";
        } catch(PDOException $e) {
            $error = "Error adding player: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Player - EP Squash</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        .admin-container { max-width: 800px; margin: 0 auto; padding: 2rem; }
        .admin-section { margin-bottom: 2rem; padding: 2rem; background: var(--surface-color); border-radius: 8px; box-shadow: var(--shadow); }
        .section-header { display: flex; align-items: center; margin-bottom: 1.5rem; }
        .section-header h2 { margin: 0; color: var(--primary-color); }
        .section-header .icon { margin-right: 0.5rem; font-size: 1.5rem; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1rem; }
        .form-group { margin-bottom: 1rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; font-weight: 500; color: var(--text-color); }
        .form-group input { width: 100%; padding: 0.75rem; border: 1px solid #ddd; border-radius: 4px; font-size: 1rem; }
        .btn-submit { background: var(--primary-color); color: white; padding: 0.75rem 1.5rem; border: none; border-radius: 4px; cursor: pointer; font-size: 1rem; font-weight: 500; }
        .btn-submit:hover { background: #1565c0; }
        .message { padding: 1rem; margin-bottom: 1rem; border-radius: 4px; }
        .success { background: #e8f5e8; color: #2e7d32; border: 1px solid #4caf50; }
        .error { background: #ffebee; color: #c62828; border: 1px solid #ef5350; }
        .back-link { display: inline-block; margin-bottom: 1rem; color: var(--primary-color); text-decoration: none; }
        .back-link:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <header>
        <nav>
            <div class="logo">
                <img src="epsquash.png" alt="EP Squash Logo" style="height: 50px; vertical-align: middle; margin-right: 10px;">
                EP Squash
            </div>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="about.php">About</a></li>
                <li><a href="rankings.php">Rankings</a></li>
                <li><a href="contact.php">Contact</a></li>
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
                <li><a href="logout.php">Logout (<?php echo htmlspecialchars($user['username']); ?>)</a></li>
            </ul>
            <div class="hamburger">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </nav>
    </header>

    <main class="admin-container">
        <a href="admin.php" class="back-link">← Back to Admin Panel</a>
        <h1>Add New Player</h1>

        <?php if ($message): ?>
            <div class="message success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="message error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div class="admin-section">
            <div class="section-header">
                <span class="icon">👤</span>
                <h2>Player Information</h2>
            </div>
            <form method="post" class="form-grid">
                <div class="form-group">
                    <label for="name">Player Name *</label>
                    <input type="text" id="name" name="name" required placeholder="Enter full name">
                </div>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" placeholder="player@example.com">
                </div>
                <div class="form-group">
                    <label for="phone">Phone</label>
                    <input type="tel" id="phone" name="phone" placeholder="+27 XX XXX XXXX">
                </div>
                <div class="form-group" style="display: flex; align-items: end;">
                    <button type="submit" name="add_player" class="btn-submit">Add Player</button>
                </div>
            </form>
        </div>
    </main>

    <footer>
        <p>&copy; 2026 EP Squash Union. All rights reserved.</p>
    </footer>

    <script src="script.js"></script>
    <script>
        function toggleAdminMenu() {
            const menu = document.getElementById('adminMenu');
            menu.classList.toggle('active');
        }

        function toggleSuperuserMenu() {
            const menu = document.getElementById('superuserMenu');
            menu.classList.toggle('active');
        }

        function confirmDeleteAllPoints() {
            if (confirm('Are you sure you want to delete ALL player points? This action cannot be undone!')) {
                // This would need to be implemented
                alert('Delete all points functionality not yet implemented');
            }
        }
    </script>
</body>
</html>