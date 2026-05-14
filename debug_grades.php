<?php
// Simple debug script to check grades data
require_once 'backend/config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    echo "<h2>Database Debug - Academic Records</h2>";
    
    // Check if there are any academic records
    $stmt = $db->query("SELECT COUNT(*) as total FROM academic_records");
    $count = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<p>Total academic records: " . $count['total'] . "</p>";
    
    // Check if there are any students with parent_id
    $stmt = $db->query("SELECT COUNT(*) as total FROM students WHERE parent_id IS NOT NULL AND is_active = 1");
    $students_with_parents = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<p>Students with parent_id: " . $students_with_parents['total'] . "</p>";
    
    // Show sample academic records
    echo "<h3>Sample Academic Records:</h3>";
    $stmt = $db->query("SELECT ar.*, s.first_name, s.last_name, s.lrn, sub.subject_name 
                        FROM academic_records ar 
                        LEFT JOIN students s ON ar.student_id = s.student_id 
                        LEFT JOIN subjects sub ON ar.subject_id = sub.subject_id 
                        LIMIT 5");
    
    echo "<table border='1'>";
    echo "<tr><th>Student</th><th>Subject</th><th>Quarter</th><th>Grade</th><th>Remarks</th></tr>";
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "<tr>";
        echo "<td>" . $row['first_name'] . " " . $row['last_name'] . "</td>";
        echo "<td>" . $row['subject_name'] . "</td>";
        echo "<td>" . $row['grading_period'] . "</td>";
        echo "<td>" . $row['final_grade'] . "</td>";
        echo "<td>" . $row['remarks'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Check parents
    echo "<h3>Parents in System:</h3>";
    $stmt = $db->query("SELECT user_id, name, email FROM users WHERE role = 'parent' LIMIT 5");
    
    echo "<table border='1'>";
    echo "<tr><th>User ID</th><th>Name</th><th>Email</th></tr>";
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "<tr>";
        echo "<td>" . $row['user_id'] . "</td>";
        echo "<td>" . $row['name'] . "</td>";
        echo "<td>" . $row['email'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
} catch(Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
