<?php
require_once 'config.php';

try {
    $pdo = getDBConnection();

    // Add Challenge Match tournament type
    $pdo->exec("
        INSERT INTO tournament_types (name, priority_multiplier, description, color) VALUES
        ('Challenge Match', 1.25, 'Player vs player challenge matches', '#ff5722')
    ");

    echo "Challenge Match tournament type added successfully!";

} catch(PDOException $e) {
    echo "Error adding challenge match type: " . $e->getMessage();
}
?>