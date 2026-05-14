<?php
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle CORS preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/Auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($database);

// Require login and teacher role
$auth->requireLogin();
$auth->requireRole('teacher');

$current_teacher = $auth->getCurrentUser();
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        // Get grades for teacher's students
        try {
            $stmt = $db->prepare("SELECT s.student_id, s.lrn, s.first_name, s.last_name, 
                                            ar.*, sub.subject_name, sub.subject_code
                                    FROM students s
                                    LEFT JOIN academic_records ar ON s.student_id = ar.student_id
                                    LEFT JOIN subjects sub ON ar.subject_id = sub.subject_id
                                    WHERE s.teacher_id = :teacher_id AND s.is_active = 1
                                    ORDER BY s.last_name, s.first_name, sub.subject_name");
            $stmt->bindParam(':teacher_id', $current_teacher['user_id']);
            $stmt->execute();

            $grades = [];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                if (!empty($row['record_id'])) {
                    $grades[] = [
                        'id' => $row['record_id'],
                        'studentId' => $row['lrn'],
                        'studentName' => trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? '')),
                        'subject' => $row['subject_name'] ?? 'N/A',
                        'quarter' => $row['grading_period'] ?? 'N/A',
                        'finalGrade' => $row['final_grade'] ?? 0,
                        'remarks' => $row['remarks'] ?? ''
                    ];
                }
            }

            echo json_encode(['success' => true, 'data' => $grades]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    case 'POST':
    case 'PUT':
        // Add / update grade (kept as in existing code base: only POST was implemented previously)
        // NOTE: teacher.js currently sends PUT when recordId exists.
        // To keep behavior consistent, we treat PUT same as POST for now.
        $data = json_decode(file_get_contents('php://input'), true);

        if (!isset($data['studentId']) || !isset($data['subject']) || !isset($data['quarter']) || !isset($data['grade'])) {
            echo json_encode(['success' => false, 'message' => 'Missing required fields']);
            exit;
        }

        try {
            // teacher.js sends studentId as students.student_id (not LRN)
            $stmt = $db->prepare("SELECT student_id, lrn FROM students WHERE student_id = :student_id AND teacher_id = :teacher_id AND is_active = 1");
            $stmt->bindParam(':student_id', $data['studentId']);
            $stmt->bindParam(':teacher_id', $current_teacher['user_id']);
            $stmt->execute();
            $student = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$student) {
                echo json_encode(['success' => false, 'message' => 'Student not found or not assigned to this teacher']);
                exit;
            }

            // Subject input from teacher.js is subject_code (e.g., MATH/SCIENCE/ENGLISH/FILIPINO)
            // Resolve to subject_id using subject_code.
            $stmt = $db->prepare("SELECT subject_id FROM subjects WHERE subject_code = :subject_code");
            $stmt->bindParam(':subject_code', $data['subject']);
            $stmt->execute();
            $subject = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$subject) {
                // Fallback: some calls may send subject_name instead of subject_code
                $stmt = $db->prepare("SELECT subject_id FROM subjects WHERE subject_name = :subject_name");
                $stmt->bindParam(':subject_name', $data['subject']);
                $stmt->execute();
                $subject = $stmt->fetch(PDO::FETCH_ASSOC);
            }

            if (!$subject) {
                echo json_encode(['success' => false, 'message' => 'Subject not found']);
                exit;
            }

            $recordId = $data['recordId'] ?? null;

            $academic_year = date('Y');

            // If updating (PUT) and recordId exists, update that record
            if ($method === 'PUT' && $recordId) {
                $stmt = $db->prepare("UPDATE academic_records
                    SET final_grade = :final_grade,
                        grading_period = :quarter,
                        remarks = :remarks,
                        recorded_by = :teacher_id,
                        academic_year = :academic_year
                    WHERE record_id = :record_id
                ");
                $stmt->bindParam(':final_grade', $data['grade']);
                $stmt->bindParam(':quarter', $data['quarter']);
                $stmt->bindParam(':remarks', $data['remarks']);
                $stmt->bindParam(':teacher_id', $current_teacher['user_id']);
                $stmt->bindParam(':academic_year', $academic_year);
                $stmt->bindParam(':record_id', $recordId);
                $stmt->execute();

                if ($stmt->rowCount() <= 0) {
                    echo json_encode(['success' => false, 'message' => 'Grade not found or not owned by this teacher']);
                    exit;
                }

                echo json_encode(['success' => true, 'message' => 'Grade updated successfully']);
                exit;
            }

            // For POST, check if grade already exists
            $stmt = $db->prepare("SELECT record_id FROM academic_records
                WHERE student_id = :student_id AND subject_id = :subject_id AND grading_period = :quarter");
            $stmt->bindParam(':student_id', $student['student_id']);
            $stmt->bindParam(':subject_id', $subject['subject_id']);
            $stmt->bindParam(':quarter', $data['quarter']);
            $stmt->execute();

            if ($stmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Grade already exists for this student, subject, and quarter']);
                exit;
            }

            // Insert new grade
            $stmt = $db->prepare("INSERT INTO academic_records (student_id, subject_id, final_grade, grading_period, remarks, recorded_by, academic_year)
                VALUES (:student_id, :subject_id, :final_grade, :quarter, :remarks, :teacher_id, :academic_year)");

            $stmt->bindParam(':student_id', $student['student_id']);
            $stmt->bindParam(':subject_id', $subject['subject_id']);
            $stmt->bindParam(':final_grade', $data['grade']);
            $stmt->bindParam(':quarter', $data['quarter']);
            $stmt->bindParam(':remarks', $data['remarks']);
            $stmt->bindParam(':teacher_id', $current_teacher['user_id']);
            $stmt->bindParam(':academic_year', $academic_year);

            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'message' => 'Grade added successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to add grade']);
            }
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    case 'DELETE':
        // Delete grade by record id from query string: teacher_grades.php?id=...
        $recordId = $_GET['id'] ?? null;
        if (!$recordId) {
            echo json_encode(['success' => false, 'message' => 'Missing grade id']);
            exit;
        }

        try {
            // Ensure the grade belongs to this teacher via student's teacher_id
            $stmt = $db->prepare("DELETE ar FROM academic_records ar
                JOIN students s ON ar.student_id = s.student_id
                WHERE ar.record_id = :record_id AND s.teacher_id = :teacher_id");
            $stmt->bindParam(':record_id', $recordId);
            $stmt->bindParam(':teacher_id', $current_teacher['user_id']);
            $stmt->execute();

            if ($stmt->rowCount() <= 0) {
                echo json_encode(['success' => false, 'message' => 'Grade not found or not owned by this teacher']);
                exit;
            }

            echo json_encode(['success' => true, 'message' => 'Grade deleted successfully']);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}
?>

