<?php
session_start();
require_once 'backend/config/database.php';
require_once 'backend/classes/Auth.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    $auth = new Auth($database);
    
    // Test parent user (you may need to adjust this)
    $_SESSION['user_id'] = 1; // Assuming parent user ID 1
    $_SESSION['user_role'] = 'parent';
    
    $current_parent = $auth->getCurrentUser();
    
    if (!$current_parent) {
        echo "No parent user found\n";
        exit;
    }
    
    echo "Parent found: " . $current_parent['name'] . "\n";
    
    // Get parent's students
    $stmt = $db->prepare("SELECT s.student_id, s.lrn, s.first_name, s.last_name
                             FROM students s
                             WHERE s.parent_id = :parent_id AND s.is_active = 1");
    $stmt->bindParam(':parent_id', $current_parent['user_id']);
    $stmt->execute();
    $students_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Students found: " . count($students_data) . "\n";
    
    if (!empty($students_data)) {
        foreach ($students_data as $student) {
            echo "Student: " . $student['first_name'] . " " . $student['last_name'] . "\n";
            
            // Get academic records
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
            
            $stmt->bindParam(':parent_id', $current_parent['user_id']);
            $stmt->execute();
            
            $student_grades = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo "Grades found for this student: " . count($student_grades) . "\n";
            
            foreach ($student_grades as $grade) {
                echo "- " . $grade['subject_name'] . " - " . $grade['grading_period'] . " - " . $grade['final_grade'] . "\n";
            }
        }
    }
    
} catch(Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
