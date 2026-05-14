<?php
require_once 'backend/config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    echo "<h2>Users Table Structure</h2>";
    
    // Get column information for users table
    $stmt = $db->query("DESCRIBE users");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>Available Columns:</h3>";
    echo "<table border='1'>";
    echo "<tr><th>Column Name</th><th>Type</th></tr>";
    
    foreach ($columns as $column) {
        echo "<tr>";
        echo "<td>" . $column['Field'] . "</td>";
        echo "<td>" . $column['Type'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Check for parents
    echo "<h3>Parent Users:</h3>";
    $stmt = $db->query("SELECT * FROM users WHERE role = 'parent' LIMIT 5");
    $parents = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (!empty($parents)) {
        echo "<table border='1'>";
        echo "<tr>";
        foreach (array_keys($parents[0]) as $key) {
            echo "<th>" . $key . "</th>";
        }
        echo "</tr>";
        
        foreach ($parents as $parent) {
            echo "<tr>";
            foreach ($parent as $value) {
                echo "<td>" . ($value ?? 'NULL') . "</td>";
            }
            echo "</tr>";
        }
        echo "</table>";
    }
    
} catch(Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
