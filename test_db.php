<?php
require_once 'backend/config/database.php';
$db = new Database();
$conn = $db->getConnection();
if ($conn) {
    echo 'Database connection successful' . PHP_EOL;
    $stmt = $conn->query('SHOW TABLES');
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo 'Tables found: ' . implode(', ', $tables) . PHP_EOL;

    // Check if users table exists and has data
    $stmt = $conn->query('SELECT COUNT(*) as count FROM users');
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo 'Users in database: ' . $result['count'] . PHP_EOL;
} else {
    echo 'Database connection failed' . PHP_EOL;
}
?>