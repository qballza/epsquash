<?php
require_once 'config.php';
startSession();

// Require superuser role
requireAuth(getDBConnection(), ['superuser']);

$pdo = getDBConnection();
$user = getCurrentUser($pdo);

$message = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['change_role'])) {
        $userId = (int)$_POST['user_id'];
        $newRole = $_POST['new_role'];

        if (!in_array($newRole, ['player', 'admin', 'superuser'])) {
            $error = 'Invalid role selected';
        } else {
            try {
                $stmt = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
                $stmt->execute([$newRole, $userId]);
                $message = 'User role updated successfully';
            } catch(PDOException $e) {
                $error = 'Error updating user role: ' . $e->getMessage();
            }
        }
    }
}

// Handle GET actions
if (isset($_GET['action'])) {
    if ($_GET['action'] === 'delete_all_points') {
        try {
            // Reset all rankings to zero and clear previous ranks
            $pdo->exec("UPDATE rankings SET total_points = 0, matches_played = 0, wins = 0, losses = 0, level = 'Beginner', previous_rank = NULL");

            // Delete all matches
            $pdo->exec("DELETE FROM matches");

            $message = 'All points and rankings have been reset successfully';
        } catch(PDOException $e) {
            $error = 'Error resetting points: ' . $e->getMessage();
        }
    }
}

// Get all users for management
$users = $pdo->query("SELECT id, username, email, role, created_at, last_login FROM users ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EP Squash - Superuser Management</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        .superuser-container { max-width: 1200px; margin: 0 auto; padding: 2rem; }
        .superuser-section { margin-bottom: 2rem; padding: 2rem; background: var(--surface-color); border-radius: 8px; box-shadow: var(--shadow); }
        .section-header { display: flex; align-items: center; margin-bottom: 1.5rem; }
        .section-header h2 { margin: 0; color: var(--primary-color); }
        .section-header .icon { margin-right: 0.5rem; font-size: 1.5rem; }
        .users-table { width: 100%; border-collapse: collapse; margin-top: 1rem; background: white; border-radius: 8px; overflow: hidden; box-shadow: var(--shadow); }
        .users-table th, .users-table td { padding: 0.75rem; text-align: left; border-bottom: 1px solid #eee; }
        .users-table th { background: var(--primary-color); color: white; font-weight: 600; }
        .users-table tr:hover { background: #f5f5f5; }
        .role-badge { display: inline-block; padding: 0.25rem 0.75rem; border-radius: 12px; font-size: 0.75rem; font-weight: 600; text-transform: uppercase; }
        .role-player { background: #2196f3; color: white; }
        .role-admin { background: #ff9800; color: white; }
        .role-superuser { background: #e91e63; color: white; }
        .form-group { margin-bottom: 1rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; font-weight: 500; }
        .form-group select { width: 200px; padding: 0.5rem; border: 1px solid #ddd; border-radius: 4px; }
        .btn-submit { background: var(--primary-color); color: white; padding: 0.5rem 1rem; border: none; border-radius: 4px; cursor: pointer; font-weight: 500; }
        .btn-submit:hover { background: #1565c0; }
        .btn-danger { background: #f44336; color: white; padding: 0.5rem 1rem; border: none; border-radius: 4px; cursor: pointer; font-weight: 500; margin-left: 1rem; }
        .btn-danger:hover { background: #d32f2f; }
        .message { padding: 1rem; margin-bottom: 1rem; border-radius: 4px; }
        .success { background: #e8f5e8; color: #2e7d32; border: 1px solid #4caf50; }
        .error { background: #ffebee; color: #c62828; border: 1px solid #ef5350; }
    </style>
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
                <?php if ($user): ?>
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
        <section class="superuser-container">
            <h1>Superuser Management</h1>

            <?php if ($message): ?>
                <div class="message success"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="message error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <!-- User Management Section (moved to top) -->
            <div class="superuser-section">
                <div class="section-header">
                    <span class="icon">👥</span>
                    <h2>User Management</h2>
                </div>
                <p>Manage user accounts and their roles.</p>

                <table class="users-table">
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Current Role</th>
                            <th>Created</th>
                            <th>Last Login</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($u['username']); ?></td>
                                <td><?php echo htmlspecialchars($u['email']); ?></td>
                                <td><span class="role-badge role-<?php echo $u['role']; ?>"><?php echo $u['role']; ?></span></td>
                                <td><?php echo date('Y-m-d', strtotime($u['created_at'])); ?></td>
                                <td><?php echo $u['last_login'] ? date('Y-m-d H:i', strtotime($u['last_login'])) : 'Never'; ?></td>
                                <td>
                                    <form method="post" style="display: inline;">
                                        <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                        <select name="new_role" onchange="this.form.submit()">
                                            <option value="player" <?php echo $u['role'] === 'player' ? 'selected' : ''; ?>>Player</option>
                                            <option value="admin" <?php echo $u['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                            <option value="superuser" <?php echo $u['role'] === 'superuser' ? 'selected' : ''; ?>>Superuser</option>
                                        </select>
                                        <input type="hidden" name="change_role" value="1">
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="superuser-section">
                <div class="section-header">
                    <span class="icon">⚠️</span>
                    <h2>Danger Zone</h2>
                </div>
                <p>These actions are irreversible and will affect the entire system.</p>

                <button class="btn-danger" onclick="confirmDeleteAllPoints()">
                    Delete All Points & Rankings
                </button>
                <p style="margin-top: 1rem; color: #666; font-size: 0.9rem;">
                    This will reset all player points to zero, clear all match history, and reset all rankings to beginner level.
                </p>
            </div>
        </section>
    </main>
    <footer>
        <p>&copy; 2026 EP Squash Union. All rights reserved.</p>
    </footer>
    <script src="script.js"></script>
</body>
</html>