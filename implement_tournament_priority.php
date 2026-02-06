<?php
require_once 'config.php';

try {
    $pdo = getDBConnection();

    // Add tournament types table
    $pdo->exec("
        CREATE TABLE tournament_types (
            id INT PRIMARY KEY AUTO_INCREMENT,
            name VARCHAR(50) NOT NULL UNIQUE,
            priority_multiplier DECIMAL(3,2) NOT NULL DEFAULT 1.00,
            description TEXT,
            color VARCHAR(7) DEFAULT '#2196f3',
            active BOOLEAN DEFAULT TRUE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");

    // Add tournament_type_id to matches table
    $pdo->exec("ALTER TABLE matches ADD COLUMN tournament_type_id INT DEFAULT 1");
    $pdo->exec("ALTER TABLE matches ADD FOREIGN KEY (tournament_type_id) REFERENCES tournament_types(id)");

    // Insert default tournament types
    $pdo->exec("
        INSERT INTO tournament_types (name, priority_multiplier, description, color) VALUES
        ('Local', 1.00, 'Local club tournaments and events', '#2196f3'),
        ('Provincial', 1.50, 'Provincial level competitions', '#ff9800'),
        ('National', 2.00, 'National championships and tournaments', '#4caf50'),
        ('International', 3.00, 'International competitions and world events', '#9c27b0')
    ");

    echo "Tournament priority system successfully implemented!";

} catch(PDOException $e) {
    echo "Error implementing tournament priority system: " . $e->getMessage();
}
?>