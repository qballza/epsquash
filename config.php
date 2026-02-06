<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'gdskzyxg_epsquash');
define('DB_USER', 'gdskzyxg_admin');
define('DB_PASS', 'epsquash@123');

// Points system configuration
define('WIN_POINTS', 10);
define('LOSS_POINTS', 2);

// Create connection
function getDBConnection() {
    try {
        $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        return $pdo;
    } catch(PDOException $e) {
        die("Connection failed: " . $e->getMessage());
    }
}

// Calculate player level based on points
function calculateLevel($points) {
    if ($points >= 1500) return 'Pro';
    if ($points >= 1000) return 'Advanced';
    if ($points >= 500) return 'Intermediate';
    return 'Beginner';
}

// Update player rankings
function updatePlayerRanking($playerId, $pdo = null) {
    if (!$pdo) $pdo = getDBConnection();

    // Get current rank before updating (for movement calculation)
    try {
        $currentRankStmt = $pdo->prepare("
            SELECT r.player_id,
                   (SELECT COUNT(*) + 1 FROM rankings r2
                    WHERE r2.total_points > r.total_points
                       OR (r2.total_points = r.total_points AND r2.wins > r.wins)
                       OR (r2.total_points = r.total_points AND r2.wins = r.wins AND r2.matches_played < r.matches_played)) as current_rank
            FROM rankings r
            WHERE r.player_id = ?
        ");
        $currentRankStmt->execute([$playerId]);
        $currentRankData = $currentRankStmt->fetch(PDO::FETCH_ASSOC);
        $previousRank = $currentRankData ? $currentRankData['current_rank'] : null;
    } catch(PDOException $e) {
        $previousRank = null; // Column might not exist yet
    }

    // Get total matches, wins, and weighted points based on tournament priority
    $stmt = $pdo->prepare("
        SELECT
            COUNT(m.id) as matches_played,
            SUM(CASE WHEN m.winner_id = ? THEN 1 ELSE 0 END) as wins,
            SUM(CASE WHEN m.winner_id != ? AND (m.player1_id = ? OR m.player2_id = ?) THEN 1 ELSE 0 END) as losses,
            COALESCE(SUM(
                CASE
                    WHEN m.winner_id = ? THEN tt.win_points * COALESCE(tt.priority_multiplier, 1.00)
                    WHEN m.winner_id != ? AND (m.player1_id = ? OR m.player2_id = ?) THEN tt.loss_points * COALESCE(tt.priority_multiplier, 1.00)
                    ELSE 0
                END
            ), 0) as total_points
        FROM matches m
        LEFT JOIN tournament_types tt ON m.tournament_type_id = tt.id
        WHERE m.player1_id = ? OR m.player2_id = ?
    ");
    $stmt->execute([$playerId, $playerId, $playerId, $playerId, $playerId, $playerId, $playerId, $playerId, $playerId, $playerId]);
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);

    $points = $stats['total_points'];
    $level = calculateLevel($points);

    // Update or insert ranking with previous rank (if column exists)
    try {
        $stmt = $pdo->prepare("
            INSERT INTO rankings (player_id, total_points, matches_played, wins, losses, level, previous_rank)
            VALUES (?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
            total_points = VALUES(total_points),
            matches_played = VALUES(matches_played),
            wins = VALUES(wins),
            losses = VALUES(losses),
            level = VALUES(level),
            previous_rank = IF(previous_rank IS NULL, VALUES(previous_rank), previous_rank)
        ");
        $stmt->execute([$playerId, $points, $stats['matches_played'], $stats['wins'], $stats['losses'], $level, $previousRank]);
    } catch(PDOException $e) {
        // Fallback if previous_rank column doesn't exist
        $stmt = $pdo->prepare("
            INSERT INTO rankings (player_id, total_points, matches_played, wins, losses, level)
            VALUES (?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
            total_points = VALUES(total_points),
            matches_played = VALUES(matches_played),
            wins = VALUES(wins),
            losses = VALUES(losses),
            level = VALUES(level)
        ");
        $stmt->execute([$playerId, $points, $stats['matches_played'], $stats['wins'], $stats['losses'], $level]);
    }
}

// Update all previous ranks after ranking changes
function updateAllPreviousRanks($pdo = null) {
    if (!$pdo) $pdo = getDBConnection();

    try {
        // Update previous_rank for all players based on current ranking order
        $pdo->exec("
            SET @rank = 0;
            UPDATE rankings r
            JOIN (
                SELECT player_id, (@rank := @rank + 1) as new_previous_rank
                FROM rankings
                ORDER BY total_points DESC, wins DESC, matches_played ASC
            ) ranked ON r.player_id = ranked.player_id
            SET r.previous_rank = ranked.new_previous_rank
        ");
    } catch(PDOException $e) {
        // Column doesn't exist yet, skip
    }
}

// Authentication functions
function startSession() {
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
}

function loginUser($username, $password, $pdo) {
    $stmt = $pdo->prepare("SELECT id, username, password_hash, role, player_id, active FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && $user['active'] && password_verify($password, $user['password_hash'])) {
        // Create session
        $sessionToken = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', strtotime('+24 hours'));

        $stmt = $pdo->prepare("INSERT INTO user_sessions (user_id, session_token, ip_address, user_agent, expires_at) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$user['id'], $sessionToken, $_SERVER['REMOTE_ADDR'], $_SERVER['HTTP_USER_AGENT'], $expiresAt]);

        // Update last login
        $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")->execute([$user['id']]);

        // Set session
        startSession();
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['player_id'] = $user['player_id'];
        $_SESSION['session_token'] = $sessionToken;

        return true;
    }
    return false;
}

function logoutUser($pdo) {
    startSession();
    if (isset($_SESSION['session_token'])) {
        $pdo->prepare("DELETE FROM user_sessions WHERE session_token = ?")->execute([$_SESSION['session_token']]);
    }
    session_destroy();
}

function checkAuth($pdo) {
    startSession();
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['session_token'])) {
        return false;
    }

    $stmt = $pdo->prepare("SELECT u.id, u.username, u.role, u.player_id FROM users u JOIN user_sessions s ON u.id = s.user_id WHERE u.id = ? AND s.session_token = ? AND s.expires_at > NOW() AND u.active = 1");
    $stmt->execute([$_SESSION['user_id'], $_SESSION['session_token']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        // Refresh session data
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['player_id'] = $user['player_id'];
        return $user;
    }

    logoutUser($pdo);
    return false;
}

function requireAuth($pdo, $requiredRole = null) {
    $user = checkAuth($pdo);
    if (!$user) {
        header('Location: login.php');
        exit;
    }
    if ($requiredRole) {
        // Handle both single role strings and arrays of roles
        $allowedRoles = is_array($requiredRole) ? $requiredRole : [$requiredRole];
        if (!in_array($user['role'], $allowedRoles) && $user['role'] !== 'superuser') {
            header('Location: unauthorized.php');
            exit;
        }
    }
    return $user;
}

function getCurrentUser($pdo) {
    if (!isset($_SESSION['user_id'])) {
        return null;
    }
    
    $stmt = $pdo->prepare("SELECT id, username, email, role, player_id, created_at, last_login FROM users WHERE id = ? AND active = 1");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}
?>