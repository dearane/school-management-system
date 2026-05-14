<?php
// Create sample students for testing RFID system
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Create Sample Students</h1>";

// Database connection
try {
    require_once '../backend/config/database.php';
    $database = new Database();
    $db = $database->getConnection();
    echo "<p style='color: green;'>✓ Database connected</p>";
} catch (Exception $e) {
    die("<p style='color: red;'>✗ Database connection failed: " . $e->getMessage() . "</p>");
}

// Check if grade levels and sections exist
try {
    $stmt = $db->query("SELECT COUNT(*) as count FROM grade_levels");
    $grade_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    if ($grade_count == 0) {
        // Create sample grade levels
        $grades = [
            ['grade_level' => 7, 'grade_name' => 'Grade 7'],
            ['grade_level' => 8, 'grade_name' => 'Grade 8'],
            ['grade_level' => 9, 'grade_name' => 'Grade 9'],
            ['grade_level' => 10, 'grade_name' => 'Grade 10']
        ];
        
        foreach ($grades as $grade) {
            $stmt = $db->prepare("INSERT INTO grade_levels (grade_level, grade_name) VALUES (:grade_level, :grade_name)");
            $stmt->bindParam(':grade_level', $grade['grade_level']);
            $stmt->bindParam(':grade_name', $grade['grade_name']);
            $stmt->execute();
        }
        echo "<p style='color: green;'>✓ Created grade levels</p>";
    }
    
    $stmt = $db->query("SELECT COUNT(*) as count FROM sections");
    $section_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    if ($section_count == 0) {
        // Create sample sections
        $sections = [
            ['section_name' => 'Section A', 'grade_id' => 1],
            ['section_name' => 'Section B', 'grade_id' => 1],
            ['section_name' => 'Section A', 'grade_id' => 2],
            ['section_name' => 'Section B', 'grade_id' => 2],
            ['section_name' => 'Section A', 'grade_id' => 3],
            ['section_name' => 'Section B', 'grade_id' => 3],
            ['section_name' => 'Section A', 'grade_id' => 4],
            ['section_name' => 'Section B', 'grade_id' => 4]
        ];
        
        foreach ($sections as $section) {
            $stmt = $db->prepare("INSERT INTO sections (section_name, grade_id) VALUES (:section_name, :grade_id)");
            $stmt->bindParam(':section_name', $section['section_name']);
            $stmt->bindParam(':grade_id', $section['grade_id']);
            $stmt->execute();
        }
        echo "<p style='color: green;'>✓ Created sections</p>";
    }
} catch (Exception $e) {
    echo "<p style='color: orange;'>⚠ Error creating grade/section data: " . $e->getMessage() . "</p>";
}

// Create sample students
$sample_students = [
    [
        'lrn' => '2024001001',
        'first_name' => 'Darlene',
        'last_name' => 'Smith',
        'middle_name' => 'Marie',
        'rfid_uid' => '3110AB7B',
        'grade_id' => 4, // Grade 10
        'section_id' => 7 // Section A
    ],
    [
        'lrn' => '2024001002',
        'first_name' => 'Ruzzel',
        'last_name' => 'Johnson',
        'middle_name' => 'James',
        'rfid_uid' => 'C195F803',
        'grade_id' => 4, // Grade 10
        'section_id' => 7 // Section A
    ],
    [
        'lrn' => '2024001003',
        'first_name' => 'John',
        'last_name' => 'Doe',
        'middle_name' => 'Paul',
        'rfid_uid' => 'A1B2C3D4E5', // The RFID you detected
        'grade_id' => 4, // Grade 10
        'section_id' => 7 // Section A
    ],
    [
        'lrn' => '2024001004',
        'first_name' => 'Jane',
        'last_name' => 'Wilson',
        'middle_name' => 'Rose',
        'rfid_uid' => 'F6E7D8C9B0',
        'grade_id' => 4, // Grade 10
        'section_id' => 7 // Section A
    ],
    [
        'lrn' => '2024001005',
        'first_name' => 'Michael',
        'last_name' => 'Brown',
        'middle_name' => 'David',
        'rfid_uid' => '1234567890',
        'grade_id' => 3, // Grade 9
        'section_id' => 5 // Section A
    ]
];

echo "<h2>Creating Sample Students</h2>";

$created_count = 0;
$updated_count = 0;

foreach ($sample_students as $student) {
    try {
        // Check if student already exists by LRN
        $check_stmt = $db->prepare("SELECT student_id FROM students WHERE lrn = :lrn");
        $check_stmt->bindParam(':lrn', $student['lrn']);
        $check_stmt->execute();
        $existing = $check_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($existing) {
            // Update existing student
            $update_stmt = $db->prepare("UPDATE students SET first_name = :first_name, last_name = :last_name, 
                                        middle_name = :middle_name, rfid_uid = :rfid_uid, grade_id = :grade_id, 
                                        section_id = :section_id, is_active = 1 
                                        WHERE student_id = :student_id");
            $update_stmt->bindParam(':first_name', $student['first_name']);
            $update_stmt->bindParam(':last_name', $student['last_name']);
            $update_stmt->bindParam(':middle_name', $student['middle_name']);
            $update_stmt->bindParam(':rfid_uid', $student['rfid_uid']);
            $update_stmt->bindParam(':grade_id', $student['grade_id']);
            $update_stmt->bindParam(':section_id', $student['section_id']);
            $update_stmt->bindParam(':student_id', $existing['student_id']);
            $update_stmt->execute();
            
            echo "<p style='color: blue;'>✓ Updated student: " . htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) . " (RFID: " . $student['rfid_uid'] . ")</p>";
            $updated_count++;
        } else {
            // Insert new student
            $insert_stmt = $db->prepare("INSERT INTO students (lrn, first_name, last_name, middle_name, rfid_uid, grade_id, section_id, is_active, created_at) 
                                        VALUES (:lrn, :first_name, :last_name, :middle_name, :rfid_uid, :grade_id, :section_id, 1, NOW())");
            $insert_stmt->bindParam(':lrn', $student['lrn']);
            $insert_stmt->bindParam(':first_name', $student['first_name']);
            $insert_stmt->bindParam(':last_name', $student['last_name']);
            $insert_stmt->bindParam(':middle_name', $student['middle_name']);
            $insert_stmt->bindParam(':rfid_uid', $student['rfid_uid']);
            $insert_stmt->bindParam(':grade_id', $student['grade_id']);
            $insert_stmt->bindParam(':section_id', $student['section_id']);
            $insert_stmt->execute();
            
            echo "<p style='color: green;'>✓ Created student: " . htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) . " (RFID: " . $student['rfid_uid'] . ")</p>";
            $created_count++;
        }
    } catch (Exception $e) {
        echo "<p style='color: red;'>✗ Error with student " . htmlspecialchars($student['first_name']) . ": " . $e->getMessage() . "</p>";
    }
}

echo "<h3>Summary</h3>";
echo "<p>Students created: " . $created_count . "</p>";
echo "<p>Students updated: " . $updated_count . "</p>";

// Verify the students were created
try {
    $stmt = $db->query("SELECT s.student_id, s.first_name, s.last_name, s.lrn, s.rfid_uid, gl.grade_name, sec.section_name, s.is_active
                        FROM students s
                        LEFT JOIN grade_levels gl ON s.grade_id = gl.grade_id
                        LEFT JOIN sections sec ON s.section_id = sec.section_id
                        ORDER BY s.last_name, s.first_name");
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>Current Students in Database</h3>";
    echo "<table border='1' cellpadding='5' style='border-collapse: collapse;'>";
    echo "<tr style='background: #f0f0f0;'><th>ID</th><th>Name</th><th>LRN</th><th>Grade</th><th>Section</th><th>RFID</th><th>Status</th></tr>";
    
    foreach ($students as $student) {
        echo "<tr>";
        echo "<td>" . $student['student_id'] . "</td>";
        echo "<td>" . htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) . "</td>";
        echo "<td>" . $student['lrn'] . "</td>";
        echo "<td>" . htmlspecialchars($student['grade_name']) . "</td>";
        echo "<td>" . htmlspecialchars($student['section_name']) . "</td>";
        echo "<td><span style='font-family: monospace; background: #f0f0f0; padding: 2px 6px;'>" . ($student['rfid_uid'] ?: 'None') . "</span></td>";
        echo "<td>" . ($student['is_active'] ? '<span style="color: green;">Active</span>' : '<span style="color: red;">Inactive</span>') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<p><strong>Total students: " . count($students) . "</strong></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Error verifying students: " . $e->getMessage() . "</p>";
}

echo "<div style='margin-top: 20px;'>";
echo "<a href='simple_register_rfid.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px;'>Go to RFID Registration</a>";
echo " | ";
echo "<a href='teacher.php' style='background: #6c757d; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px;'>Back to Teacher Portal</a>";
echo "</div>";
?>
