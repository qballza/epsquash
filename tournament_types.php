<?php
require_once 'config.php';
startSession();

// Require admin or superuser role
requireAuth(getDBConnection(), ['admin', 'superuser']);

$pdo = getDBConnection();
$user = getCurrentUser($pdo);

$message = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_tournament_type'])) {
        $name = trim($_POST['tt_name']);
        $multiplier = (float)$_POST['tt_multiplier'];
        $winPoints = (int)$_POST['tt_win_points'];
        $lossPoints = (int)$_POST['tt_loss_points'];
        $description = trim($_POST['tt_description']);

        if (empty($name) || $multiplier <= 0 || $winPoints < 0 || $lossPoints < 0) {
            $error = 'Name, valid multiplier, and non-negative points are required';
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO tournament_types (name, priority_multiplier, win_points, loss_points, description) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$name, $multiplier, $winPoints, $lossPoints, $description]);
                $message = 'Tournament type added successfully';
            } catch(PDOException $e) {
                $error = 'Error adding tournament type: ' . $e->getMessage();
            }
        }
    } elseif (isset($_POST['edit_tournament_type'])) {
        $typeId = (int)$_POST['edit_type_id'];
        $name = trim($_POST['edit_tt_name']);
        $multiplier = (float)$_POST['edit_tt_multiplier'];
        $winPoints = (int)$_POST['edit_tt_win_points'];
        $lossPoints = (int)$_POST['edit_tt_loss_points'];
        $description = trim($_POST['edit_tt_description']);

        if (empty($name) || $multiplier <= 0 || $winPoints < 0 || $lossPoints < 0) {
            $error = 'Name, valid multiplier, and non-negative points are required';
        } else {
            try {
                $stmt = $pdo->prepare("UPDATE tournament_types SET name = ?, priority_multiplier = ?, win_points = ?, loss_points = ?, description = ? WHERE id = ?");
                $stmt->execute([$name, $multiplier, $winPoints, $lossPoints, $description, $typeId]);
                $message = 'Tournament type updated successfully';
            } catch(PDOException $e) {
                $error = 'Error updating tournament type: ' . $e->getMessage();
            }
        }
    } elseif (isset($_POST['toggle_type'])) {
        $typeId = (int)$_POST['type_id'];
        try {
            $stmt = $pdo->prepare("UPDATE tournament_types SET active = NOT active WHERE id = ?");
            $stmt->execute([$typeId]);
            $message = 'Tournament type status updated';
        } catch(PDOException $e) {
            $error = 'Error updating tournament type: ' . $e->getMessage();
        }
    } elseif (isset($_POST['delete_type'])) {
        $typeId = (int)$_POST['type_id'];
        try {
            // Check if type is being used
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM matches WHERE tournament_type_id = ?");
            $stmt->execute([$typeId]);
            $usageCount = $stmt->fetchColumn();

            if ($usageCount > 0) {
                $error = 'Cannot delete tournament type that has been used in matches';
            } else {
                $stmt = $pdo->prepare("DELETE FROM tournament_types WHERE id = ?");
                $stmt->execute([$typeId]);
                $message = 'Tournament type deleted successfully';
            }
        } catch(PDOException $e) {
            $error = 'Error deleting tournament type: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EP Squash - Tournament Types</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        .container { max-width: 1200px; margin: 0 auto; padding: 2rem; }
        .section { margin-bottom: 2rem; padding: 2rem; background: var(--surface-color); border-radius: 8px; box-shadow: var(--shadow); }
        .section-header { display: flex; align-items: center; margin-bottom: 1.5rem; }
        .section-header h1 { margin: 0; color: var(--primary-color); }
        .section-header .icon { margin-right: 0.5rem; font-size: 1.5rem; }
        .types-table { width: 100%; border-collapse: collapse; margin-top: 1rem; background: white; border-radius: 8px; overflow: hidden; box-shadow: var(--shadow); }
        .types-table th, .types-table td { padding: 0.75rem; text-align: left; border-bottom: 1px solid #eee; }
        .types-table th { background: var(--primary-color); color: white; font-weight: 600; }
        .types-table tr:hover { background: #f5f5f5; }
        .status-active { color: #4caf50; font-weight: 600; }
        .status-inactive { color: #f44336; font-weight: 600; }
        .form-group { margin-bottom: 1rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; font-weight: 500; }
        .form-row { display: grid; grid-template-columns: 2fr 1fr 2fr 1fr; gap: 1rem; align-items: end; }
        .form-row input { padding: 0.5rem; border: 1px solid #ddd; border-radius: 4px; }
        .btn-submit { background: var(--primary-color); color: white; padding: 0.5rem 1rem; border: none; border-radius: 4px; cursor: pointer; font-weight: 500; }
        .btn-submit:hover { background: #1565c0; }
        .btn-secondary { background: #757575; color: white; padding: 0.25rem 0.5rem; border: none; border-radius: 4px; cursor: pointer; font-weight: 500; font-size: 0.8rem; }
        .btn-danger { background: #f44336; color: white; padding: 0.25rem 0.5rem; border: none; border-radius: 4px; cursor: pointer; font-weight: 500; font-size: 0.8rem; margin-left: 0.5rem; }
        .btn-danger:hover { background: #d32f2f; }
        .message { padding: 1rem; margin-bottom: 1rem; border-radius: 4px; }
        .success { background: #e8f5e8; color: #2e7d32; border: 1px solid #4caf50; }
        .error { background: #ffebee; color: #c62828; border: 1px solid #ef5350; }
    </style>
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
                <?php if ($user): ?>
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
                    <li class="user-menu logout"><a href="logout.php">Logout (<?php echo htmlspecialchars($user['username']); ?>)</a></li>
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
        <section class="container">
            <div class="section-header">
                <span class="icon">🏆</span>
                <h1>Tournament Type Management</h1>
            </div>

            <?php if ($message): ?>
                <div class="message success"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="message error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <div class="section">
                <h2>Add New Tournament Type</h2>
                <form method="post">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="tt_name">Name *</label>
                            <input type="text" id="tt_name" name="tt_name" required placeholder="e.g., Club Championship">
                        </div>
                        <div class="form-group">
                            <label for="tt_multiplier">Multiplier *</label>
                            <input type="number" id="tt_multiplier" name="tt_multiplier" step="any" min="0" required placeholder="e.g., 1.5, 2.0, 0.8">
                        </div>
                        <div class="form-group">
                            <label for="tt_win_points">Win Points *</label>
                            <input type="number" id="tt_win_points" name="tt_win_points" min="0" required placeholder="10">
                        </div>
                        <div class="form-group">
                            <label for="tt_loss_points">Loss Points *</label>
                            <input type="number" id="tt_loss_points" name="tt_loss_points" min="0" required placeholder="2">
                        </div>
                        <div class="form-group">
                            <label for="tt_description">Description</label>
                            <input type="text" id="tt_description" name="tt_description" placeholder="Brief description">
                        </div>
                        <div class="form-group">
                            <button type="submit" name="add_tournament_type" class="btn-submit">Add Type</button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Edit Tournament Type Form (hidden by default) -->
            <div class="section" id="editSection" style="display: none;">
                <h2>Edit Tournament Type</h2>
                <form method="post" id="editForm">
                    <input type="hidden" name="edit_type_id" id="edit_type_id">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="edit_tt_name">Name *</label>
                            <input type="text" id="edit_tt_name" name="edit_tt_name" required>
                        </div>
                        <div class="form-group">
                            <label for="edit_tt_multiplier">Multiplier *</label>
                            <input type="number" id="edit_tt_multiplier" name="edit_tt_multiplier" step="any" min="0" required>
                        </div>
                        <div class="form-group">
                            <label for="edit_tt_win_points">Win Points *</label>
                            <input type="number" id="edit_tt_win_points" name="edit_tt_win_points" min="0" required>
                        </div>
                        <div class="form-group">
                            <label for="edit_tt_loss_points">Loss Points *</label>
                            <input type="number" id="edit_tt_loss_points" name="edit_tt_loss_points" min="0" required>
                        </div>
                        <div class="form-group">
                            <label for="edit_tt_description">Description</label>
                            <input type="text" id="edit_tt_description" name="edit_tt_description">
                        </div>
                        <div class="form-group">
                            <button type="submit" name="edit_tournament_type" class="btn-submit">Update Type</button>
                            <button type="button" onclick="cancelEdit()" class="btn-secondary" style="margin-left: 0.5rem;">Cancel</button>
                        </div>
                    </div>
                </form>
            </div>

            <div class="section">
                <h2>Existing Tournament Types</h2>
                <table class="types-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Multiplier</th>
                            <th>Win Points</th>
                            <th>Loss Points</th>
                            <th>Description</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $tournamentTypes = $pdo->query("SELECT * FROM tournament_types ORDER BY priority_multiplier DESC")->fetchAll(PDO::FETCH_ASSOC);
                        foreach ($tournamentTypes as $type):
                        ?>
                            <tr>
                                <td><?php echo htmlspecialchars($type['name']); ?></td>
                                <td><?php echo $type['priority_multiplier']; ?>x</td>                                <td><?php echo $type['win_points']; ?></td>
                                <td><?php echo $type['loss_points']; ?></td>                                <td><?php echo htmlspecialchars($type['description'] ?: 'No description'); ?></td>
                                <td><span class="status-<?php echo $type['active'] ? 'active' : 'inactive'; ?>"><?php echo $type['active'] ? 'Active' : 'Inactive'; ?></span></td>
                                <td>
                                    <button type="button" onclick="editType(<?php echo $type['id']; ?>, '<?php echo htmlspecialchars(addslashes($type['name'])); ?>', <?php echo $type['priority_multiplier']; ?>, <?php echo $type['win_points']; ?>, <?php echo $type['loss_points']; ?>, '<?php echo htmlspecialchars(addslashes($type['description'] ?: '')); ?>')" class="btn-secondary" style="margin-right: 0.5rem;">
                                        Edit
                                    </button>
                                    <form method="post" style="display: inline;">
                                        <input type="hidden" name="type_id" value="<?php echo $type['id']; ?>">
                                        <button type="submit" name="toggle_type" class="btn-secondary" style="margin-right: 0.5rem;">
                                            <?php echo $type['active'] ? 'Deactivate' : 'Activate'; ?>
                                        </button>
                                        <button type="submit" name="delete_type" class="btn-danger" onclick="return confirm('Delete this tournament type?')">
                                            Delete
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
    <footer>
        <p>&copy; 2026 EP Squash Union. All rights reserved.</p>
    </footer>
    <script src="script.js"></script>
    <script>
        function editType(id, name, multiplier, winPoints, lossPoints, description) {
            document.getElementById('edit_type_id').value = id;
            document.getElementById('edit_tt_name').value = name;
            document.getElementById('edit_tt_multiplier').value = multiplier;
            document.getElementById('edit_tt_win_points').value = winPoints;
            document.getElementById('edit_tt_loss_points').value = lossPoints;
            document.getElementById('edit_tt_description').value = description;
            document.getElementById('editSection').style.display = 'block';
            document.getElementById('editSection').scrollIntoView({ behavior: 'smooth' });
        }

        function cancelEdit() {
            document.getElementById('editForm').reset();
            document.getElementById('editSection').style.display = 'none';
        }
    </script>
</body>
</html>