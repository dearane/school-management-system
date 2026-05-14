<?php
require_once 'backend/config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    echo "<h2>Checking Parent-Student Relationship for Darlene Rane Bongon</h2>";
    
    // Find parent user for Darlene Rane Bongon
    $stmt = $db->prepare("SELECT user_id, email FROM users WHERE (name LIKE ? OR email LIKE ?) AND role = 'parent'");
    $darlene_name = '%Darlene%';
    $stmt->bindParam(1, $darlene_name);
    $stmt->bindParam(2, $darlene_name);
    $stmt->execute();
    
    $parent_user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($parent_user) {
        echo "<h3>Parent Found:</h3>";
        echo "<p>User ID: " . $parent_user['user_id'] . "</p>";
        echo "<p>Email: " . $parent_user['email'] . "</p>";
        
        // Check students assigned to this parent
        $stmt = $db->prepare("SELECT s.student_id, s.lrn, s.first_name, s.last_name, s.parent_id 
                                     FROM students s 
                                     WHERE s.parent_id = :parent_id AND s.is_active = 1");
        $stmt->bindParam(':parent_id', $parent_user['user_id']);
        $stmt->execute();
        
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<h3>Students Assigned to Parent:</h3>";
        if (!empty($students)) {
            echo "<table border='1'>";
            echo "<tr><th>Student ID</th><th>LRN</th><th>Name</th><th>Parent ID</th></tr>";
            
            foreach ($students as $student) {
                echo "<tr>";
                echo "<td>" . $student['student_id'] . "</td>";
                echo "<td>" . $student['lrn'] . "</td>";
                echo "<td>" . $student['first_name'] . " " . $student['last_name'] . "</td>";
                echo "<td>" . $student['parent_id'] . "</td>";
                echo "</tr>";
            }
            echo "</table>";
            
            // Check if mia ling is among these students
            $mia_found = false;
            foreach ($students as $student) {
                if (stripos($student['first_name'] . ' ' . $student['last_name'], 'mia') !== false || 
                    stripos($student['first_name'] . ' ' . $student['last_name'], 'ling') !== false) {
                    $mia_found = true;
                    break;
                }
            }
            
            if ($mia_found) {
                echo "<h3>✅ Mia Ling found in parent's student list</h3>";
                
                // Check academic records for mia
                foreach ($students as $student) {
                    if (stripos($student['first_name'] . ' ' . $student['last_name'], 'mia') !== false) {
                        $stmt = $db->prepare("SELECT COUNT(*) as grade_count FROM academic_records WHERE student_id = :student_id");
                        $stmt->bindParam(':student_id', $student['student_id']);
                        $stmt->execute();
                        $grade_count = $stmt->fetch(PDO::FETCH_ASSOC);
                        
                        echo "<p>Academic records for " . $student['first_name'] . " " . $student['last_name'] . ": " . $grade_count['grade_count'] . "</p>";
                    }
                }
            } else {
                echo "<h3>❌ Mia Ling NOT found in parent's student list</h3>";
            }
        } else {
            echo "<p>No students assigned to this parent.</p>";
        }
    } else {
        echo "<h3>❌ Parent 'Darlene Rane Bongon' not found</h3>";
        
        // Check all parents to see available names
        $stmt = $db->query("SELECT user_id, name, email FROM users WHERE role = 'parent' LIMIT 10");
        $parents = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<h4>Available Parents in System:</h4>";
        echo "<table border='1'>";
        echo "<tr><th>User ID</th><th>Name</th><th>Email</th></tr>";
        
        foreach ($parents as $parent) {
            echo "<tr>";
            echo "<td>" . $parent['user_id'] . "</td>";
            echo "<td>" . $parent['name'] . "</td>";
            echo "<td>" . $parent['email'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
} catch(Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
