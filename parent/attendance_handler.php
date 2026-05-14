<?php
session_start();
require_once '../backend/config/database.php';
require_once '../backend/classes/Auth.php';

// Handle logout request
if (isset($_GET['logout']) || isset($_POST['logout'])) {
    session_destroy();
    header('Location: ../login.php');
    exit();
}

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($database);

// Require login and teacher role
$auth->requireLogin();
$auth->requireRole('teacher');

// Get current teacher info
$current_teacher = $auth->getCurrentUser();

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    try {
        switch ($_POST['action']) {
            case 'save_attendance':
                saveAttendance($db, $current_teacher);
                break;
            case 'get_attendance':
                getAttendance($db, $current_teacher);
                break;
            case 'get_attendance_report':
                getAttendanceReport($db, $current_teacher);
                break;
            default:
                echo json_encode(['success' => false, 'message' => 'Invalid action']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit();
}

function saveAttendance($db, $current_teacher) {
    $attendance_data = json_decode($_POST['attendance_data'], true);
    $date = $_POST['date'];
    
    if (empty($attendance_data) || empty($date)) {
        echo json_encode(['success' => false, 'message' => 'Missing required data']);
        return;
    }
    
    try {
        $db->beginTransaction();
        
        foreach ($attendance_data as $attendance) {
            // Check if attendance already exists for this student on this date
            $check_stmt = $db->prepare("SELECT attendance_id FROM attendance 
                                       WHERE student_id = :student_id AND date = :date");
            $check_stmt->bindParam(':student_id', $attendance['student_id']);
            $check_stmt->bindParam(':date', $date);
            $check_stmt->execute();
            
            if ($check_stmt->fetch()) {
                // Update existing record
                $update_stmt = $db->prepare("UPDATE attendance 
                                           SET status = :status, remarks = :remarks, recorded_by = :recorded_by, updated_at = NOW()
                                           WHERE student_id = :student_id AND date = :date");
                $update_stmt->bindParam(':student_id', $attendance['student_id']);
                $update_stmt->bindParam(':date', $date);
                $update_stmt->bindParam(':status', $attendance['status']);
                $update_stmt->bindParam(':remarks', $attendance['remarks']);
                $update_stmt->bindParam(':recorded_by', $current_teacher['user_id']);
                $update_stmt->execute();
            } else {
                // Insert new record
                $insert_stmt = $db->prepare("INSERT INTO attendance 
                                           (student_id, date, status, remarks, recorded_by, created_at)
                                           VALUES (:student_id, :date, :status, :remarks, :recorded_by, NOW())");
                $insert_stmt->bindParam(':student_id', $attendance['student_id']);
                $insert_stmt->bindParam(':date', $date);
                $insert_stmt->bindParam(':status', $attendance['status']);
                $insert_stmt->bindParam(':remarks', $attendance['remarks']);
                $insert_stmt->bindParam(':recorded_by', $current_teacher['user_id']);
                $insert_stmt->execute();
            }
        }
        
        $db->commit();
        echo json_encode(['success' => true, 'message' => 'Attendance saved successfully']);
        
    } catch (PDOException $e) {
        $db->rollBack();
        throw new Exception('Error saving attendance: ' . $e->getMessage());
    }
}

function getAttendance($db, $current_teacher) {
    $date = $_GET['date'] ?? date('Y-m-d');
    $class_filter = $_GET['class'] ?? '';
    
    try {
        // Get teacher's students
        $students_sql = "SELECT s.student_id, s.lrn, s.first_name, s.last_name, s.middle_name, 
                               gl.grade_name, sec.section_name
                        FROM students s
                        LEFT JOIN grade_levels gl ON s.grade_id = gl.grade_id
                        LEFT JOIN sections sec ON s.section_id = sec.section_id
                        WHERE s.is_active = 1
                        ORDER BY gl.grade_level, sec.section_name, s.last_name, s.first_name";
        
        $stmt = $db->prepare($students_sql);
        $stmt->execute();
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get existing attendance for the date
        $attendance_sql = "SELECT student_id, status, remarks 
                          FROM attendance 
                          WHERE date = :date";
        $stmt = $db->prepare($attendance_sql);
        $stmt->bindParam(':date', $date);
        $stmt->execute();
        $existing_attendance = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Create attendance lookup
        $attendance_lookup = [];
        foreach ($existing_attendance as $att) {
            $attendance_lookup[$att['student_id']] = $att;
        }
        
        // Combine student data with attendance data
        $result = [];
        foreach ($students as $student) {
            $class_name = ($student['grade_name'] ?? 'N/A') . ' - ' . ($student['section_name'] ?? 'N/A');
            
            if ($class_filter && $class_name !== $class_filter) {
                continue;
            }
            
            $student_attendance = $attendance_lookup[$student['student_id']] ?? null;
            
            $result[] = [
                'student_id' => $student['student_id'],
                'lrn' => $student['lrn'],
                'first_name' => $student['first_name'],
                'last_name' => $student['last_name'],
                'middle_name' => $student['middle_name'],
                'grade_name' => $student['grade_name'],
                'section_name' => $student['section_name'],
                'status' => $student_attendance ? $student_attendance['status'] : 'present',
                'remarks' => $student_attendance ? $student_attendance['remarks'] : ''
            ];
        }
        
        echo json_encode(['success' => true, 'data' => $result]);
        
    } catch (PDOException $e) {
        throw new Exception('Error fetching attendance: ' . $e->getMessage());
    }
}

function getAttendanceReport($db, $current_teacher) {
    $start_date = $_GET['start_date'] ?? date('Y-m-01');
    $end_date = $_GET['end_date'] ?? date('Y-m-t');
    
    try {
        $sql = "SELECT 
                    COUNT(*) as total_days,
                    SUM(CASE WHEN status = 'present' OR status = 'excused' THEN 1 ELSE 0 END) as present_days,
                    SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_days,
                    SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_days,
                    ROUND(SUM(CASE WHEN status = 'present' OR status = 'excused' THEN 1 ELSE 0 END) * 100.0 / COUNT(*), 2) as attendance_rate
                FROM attendance 
                WHERE date BETWEEN :start_date AND :end_date";
        
        $stmt = $db->prepare($sql);
        $stmt->bindParam(':start_date', $start_date);
        $stmt->bindParam(':end_date', $end_date);
        $stmt->execute();
        
        $report = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo json_encode(['success' => true, 'data' => $report]);
        
    } catch (PDOException $e) {
        throw new Exception('Error generating attendance report: ' . $e->getMessage());
    }
}
?>
