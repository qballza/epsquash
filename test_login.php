<?php
require_once 'config.php';

try {
    $pdo = getDBConnection();
    echo "Testing login function...\n";

    // Test login with superuser/password
    $result = loginUser('superuser', 'password', $pdo);
    if ($result) {
        echo "Login successful!\n";
        echo "User: " . $_SESSION['username'] . "\n";
        echo "Role: " . $_SESSION['role'] . "\n";
    } else {
        echo "Login failed!\n";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>