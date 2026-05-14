<?php
require_once 'backend/config/database.php';
require_once 'backend/classes/UserManager.php';
$db = new Database();
$userManager = new UserManager($db);
$employeeId = $userManager->generateEmployeeId();
echo 'Generated employee ID: ' . $employeeId . PHP_EOL;

// Check existing employee IDs
$conn = $db->getConnection();
$stmt = $conn->query('SELECT employee_id FROM teachers ORDER BY teacher_id DESC LIMIT 5');
$existing = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo 'Existing employee IDs: ' . implode(', ', array_column($existing, 'employee_id')) . PHP_EOL;
?>