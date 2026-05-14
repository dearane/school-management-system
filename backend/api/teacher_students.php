<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

require_once '../config/database.php';
require_once '../classes/Auth.php';

session_start();

// Create database connection
$database = new Database();
$db = $database->getConnection();

$auth = new Auth($database);

// Check if user is logged in and is a teacher
if (!$auth->isLoggedIn() || !$auth->hasRole('teacher')) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

$current_teacher = $auth->getCurrentUser();
if (!$current_teacher) {
    echo json_encode(['success' => false, 'message' => 'Teacher not found']);
    exit();
}

$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {
        case 'GET':
            handleGet($db, $current_teacher);
            break;
        default:
            echo json_encode(['success' => false, 'message' => 'Method not allowed']);
            break;
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

function handleGet($db, $current_teacher) {
    // Get students assigned to this teacher
    try {
        $stmt = $db->prepare("SELECT s.student_id, s.first_name, s.last_name, s.email, s.phone, 
                                     s.grade_id, s.section_id, s.rfid_uid, s.enrollment_date,
                                     u.username, u.is_active as user_status
                             FROM students s
                             LEFT JOIN users u ON s.teacher_id = u.user_id
                             WHERE s.teacher_id = :teacher_id
                             ORDER BY s.last_name, s.first_name");
        $stmt->bindParam(':teacher_id', $current_teacher['user_id']);
        $stmt->execute();
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Format student data
        foreach ($students as &$student) {
            $student['name'] = $student['first_name'] . ' ' . $student['last_name'];
            $student['id'] = $student['student_id'];
            $student['rfid_assigned'] = !empty($student['rfid_uid']);
        }
        
        echo json_encode(['success' => true, 'data' => $students]);
    } catch (PDOException $e) {
        throw new Exception('Error fetching students: ' . $e->getMessage());
    }
}
?>
