<?php
session_start();
require_once 'backend/config/database.php';
require_once 'backend/classes/Auth.php';

try {
    $database = new Database();
    $auth = new Auth($database);
    
    // Get current teacher
    $current_teacher = $auth->getCurrentUser();
    
    if (!$current_teacher || $current_teacher['role'] !== 'teacher') {
        echo "Not logged in as teacher\n";
        exit;
    }
    
    echo "Current Teacher ID: " . $current_teacher['user_id'] . "\n";
    echo "Current Teacher Name: " . $current_teacher['username'] . "\n\n";
    
    // Check students assigned to this teacher
    $stmt = $db->prepare("SELECT s.student_id, s.lrn, s.first_name, s.last_name 
                          FROM students s 
                          WHERE s.teacher_id = :teacher_id AND s.is_active = 1");
    $stmt->bindParam(':teacher_id', $current_teacher['user_id']);
    $stmt->execute();
    
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "Students assigned to teacher: " . count($students) . "\n";
    
    foreach ($students as $student) {
        echo "- Student ID: {$student['student_id']}, LRN: {$student['lrn']}, Name: {$student['first_name']} {$student['last_name']}\n";
    }
    
    echo "\n";
    
    // Check academic records for these students
    if (!empty($students)) {
        $student_ids = array_column($students, 'student_id');
        $placeholders = implode(',', array_fill(0, count($student_ids), '?'));
        
        $stmt = $db->prepare("SELECT ar.*, s.first_name, s.last_name, sub.subject_name 
                              FROM academic_records ar 
                              JOIN students s ON ar.student_id = s.student_id 
                              LEFT JOIN subjects sub ON ar.subject_id = sub.subject_id 
                              WHERE ar.student_id IN ($placeholders) 
                              ORDER BY s.last_name, s.first_name");
        
        foreach ($student_ids as $i => $student_id) {
            $stmt->bindValue($i + 1, $student_id);
        }
        $stmt->execute();
        
        $records = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "Academic records found: " . count($records) . "\n";
        
        foreach ($records as $record) {
            echo "- Record ID: {$record['record_id']}, Student: {$record['first_name']} {$record['last_name']}, ";
            echo "Subject: {$record['subject_name']}, Quarter: {$record['grading_period']}, Grade: {$record['final_grade']}\n";
        }
    } else {
        echo "No students found for this teacher.\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
