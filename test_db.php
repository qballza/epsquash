<?php
// Test PHP and PDO
echo "PHP Version: " . phpversion() . "<br>";
echo "PDO Available: " . (class_exists('PDO') ? 'Yes' : 'No') . "<br>";

if (class_exists('PDO')) {
    echo "PDO Drivers: " . implode(', ', PDO::getAvailableDrivers()) . "<br>";
}

// Test database connection
try {
    $pdo = new PDO("mysql:host=localhost;dbname=gdskzyxg_epsquash", "gdskzyxg_admin", "epsquash@123");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "Database connection successful!<br>";

    // Test query
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM players");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "Players table has " . $result['count'] . " records.<br>";

    // Test rankings
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM rankings");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "Rankings table has " . $result['count'] . " records.<br>";

} catch(PDOException $e) {
    echo "Database error: " . $e->getMessage() . "<br>";
    echo "Error code: " . $e->getCode() . "<br>";
}
?>