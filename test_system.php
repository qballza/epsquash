<?php
require_once 'config.php';

try {
    $pdo = getDBConnection();

    // Test tournament types query
    $tournamentTypes = $pdo->query("SELECT * FROM tournament_types WHERE active = 1 ORDER BY priority_multiplier DESC")->fetchAll(PDO::FETCH_ASSOC);

    echo "Tournament Types Test:\n";
    echo "===================\n";
    foreach ($tournamentTypes as $type) {
        echo "{$type['name']}: {$type['priority_multiplier']}x - {$type['description']}\n";
    }

    // Test rankings query
    $rankings = $pdo->query("
        SELECT r.*, p.name
        FROM rankings r
        JOIN players p ON r.player_id = p.id
        ORDER BY r.total_points DESC LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);

    echo "\nTop 5 Rankings Test:\n";
    echo "===================\n";
    $rank = 1;
    foreach ($rankings as $player) {
        echo "#{$rank} {$player['name']}: {$player['total_points']} points\n";
        $rank++;
    }

    echo "\nAll tests passed successfully!\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>