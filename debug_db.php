<?php
// Simple debug script to check database connection
echo "Debugging database connection...\n\n";

// Check if config.php exists
if (!file_exists('config.php')) {
    die("✗ config.php not found\n");
}

echo "✓ config.php found\n";

// Include config
require_once 'config.php';

echo "✓ config.php loaded\n";

try {
    // Test connection
    $conn->query("SELECT 1");
    echo "✓ Database connection successful\n\n";
    
    // Check database
    $result = $conn->query("SELECT DATABASE() as db_name");
    $db = $result->fetch();
    echo "Database: " . $db['db_name'] . "\n\n";
    
    // Check tables
    $tables = $conn->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    echo "Tables found: " . count($tables) . "\n";
    
    if (!empty($tables)) {
        foreach ($tables as $table) {
            echo "  - $table\n";
        }
    } else {
        echo "✗ No tables found\n";
    }
    
} catch (PDOException $e) {
    echo "✗ Database connection failed: " . $e->getMessage() . "\n";
    echo "Error code: " . $e->getCode() . "\n";
}
?>
