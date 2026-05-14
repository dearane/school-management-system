<?php
require_once 'backend/config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    echo "<h1>🔍 Check Database Tables</h1>";
    
    // Get all tables in database
    echo "<h2>Available Tables:</h2>";
    $tables = $db->query("SHOW TABLES");
    echo "<table border='1'>";
    echo "<tr><th>Table Name</th><th>Exists</th><th>Purpose</th></tr>";
    
    $table_names = ['users', 'students', 'subjects', 'academic_records', 'announcements', 'parent_student', 'parent_student_enrollment'];
    
    foreach ($tables as $table) {
        $table_name = $table[0];
        $exists = in_array($table_name, $table_names);
        $purpose = '';
        
        switch ($table_name) {
            case 'users':
                $purpose = 'User accounts and authentication';
                break;
            case 'students':
                $purpose = 'Student information and enrollment';
                break;
            case 'subjects':
                $purpose = 'Subject assignments and curriculum';
                break;
            case 'academic_records':
                $purpose = 'Grades and academic performance';
                break;
            case 'announcements':
                $purpose = 'Teacher announcements and communications';
                break;
            case 'parent_student':
                $purpose = 'Parent-student relationships';
                break;
            case 'parent_student_enrollment':
                $purpose = 'Parent-student enrollment records';
                break;
            default:
                $purpose = 'Unknown purpose';
        }
        
        echo "<tr>";
        echo "<td>" . $table_name . "</td>";
        echo "<td>" . ($exists ? '✅ Yes' : '❌ No') . "</td>";
        echo "<td>" . $purpose . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Check if parent_student table exists and its structure
    echo "<h2>Parent-Student Table Analysis:</h2>";
    
    $check_table = $db->query("SHOW TABLES LIKE '%parent_student%'");
    $parent_tables = $check_table->fetchAll(PDO::FETCH_COLUMN);
    
    echo "<h3>Parent-Student Related Tables:</h3>";
    echo "<ul>";
    foreach ($parent_tables as $table) {
        echo "<li>" . $table[0] . "</li>";
    }
    echo "</ul>";
    
    // Check structure of existing parent-student table
    foreach ($parent_tables as $table) {
        if ($table[0] === 'parent_student') {
            echo "<h4>Structure of parent_student table:</h4>";
            $columns = $db->query("DESCRIBE parent_student");
            echo "<table border='1'>";
            echo "<tr><th>Column</th><th>Type</th><th>Null</th><th>Key</th></tr>";
            
            foreach ($columns as $column) {
                echo "<tr>";
                echo "<td>" . $column['Field'] . "</td>";
                echo "<td>" . $column['Type'] . "</td>";
                echo "<td>" . $column['Null'] . "</td>";
                echo "<td>" . $column['Key'] . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        }
    }
    
    echo "<h2>🎯 Solution:</h2>";
    echo "<div style='background-color: #e3f2fd; padding: 20px; border-left: 4px solid #2196f3;'>";
    
    if (in_array('parent_student', $parent_tables)) {
        echo "<h3>✅ Parent-Student Table Exists</h3>";
        echo "<p>The parent_student table is available for connecting parents to their children.</p>";
        echo "<h4>Next Steps:</h4>";
        echo "<ol>";
        echo "<li><strong>Update parent_children_grades.php</strong> - Use correct table name in queries</li>";
        echo "<li><strong>Test parent-child connection</strong> - Verify parents can see their children's grades</li>";
        echo "<li><strong>Update parent portal</strong> - Ensure parent.js fetches grades correctly</li>";
        echo "</ol>";
    } else {
        echo "<h3>❌ Parent-Student Table Missing</h3>";
        echo "<p>The parent_student table doesn't exist. Need to create it or use alternative approach.</p>";
        echo "<h4>Recommended Actions:</h4>";
        echo "<ol>";
        echo "<li><strong>Create parent_student table</strong> - Use the correct schema for parent-student relationships</li>";
        echo "<li><strong>Use existing relationships</strong> - Check if there's another table for parent-student connections</li>";
        echo "<li><strong>Update queries</strong> - Modify queries to use the correct table structure</li>";
        echo "</ol>";
    }
    
    echo "</div>";
    
} catch(Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
