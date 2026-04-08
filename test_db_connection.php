<?php
require_once 'config.php';

echo "<h2>🔍 Database Connection Test</h2>";
echo "<pre>";

echo "Testing database connection...\n\n";

try {
    $conn = getDBConnection();
    echo "✅ <strong style='color: green;'>Database connection SUCCESSFUL!</strong>\n\n";
    echo "Database: mrfoodie\n";
    echo "Host: 127.0.0.0\n";
    echo "User: " . DB_USER . "\n\n";
    
    // Test query
    $result = $conn->query("SHOW TABLES");
    echo "📊 Tables in database:\n";
    $tableCount = 0;
    while ($row = $result->fetch_array()) {
        echo "  ✅ " . $row[0] . "\n";
        $tableCount++;
    }
    
    if ($tableCount === 0) {
        echo "\n⚠️  <strong style='color: orange;'>No tables found!</strong>\n";
        echo "   Please run database.sql in phpMyAdmin to create tables.\n";
    } else {
        echo "\n✅ Found $tableCount table(s)\n";
    }
    
    // Check required tables
    $requiredTables = ['users', 'user_sessions', 'cart_items', 'orders', 'order_items', 'user_activities'];
    $result = $conn->query("SHOW TABLES");
    $existingTables = [];
    while ($row = $result->fetch_array()) {
        $existingTables[] = $row[0];
    }
    
    echo "\n📋 Required tables check:\n";
    foreach ($requiredTables as $table) {
        if (in_array($table, $existingTables)) {
            echo "  ✅ $table\n";
        } else {
            echo "  ❌ $table (MISSING)\n";
        }
    }
    
    $conn->close();
    
} catch (Exception $e) {
    echo "❌ <strong style='color: red;'>Database connection FAILED!</strong>\n\n";
    echo "Error: " . $e->getMessage() . "\n\n";
    echo "🔧 Troubleshooting:\n";
    echo "1. Check if MySQL is running in XAMPP Control Panel\n";
    echo "2. Verify database credentials in config.php\n";
    echo "3. Make sure database 'mrfoodie_db' exists\n";
    echo "4. Check if MySQL password is required (update config.php)\n";
}

echo "</pre>";
?>
