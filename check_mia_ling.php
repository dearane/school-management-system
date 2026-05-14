<?php
require_once 'backend/config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    echo "<h2>Checking Who 'mia ling' Is</h2>";
    
    // Check if mia ling is a student
    $stmt = $db->prepare("SELECT s.student_id, s.lrn, s.first_name, s.last_name, s.parent_id 
                                     FROM students s 
                                     WHERE (s.first_name LIKE ? OR s.last_name LIKE ?) AND s.is_active = 1");
    $mia_name = '%mia%';
    $stmt->bindParam(1, $mia_name);
    $stmt->bindParam(2, $mia_name);
    $stmt->execute();
    
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>Students with 'mia' in name:</h3>";
    if (!empty($students)) {
        echo "<table border='1'>";
        echo "<tr><th>Student ID</th><th>LRN</th><th>First Name</th><th>Last Name</th><th>Parent ID</th></tr>";
        
        foreach ($students as $student) {
            echo "<tr>";
            echo "<td>" . $student['student_id'] . "</td>";
            echo "<td>" . $student['lrn'] . "</td>";
            echo "<td>" . $student['first_name'] . "</td>";
            echo "<td>" . $student['last_name'] . "</td>";
            echo "<td>" . $student['parent_id'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>No students found with 'mia' in name.</p>";
    }
    
    // Check if mia ling is a teacher
    echo "<h3>Teachers with 'mia' in name:</h3>";
    $stmt = $db->prepare("SELECT user_id, username, first_name, last_name, email FROM users WHERE (first_name LIKE ? OR last_name LIKE ?) AND role = 'teacher'");
    $stmt->bindParam(1, $mia_name);
    $stmt->bindParam(2, $mia_name);
    $stmt->execute();
    
    $teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (!empty($teachers)) {
        echo "<table border='1'>";
        echo "<tr><th>User ID</th><th>Username</th><th>First Name</th><th>Last Name</th><th>Email</th></tr>";
        
        foreach ($teachers as $teacher) {
            echo "<tr>";
            echo "<td>" . $teacher['user_id'] . "</td>";
            echo "<td>" . $teacher['username'] . "</td>";
            echo "<td>" . $teacher['first_name'] . "</td>";
            echo "<td>" . $teacher['last_name'] . "</td>";
            echo "<td>" . $teacher['email'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        // Check grades this teacher has recorded
        foreach ($teachers as $teacher) {
            $stmt = $db->prepare("SELECT COUNT(*) as grade_count FROM academic_records WHERE recorded_by = :teacher_id");
            $stmt->bindParam(':teacher_id', $teacher['user_id']);
            $stmt->execute();
            $grade_count = $stmt->fetch(PDO::FETCH_ASSOC);
            
            echo "<p>Teacher " . $teacher['first_name'] . " " . $teacher['last_name'] . " has recorded " . $grade_count['grade_count'] . " grades.</p>";
        }
    } else {
        echo "<p>No teachers found with 'mia' in name.</p>";
    }
    
} catch(Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
