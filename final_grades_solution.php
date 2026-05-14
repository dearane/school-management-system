<?php
require_once 'backend/config/database.php';

echo "<h1>Final Grades Solution</h1>";

try {
    $database = new Database();
    $db = $database->getConnection();
    
    echo "<h2>Check Your Parent Account</h2>";
    
    // Check all parent accounts
    $stmt = $db->query("SELECT user_id, username, first_name, last_name, email FROM users WHERE role = 'parent'");
    $parents = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>Available Parent Accounts:</h3>";
    echo "<table border='1'>";
    echo "<tr><th>User ID</th><th>Username</th><th>Name</th><th>Email</th><th>Students</th><th>Status</th></tr>";
    
    foreach ($parents as $parent) {
        // Get student count for this parent
        $stmt2 = $db->prepare("SELECT COUNT(*) as student_count FROM students WHERE parent_id = :parent_id AND is_active = 1");
        $stmt2->bindParam(':parent_id', $parent['user_id']);
        $stmt2->execute();
        $student_count = $stmt2->fetch(PDO::FETCH_ASSOC);
        
        // Get grade count for this parent
        $stmt3 = $db->prepare("SELECT COUNT(*) as grade_count FROM academic_records ar 
                                     JOIN students s ON ar.student_id = s.student_id 
                                     WHERE s.parent_id = :parent_id");
        $stmt3->bindParam(':parent_id', $parent['user_id']);
        $stmt3->execute();
        $grade_count = $stmt3->fetch(PDO::FETCH_ASSOC);
        
        $status = ($student_count['student_count'] > 0) ? '✅ Active' : '❌ No Students';
        
        echo "<tr>";
        echo "<td>" . $parent['user_id'] . "</td>";
        echo "<td>" . $parent['username'] . "</td>";
        echo "<td>" . $parent['first_name'] . " " . $parent['last_name'] . "</td>";
        echo "<td>" . $parent['email'] . "</td>";
        echo "<td>" . $student_count['student_count'] . "</td>";
        echo "<td>" . $status . "</td>";
        echo "<td>" . $grade_count['grade_count'] . " grades</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<h2>Instructions:</h2>";
    echo "<div style='background: #e7f3ff; padding: 15px; border-left: 4px solid #2196f3;'>";
    echo "<h3>🎯 To See Grades in Academic Grades Section:</h3>";
    echo "<ol>";
    echo "<li><strong>Use a parent account that has students assigned</strong> - Look for '✅ Active' status above</li>";
    echo "<li><strong>Log in with correct credentials</strong> - Use the username and password for an active parent account</li>";
    echo "<li><strong>Navigate to Academic Grades section</strong> - Click the Academic Grades tab in the parent portal</li>";
    echo "<li><strong>Grades will appear automatically</strong> - The system will load and display all grades for your children</li>";
    echo "</ol>";
    
    echo "<h3>🔧 If Still No Grades:</h3>";
    echo "<p>If you're still seeing no grades, please:</p>";
    echo "<ul>";
    echo "<li>Contact administrator to ensure students are properly assigned to your parent account</li>";
    echo "<li>Verify that teachers have entered grades for your children</li>";
    echo "<li>Check that you're using the correct parent portal login credentials</li>";
    echo "</ul>";
    
} catch(Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
