<?php
require_once 'config.php';
$pdo = getDBConnection();

try {
    // Reset all rankings to zero
    $stmt = $pdo->prepare("UPDATE rankings SET total_points = 0, matches_played = 0, wins = 0, losses = 0, level = 'Beginner'");
    $stmt->execute();

    echo "All player rankings have been reset to zero points and Beginner level.";
} catch(PDOException $e) {
    echo "Error resetting rankings: " . $e->getMessage();
}
?>