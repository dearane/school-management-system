<?php
// Test with correct parent ID
session_start();

// Simulate a logged-in parent user with correct ID
$_SESSION['user_id'] = 51; // Use parent_id that actually has students
$_SESSION['user_role'] = 'parent';

// Call the API directly via include (bypass HTTP)
$_SERVER['REQUEST_METHOD'] = 'GET';

ob_start();
include 'backend/api/parent_grades.php';
$response = ob_get_clean();

echo "<h2>API Response for parent_id = 51:</h2>";
echo "<pre>" . htmlspecialchars($response) . "</pre>";

// Parse JSON response
$result = json_decode($response, true);
echo "<h2>Parsed Response:</h2>";
echo "<pre>" . print_r($result, true) . "</pre>";
?>
