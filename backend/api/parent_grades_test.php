<?php
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/Auth.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Bypass authentication for testing
    $parent_id = 51; // Use parent_id that we know has students
    
    $grades = [];
    
    // Get academic records for all students of this parent
    $stmt = $db->prepare("SELECT ar.record_id, ar.student_id, ar.final_grade, ar.grading_period, ar.remarks, 
                                 ar.academic_year, ar.recorded_by, 
                                 s.first_name, s.last_name, s.lrn,
                                 sub.subject_name, sub.subject_code,
                                 u.first_name as teacher_name, u.last_name as teacher_last_name
                          FROM academic_records ar
                          JOIN students s ON ar.student_id = s.student_id
                          LEFT JOIN subjects sub ON ar.subject_id = sub.subject_id
                          LEFT JOIN users u ON ar.recorded_by = u.user_id
                          WHERE s.parent_id = :parent_id 
                          ORDER BY s.last_name, s.first_name, sub.subject_name, ar.academic_year");
    
    $stmt->bindParam(':parent_id', $parent_id);
    $stmt->execute();
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        if ($row['record_id']) {
            $grades[] = [
                'id' => $row['record_id'],
                'studentId' => $row['lrn'],
                'studentName' => $row['first_name'] . ' ' . $row['last_name'],
                'subject' => $row['subject_name'] ?? 'N/A',
                'quarter' => $row['grading_period'] ?? 'N/A',
                'finalGrade' => $row['final_grade'] ?? 0,
                'remarks' => $row['remarks'] ?? '',
                'teacher' => ($row['teacher_name'] ?? '') . ' ' . ($row['teacher_last_name'] ?? '')
            ];
        }
    }
    
    echo json_encode(['success' => true, 'data' => $grades]);
    
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
} catch(Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
?>
