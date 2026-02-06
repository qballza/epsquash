<?php
require_once 'config.php';
startSession();

// Require authentication with admin or superuser role
requireAuth(getDBConnection(), ['admin', 'superuser']);

$pdo = getDBConnection();
$user = getCurrentUser($pdo);

// Handle form submissions
$message = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_match'])) {
        try {
            $player1_id = $_POST['player1_id'];
            $player2_id = $_POST['player2_id'];
            $player1_score = (int)$_POST['player1_score'];
            $player2_score = (int)$_POST['player2_score'];

            if ($player1_id == $player2_id) {
                $error = "Players must be different!";
            } elseif ($player1_score == $player2_score) {
                $error = "Scores cannot be tied in squash!";
            } else {
                $winner_id = $player1_score > $player2_score ? $player1_id : $player2_id;

                $stmt = $pdo->prepare("INSERT INTO matches (player1_id, player2_id, player1_score, player2_score, winner_id, match_date, tournament_type_id, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$player1_id, $player2_id, $player1_score, $player2_score, $winner_id, $_POST['match_date'], $_POST['tournament_type_id'], $_POST['notes']]);

                // Update rankings
                updatePlayerRanking($player1_id, $pdo);
                updatePlayerRanking($player2_id, $pdo);
                updateAllPreviousRanks($pdo);

                $message = "Match recorded successfully!";
            }
        } catch(PDOException $e) {
            $error = "Error recording match: " . $e->getMessage();
        }
    }
}

// Get all players for dropdowns
$players = $pdo->query("SELECT id, name FROM players ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

// Get tournament types
$tournamentTypes = $pdo->query("SELECT id, name, priority_multiplier, description FROM tournament_types WHERE active = 1 ORDER BY priority_multiplier DESC")->fetchAll(PDO::FETCH_ASSOC);

// Get recent matches
$recentMatches = $pdo->query("
    SELECT m.*, p1.name as player1_name, p2.name as player2_name, pw.name as winner_name, tt.name as tournament_type_name
    FROM matches m
    JOIN players p1 ON m.player1_id = p1.id
    JOIN players p2 ON m.player2_id = p2.id
    LEFT JOIN players pw ON m.winner_id = pw.id
    LEFT JOIN tournament_types tt ON m.tournament_type_id = tt.id
    ORDER BY m.match_date DESC LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EP Squash Admin</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        .admin-container { max-width: 1200px; margin: 0 auto; padding: 2rem; }
        .admin-section { margin-bottom: 2rem; padding: 2rem; background: var(--surface-color); border-radius: 8px; box-shadow: var(--shadow); }
        .section-header { display: flex; align-items: center; margin-bottom: 1.5rem; }
        .section-header h2 { margin: 0; color: var(--primary-color); }
        .section-header .icon { margin-right: 0.5rem; font-size: 1.5rem; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1rem; }
        .form-group { margin-bottom: 1rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; font-weight: 500; color: var(--text-color); }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 0.75rem; border: 1px solid #ddd; border-radius: 4px; font-size: 1rem; }
        .form-group textarea { resize: vertical; min-height: 80px; }
        .btn-submit { background: var(--primary-color); color: white; padding: 0.75rem 1.5rem; border: none; border-radius: 4px; cursor: pointer; font-size: 1rem; font-weight: 500; }
        .btn-submit:hover { background: #1565c0; }
        .message { padding: 1rem; margin-bottom: 1rem; border-radius: 4px; }
        .success { background: #e8f5e8; color: #2e7d32; border: 1px solid #4caf50; }
        .error { background: #ffebee; color: #c62828; border: 1px solid #ef5350; }
        .matches-table { width: 100%; border-collapse: collapse; margin-top: 1rem; background: white; border-radius: 8px; overflow: hidden; box-shadow: var(--shadow); }
        .matches-table th, .matches-table td { padding: 0.75rem; text-align: left; border-bottom: 1px solid #eee; }
        .matches-table th { background: var(--primary-color); color: white; font-weight: 600; }
        .matches-table tr:hover { background: #f5f5f5; }
        .score-input { display: flex; align-items: center; }
        .score-input label { margin-right: 0.5rem; min-width: 120px; }
        .score-input select { width: 80px; }
        .match-form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
        @media (max-width: 768px) { .match-form-grid { grid-template-columns: 1fr; } .form-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <header>
        <nav>
            <div class="logo">
                <img src="epsquash.png" alt="EP Squash Logo" style="height: 50px; vertical-align: middle; margin-right: 10px;">
                EP Squash Admin
            </div>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="rankings.php">Rankings</a></li>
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
                <li><a href="users.php">Users</a></li>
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
                <li class="user-menu logout"><a href="logout.php">Logout (<?php echo htmlspecialchars($user['username']); ?>)</a></li>
            </ul>
            <div class="hamburger">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </nav>
    </header>

    <main class="admin-container">
        <h1>EP Squash Administration Panel</h1>

        <?php if ($message): ?>
            <div class="message success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="message error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div class="admin-section">
            <div class="section-header">
                <span class="icon">🎾</span>
                <h2>Record Match Result</h2>
                <small style="color: #666; margin-left: auto;">Best of 5 games, each to 11 points</small>
            </div>
            <form method="post" class="match-form-grid">
                <div>
                    <div class="form-group">
                        <label for="player1_id">Player 1 *</label>
                        <select id="player1_id" name="player1_id" required>
                            <option value="">Select Player 1</option>
                            <?php foreach ($players as $player): ?>
                                <option value="<?php echo $player['id']; ?>"><?php echo htmlspecialchars($player['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group score-input">
                        <label for="player1_score">Player 1 Games Won *</label>
                        <select id="player1_score" name="player1_score" required>
                            <option value="0">0</option>
                            <option value="1">1</option>
                            <option value="2">2</option>
                            <option value="3">3</option>
                        </select>
                    </div>
                </div>
                <div>
                    <div class="form-group">
                        <label for="player2_id">Player 2 *</label>
                        <select id="player2_id" name="player2_id" required>
                            <option value="">Select Player 2</option>
                            <?php foreach ($players as $player): ?>
                                <option value="<?php echo $player['id']; ?>"><?php echo htmlspecialchars($player['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group score-input">
                        <label for="player2_score">Player 2 Games Won *</label>
                        <select id="player2_score" name="player2_score" required>
                            <option value="0">0</option>
                            <option value="1">1</option>
                            <option value="2">2</option>
                            <option value="3">3</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label for="match_date">Match Date *</label>
                    <input type="date" id="match_date" name="match_date" required value="<?php echo date('Y-m-d'); ?>">
                </div>
                <div class="form-group">
                    <label for="tournament_type_id">Tournament Type *</label>
                    <select id="tournament_type_id" name="tournament_type_id" required>
                        <option value="">Select Tournament Type</option>
                        <?php foreach ($tournamentTypes as $type): ?>
                            <option value="<?php echo $type['id']; ?>" title="<?php echo htmlspecialchars($type['description']); ?>">
                                <?php echo htmlspecialchars($type['name']); ?> (<?php echo $type['priority_multiplier']; ?>x points)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group" style="grid-column: span 2;">
                    <label for="notes">Notes</label>
                    <textarea id="notes" name="notes" placeholder="Additional match details..."></textarea>
                </div>
                <div class="form-group" style="grid-column: span 2; display: flex; justify-content: center;">
                    <button type="submit" name="add_match" class="btn-submit">Record Match</button>
                </div>
            </form>
        </div>

        <div class="admin-section">
            <div class="section-header">
                <span class="icon">📊</span>
                <h2>Recent Matches</h2>
            </div>
            <?php if (empty($recentMatches)): ?>
                <p>No matches recorded yet.</p>
            <?php else: ?>
                <table class="matches-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Player 1</th>
                            <th>Games</th>
                            <th>Player 2</th>
                            <th>Winner</th>
                            <th>Type</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentMatches as $match): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($match['match_date']); ?></td>
                                <td><?php echo htmlspecialchars($match['player1_name']); ?></td>
                                <td><?php echo htmlspecialchars($match['player1_score'] . ' - ' . $match['player2_score']); ?></td>
                                <td><?php echo htmlspecialchars($match['player2_name']); ?></td>
                                <td><?php echo htmlspecialchars($match['winner_name']); ?></td>
                                <td><?php echo htmlspecialchars($match['tournament_type_name'] ?: 'Local'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </main>

    <footer>
        <p>&copy; 2026 EP Squash Union. All rights reserved.</p>
    </footer>

    <script>
        function toggleAdminMenu() {
            const menu = document.getElementById('adminMenu');
            menu.classList.toggle('active');
        }

        function toggleSuperuserMenu() {
            const menu = document.getElementById('superuserMenu');
            menu.classList.toggle('active');
        }

        function confirmDeleteAllPoints() {
            if (confirm('Are you sure you want to delete ALL player points? This action cannot be undone!')) {
                // This would need to be implemented
                alert('Delete all points functionality not yet implemented');
            }
        }

        // Simple validation to prevent same player selection
        document.getElementById('player1_id').addEventListener('change', function() {
            const player2 = document.getElementById('player2_id');
            if (this.value === player2.value && player2.value !== '') {
                alert('Please select different players.');
                this.value = '';
            }
        });
        document.getElementById('player2_id').addEventListener('change', function() {
            const player1 = document.getElementById('player1_id');
            if (this.value === player1.value && player1.value !== '') {
                alert('Please select different players.');
                this.value = '';
            }
        });
    </script>
</body>
</html>