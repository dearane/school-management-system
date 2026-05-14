<?php
// Add sample academic records for testing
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
echo "Current teacher: " . print_r($current_teacher, true) . "\n";

// Get students assigned to this teacher
$stmt = $db->prepare("SELECT s.student_id, s.lrn, s.first_name, s.last_name 
                         FROM students s 
                         WHERE s.teacher_id = :teacher_id");
$stmt->bindParam(':teacher_id', $current_teacher['user_id']);
$stmt->execute();
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "Assigned students: " . print_r($students, true) . "\n";

// Get subjects for this teacher
$stmt = $db->prepare("SELECT DISTINCT sub.subject_id, sub.subject_name, sub.subject_code
                         FROM subjects sub
                         JOIN subject_assignments sa ON sub.subject_id = sa.subject_id
                         WHERE sa.teacher_id = :teacher_id AND sa.academic_year = :academic_year");
$stmt->bindParam(':teacher_id', $current_teacher['user_id']);
$stmt->bindParam(':academic_year', date('Y'));
$stmt->execute();
$subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "Available subjects: " . print_r($subjects, true) . "\n";

// Check existing academic records
$student_ids = array_column($students, 'student_id');
if (empty($student_ids)) {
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

echo "Existing academic records: " . print_r($records, true) . "\n";

// Add sample academic records for each student
$academic_year = date('Y');
$grading_periods = ['first', 'second', 'third', 'fourth'];

echo "Adding sample academic records...\n";
foreach ($students as $student) {
    foreach ($subjects as $subject) {
        foreach ($grading_periods as $period) {
            // Check if record already exists
            $check_stmt = $db->prepare("SELECT record_id FROM academic_records 
                                     WHERE student_id = :student_id AND subject_id = :subject_id AND grading_period = :period AND academic_year = :year");
            $check_stmt->bindParam(':student_id', $student['student_id']);
            $check_stmt->bindParam(':subject_id', $subject['subject_id']);
            $check_stmt->bindParam(':period', $period);
            $check_stmt->bindParam(':year', $academic_year);
            $check_stmt->execute();
            
            if (!$check_stmt->fetch()) {
                // Insert new academic record
                $final_grade = rand(75, 95); // Random grade between 75-95
                $insert_stmt = $db->prepare("INSERT INTO academic_records 
                    (student_id, subject_id, grading_period, academic_year, final_grade, remarks, recorded_by) 
                    VALUES (:student_id, :subject_id, :period, :year, :final_grade, :remarks, :teacher_id)");
                
                $insert_stmt->bindParam(':student_id', $student['student_id']);
                $insert_stmt->bindParam(':subject_id', $subject['subject_id']);
                $insert_stmt->bindParam(':period', $period);
                $insert_stmt->bindParam(':year', $academic_year);
                $insert_stmt->bindParam(':final_grade', $final_grade);
                $insert_stmt->bindParam(':remarks', "Sample grade for $period quarter");
                $insert_stmt->bindParam(':teacher_id', $current_teacher['user_id']);
                
                if ($insert_stmt->execute()) {
                    echo "Added record: Student {$student['first_name']} {$student['last_name']} - {$subject['subject_name']} - $period - Grade: $final_grade\n";
                }
            }
        }
    }
}

echo "Sample academic records added successfully!\n";
echo "Now test the grades API by visiting your teacher portal.\n";
echo "You should see 'first', 'second', 'third', 'fourth' instead of 'N/A'.\n";
?>
