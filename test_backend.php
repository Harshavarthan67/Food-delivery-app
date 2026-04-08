<?php
require_once 'config.php';

header('Content-Type: application/json');

$results = [
    'database_connection' => false,
    'database_exists' => false,
    'tables_exist' => false,
    'api_files_exist' => false,
    'config_loaded' => false,
    'errors' => []
];

// Test 1: Config loaded
$results['config_loaded'] = defined('DB_NAME');
if (!$results['config_loaded']) {
    $results['errors'][] = 'Config file not loaded properly';
}

// Test 2: Database connection
try {
    $conn = getDBConnection();
    $results['database_connection'] = true;
    
    // Test 3: Database exists
    $result = $conn->query("SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = '" . DB_NAME . "'");
    $results['database_exists'] = $result->num_rows > 0;
    
    if (!$results['database_exists']) {
        $results['errors'][] = "Database '" . DB_NAME . "' does not exist. Run database.sql in phpMyAdmin.";
    }
    
    // Test 4: Tables exist
    if ($results['database_exists']) {
        $tables = ['users', 'user_sessions', 'cart_items', 'orders', 'order_items', 'user_activities'];
        $existingTables = [];
        $result = $conn->query("SHOW TABLES");
        while ($row = $result->fetch_array()) {
            $existingTables[] = $row[0];
        }
        $results['existing_tables'] = $existingTables;
        $results['tables_exist'] = count(array_intersect($tables, $existingTables)) === count($tables);
        
        if (!$results['tables_exist']) {
            $missingTables = array_diff($tables, $existingTables);
            $results['errors'][] = 'Missing tables: ' . implode(', ', $missingTables);
        }
    }
    
    $conn->close();
} catch (Exception $e) {
    $results['database_error'] = $e->getMessage();
    $results['errors'][] = 'Database connection failed: ' . $e->getMessage();
}

// Test 5: API files exist
$apiFiles = ['login.php', 'logout.php', 'verify_token.php', 'cart.php', 'order.php', 'activities.php'];
$existingApiFiles = [];
$missingApiFiles = [];
foreach ($apiFiles as $file) {
    if (file_exists(__DIR__ . '/api/' . $file)) {
        $existingApiFiles[] = $file;
    } else {
        $missingApiFiles[] = $file;
    }
}
$results['api_files_exist'] = count($existingApiFiles) === count($apiFiles);
$results['existing_api_files'] = $existingApiFiles;
if (!$results['api_files_exist']) {
    $results['errors'][] = 'Missing API files: ' . implode(', ', $missingApiFiles);
}

// Overall status
$results['all_checks_passed'] = 
    $results['config_loaded'] && 
    $results['database_connection'] && 
    $results['database_exists'] && 
    $results['tables_exist'] && 
    $results['api_files_exist'];

$results['status'] = $results['all_checks_passed'] ? '✅ All checks passed! Backend is connected.' : '❌ Some checks failed. See errors.';

echo json_encode($results, JSON_PRETTY_PRINT);
?>
