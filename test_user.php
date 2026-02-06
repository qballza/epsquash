<?php
require_once 'config.php';
startSession();

// Simulate a logged-in user
$_SESSION['user_id'] = 1; // Assuming superuser has ID 1

try {
    $pdo = getDBConnection();
    echo "Database connection successful!<br>\n";

    $user = getCurrentUser($pdo);
    if ($user) {
        echo "getCurrentUser works! User: " . $user['username'] . "<br>\n";
        echo "Role: " . $user['role'] . "<br>\n";
        echo "Email: " . $user['email'] . "<br>\n";
    } else {
        echo "getCurrentUser returned null<br>\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "<br>\n";
}
?>