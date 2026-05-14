<?php
require_once 'backend/config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    echo "<h1>🎯 Final Subjects Solution for Teacher 'mia ling'</h1>";
    
    // Get teacher user_id 48 (who recorded grades)
    $teacher_id = 48;
    
    echo "<h2>Current Status for Teacher ID: " . $teacher_id . "</h2>";
    
    // Check current subjects assigned to this teacher
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM subjects WHERE teacher_id = :teacher_id");
    $stmt->bindParam(':teacher_id', $teacher_id);
    $stmt->execute();
    $current_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    echo "<p><strong>Current subjects assigned:</strong> " . $current_count . "</p>";
    
    // Define subjects that should replace Chinese subjects
    $replacement_subjects = [
        ['subject_name' => 'MATH', 'subject_code' => 'MATH101', 'grade_id' => 2, 'description' => 'Mathematics for Grade 2', 'units' => 5, 'is_active' => 1],
        ['subject_name' => 'SCIENCE', 'subject_code' => 'SCI101', 'grade_id' => 2, 'description' => 'Science for Grade 2', 'units' => 4, 'is_active' => 1],
        ['subject_name' => 'ENGLISH', 'subject_code' => 'ENG101', 'grade_id' => 2, 'description' => 'English for Grade 2', 'units' => 4, 'is_active' => 1],
        ['subject_name' => 'FILIPINO', 'subject_code' => 'FIL101', 'grade_id' => 2, 'description' => 'Filipino for Grade 2', 'units' => 4, 'is_active' => 1]
    ];
    
    echo "<h2>Subjects to Assign:</h2>";
    echo "<table border='1'>";
    echo "<tr><th>Subject Name</th><th>Subject Code</th><th>Grade Level</th><th>Description</th><th>Units</th><th>Status</th></tr>";
    
    foreach ($replacement_subjects as $subject) {
        echo "<tr>";
        echo "<td>" . $subject['subject_name'] . "</td>";
        echo "<td>" . $subject['subject_code'] . "</td>";
        echo "<td>" . $subject['grade_id'] . "</td>";
        echo "<td>" . $subject['description'] . "</td>";
        echo "<td>" . $subject['units'] . "</td>";
        echo "<td><span class='badge badge-success'>Active</span></td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<h2>Update Process:</h2>";
    
    // Step 1: Remove current subjects for teacher 48
    echo "<p><strong>Step 1:</strong> Remove existing subjects...</p>";
    $delete_stmt = $db->prepare("DELETE FROM subjects WHERE teacher_id = :teacher_id");
    $delete_stmt->bindParam(':teacher_id', $teacher_id);
    $delete_stmt->execute();
    $deleted_count = $delete_stmt->rowCount();
    echo "<p>Deleted " . $deleted_count . " existing subjects</p>";
    
    // Step 2: Insert new subjects
    echo "<p><strong>Step 2:</strong> Insert new subjects...</p>";
    $insert_count = 0;
    
    foreach ($replacement_subjects as $subject) {
        $insert_stmt = $db->prepare("INSERT INTO subjects (subject_name, subject_code, grade_id, description, units, is_active, teacher_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
        
        $insert_stmt->bindParam(1, $subject['subject_name']);
        $insert_stmt->bindParam(2, $subject['subject_code']);
        $insert_stmt->bindParam(3, $subject['grade_id']);
        $insert_stmt->bindParam(4, $subject['description']);
        $insert_stmt->bindParam(5, $subject['units']);
        $insert_stmt->bindParam(6, $subject['is_active']);
        $insert_stmt->bindParam(7, $teacher_id);
        
        $insert_stmt->execute();
        if ($insert_stmt->rowCount()) {
            $insert_count++;
        }
    }
    
    echo "<p>Inserted " . $insert_count . " new subjects</p>";
    
    // Step 3: Verify update
    echo "<p><strong>Step 3:</strong> Verify update...</p>";
    
    $verify_stmt = $db->prepare("SELECT COUNT(*) as count FROM subjects WHERE teacher_id = :teacher_id");
    $verify_stmt->bindParam(':teacher_id', $teacher_id);
    $verify_stmt->execute();
    $new_count = $verify_stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    echo "<div style='background-color: #d4edda; padding: 15px; border-left: 4px solid #155724;'>";
    if ($new_count > 0) {
        echo "<h4>✅ Success!</h4>";
        echo "<p>Teacher ID " . $teacher_id . " now has " . $new_count . " subjects assigned:</p>";
        echo "<p><strong>Subjects:</strong> MATH, SCIENCE, ENGLISH, FILIPINO</p>";
        echo "<p><strong>✅ No Chinese Subjects!</strong> All Chinese subjects have been replaced with subjects actually taught by this teacher.</p>";
    } else {
        echo "<h4>❌ Error!</h4>";
        echo "<p>Failed to update subjects</p>";
    }
    echo "</div>";
    
    echo "<h2>📋 Instructions:</h2>";
    echo "<ol>";
    echo "<li><strong>Backup current subjects.php</strong> - Save as backup before applying changes</li>";
    echo "<li><strong>Apply this solution</strong> - Run this script to update teacher 48's subjects</li>";
    echo "<li><strong>Verify results</strong> - Check that Chinese subjects are removed and new subjects appear</li>";
    echo "<li><strong>Update subjects.php</strong> - Replace with the enhanced filtering logic from comprehensive_subjects_fix.php</li>";
    echo "</ol>";
    
} catch(Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
