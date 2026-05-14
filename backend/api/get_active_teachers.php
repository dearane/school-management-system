<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');

// ✅ FIXED PATHS
require_once '../config/database.php';
require_once '../classes/UserManager.php';

$database = new Database();
$db = $database->getConnection();
$userManager = new UserManager($database);

try {
    // Get only active teachers
    $sql = "SELECT u.user_id, u.username, u.email, u.first_name, u.last_name, u.phone, u.created_at,
                   t.employee_id, t.department, t.specialization, t.hire_date
            FROM users u 
            LEFT JOIN teachers t ON u.user_id = t.user_id 
            WHERE u.role = 'teacher' AND u.is_active = 1 
            ORDER BY u.created_at DESC";
    
    $stmt = $db->prepare($sql);
    $stmt->execute();
    $teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format the data for the frontend
    $formattedTeachers = [];
    foreach ($teachers as $teacher) {
        $formattedTeachers[] = [
            'id' => $teacher['user_id'],
            'name' => $teacher['first_name'] . ' ' . $teacher['last_name'],
            'email' => $teacher['email'],
            'phone' => $teacher['phone'],
            'employeeId' => $teacher['employee_id'],
            'department' => $teacher['department'],
            'specialization' => $teacher['specialization'],
            'dateAdded' => $teacher['created_at'],
            'status' => 'active'
        ];
    }
    
    echo json_encode([
        'success' => true,
        'teachers' => $formattedTeachers
    ]);
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>