<?php
// Simple test to check what grades API is returning
session_start();
require_once '../backend/config/database.php';
require_once '../backend/classes/Auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($database);

// Require login and teacher role
$auth->requireLogin();
$auth->requireRole('teacher');

$current_teacher = $auth->getCurrentUser();

// Test what teacher is logged in
echo "Current teacher: " . print_r($current_teacher, true) . "\n";

// Test what students are assigned to this teacher
$stmt = $db->prepare("SELECT s.student_id, s.lrn, s.first_name, s.last_name 
                         FROM students s 
                         WHERE s.teacher_id = :teacher_id");
$stmt->bindParam(':teacher_id', $current_teacher['user_id']);
$stmt->execute();
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "Assigned students: " . print_r($students, true) . "\n";

// Test what academic records exist for these students
$student_ids = array_column($students, 'student_id');
if (!empty($student_ids)) {
    echo "No students found for this teacher\n";
    exit;
}

// Test what academic records exist
$placeholders = str_repeat('?,', count($student_ids));
$stmt = $db->prepare("SELECT ar.record_id, ar.student_id, ar.grading_period, ar.final_grade, ar.remarks, 
                             sub.subject_name, s.first_name, s.last_name
                             FROM academic_records ar
                             LEFT JOIN subjects sub ON ar.subject_id = sub.subject_id
                             LEFT JOIN students s ON ar.student_id = s.student_id
                             WHERE ar.student_id IN ($placeholders)
                             ORDER BY ar.grading_period, s.last_name, s.first_name");
    
$stmt->execute($student_ids);
$records = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "Academic records found: " . print_r($records, true) . "\n";

// Test specific student record
$test_student_id = $students[0]['student_id'] ?? 1;
$stmt = $db->prepare("SELECT ar.record_id, ar.student_id, ar.grading_period, ar.final_grade, ar.remarks, 
                             sub.subject_name, s.first_name, s.last_name
                             FROM academic_records ar
                             LEFT JOIN subjects sub ON ar.subject_id = sub.subject_id
                             LEFT JOIN students s ON ar.student_id = s.student_id
                             WHERE ar.student_id = :student_id");
$stmt->bindParam(':student_id', $test_student_id);
$stmt->execute();
$record = $stmt->fetch(PDO::FETCH_ASSOC);

echo "Test record for student $test_student_id: " . print_r($record, true) . "\n";
?>
