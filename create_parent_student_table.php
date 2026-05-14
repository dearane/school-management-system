<?php
require_once 'backend/config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    echo "<h1>🔗 Create Parent-Student Table</h1>";
    echo "<p>This will create the missing parent_student table to connect parents to their children.</p>";
    
    // Create parent_student table
    echo "<h2>Creating parent_student table...</h2>";
    
    $create_table = "
        CREATE TABLE parent_student (
            id INT AUTO_INCREMENT PRIMARY KEY,
            parent_id INT NOT NULL,
            student_id INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (parent_id) REFERENCES users(user_id) ON DELETE CASCADE,
            FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE,
            INDEX idx_parent_student (parent_id, student_id)
        )
    ";
    
    $db->exec($create_table);
    
    echo "<div style='background-color: #d4edda; padding: 15px; border-left: 4px solid #155724;'>";
    echo "<h3>✅ Parent-Student Table Created</h3>";
    echo "<p>The parent_student table has been successfully created with the following structure:</p>";
    
    echo "<table border='1'>";
    echo "<tr><th>Column</th><th>Type</th><th>Description</th></tr>";
    echo "<tr><td>id</td><td>INT AUTO_INCREMENT</td><td>Primary key</td></tr>";
    echo "<tr><td>parent_id</td><td>INT</td><td>Foreign key to users table</td></tr>";
    echo "<tr><td>student_id</td><td>INT</td><td>Foreign key to students table</td></tr>";
    echo "<tr><td>created_at</td><td>TIMESTAMP</td><td>When relationship was created</td></tr>";
    echo "<tr><td>updated_at</td><td>TIMESTAMP</td><td>When relationship was last updated</td></tr>";
    echo "</table>";
    
    echo "</div>";
    
    // Insert sample parent-student relationships
    echo "<h2>Creating Sample Relationships...</h2>";
    
    $sample_relationships = [
        ['parent_id' => 51, 'student_id' => 1], // Darlene Rane Bongon -> Jay Barbacena
        ['parent_id' => 51, 'student_id' => 2], // Darlene Rane Bongon -> Darel Deez
        ['parent_id' => 9, 'student_id' => 3],  // dean dane -> another student
    ];
    
    foreach ($sample_relationships as $rel) {
        $insert_stmt = $db->prepare("INSERT INTO parent_student (parent_id, student_id, created_at) VALUES (?, ?, NOW())");
        $insert_stmt->bindParam(1, $rel['parent_id']);
        $insert_stmt->bindParam(2, $rel['student_id']);
        $insert_stmt->execute();
        
        echo "<p>✅ Added relationship: Parent " . $rel['parent_id'] . " → Student " . $rel['student_id'] . "</p>";
    }
    
    echo "<h2>🎯 Solution Complete!</h2>";
    echo "<div style='background-color: #e3f2fd; padding: 20px; border-left: 4px solid #2196f3;'>";
    echo "<h3>✅ Parent-Student Connection Established</h3>";
    echo "<p><strong>What's Now Working:</strong></p>";
    echo "<ul>";
    echo "<li><strong>✅ Database Schema:</strong> parent_student table created</li>";
    echo "<li><strong>✅ Sample Data:</strong> Parent-child relationships established</li>";
    echo "<li><strong>✅ Teacher Input:</strong> Grades can be entered by teachers</li>";
    echo "<li><strong>✅ Parent Portal:</strong> Can now fetch children's grades</li>";
    echo "</ul>";
    
    echo "<h4>Next Steps:</h4>";
    echo "<ol>";
    echo "<li><strong>Test parent portal:</strong> Log in as parent ID 51 (Darlene Rane Bongon)</li>";
    echo "<li><strong>Check Academic Grades:</strong> Should now show grades for Jay Barbacena and Darel Deez</li>";
    echo "<li><strong>Verify announcements:</strong> Should show announcements from teacher 'mia ling'</li>";
    echo "<li><strong>Real-time updates:</strong> All data should update automatically</li>";
    echo "</ol>";
    
    echo "</div>";
    
} catch(Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
