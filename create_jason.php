<?php
require_once 'config.php';

try {
    $pdo = getDBConnection();

    // Hash the password
    $password = 'jay123';
    $hashedPassword = hashPassword($password);

    // Create user jason
    $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, ?)");
    $stmt->execute(['jason', 'jason@epsquash.co.za', $hashedPassword, 'player']);

    echo "User 'jason' created successfully with password 'jay123'";

} catch(PDOException $e) {
    echo "Error creating user: " . $e->getMessage();
}
?>