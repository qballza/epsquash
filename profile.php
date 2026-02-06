<?php
require_once 'config.php';
startSession();

// Require authentication
requireAuth(getDBConnection(), ['player', 'admin', 'superuser']);

$pdo = getDBConnection();
$user = getCurrentUser($pdo);

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['change_password'])) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];

        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $error = 'All password fields are required';
        } elseif ($new_password !== $confirm_password) {
            $error = 'New passwords do not match';
        } elseif (strlen($new_password) < 6) {
            $error = 'New password must be at least 6 characters long';
        } else {
            // Verify current password
            $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = ?");
            $stmt->execute([$user['id']]);
            $user_data = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!password_verify($current_password, $user_data['password_hash'])) {
                $error = 'Current password is incorrect';
            } else {
                // Update password
                $new_hash = hashPassword($new_password);
                $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                $stmt->execute([$new_hash, $user['id']]);
                $message = 'Password changed successfully!';
            }
        }
    } elseif (isset($_POST['update_profile'])) {
        $email = trim($_POST['email']);

        if (empty($email)) {
            $error = 'Email is required';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address';
        } else {
            // Check if email is already taken by another user
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt->execute([$email, $user['id']]);

            if ($stmt->rowCount() > 0) {
                $error = 'This email is already in use by another account';
            } else {
                // Update email
                $stmt = $pdo->prepare("UPDATE users SET email = ? WHERE id = ?");
                $stmt->execute([$email, $user['id']]);
                $message = 'Profile updated successfully!';
                $user['email'] = $email; // Update local user data
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EP Squash - My Profile</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        .profile-container { max-width: 800px; margin: 0 auto; padding: 2rem; }
        .profile-section { margin-bottom: 2rem; padding: 2rem; background: var(--surface-color); border-radius: 8px; box-shadow: var(--shadow); }
        .section-header { display: flex; align-items: center; margin-bottom: 1.5rem; }
        .section-header h2 { margin: 0; color: var(--primary-color); }
        .section-header .icon { margin-right: 0.5rem; font-size: 1.5rem; }
        .form-group { margin-bottom: 1rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; font-weight: 500; color: var(--text-color); }
        .form-group input { width: 100%; padding: 0.75rem; border: 1px solid #ddd; border-radius: 4px; font-size: 1rem; }
        .btn-submit { background: var(--primary-color); color: white; padding: 0.75rem 1.5rem; border: none; border-radius: 4px; cursor: pointer; font-size: 1rem; font-weight: 500; }
        .btn-submit:hover { background: #1565c0; }
        .message { padding: 1rem; margin-bottom: 1rem; border-radius: 4px; }
        .success { background: #e8f5e8; color: #2e7d32; border: 1px solid #4caf50; }
        .error { background: #ffebee; color: #c62828; border: 1px solid #ef5350; }
        .profile-info { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1rem; margin-bottom: 1rem; }
        .info-item { padding: 1rem; background: #f5f5f5; border-radius: 4px; }
        .info-label { font-weight: 600; color: #666; font-size: 0.9rem; text-transform: uppercase; letter-spacing: 0.5px; }
        .info-value { font-size: 1.1rem; color: var(--text-color); margin-top: 0.25rem; }
        .password-form { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; }
        @media (max-width: 768px) { .password-form { grid-template-columns: 1fr; } .profile-info { grid-template-columns: 1fr; } }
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
            </ul>
            <div class="hamburger">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </nav>
    </header>

    <main class="profile-container">
        <h1>My Profile</h1>

        <?php if ($message): ?>
            <div class="message success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="message error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <!-- Profile Information -->
        <div class="profile-section">
            <div class="section-header">
                <span class="icon">👤</span>
                <h2>Profile Information</h2>
            </div>
            <div class="profile-info">
                <div class="info-item">
                    <div class="info-label">Username</div>
                    <div class="info-value"><?php echo htmlspecialchars($user['username']); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Role</div>
                    <div class="info-value"><?php echo htmlspecialchars(ucfirst($user['role'])); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Member Since</div>
                    <div class="info-value"><?php echo htmlspecialchars($user['created_at'] ?? 'N/A'); ?></div>
                </div>
                <div class="info-item">
                    <div class="info-label">Last Login</div>
                    <div class="info-value"><?php echo htmlspecialchars($user['last_login'] ?? 'Never'); ?></div>
                </div>
            </div>
        </div>

        <!-- Update Profile -->
        <div class="profile-section">
            <div class="section-header">
                <span class="icon">📧</span>
                <h2>Update Profile</h2>
            </div>
            <form method="post">
                <div class="form-group">
                    <label for="email">Email Address:</label>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                </div>
                <button type="submit" name="update_profile" class="btn-submit">Update Profile</button>
            </form>
        </div>

        <!-- Change Password -->
        <div class="profile-section">
            <div class="section-header">
                <span class="icon">🔒</span>
                <h2>Change Password</h2>
            </div>
            <form method="post">
                <div class="password-form">
                    <div class="form-group">
                        <label for="current_password">Current Password:</label>
                        <input type="password" id="current_password" name="current_password" required>
                    </div>
                    <div class="form-group">
                        <label for="new_password">New Password:</label>
                        <input type="password" id="new_password" name="new_password" required minlength="6">
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Confirm New Password:</label>
                        <input type="password" id="confirm_password" name="confirm_password" required minlength="6">
                    </div>
                </div>
                <button type="submit" name="change_password" class="btn-submit">Change Password</button>
            </form>
        </div>
    </main>

    <script>
        // Password confirmation validation
        document.getElementById('confirm_password').addEventListener('input', function() {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = this.value;
            this.setCustomValidity(newPassword !== confirmPassword ? 'Passwords do not match' : '');
        });
    </script>
</body>
</html>