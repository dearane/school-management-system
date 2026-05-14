<?php
require_once 'backend/config/database.php';
$db = new Database();
$conn = $db->getConnection();
if ($conn) {
    echo 'DB connected' . PHP_EOL;
    $stmt = $conn->query('SELECT COUNT(*) as count FROM users');
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo 'Users: ' . $result['count'] . PHP_EOL;
} else {
    echo 'DB connection failed' . PHP_EOL;
}
?>