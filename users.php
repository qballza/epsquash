<?php
require_once 'config.php';
startSession();

// Require admin or superuser role
requireAuth(getDBConnection(), ['admin', 'superuser']);

$pdo = getDBConnection();
$user = getCurrentUser($pdo);

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create_user'])) {
        $username = trim($_POST['username']);
        $email = trim($_POST['email']);
        $password = $_POST['password'];
        $role = $_POST['role'];

        if (empty($username) || empty($email) || empty($password)) {
            $error = 'All fields are required';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters long';
        } elseif (!in_array($role, ['player', 'admin', 'superuser'])) {
            $error = 'Invalid role selected';
        } else {
            // Check if username or email already exists
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);

            if ($stmt->rowCount() > 0) {
                $error = 'Username or email already exists';
            } else {
                // Create user
                $password_hash = hashPassword($password);
                $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, ?)");
                $stmt->execute([$username, $email, $password_hash, $role]);
                $message = 'User created successfully!';
            }
        }
    }
}

// Get all users for display
$users = $pdo->query("SELECT id, username, email, role, created_at, last_login, active FROM users ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EP Squash - User Management</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        .admin-container { max-width: 1200px; margin: 0 auto; padding: 2rem; }
        .admin-section { margin-bottom: 2rem; padding: 2rem; background: var(--surface-color); border-radius: 8px; box-shadow: var(--shadow); }
        .section-header { display: flex; align-items: center; margin-bottom: 1.5rem; }
        .section-header h2 { margin: 0; color: var(--primary-color); }
        .section-header .icon { margin-right: 0.5rem; font-size: 1.5rem; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1rem; }
        .form-group { margin-bottom: 1rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; font-weight: 500; color: var(--text-color); }
        .form-group input, .form-group select { width: 100%; padding: 0.75rem; border: 1px solid #ddd; border-radius: 4px; font-size: 1rem; }
        .btn-submit { background: var(--primary-color); color: white; padding: 0.75rem 1.5rem; border: none; border-radius: 4px; cursor: pointer; font-size: 1rem; font-weight: 500; }
        .btn-submit:hover { background: #1565c0; }
        .message { padding: 1rem; margin-bottom: 1rem; border-radius: 4px; }
        .success { background: #e8f5e8; color: #2e7d32; border: 1px solid #4caf50; }
        .error { background: #ffebee; color: #c62828; border: 1px solid #ef5350; }
        .users-table { width: 100%; border-collapse: collapse; margin-top: 1rem; background: white; border-radius: 8px; overflow: hidden; box-shadow: var(--shadow); }
        .users-table th, .users-table td { padding: 0.75rem; text-align: left; border-bottom: 1px solid #eee; }
        .users-table th { background: var(--primary-color); color: white; font-weight: 600; }
        .users-table tr:hover { background: #f5f5f5; }
        .role-badge { padding: 0.25rem 0.5rem; border-radius: 4px; font-size: 0.8rem; font-weight: 600; text-transform: uppercase; }
        .role-superuser { background: #7b1fa2; color: white; }
        .role-admin { background: #f57c00; color: white; }
        .role-player { background: #4caf50; color: white; }
        .status-active { color: #2e7d32; font-weight: 600; }
        .status-inactive { color: #c62828; font-weight: 600; }
        @media (max-width: 768px) { .form-grid { grid-template-columns: 1fr; } .users-table { font-size: 0.9rem; } }
    </style>
</head>
<body>
    <header>
        <nav>
            <div class="logo">
                <img src="epsquash.png" alt="EP Squash Logo" style="height: 50px; vertical-align: middle; margin-right: 10px;">
                EP Squash Admin
            </div>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="rankings.php">Rankings</a></li>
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
                <li><a href="users.php">Users</a></li>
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
            </ul>
            <div class="hamburger">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </nav>
    </header>

    <main class="admin-container">
        <h1>User Management</h1>

        <?php if ($message): ?>
            <div class="message success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="message error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <!-- Create New User -->
        <div class="admin-section">
            <div class="section-header">
                <span class="icon">👤</span>
                <h2>Create New User</h2>
            </div>
            <form method="post">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="username">Username:</label>
                        <input type="text" id="username" name="username" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Email:</label>
                        <input type="email" id="email" name="email" required>
                    </div>
                    <div class="form-group">
                        <label for="password">Password:</label>
                        <input type="password" id="password" name="password" required minlength="6">
                    </div>
                    <div class="form-group">
                        <label for="role">Role:</label>
                        <select id="role" name="role" required>
                            <option value="player">Player</option>
                            <option value="admin">Admin</option>
                            <?php if ($user['role'] === 'superuser'): ?>
                                <option value="superuser">Superuser</option>
                            <?php endif; ?>
                        </select>
                    </div>
                </div>
                <button type="submit" name="create_user" class="btn-submit">Create User</button>
            </form>
        </div>

        <!-- Users List -->
        <div class="admin-section">
            <div class="section-header">
                <span class="icon">📋</span>
                <h2>All Users</h2>
            </div>
            <div style="overflow-x: auto;">
                <table class="users-table">
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Created</th>
                            <th>Last Login</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($u['username']); ?></td>
                                <td><?php echo htmlspecialchars($u['email']); ?></td>
                                <td>
                                    <span class="role-badge role-<?php echo $u['role']; ?>">
                                        <?php echo htmlspecialchars(ucfirst($u['role'])); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="status-<?php echo $u['active'] ? 'active' : 'inactive'; ?>">
                                        <?php echo $u['active'] ? 'Active' : 'Inactive'; ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($u['created_at']); ?></td>
                                <td><?php echo htmlspecialchars($u['last_login'] ?? 'Never'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</body>
</html>