<?php
require_once 'backend/config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    echo "<h2>Find Teacher 'mia ling'</h2>";
    
    // Search for teacher with 'mia' in name
    $stmt = $db->prepare("SELECT user_id, username, first_name, last_name, email FROM users WHERE (first_name LIKE ? OR last_name LIKE ?) AND role = 'teacher'");
    $mia_name = '%mia%';
    $stmt->bindParam(1, $mia_name);
    $stmt->bindParam(2, $mia_name);
    $stmt->execute();
    $teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>Teachers with 'mia' in name:</h3>";
    echo "<table border='1'>";
    echo "<tr><th>User ID</th><th>Username</th><th>First Name</th><th>Last Name</th><th>Email</th><th>Grades Recorded</th></tr>";
    
    foreach ($teachers as $teacher) {
        // Get grade count for this teacher
        $grade_stmt = $db->prepare("SELECT COUNT(*) as grade_count FROM academic_records WHERE recorded_by = :teacher_id");
        $grade_stmt->bindParam(':teacher_id', $teacher['user_id']);
        $grade_stmt->execute();
        $grade_count = $grade_stmt->fetch(PDO::FETCH_ASSOC)['grade_count'];
        
        echo "<tr>";
        echo "<td>" . $teacher['user_id'] . "</td>";
        echo "<td>" . $teacher['username'] . "</td>";
        echo "<td>" . $teacher['first_name'] . "</td>";
        echo "<td>" . $teacher['last_name'] . "</td>";
        echo "<td>" . $teacher['email'] . "</td>";
        echo "<td>" . $grade_count . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Check if teacher_G01-006 exists
    echo "<h3>Check for 'teacher_G01-006':</h3>";
    $specific_teacher = $db->prepare("SELECT user_id, username, first_name, last_name, email FROM users WHERE username = 'teacher_G01-006' AND role = 'teacher'");
    $specific_teacher->execute();
    $teacher_found = $specific_teacher->fetch(PDO::FETCH_ASSOC);
    
    if ($teacher_found) {
        echo "<div style='background-color: #d4edda; padding: 15px;'>";
        echo "<h4>✅ Found teacher_G01-006</h4>";
        echo "<p><strong>User ID:</strong> " . $teacher_found['user_id'] . "</p>";
        echo "<p><strong>Username:</strong> " . $teacher_found['username'] . "</p>";
        echo "<p><strong>Name:</strong> " . $teacher_found['first_name'] . " " . $teacher_found['last_name'] . "</p>";
        echo "<p><strong>Email:</strong> " . $teacher_found['email'] . "</p>";
        
        // Get subjects assigned to this teacher
        $subject_stmt = $db->prepare("SELECT COUNT(*) as subject_count FROM subjects WHERE teacher_id = :teacher_id");
        $subject_stmt->bindParam(':teacher_id', $teacher_found['user_id']);
        $subject_stmt->execute();
        $subject_count = $subject_stmt->fetch(PDO::FETCH_ASSOC)['subject_count'];
        
        echo "<p><strong>Subjects Assigned:</strong> " . $subject_count . "</p>";
        echo "</div>";
    } else {
        echo "<div style='background-color: #f8d7da; padding: 15px;'>";
        echo "<h4>❌ teacher_G01-006 not found</h4>";
        echo "</div>";
    }
    
} catch(Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
