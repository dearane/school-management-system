<?php
session_start();
require_once 'backend/config/database.php';
require_once 'backend/classes/Auth.php';
require_once 'backend/classes/UserManager.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($database);
$userManager = new UserManager($database);

// Simulate admin login
$_SESSION['user_id'] = 1;

// Test data that mimics form submission
$_POST = [
    'first_name' => 'Test',
    'last_name' => 'User',
    'email' => 'test' . time() . '@example.com',
    'password' => 'password123',
    'role' => 'teacher',
    'phone' => '1234567890',
    'address' => 'Test Address',
    'is_active' => '1',
    'department' => 'Mathematics',
    'specialization' => 'Algebra',
    'hire_date' => '2024-01-01',
    'salary' => '50000'
];

try {
    // Simulate the logic from users.php
    $role = $_POST['role'];
    $generatedUsername = $userManager->generateUsername($role);
    echo "Generated username: $generatedUsername\n";

    $data = [
        'username' => $generatedUsername,
        'email' => trim($_POST['email']),
        'password_hash' => $auth->hashPassword($_POST['password']),
        'first_name' => trim($_POST['first_name']),
        'last_name' => trim($_POST['last_name']),
        'role' => $role,
        'phone' => trim($_POST['phone']),
        'address' => trim($_POST['address']),
        'is_active' => $_POST['is_active'] ?? 0,
        'department' => trim($_POST['department'] ?? ''),
        'specialization' => trim($_POST['specialization'] ?? ''),
        'hire_date' => $_POST['hire_date'] ?? date('Y-m-d'),
        'salary' => floatval($_POST['salary'] ?? 0)
    ];

    echo "Data to insert:\n";
    print_r($data);

    // Check validation
    if (empty($data['username']) || empty($data['email']) || 
        empty($data['first_name']) || empty($data['last_name']) || empty($_POST['password'])) {
        echo "Validation failed: missing required fields\n";
        exit;
    }

    if ($userManager->usernameExists($data['username'])) {
        echo "Username exists, regenerating...\n";
        $retry = 0;
        while ($retry < 10 && $userManager->usernameExists($data['username'])) {
            $generatedUsername = $userManager->generateUsername($role);
            if ($userManager->usernameExists($generatedUsername)) {
                $generatedUsername .= '_' . ($retry + 1);
            }
            $data['username'] = $generatedUsername;
            $retry++;
        }
        if ($userManager->usernameExists($data['username'])) {
            echo "Could not generate unique username\n";
            exit;
        }
    }

    if ($userManager->emailExists($data['email'])) {
        echo "Email exists\n";
        exit;
    }

    if (strlen($_POST['password']) < 6) {
        echo "Password too short\n";
        exit;
    }

    echo "Creating user...\n";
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