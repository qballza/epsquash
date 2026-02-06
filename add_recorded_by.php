<?php
require_once 'config.php';

try {
    $pdo = getDBConnection();

    // Add recorded_by column to matches table
    $pdo->exec("ALTER TABLE matches ADD COLUMN recorded_by INT, ADD FOREIGN KEY (recorded_by) REFERENCES users(id)");

    echo "Successfully added 'recorded_by' column to matches table";

} catch(PDOException $e) {
    echo "Error adding column: " . $e->getMessage();
}
?>