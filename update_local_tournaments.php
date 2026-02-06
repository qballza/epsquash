<?php
require_once 'config.php';

try {
    $pdo = getDBConnection();

    // Clear existing tournament types
    $pdo->exec("DELETE FROM tournament_types");

    // Insert local tournament types with different priorities
    $pdo->exec("
        INSERT INTO tournament_types (name, priority_multiplier, description, color) VALUES
        ('Club Championship', 3.00, 'Annual club championship - highest priority', '#ffd700'),
        ('Monthly Tournament', 2.50, 'Monthly competitive tournaments', '#ff6b35'),
        ('Weekly League', 2.00, 'Regular weekly league matches', '#4caf50'),
        ('Special Event', 1.75, 'Special tournaments and events', '#2196f3'),
        ('Friendly Match', 1.00, 'Casual and friendly matches', '#9c27b0')
    ");

    echo "Local tournament priority system updated successfully!";

} catch(PDOException $e) {
    echo "Error updating tournament types: " . $e->getMessage();
}
?>