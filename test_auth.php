<?php
require_once 'config.php';

try {
    $pdo = getDBConnection();
    echo "Database connection successful!\n";

    // Check if users table exists
    $result = $pdo->query("SHOW TABLES LIKE 'users'");
    if ($result->rowCount() > 0) {
        echo "Users table exists!\n";

        // Check if superuser exists
        $stmt = $pdo->prepare("SELECT id, username, role FROM users WHERE username = ?");
        $stmt->execute(['superuser']);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user) {
            echo "Superuser found: " . $user['username'] . " (role: " . $user['role'] . ")\n";
        } else {
            echo "Superuser not found!\n";
        }
    } else {
        echo "Users table does not exist!\n";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>