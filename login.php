<?php
require_once 'config.php';
startSession();

// Redirect if already logged in
if (checkAuth(getDBConnection())) {
    header('Location: index.php');
    exit;
}

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo = getDBConnection();
    $result = loginUser($_POST['username'], $_POST['password'], $pdo);
    if ($result) {
        header('Location: index.php');
        exit;
    } else {
        $message = 'Invalid username or password (debug: login failed)';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EP Squash Login</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        .login-container { max-width: 400px; margin: 100px auto; padding: 2rem; background: var(--surface-color); border-radius: 8px; box-shadow: var(--shadow); }
        .form-group { margin-bottom: 1rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; }
        .form-group input { width: 100%; padding: 0.75rem; border: 1px solid #ddd; border-radius: 4px; }
        .btn-login { background: var(--primary-color); color: white; padding: 0.75rem; border: none; border-radius: 4px; width: 100%; cursor: pointer; }
        .btn-login:hover { background: #1565c0; }
        .message { padding: 1rem; margin-bottom: 1rem; border-radius: 4px; background: #ffebee; color: #c62828; border: 1px solid #ef5350; }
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
                <li><a href="rankings.php">Rankings</a></li>
                <li><a href="login.php">Login</a></li>
            </ul>
        </nav>
    </header>

    <main class="login-container">
        <h2>Login to EP Squash</h2>
        <?php if ($message): ?>
            <div class="message"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        <form method="post">
            <div class="form-group">
                <label for="username">Username:</label>
                <input type="text" id="username" name="username" required>
            </div>
            <div class="form-group">
                <label for="password">Password:</label>
                <input type="password" id="password" name="password" required>
            </div>
            <button type="submit" class="btn-login">Login</button>
        </form>
        <p style="text-align: center; margin-top: 1rem; color: #666;">
            Default accounts: superuser/admin/player1 (password: password)
        </p>
    </main>
</body>
</html>