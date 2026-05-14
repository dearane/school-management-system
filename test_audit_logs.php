<?php
require_once 'backend/config/database.php';
$db = new Database();
$conn = $db->getConnection();
$stmt = $conn->query('SHOW TABLES LIKE "audit_logs"');
$result = $stmt->fetchAll();
echo 'Audit logs table exists: ' . (count($result) > 0 ? 'yes' : 'no') . PHP_EOL;
?>