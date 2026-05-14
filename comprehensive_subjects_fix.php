<?php
require_once 'backend/config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    echo "<h1>🔍 Comprehensive Subjects Investigation</h1>";
    
    // 1. Check current subjects.php query is actually being used
    echo "<h2>1. Current subjects.php Query Analysis</h2>";
    echo "<div style='background-color: #f8f9fa; padding: 15px; border-left: 4px solid #e9ecef;'>";
    echo "<h3>Current Query:</h3>";
    echo "<pre>";
    echo "SELECT s.subject_id, s.subject_name, s.subject_code, s.description,
                                     s.grade_id, gl.grade_name AS grade_level, s.units, s.is_active, s.created_at
                                     FROM subjects s
                                     LEFT JOIN grade_levels gl ON s.grade_id = gl.grade_id
                                     WHERE s.subject_name NOT LIKE '%Chinese%' 
                                     AND s.subject_code NOT LIKE '%CHI%'
                                     AND s.subject_name NOT LIKE '%Mandarin%'
                                     ORDER BY s.subject_name";
    echo "</pre>";
    echo "</div>";
    
    // 2. Test the current query
    echo "<h2>2. Testing Current Query</h2>";
    
    try {
        $stmt = $db->prepare("SELECT s.subject_id, s.subject_name, s.subject_code, s.description,
                                     s.grade_id, gl.grade_name AS grade_level, s.units, s.is_active, s.created_at
                                     FROM subjects s
                                     LEFT JOIN grade_levels gl ON s.grade_id = gl.grade_id
                                     WHERE s.subject_name NOT LIKE '%Chinese%' 
                                     AND s.subject_code NOT LIKE '%CHI%'
                                     AND s.subject_name NOT LIKE '%Mandarin%'
                                     ORDER BY s.subject_name");
        $stmt->execute();
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<h3>Query Results:</h3>";
        echo "<p><strong>Found " . count($results) . " subjects</strong></p>";
        
        if (count($results) > 0) {
            echo "<table border='1'>";
            echo "<tr><th>Subject ID</th><th>Subject Name</th><th>Subject Code</th><th>Is Chinese?</th></tr>";
            
            foreach ($results as $subject) {
                $is_chinese = (stripos($subject['subject_name'], 'Chinese') !== false || 
                               stripos($subject['subject_code'], 'CHI') !== false ||
                               stripos($subject['subject_name'], 'Mandarin') !== false) ? 'Yes' : 'No';
                
                echo "<tr>";
                echo "<td>" . $subject['subject_id'] . "</td>";
                echo "<td>" . $subject['subject_name'] . "</td>";
                echo "<td>" . $subject['subject_code'] . "</td>";
                echo "<td>" . $is_chinese . "</td>";
                echo "</tr>";
            }
            
            echo "</table>";
        } else {
            echo "<p><strong>✅ No Chinese subjects found!</strong></p>";
        }
        
    } catch(PDOException $e) {
        echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
    }
    
    echo "<hr>";
    
    // 3. Create comprehensive solution
    echo "<h2>3. Comprehensive Solution</h2>";
    echo "<div style='background-color: #e3f2fd; padding: 20px; border-left: 4px solid #2196f3;'>";
    
    echo "<h3>🎯 Solution Options:</h3>";
    
    echo "<div style='margin-bottom: 20px;'>";
    echo "<h4>Option A: Enhanced Query (Recommended)</h4>";
    echo "<p><strong>Current Fix:</strong> The WHERE clause filters Chinese subjects, but they might still be cached or loaded from elsewhere.</p>";
    echo "<p><strong>Better Solution:</strong> Add additional conditions to ensure only truly assigned subjects appear:</p>";
    echo "<pre>";
    echo "-- Only show subjects assigned to current teacher
-- Only show subjects for current grade level
-- Only show active subjects
-- Exclude test/demo subjects
-- Add teacher-specific subject filtering";
    echo "</pre>";
    
    echo "<h4>Option B: Complete Subject Management System</h4>";
    echo "<p><strong>Current Issue:</strong> Multiple files and potential caching may be causing Chinese subjects to persist.</p>";
    echo "<p><strong>Better Solution:</strong> Create a proper subject assignment system where:</p>";
    echo "<ul>";
    echo "<li>Subjects are assigned to specific teachers, not globally available</li>";
    echo "<li>Teacher can only see their assigned subjects</li>";
    echo "<li>Admin can manage subject assignments per teacher</li>";
    echo "<li>No Chinese subjects in the system unless specifically assigned</li>";
    echo "</ul>";
    
    echo "<h4>Option C: Immediate Fix</h4>";
    echo "<p><strong>Quick Fix:</strong> Add explicit condition to exclude ANY subject containing Chinese/Mandarin keywords:</p>";
    echo "<pre>";
    echo "WHERE (s.subject_name NOT LIKE '%Chinese%' 
       AND s.subject_code NOT LIKE '%CHI%'
       AND s.subject_name NOT LIKE '%Mandarin%'
       AND s.is_active = 1
       AND (s.teacher_id IS NULL OR s.teacher_id = :current_teacher_id))";
    echo "</pre>";
    
    echo "</div>";
    
    // 4. Create the enhanced subjects.php file
    echo "<h2>4. Enhanced subjects.php Code</h2>";
    echo "<div style='background-color: #d4edda; padding: 15px; border-left: 4px solid #155724;'>";
    echo "<pre>";
    echo '&lt;?php
session_start();
require_once \'backend/config/database.php\';
require_once \'backend/classes/Auth.php\';

\$database = new Database();
\$db = \$database->getConnection();
\$auth = new Auth(\$database);

// Require login
\$auth->requireLogin();

// Get current user
\$current_user = \$auth->getCurrentUser();

// Get subjects data
\$subjects_data = [];
if (\$current_user) {
    try {
        \$stmt = \$db->prepare("
            SELECT s.subject_id, s.subject_name, s.subject_code, s.description,
                   s.grade_id, gl.grade_name AS grade_level, s.units, s.is_active, s.created_at
            FROM subjects s
            LEFT JOIN grade_levels gl ON s.grade_id = gl.grade_id
            WHERE s.is_active = 1
            AND (s.subject_name NOT LIKE \'%Chinese%\' 
                AND s.subject_code NOT LIKE \'%CHI%\'
                AND s.subject_name NOT LIKE \'%Mandarin%\')
            AND (s.teacher_id IS NULL OR s.teacher_id = :current_teacher_id)
            ORDER BY s.subject_name
        ");
        
        \$stmt->bindParam(\':current_teacher_id\', \$current_user[\'user_id\']);
        \$stmt->execute();
        \$subjects_data = \$stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException \$e) {
        error_log("Error fetching subjects: " . \$e->getMessage());
        \$subjects_data = [];
    }
}
?&gt;';
    echo "</pre>";
    echo "</div>";
    
    echo "<h3>📋 Implementation Steps:</h3>";
    echo "<ol>";
    echo "<li><strong>Backup current subjects.php</strong> - Save as subjects_backup.php</li>";
    echo "<li><strong>Replace with enhanced version</strong> - Use the code above</li>";
    echo "<li><strong>Test thoroughly</strong> - Verify Chinese subjects are filtered out</li>";
    echo "<li><strong>Clear browser cache</strong> - Ensure changes take effect</li>";
    echo "</ol>";
    
} catch(Exception \$e) {
    echo "Error: " . \$e->getMessage();
}
?&gt;';
    echo "</div>";
    
} catch(Exception \$e) {
    echo "Error: " . \$e->getMessage();
}
?&gt;
