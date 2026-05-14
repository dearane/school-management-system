<?php
require_once 'backend/config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    echo "<h2>Check Parent IDs for Students with Academic Records</h2>";
    
    // Get all students with academic records and their parent_id
    $stmt = $db->query("SELECT DISTINCT s.student_id, s.first_name, s.last_name, s.parent_id, ar.final_grade, ar.grading_period
                        FROM students s 
                        JOIN academic_records ar ON s.student_id = ar.student_id
                        WHERE s.is_active = 1");
    
    echo "<table border='1'>";
    echo "<tr><th>Student ID</th><th>Name</th><th>Parent ID</th><th>Grade</th><th>Quarter</th></tr>";
    
    $found_parents = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "<tr>";
        echo "<td>" . $row['student_id'] . "</td>";
        echo "<td>" . $row['first_name'] . " " . $row['last_name'] . "</td>";
        echo "<td>" . ($row['parent_id'] ?? 'NULL') . "</td>";
        echo "<td>" . $row['final_grade'] . "</td>";
        echo "<td>" . $row['grading_period'] . "</td>";
        echo "</tr>";
        
        if ($row['parent_id']) {
            $found_parents[] = $row['parent_id'];
        }
    }
    echo "</table>";
    
    echo "<h3>Parent IDs found: " . implode(', ', array_unique($found_parents)) . "</h3>";
    
    // Check if these parent IDs exist in users table
    if (!empty($found_parents)) {
        $parent_ids_str = implode(',', array_unique($found_parents));
        $stmt = $db->query("SELECT user_id, email FROM users WHERE user_id IN ($parent_ids_str) AND role = 'parent'");
        
        echo "<h3>Parent Users:</h3>";
        echo "<table border='1'>";
        echo "<tr><th>User ID</th><th>Email</th></tr>";
        
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            echo "<tr>";
            echo "<td>" . $row['user_id'] . "</td>";
            echo "<td>" . $row['email'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
} catch(Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
