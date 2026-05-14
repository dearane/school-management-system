<?php
require_once 'backend/config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    echo "<h1>🔧 Fix Database Schema Issues</h1>";
    
    // Check current database schema
    echo "<h2>Current Database Schema Analysis:</h2>";
    
    // Check subjects table structure
    echo "<h3>Subjects Table:</h3>";
    $subjects_columns = $db->query("DESCRIBE subjects");
    echo "<table border='1'>";
    echo "<tr><th>Column</th><th>Type</th><th>Null</th><th>Key</th></tr>";
    
    foreach ($subjects_columns as $column) {
        $is_null = $column['Null'] === 'YES' ? 'Yes' : 'No';
        $is_key = $column['Key'] === 'PRI' ? 'Yes' : 'No';
        
        echo "<tr>";
        echo "<td>" . $column['Field'] . "</td>";
        echo "<td>" . $column['Type'] . "</td>";
        echo "<td>" . $is_null . "</td>";
        echo "<td>" . $is_key . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Check announcements table structure
    echo "<h3>Announcements Table:</h3>";
    $announcements_columns = $db->query("DESCRIBE announcements");
    echo "<table border='1'>";
    echo "<tr><th>Column</th><th>Type</th><th>Null</th><th>Key</th></tr>";
    
    foreach ($announcements_columns as $column) {
        $is_null = $column['Null'] === 'YES' ? 'Yes' : 'No';
        $is_key = $column['Key'] === 'PRI' ? 'Yes' : 'No';
        
        echo "<tr>";
        echo "<td>" . $column['Field'] . "</td>";
        echo "<td>" . $column['Type'] . "</td>";
        echo "<td>" . $is_null . "</td>";
        echo "<td>" . $is_key . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Check if teacher_id column exists in subjects table
    echo "<h3>Check teacher_id Column:</h3>";
    $check_teacher_id = $db->query("SHOW COLUMNS FROM subjects LIKE 'teacher_id'");
    $has_teacher_id = $check_teacher_id->rowCount() > 0;
    
    echo "<div style='background-color: #d4edda; padding: 15px;'>";
    if ($has_teacher_id) {
        echo "<h4>✅ teacher_id column exists in subjects table</h4>";
    } else {
        echo "<h4>❌ teacher_id column missing from subjects table</h4>";
    }
    echo "</div>";
    
    // Fix subjects table if needed
    if (!$has_teacher_id) {
        echo "<h3>Adding teacher_id column to subjects table...</h3>";
        $alter_stmt = $db->prepare("ALTER TABLE subjects ADD COLUMN teacher_id INT DEFAULT NULL AFTER subject_id");
        $alter_stmt->execute();
        echo "<p>✅ Added teacher_id column to subjects table</p>";
    }
    
    // Check if for_parent column exists in announcements table
    echo "<h3>Check for_parent Column:</h3>";
    $check_for_parent = $db->query("SHOW COLUMNS FROM announcements LIKE 'for_parent'");
    $has_for_parent = $check_for_parent->rowCount() > 0;
    
    echo "<div style='background-color: #e3f2fd; padding: 15px;'>";
    if ($has_for_parent) {
        echo "<h4>✅ for_parent column exists in announcements table</h4>";
    } else {
        echo "<h4>❌ for_parent column missing from announcements table</h4>";
        echo "<p>Adding for_parent column...</p>";
        
        $alter_stmt = $db->prepare("ALTER TABLE announcements ADD COLUMN for_parent TINYINT(1) DEFAULT 0 AFTER created_by");
        $alter_stmt->execute();
        echo "<p>✅ Added for_parent column to announcements table</p>";
    }
    echo "</div>";
    
    echo "<h2>🎯 Schema Fixed!</h2>";
    echo "<div style='background-color: #d4edda; padding: 20px; border-left: 4px solid #155724;'>";
    echo "<h3>✅ Database Schema Updated</h3>";
    echo "<p><strong>Fixed Issues:</strong></p>";
    echo "<ul>";
    echo "<li>✅ Added teacher_id column to subjects table</li>";
    echo "<li>✅ Added for_parent column to announcements table</li>";
    echo "</ul>";
    echo "<p><strong>Next Steps:</strong></p>";
    echo "<ol>";
    echo "<li>Run apply_subjects_fix.php to update teacher 48's subjects</li>";
    echo "<li>Test announcement creation and parent portal display</li>";
    echo "<li>Verify all systems are working correctly</li>";
    echo "</ol>";
    echo "</div>";
    
} catch(Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
