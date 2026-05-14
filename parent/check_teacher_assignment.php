<?php
// Check teacher assignment for student with RFID A1B2C3D4E5
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Teacher Assignment Check for RFID A1B2C3D4E5</h1>";

// Database connection
try {
    require_once '../backend/config/database.php';
    $database = new Database();
    $db = $database->getConnection();
    echo "<p style='color: green;'>✓ Database connected</p>";
} catch (Exception $e) {
    die("<p style='color: red;'>✗ Database connection failed: " . $e->getMessage() . "</p>");
}

// Find student with RFID A1B2C3D4E5
echo "<h2>Student with RFID A1B2C3D4E5</h2>";
try {
    $stmt = $db->prepare("SELECT student_id, first_name, last_name, teacher_id, is_active FROM students WHERE rfid_uid = :rfid_uid");
    $rfid_uid = 'A1B2C3D4E5';
    $stmt->bindParam(':rfid_uid', $rfid_uid);
    $stmt->execute();
    $student = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($student) {
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>Student ID</th><td>" . $student['student_id'] . "</td></tr>";
        echo "<tr><th>Name</th><td>" . htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) . "</td></tr>";
        echo "<tr><th>Teacher ID</th><td>" . ($student['teacher_id'] ?: 'Not assigned') . "</td></tr>";
        echo "<tr><th>Status</th><td>" . ($student['is_active'] ? 'Active' : 'Inactive') . "</td></tr>";
        echo "</table>";
        
        if (!$student['teacher_id']) {
            echo "<p style='color: red;'>⚠ Student is not assigned to any teacher!</p>";
            echo "<p>This is why the RFID doesn't appear in the teacher portal.</p>";
            
            // Get all teachers
            echo "<h3>Available Teachers</h3>";
            $teacher_stmt = $db->query("SELECT user_id, first_name, last_name FROM users WHERE role = 'teacher' AND is_active = 1");
            $teachers = $teacher_stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (count($teachers) > 0) {
                echo "<form method='POST'>";
                echo "<input type='hidden' name='action' value='assign_teacher'>";
                echo "<input type='hidden' name='student_id' value='" . $student['student_id'] . "'>";
                echo "<label>Assign to teacher: </label>";
                echo "<select name='teacher_id' required>";
                echo "<option value=''>Select teacher...</option>";
                foreach ($teachers as $teacher) {
                    echo "<option value='" . $teacher['user_id'] . "'>" . htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']) . "</option>";
                }
                echo "</select>";
                echo "<button type='submit'>Assign Teacher</button>";
                echo "</form>";
            } else {
                echo "<p style='color: red;'>No teachers found in database.</p>";
            }
        } else {
            echo "<p style='color: green;'>✓ Student is assigned to teacher ID: " . $student['teacher_id'] . "</p>";
            
            // Get teacher details
            $teacher_stmt = $db->prepare("SELECT first_name, last_name FROM users WHERE user_id = :teacher_id");
            $teacher_stmt->bindParam(':teacher_id', $student['teacher_id']);
            $teacher_stmt->execute();
            $teacher = $teacher_stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($teacher) {
                echo "<p>Teacher: " . htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']) . "</p>";
            }
        }
    } else {
        echo "<p style='color: red;'>✗ No student found with RFID A1B2C3D4E5</p>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Error: " . $e->getMessage() . "</p>";
}

// Handle teacher assignment
if ($_POST['action'] === 'assign_teacher') {
    $student_id = $_POST['student_id'];
    $teacher_id = $_POST['teacher_id'];
    
    try {
        $stmt = $db->prepare("UPDATE students SET teacher_id = :teacher_id WHERE student_id = :student_id");
        $stmt->bindParam(':teacher_id', $teacher_id);
        $stmt->bindParam(':student_id', $student_id);
        $stmt->execute();
        
        echo "<p style='color: green;'>✓ Student assigned to teacher successfully!</p>";
        echo "<p><a href='check_teacher_assignment.php'>Refresh to see changes</a></p>";
    } catch (Exception $e) {
        echo "<p style='color: red;'>✗ Error assigning teacher: " . $e->getMessage() . "</p>";
    }
}

// Show all students with RFID
echo "<h2>All Students with RFID Cards</h2>";
try {
    $stmt = $db->query("SELECT s.student_id, s.first_name, s.last_name, s.rfid_uid, s.teacher_id, s.is_active,
                             u.first_name as teacher_name, u.last_name as teacher_last_name
                      FROM students s
                      LEFT JOIN users u ON s.teacher_id = u.user_id
                      WHERE s.rfid_uid IS NOT NULL
                      ORDER BY s.last_name, s.first_name");
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($students) > 0) {
        echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
        echo "<tr style='background: #f0f0f0;'><th>Student ID</th><th>Name</th><th>RFID UID</th><th>Teacher</th><th>Status</th></tr>";
        
        foreach ($students as $student) {
            echo "<tr>";
            echo "<td>" . $student['student_id'] . "</td>";
            echo "<td>" . htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) . "</td>";
            echo "<td><span style='font-family: monospace; background: #f0f0f0; padding: 2px 6px;'>" . $student['rfid_uid'] . "</span></td>";
            echo "<td>" . ($student['teacher_name'] ? htmlspecialchars($student['teacher_name'] . ' ' . $student['teacher_last_name']) : '<span style="color: red;">Not assigned</span>') . "</td>";
            echo "<td>" . ($student['is_active'] ? '<span style="color: green;">Active</span>' : '<span style="color: red;">Inactive</span>') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>No students have RFID cards registered.</p>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Error: " . $e->getMessage() . "</p>";
}

echo "<div style='margin-top: 20px;'>";
echo "<a href='teacher.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px;'>Teacher Portal</a>";
echo " | ";
echo "<a href='simple_register_rfid.php' style='background: #6c757d; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px;'>RFID Registration</a>";
echo "</div>";
?>
