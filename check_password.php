<?php
require_once 'config.php';

try {
    $pdo = getDBConnection();
    
    $stmt = $pdo->prepare("SELECT username, password_hash FROM users WHERE username = ?");
    $stmt->execute(['superuser']);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user) {
        echo "Username: " . $user['username'] . "\n";
        echo "Hash: " . $user['password_hash'] . "\n";
        
        // Test password verification
        $testPassword = 'password';
        if (password_verify($testPassword, $user['password_hash'])) {
            echo "Password 'password' is correct!\n";
        } else {
            echo "Password 'password' is incorrect!\n";
        }
    } else {
        echo "Superuser not found!\n";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>