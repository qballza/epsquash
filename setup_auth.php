<?php
// Setup authentication tables
require_once 'config.php';

try {
    $pdo = getDBConnection();

    // Read and execute the schema file
    $schema = file_get_contents('database_schema.sql');

    // Split into individual statements
    $statements = array_filter(array_map('trim', explode(';', $schema)));

    foreach ($statements as $statement) {
        if (!empty($statement) && !preg_match('/^--/', $statement)) {
            $pdo->exec($statement);
        }
    }

    echo "<h2>Authentication setup completed successfully!</h2>";
    echo "<p>The users table has been created with default accounts:</p>";
    echo "<ul>";
    echo "<li><strong>superuser</strong> - password: password (full system access)</li>";
    echo "<li><strong>admin</strong> - password: password (admin panel access)</li>";
    echo "<li><strong>player1</strong> - password: password (player access)</li>";
    echo "</ul>";
    echo "<p><a href='login.php'>Go to Login Page</a></p>";

} catch (Exception $e) {
    echo "<h2>Error setting up authentication:</h2>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
}
?>