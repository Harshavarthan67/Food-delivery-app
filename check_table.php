<?php
require_once 'config.php';

$conn = getDBConnection();

$result = $conn->query("DESCRIBE users");
echo "<h2>Users Table Structure</h2><pre>";
while ($row = $result->fetch_assoc()) {
    print_r($row);
    echo "\n";
}
echo "</pre>";

$conn->close();
?>