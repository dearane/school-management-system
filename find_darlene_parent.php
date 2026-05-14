<?php
require_once 'backend/config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    echo "<h2>Finding Darlene Rane Bongon</h2>";
    
    // Search for parent with variations of the name
    $search_terms = ['%Darlene%', '%Bongon%', '%Rane%'];
    
    foreach ($search_terms as $term) {
        echo "<h3>Searching with term: '$term'</h3>";
        $stmt = $db->prepare("SELECT user_id, username, email, first_name, last_name FROM users WHERE (username LIKE ? OR first_name LIKE ? OR last_name LIKE ?) AND role = 'parent'");
        $stmt->bindParam(1, $term);
        $stmt->bindParam(2, $term);
        $stmt->bindParam(3, $term);
        $stmt->execute();
        
        $parents = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (!empty($parents)) {
            echo "<table border='1'>";
            echo "<tr><th>User ID</th><th>Username</th><th>First Name</th><th>Last Name</th><th>Email</th></tr>";
            
            foreach ($parents as $parent) {
                echo "<tr>";
                echo "<td>" . $parent['user_id'] . "</td>";
                echo "<td>" . $parent['username'] . "</td>";
                echo "<td>" . $parent['first_name'] . "</td>";
                echo "<td>" . $parent['last_name'] . "</td>";
                echo "<td>" . $parent['email'] . "</td>";
                echo "</tr>";
                
                // Check students for this parent
                $stmt2 = $db->prepare("SELECT s.student_id, s.lrn, s.first_name, s.last_name 
                                              FROM students s 
                                              WHERE s.parent_id = :parent_id AND s.is_active = 1");
                $stmt2->bindParam(':parent_id', $parent['user_id']);
                $stmt2->execute();
                
                $students = $stmt2->fetchAll(PDO::FETCH_ASSOC);
                
                if (!empty($students)) {
                    echo "<tr><td colspan='5'><strong>Students assigned:</strong></td></tr>";
                    foreach ($students as $student) {
                        echo "<tr><td colspan='5'>- " . $student['first_name'] . " " . $student['last_name'] . " (LRN: " . $student['lrn'] . ")</td></tr>";
                        
                        // Check for mia ling
                        if (stripos($student['first_name'] . ' ' . $student['last_name'], 'mia') !== false || stripos($student['first_name'] . ' ' . $student['last_name'], 'ling') !== false) {
                            echo "<tr><td colspan='5' style='color: green;'>✅ Found potential student: " . $student['first_name'] . " " . $student['last_name'] . "</td></tr>";
                            
                            // Check academic records
                            $stmt3 = $db->prepare("SELECT COUNT(*) as grade_count FROM academic_records WHERE student_id = :student_id");
                            $stmt3->bindParam(':student_id', $student['student_id']);
                            $stmt3->execute();
                            $grade_count = $stmt3->fetch(PDO::FETCH_ASSOC);
                            echo "<tr><td colspan='5'>Grades: " . $grade_count['grade_count'] . " records found</td></tr>";
                        }
                    }
                }
                echo "</table>";
            }
        } else {
            echo "<p>No parents found with term: '$term'</p>";
        }
    }
    
} catch(Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
