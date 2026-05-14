<?php
// Test the parent API endpoint
session_start();

// Simulate a logged-in parent user
$_SESSION['user_id'] = 1; // Assuming parent user ID 1 exists
$_SESSION['user_role'] = 'parent';

// Call the API
$api_url = 'http://localhost/school-management-system/backend/api/parent_grades.php';
$context = stream_context_create([
    'http' => [
        'method' => 'GET',
        'header' => 'Content-Type: application/json\r\n',
        'cookie' => session_name() . '=' . session_id()
    ]
]);

$response = file_get_contents($api_url, false, $context);

echo "<h2>API Response:</h2>";
echo "<pre>" . htmlspecialchars($response) . "</pre>";

// Also test direct database query
echo "<h2>Direct Database Test:</h2>";
require_once 'backend/config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Test query similar to API
    $stmt = $db->prepare("SELECT ar.record_id, ar.student_id, ar.final_grade, ar.grading_period, ar.remarks, 
                                 ar.academic_year, ar.recorded_by, 
                                 s.first_name, s.last_name, s.lrn,
                                 sub.subject_name, sub.subject_code,
                                 u.first_name as teacher_name, u.last_name as teacher_last_name
                          FROM academic_records ar
                          JOIN students s ON ar.student_id = s.student_id
                          LEFT JOIN subjects sub ON ar.subject_id = sub.subject_id
                          LEFT JOIN users u ON ar.recorded_by = u.user_id
                          WHERE s.parent_id = :parent_id 
                          ORDER BY s.last_name, s.first_name, sub.subject_name, ar.academic_year");
    
    $parent_id = 1; // Test with parent_id = 1
    $stmt->bindParam(':parent_id', $parent_id);
    $stmt->execute();
    
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p>Found " . count($results) . " records for parent_id = 1</p>";
    
    if (!empty($results)) {
        echo "<table border='1'>";
        echo "<tr><th>Student</th><th>Subject</th><th>Quarter</th><th>Grade</th><th>Teacher</th></tr>";
        
        foreach ($results as $row) {
            echo "<tr>";
            echo "<td>" . $row['first_name'] . " " . $row['last_name'] . "</td>";
            echo "<td>" . ($row['subject_name'] ?? 'N/A') . "</td>";
            echo "<td>" . ($row['grading_period'] ?? 'N/A') . "</td>";
            echo "<td>" . ($row['final_grade'] ?? 0) . "</td>";
            echo "<td>" . ($row['teacher_name'] ?? 'N/A') . " " . ($row['teacher_last_name'] ?? '') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>No records found for parent_id = 1</p>";
    }
    
} catch(Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
