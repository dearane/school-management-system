<?php
session_start();
require_once 'backend/config/database.php';
require_once 'backend/classes/Auth.php';
require_once 'backend/classes/UserManager.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($database);
$userManager = new UserManager($database);

// Simulate admin login for testing
$_SESSION['user_id'] = 1; // Assuming admin user exists

// Test data
$data = [
    'username' => 'testuser001',
    'email' => 'test@example.com',
    'password_hash' => $auth->hashPassword('password123'),
    'first_name' => 'Test',
    'last_name' => 'User',
    'role' => 'teacher',
    'phone' => '1234567890',
    'address' => 'Test Address',
    'is_active' => 1,
    'department' => 'Mathematics',
    'specialization' => 'Algebra',
    'hire_date' => '2024-01-01',
    'salary' => 50000.00
];

try {
    $result = $userManager->createUser($data);
    if ($result) {
        echo "User created successfully with ID: $result\n";
    } else {
        echo "Failed to create user\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>