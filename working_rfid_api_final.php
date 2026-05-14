<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

require_once 'backend/config/database.php';
require_once 'backend/classes/Auth.php';

session_start();

$action = $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'verify_rfid':
            handleVerifyRFID($db);
            break;
        case 'assign_rfid':
            handleAssignRFID($db);
            break;
        case 'remove_rfid':
            handleRemoveRFID($db);
            break;
        case 'get_rfid_stats':
            handleRFIDStats($db);
            break;
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

function handleVerifyRFID($db) {
    $rfid_uid = $_GET['rfid_uid'] ?? '';
    
    if (empty($rfid_uid)) {
        throw new Exception('RFID UID is required');
    }
    
    try {
        $stmt = $db->prepare("SELECT s.student_id, s.first_name, s.last_name, s.grade_level, s.section,
                                     s.rfid_uid, u.username, u.status as user_status
                             FROM students s
                             LEFT JOIN users u ON s.user_id = u.user_id
                             WHERE s.rfid_uid = :rfid_uid");
        $stmt->bindParam(':rfid_uid', $rfid_uid);
        $stmt->execute();
        
        $student = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($student) {
            echo json_encode([
                'success' => true,
                'student' => $student,
                'message' => 'RFID card found'
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'RFID card not found or not assigned'
            ]);
        }
    } catch (PDOException $e) {
        throw new Exception('Error verifying RFID: ' . $e->getMessage());
    }
}

function handleAssignRFID($db) {
    $student_id = $_POST['student_id'] ?? '';
    $rfid_uid = $_POST['rfid_uid'] ?? '';
    
    if (empty($student_id) || empty($rfid_uid)) {
        throw new Exception('Student ID and RFID UID are required');
    }
    
    try {
        // Check if RFID is already assigned to another student
        $stmt = $db->prepare("SELECT student_id FROM students WHERE rfid_uid = :rfid_uid AND student_id != :student_id");
        $stmt->bindParam(':rfid_uid', $rfid_uid);
        $stmt->bindParam(':student_id', $student_id);
        $stmt->execute();
        
        if ($stmt->fetch()) {
            throw new Exception('RFID card is already assigned to another student');
        }
        
        // Assign RFID to student
        $stmt = $db->prepare("UPDATE students SET rfid_uid = :rfid_uid WHERE student_id = :student_id");
        $stmt->bindParam(':rfid_uid', $rfid_uid);
        $stmt->bindParam(':student_id', $student_id);
        $stmt->execute();
        
        echo json_encode([
            'success' => true,
            'message' => 'RFID card assigned successfully'
        ]);
    } catch (PDOException $e) {
        throw new Exception('Error assigning RFID: ' . $e->getMessage());
    }
}

function handleRemoveRFID($db) {
    $student_id = $_POST['student_id'] ?? '';
    
    if (empty($student_id)) {
        throw new Exception('Student ID is required');
    }
    
    try {
        $stmt = $db->prepare("UPDATE students SET rfid_uid = NULL WHERE student_id = :student_id");
        $stmt->bindParam(':student_id', $student_id);
        $stmt->execute();
        
        echo json_encode([
            'success' => true,
            'message' => 'RFID card removed successfully'
        ]);
    } catch (PDOException $e) {
        throw new Exception('Error removing RFID: ' . $e->getMessage());
    }
}

function handleRFIDStats($db) {
    try {
        // Get total students
        $stmt = $db->prepare("SELECT COUNT(*) as total_students FROM students");
        $stmt->execute();
        $total_students = $stmt->fetch(PDO::FETCH_ASSOC)['total_students'];
        
        // Get students with RFID
        $stmt = $db->prepare("SELECT COUNT(*) as rfid_assigned FROM students WHERE rfid_uid IS NOT NULL AND rfid_uid != ''");
        $stmt->execute();
        $rfid_assigned = $stmt->fetch(PDO::FETCH_ASSOC)['rfid_assigned'];
        
        // Get students without RFID
        $rfid_not_assigned = $total_students - $rfid_assigned;
        
        echo json_encode([
            'success' => true,
            'stats' => [
                'total_students' => $total_students,
                'rfid_assigned' => $rfid_assigned,
                'rfid_not_assigned' => $rfid_not_assigned
            ]
        ]);
    } catch (PDOException $e) {
        throw new Exception('Error getting RFID stats: ' . $e->getMessage());
    }
}
?>
