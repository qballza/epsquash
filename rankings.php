<?php
require_once 'config.php';
startSession();
$pdo = getDBConnection();
$isLoggedIn = checkAuth($pdo);
$user = $isLoggedIn ? getCurrentUser($pdo) : null;

// Get rankings ordered by total_points descending
$rankings = $pdo->query("
    SELECT r.player_id, r.total_points, r.matches_played, r.wins, r.losses, r.level, r.previous_rank, p.name
    FROM rankings r
    JOIN players p ON r.player_id = p.id
    ORDER BY r.total_points DESC, r.wins DESC, r.matches_played ASC
")->fetchAll(PDO::FETCH_ASSOC);

// Calculate movement indicators based on ranking changes
$movementIndicators = [];
foreach ($rankings as $index => $player) {
    $currentRank = $index + 1;
    $playerId = $player['player_id'];
    $previousRank = isset($player['previous_rank']) ? $player['previous_rank'] : null;

    if ($previousRank === null) {
        $movementIndicators[$playerId] = [
            'symbol' => '→',
            'change' => 0,
            'class' => 'same',
            'title' => 'Position established'
        ];
    } elseif ($currentRank < $previousRank) {
        $change = $previousRank - $currentRank;
        $movementIndicators[$playerId] = [
            'symbol' => '↑',
            'change' => $change,
            'class' => 'up',
            'title' => "Moved up {$change} position" . ($change > 1 ? 's' : '')
        ];
    } elseif ($currentRank > $previousRank) {
        $change = $currentRank - $previousRank;
        $movementIndicators[$playerId] = [
            'symbol' => '↓',
            'change' => $change,
            'class' => 'down',
            'title' => "Moved down {$change} position" . ($change > 1 ? 's' : '')
        ];
    } else {
        $movementIndicators[$playerId] = [
            'symbol' => '→',
            'change' => 0,
            'class' => 'same',
            'title' => 'No ranking change'
        ];
    }
}

// Get active tournament types for display
$tournamentTypes = $pdo->query("
    SELECT * FROM tournament_types
    WHERE active = 1
    ORDER BY priority_multiplier DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EP Squash - Rankings</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <header>
        <nav>
            <div class="logo">
                <img src="epsquash.png" alt="EP Squash Logo" style="height: 50px; vertical-align: middle; margin-right: 10px;">
                EP Squash Union
            </div>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="about.php">About</a></li>
                <li><a href="rankings.php">Rankings</a></li>
                <li><a href="contact.php">Contact</a></li>
                <?php if ($isLoggedIn): ?>
                    <li class="user-menu profile"><a href="profile.php">Profile</a></li>
                    <?php if ($user['role'] === 'admin'): ?>
                        <li class="user-menu admin">
                            <a href="#" onclick="toggleAdminMenu()">Admin ▼</a>
                            <ul class="admin-submenu" id="adminMenu">
                                <li><a href="admin.php">Record Match</a></li>
                                <li><a href="add_player.php">Add Player</a></li>
                                <li><a href="tournament_types.php">Tournament Types</a></li>
                            </ul>
                        </li>
                    <?php endif; ?>
                    <?php if ($user['role'] === 'superuser'): ?>
                        <li class="user-menu superuser">
                            <a href="#" onclick="toggleSuperuserMenu()">Superuser ▼</a>
                            <ul class="superuser-submenu" id="superuserMenu">
                                <li><a href="superuser.php">User Management</a></li>
                                <li><a href="admin.php">Record Match</a></li>
                                <li><a href="add_player.php">Add Player</a></li>
                                <li><a href="tournament_types.php">Tournament Types</a></li>
                                <li><a href="#" onclick="confirmDeleteAllPoints()">Delete All Points</a></li>
                            </ul>
                        </li>
                    <?php endif; ?>
                    <li><a href="logout.php">Logout (<?php echo htmlspecialchars($user['username']); ?>)</a></li>
                <?php else: ?>
                    <li><a href="login.php">Login</a></li>
                <?php endif; ?>
            </ul>
            <div class="hamburger">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </nav>
    </header>
    <main>
        <section class="rankings">
            <h1>EP Squash Rankings</h1>
            <div class="ranking-info">
                <h2>About Our Local Tournament Ranking System</h2>
                <p>EP Squash uses a priority-based points system for local tournaments where event importance affects point values:</p>
                <ul>
                    <li><strong>Base Points:</strong> Varies by tournament type (see below)</li>
                    <li><strong>Local Tournament Priorities:</strong>
                        <ul style="margin-left: 20px;">
                            <?php foreach ($tournamentTypes as $type): ?>
                                <li><?php echo htmlspecialchars($type['name']); ?>: <?php echo number_format($type['priority_multiplier'], 2); ?>x 
                                    (<?php echo $type['win_points'] * $type['priority_multiplier']; ?> win, <?php echo $type['loss_points'] * $type['priority_multiplier']; ?> loss) - <?php echo htmlspecialchars($type['description']); ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </li>
                </ul>
                <p>Rankings are determined by total weighted points earned from all local tournament matches.</p>
                <p><em>Points Formula: Base Points × Tournament Priority Multiplier</em></p>
            </div>
            <div class="tabs">
                <button class="tab-button active" onclick="openTab(event, 'squashlevels')">EP Squash Rankings</button>
            </div>
            <div id="squashlevels" class="tab-content active">
                <div class="ranking-card">
                    <h3>EP Squash Rankings - Performance Statistics</h3>
                    <p>This tab shows comprehensive player statistics and performance metrics.</p>
                    <table class="ranking-table">
                        <thead>
                            <tr>
                                <th>Rank</th>
                                <th>Movement</th>
                                <th>Player</th>
                                <th>Total Points</th>
                                <th>Matches</th>
                                <th>Wins</th>
                                <th>Losses</th>
                                <th>Win Rate</th>
                                <th>Points Breakdown</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $rank = 1;
                            foreach ($rankings as $player) {
                                $winRate = $player['matches_played'] > 0 ? round(($player['wins'] / $player['matches_played']) * 100, 1) : 0;
                                $pointsFromWins = $player['wins'] * 10;
                                $pointsFromLosses = $player['losses'] * 2;
                                $pointsBreakdown = "{$pointsFromWins}W + {$pointsFromLosses}L";
                                $movement = $movementIndicators[$player['player_id']];

                                echo "<tr>";
                                echo "<td>{$rank}</td>";
                                echo "<td class='movement-indicator {$movement['class']}' title='{$movement['title']}'>{$movement['symbol']}</td>";
                                echo "<td>{$player['name']}</td>";
                                echo "<td><strong>{$player['total_points']}</strong></td>";
                                echo "<td>{$player['matches_played']}</td>";
                                echo "<td>{$player['wins']}</td>";
                                echo "<td>{$player['losses']}</td>";
                                echo "<td>{$winRate}%</td>";
                                echo "<td class='points-breakdown'>{$pointsBreakdown}</td>";
                                echo "</tr>";
                                $rank++;
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </main>
    <footer>
        <p>&copy; 2026 EP Squash Union. All rights reserved.</p>
    </footer>
    <script src="script.js"></script>
</body>
</html>