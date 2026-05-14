<?php
require_once 'backend/config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    echo "=== Checking Database Data ===\n\n";
    
    // Check if there are any teachers
    $stmt = $db->query("SELECT user_id, username, email FROM users WHERE role = 'teacher'");
    $teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "Teachers in database: " . count($teachers) . "\n";
    foreach ($teachers as $teacher) {
        echo "- ID: {$teacher['user_id']}, Username: {$teacher['username']}, Email: {$teacher['email']}\n";
    }
    
    echo "\n";
    
    // Check if there are any students
    $stmt = $db->query("SELECT student_id, lrn, first_name, last_name, teacher_id FROM students WHERE is_active = 1");
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "Active students in database: " . count($students) . "\n";
    foreach ($students as $student) {
        echo "- ID: {$student['student_id']}, LRN: {$student['lrn']}, Name: {$student['first_name']} {$student['last_name']}, Teacher ID: " . ($student['teacher_id'] ?? 'NULL') . "\n";
    }
    
    echo "\n";
    
    // Check if there are any academic records
    $stmt = $db->query("SELECT ar.record_id, ar.student_id, ar.grading_period, ar.final_grade, ar.recorded_by, s.first_name, s.last_name 
                        FROM academic_records ar 
                        JOIN students s ON ar.student_id = s.student_id 
                        ORDER BY ar.record_id");
    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "Academic records in database: " . count($records) . "\n";
    foreach ($records as $record) {
        echo "- Record ID: {$record['record_id']}, Student: {$record['first_name']} {$record['last_name']}, Quarter: '{$record['grading_period']}', Grade: {$record['final_grade']}, Recorded by: {$record['recorded_by']}\n";
    }
    
    echo "\n";
    
    // Check subjects
    $stmt = $db->query("SELECT subject_id, subject_name, subject_code FROM subjects");
    $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "Subjects in database: " . count($subjects) . "\n";
    foreach ($subjects as $subject) {
        echo "- ID: {$subject['subject_id']}, Name: {$subject['subject_name']}, Code: {$subject['subject_code']}\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
