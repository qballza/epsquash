<?php
require_once 'config.php';

try {
    $pdo = getDBConnection();

    // Add win_points and loss_points columns
    $sql = "
    ALTER TABLE tournament_types ADD COLUMN win_points INT NOT NULL DEFAULT 10;
    ALTER TABLE tournament_types ADD COLUMN loss_points INT NOT NULL DEFAULT 2;
    ";

    $pdo->exec($sql);

    // Update existing records with default values
    $updateSql = "UPDATE tournament_types SET win_points = 10, loss_points = 2 WHERE win_points = 0 OR win_points IS NULL";
    $pdo->exec($updateSql);

    echo "Successfully added win_points and loss_points columns to tournament_types table.\n";

} catch(PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>