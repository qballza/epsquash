<?php
require_once 'config.php';

try {
    $pdo = getDBConnection();
    echo "Database connection successful!<br>\n";

    // Create users table (without foreign key first)
    $sql1 = "CREATE TABLE IF NOT EXISTS users (
        id INT PRIMARY KEY AUTO_INCREMENT,
        username VARCHAR(50) UNIQUE NOT NULL,
        password_hash VARCHAR(255) NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        role ENUM('player', 'admin', 'superuser') DEFAULT 'player',
        player_id INT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        last_login TIMESTAMP NULL,
        active BOOLEAN DEFAULT TRUE
    )";

    echo "Creating users table...<br>\n";
    $pdo->exec($sql1);
    echo "Users table created successfully!<br>\n";

    // Create sessions table
    $sql2 = "CREATE TABLE IF NOT EXISTS user_sessions (
        id INT PRIMARY KEY AUTO_INCREMENT,
        user_id INT NOT NULL,
        session_token VARCHAR(255) UNIQUE NOT NULL,
        ip_address VARCHAR(45),
        user_agent TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        expires_at TIMESTAMP NOT NULL
    )";

    echo "Creating user_sessions table...<br>\n";
    $pdo->exec($sql2);
    echo "User_sessions table created successfully!<br>\n";

    // Insert default superuser
    $sql3 = "INSERT IGNORE INTO users (username, email, password_hash, role) VALUES
    ('superuser', 'admin@epsquash.co.za', '\$2y\$10\$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'superuser')";

    echo "Inserting default superuser...<br>\n";
    $pdo->exec($sql3);
    echo "Default superuser created successfully!<br>\n";

    echo "<br><strong>Authentication setup complete!</strong><br>\n";
    echo "Default login: superuser / password<br>\n";
    echo "<strong>CHANGE THE PASSWORD IMMEDIATELY AFTER FIRST LOGIN!</strong><br>\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "<br>\n";
}
?>