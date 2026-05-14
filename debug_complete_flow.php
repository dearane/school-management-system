<?php
require_once 'backend/config/database.php';
require_once 'backend/classes/Auth.php';

session_start();

echo "<h2>Complete Grades Flow Debug</h2>";

try {
    $database = new Database();
    $db = $database->getConnection();
    $auth = new Auth($database);
    
    // Simulate different parent users to test
    $parents_query = $db->query("SELECT user_id, username, email, first_name, last_name FROM users WHERE role = 'parent' LIMIT 5");
    $parents = $parents_query->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>Available Parent Users:</h3>";
    echo "<table border='1'>";
    echo "<tr><th>User ID</th><th>Username</th><th>Name</th><th>Email</th><th>Students</th></tr>";
    
    foreach ($parents as $parent) {
        // Get students for this parent
        $stmt = $db->prepare("SELECT COUNT(*) as student_count FROM students WHERE parent_id = :parent_id AND is_active = 1");
        $stmt->bindParam(':parent_id', $parent['user_id']);
        $stmt->execute();
        $student_count = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Get grades for this parent's students
        $stmt = $db->prepare("SELECT COUNT(*) as grade_count FROM academic_records ar 
                                     JOIN students s ON ar.student_id = s.student_id 
                                     WHERE s.parent_id = :parent_id");
        $stmt->bindParam(':parent_id', $parent['user_id']);
        $stmt->execute();
        $grade_count = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo "<tr>";
        echo "<td>" . $parent['user_id'] . "</td>";
        echo "<td>" . $parent['username'] . "</td>";
        echo "<td>" . $parent['first_name'] . " " . $parent['last_name'] . "</td>";
        echo "<td>" . $parent['email'] . "</td>";
        echo "<td>" . $student_count['student_count'] . " students, " . $grade_count['grade_count'] . " grades</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Test API with different parent sessions
    echo "<h3>Testing API with Different Parent Sessions:</h3>";
    
    foreach ($parents as $parent) {
        echo "<h4>Testing with Parent ID: " . $parent['user_id'] . " (" . $parent['username'] . ")</h4>";
        
        // Set session
        $_SESSION['user_id'] = $parent['user_id'];
        $_SESSION['user_role'] = 'parent';
        $_SESSION['username'] = $parent['username'];
        
        // Test API call
        echo "<div style='background: #f0f0f0; padding: 10px; margin: 10px 0;'>";
        
        ob_start();
        include 'backend/api/parent_grades_simple.php';
        $api_response = ob_get_clean();
        
        echo "<strong>API Response:</strong>";
        echo "<pre>" . htmlspecialchars($api_response) . "</pre>";
        
        $response_data = json_decode($api_response, true);
        
        if ($response_data['success'] && isset($response_data['data'])) {
            echo "<p style='color: green;'>✅ Success: Found " . count($response_data['data']) . " grade records</p>";
        } else {
            echo "<p style='color: red;'>❌ Failed: " . ($response_data['message'] ?? 'No data returned') . "</p>";
        }
        
        echo "</div>";
        
        // Clear session
        session_unset();
    }
    
} catch(Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
