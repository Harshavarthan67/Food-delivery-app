<?php
/**
 * Database Setup Script
 * This script will create the database and all required tables
 * 
 * Access this file in browser: http://localhost/siva_project/setup_database.php
 */

// Database configuration (same as config.php)
$db_host = '127.0.0.1';
$db_user = 'root';
$db_pass = ''; // Change if you have MySQL password
$db_name = 'mrfoodie';
$db_port = 3307;

echo "<!DOCTYPE html><html><head><title>Database Setup - MRFOODIE</title>";
echo "<style>
    body { font-family: Arial, sans-serif; max-width: 800px; margin: 50px auto; padding: 20px; }
    .success { color: green; background: #d4edda; padding: 10px; border-radius: 5px; margin: 10px 0; }
    .error { color: red; background: #f8d7da; padding: 10px; border-radius: 5px; margin: 10px 0; }
    .info { color: #0c5460; background: #d1ecf1; padding: 10px; border-radius: 5px; margin: 10px 0; }
    pre { background: #f4f4f4; padding: 15px; border-radius: 5px; overflow-x: auto; }
    h2 { color: #667eea; }
</style></head><body>";

echo "<h2>🔧 MRFOODIE Database Setup</h2>";

// Step 1: Connect to MySQL (without database)
echo "<h3>Step 1: Connecting to MySQL...</h3>";
$conn = new mysqli($db_host, $db_user, $db_pass, '', $db_port);

if ($conn->connect_error) {
    echo "<div class='error'>❌ Connection failed: " . $conn->connect_error . "</div>";
    echo "<p><strong>Troubleshooting:</strong></p>";
    echo "<ul>";
    echo "<li>Make sure MySQL is running in XAMPP Control Panel</li>";
    echo "<li>Check if MySQL password is required (update \$db_pass in this file)</li>";
    echo "<li>Verify MySQL credentials</li>";
    echo "</ul>";
    exit;
}

echo "<div class='success'>✅ Connected to MySQL successfully!</div>";

// Step 2: Create database
echo "<h3>Step 2: Creating database '$db_name'...</h3>";
$sql = "CREATE DATABASE IF NOT EXISTS `$db_name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
if ($conn->query($sql) === TRUE) {
    echo "<div class='success'>✅ Database '$db_name' created successfully (or already exists)!</div>";
} else {
    echo "<div class='error'>❌ Error creating database: " . $conn->error . "</div>";
    $conn->close();
    exit;
}

// Step 3: Select database
$conn->select_db($db_name);
echo "<div class='info'>📊 Using database: $db_name</div>";

// Step 4: Read and execute SQL file
echo "<h3>Step 3: Creating tables...</h3>";

$sqlFile = __DIR__ . '/database.sql';
if (!file_exists($sqlFile)) {
    echo "<div class='error'>❌ database.sql file not found!</div>";
    $conn->close();
    exit;
}

// Read SQL file and split by semicolons
$sqlContent = file_get_contents($sqlFile);
// Remove CREATE DATABASE and USE statements (already handled)
$sqlContent = preg_replace('/CREATE DATABASE.*?;/i', '', $sqlContent);
$sqlContent = preg_replace('/USE.*?;/i', '', $sqlContent);

// Split by semicolon and execute each statement
$statements = array_filter(array_map('trim', explode(';', $sqlContent)));

$successCount = 0;
$errorCount = 0;
$errors = [];

foreach ($statements as $statement) {
    if (empty($statement) || preg_match('/^--/', $statement)) {
        continue; // Skip empty lines and comments
    }
    
    if ($conn->query($statement) === TRUE) {
        $successCount++;
        // Extract table name if it's a CREATE TABLE statement
        if (preg_match('/CREATE TABLE.*?`?(\w+)`?/i', $statement, $matches)) {
            echo "<div class='success'>✅ Table '{$matches[1]}' created successfully</div>";
        }
    } else {
        $errorCount++;
        $error = $conn->error;
        $errors[] = $error;
        // Only show error if it's not "table already exists"
        if (strpos($error, 'already exists') === false) {
            echo "<div class='error'>❌ Error: $error</div>";
        }
    }
}

// Step 5: Verify tables
echo "<h3>Step 4: Verifying tables...</h3>";
$requiredTables = ['users', 'user_sessions', 'cart_items', 'orders', 'order_items', 'user_activities'];
$result = $conn->query("SHOW TABLES");
$existingTables = [];
while ($row = $result->fetch_array()) {
    $existingTables[] = $row[0];
}

echo "<div class='info'>📋 Required tables check:</div>";
$allTablesExist = true;
foreach ($requiredTables as $table) {
    if (in_array($table, $existingTables)) {
        echo "<div class='success'>✅ Table '$table' exists</div>";
    } else {
        echo "<div class='error'>❌ Table '$table' is MISSING</div>";
        $allTablesExist = false;
    }
}

$conn->close();

// Final summary
echo "<hr><h3>📊 Setup Summary</h3>";
if ($allTablesExist && $errorCount == 0) {
    echo "<div class='success' style='font-size: 18px; padding: 20px;'>";
    echo "🎉 <strong>Database setup completed successfully!</strong><br>";
    echo "All tables have been created. Your backend is ready to use!";
    echo "</div>";
    echo "<p><a href='test_backend.php' style='background: #667eea; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block; margin-top: 20px;'>Test Backend Connection →</a></p>";
} else {
    echo "<div class='error'>";
    echo "⚠️ Setup completed with some issues.<br>";
    echo "Tables created: $successCount<br>";
    if ($errorCount > 0) {
        echo "Errors: $errorCount<br>";
    }
    echo "</div>";
}

echo "<hr><p><strong>Next Steps:</strong></p>";
echo "<ol>";
echo "<li>Test the connection: <a href='test_backend.php'>test_backend.php</a></li>";
echo "<li>Test database connection: <a href='test_db_connection.php'>test_db_connection.php</a></li>";
echo "<li>Try logging in: <a href='index.html'>index.html</a></li>";
echo "</ol>";

echo "</body></html>";
?>
