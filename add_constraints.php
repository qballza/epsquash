<?php
require_once 'config.php';

try {
    $pdo = getDBConnection();
    echo "Database connection successful!<br>\n";

    // Check if tables exist
    $result = $pdo->query("SHOW TABLES LIKE 'users'");
    if ($result->rowCount() == 0) {
        echo "Users table does not exist! Please run install_auth.php first.<br>\n";
        exit;
    }

    $result = $pdo->query("SHOW TABLES LIKE 'user_sessions'");
    if ($result->rowCount() == 0) {
        echo "User_sessions table does not exist! Please run install_auth.php first.<br>\n";
        exit;
    }

    echo "Both tables exist. Adding foreign key constraints...<br>\n";

    // Add foreign key constraints
    try {
        $pdo->exec("ALTER TABLE users ADD CONSTRAINT fk_users_player_id FOREIGN KEY (player_id) REFERENCES players(id) ON DELETE SET NULL");
        echo "Added foreign key constraint to users table.<br>\n";
    } catch (Exception $e) {
        echo "Note: Foreign key constraint for users table may already exist or players table may not exist: " . $e->getMessage() . "<br>\n";
    }

    try {
        $pdo->exec("ALTER TABLE user_sessions ADD CONSTRAINT fk_sessions_user_id FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE");
        echo "Added foreign key constraint to user_sessions table.<br>\n";
    } catch (Exception $e) {
        echo "Note: Foreign key constraint for user_sessions table may already exist: " . $e->getMessage() . "<br>\n";
    }

    echo "<br><strong>Foreign key constraints setup complete!</strong><br>\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "<br>\n";
}
?>