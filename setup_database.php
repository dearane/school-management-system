<?php
// Database Setup Script
// This script will create/update the database schema

echo "<h2>Database Setup</h2>";

try {
    // Include database configuration
    require_once 'backend/config/database.php';
    
    // Create database connection using Database class
    $database = new Database();
    $db = $database->getConnection();
    
    if ($db) {
        echo "<p style='color: green;'>✓ Database connection established</p>";
    } else {
        throw new Exception('Database connection failed');
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>✗ Database connection failed: " . $e->getMessage() . "</p>";
    exit();
}

try {
    // Read the schema file
    $schemaFile = 'database/schema.sql';
    if (!file_exists($schemaFile)) {
        throw new Exception("Schema file not found: $schemaFile");
    }
    
    $schema = file_get_contents($schemaFile);
    
    // Split the schema into individual statements
    $statements = array_filter(array_map('trim', explode(';', $schema)));
    
    echo "<h3>Creating/Updating Tables...</h3>";
    
    foreach ($statements as $statement) {
        if (!empty($statement)) {
            try {
                $db->exec($statement);
                echo "<p style='color: green;'>✓ Executed: " . substr($statement, 0, 50) . "...</p>";
            } catch (PDOException $e) {
                // Check if it's a "table already exists" error
                if (strpos($e->getMessage(), 'already exists') !== false) {
                    echo "<p style='color: orange;'>⚠ Table already exists: " . substr($statement, 0, 50) . "...</p>";
                } else {
                    echo "<p style='color: red;'>✗ Error: " . $e->getMessage() . "</p>";
                    echo "<p style='color: red;'>Statement: " . substr($statement, 0, 100) . "...</p>";
                }
            }
        }
    }
    
    echo "<h3>Verifying Tables...</h3>";
    
    // Check if required tables exist
    $requiredTables = [
        'users', 'students', 'teachers', 'subjects', 'academic_records',
        'attendance', 'announcements', 'grade_levels', 'rfid_cards'
    ];
    
    foreach ($requiredTables as $table) {
        try {
            $result = $db->query("SHOW TABLES LIKE '$table'");
            if ($result->rowCount() > 0) {
                echo "<p style='color: green;'>✓ Table '$table' exists</p>";
            } else {
                echo "<p style='color: red;'>✗ Table '$table' missing</p>";
            }
        } catch (PDOException $e) {
            echo "<p style='color: red;'>✗ Error checking table '$table': " . $e->getMessage() . "</p>";
        }
    }
    
    echo "<h3>Checking Academic Records Table Structure...</h3>";
    
    try {
        $result = $db->query("DESCRIBE academic_records");
        echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
        echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th></tr>";
        
        while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($row['Field']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Type']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Null']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Key']) . "</td>";
            echo "</tr>";
        }
        
        echo "</table>";
    } catch (PDOException $e) {
        echo "<p style='color: red;'>✗ Error checking academic_records structure: " . $e->getMessage() . "</p>";
    }
    
    echo "<h3>Setup Complete!</h3>";
    echo "<p><a href='parent/teacher.php'>Go to Teacher Portal</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Setup Error: " . $e->getMessage() . "</p>";
}
?>
