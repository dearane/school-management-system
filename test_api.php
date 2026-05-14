<?php
// API Test Script
echo "<h2>API Endpoint Tests</h2>";

// Test teacher_students.php
echo "<h3>Testing teacher_students.php</h3>";
$ch = curl_init('http://localhost/school-management-system/backend/api/teacher_students.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIE, 'PHPSESSID=' . ($_COOKIE['PHPSESSID'] ?? ''));
$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "<p>HTTP Status: $http_code</p>";
echo "<p>Response: " . htmlspecialchars($response) . "</p>";

// Test teacher_grades.php
echo "<h3>Testing teacher_grades.php</h3>";
$ch = curl_init('http://localhost/school-management-system/backend/api/teacher_grades.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIE, 'PHPSESSID=' . ($_COOKIE['PHPSESSID'] ?? ''));
$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "<p>HTTP Status: $http_code</p>";
echo "<p>Response: " . htmlspecialchars($response) . "</p>";

// Test working_rfid_api_final.php
echo "<h3>Testing working_rfid_api_final.php</h3>";
$ch = curl_init('http://localhost/school-management-system/working_rfid_api_final.php?action=get_rfid_stats');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIE, 'PHPSESSID=' . ($_COOKIE['PHPSESSID'] ?? ''));
$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "<p>HTTP Status: $http_code</p>";
echo "<p>Response: " . htmlspecialchars($response) . "</p>";
?>
