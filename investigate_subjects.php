<?php
require_once 'backend/config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    echo "<h1>🔍 Investigating Chinese Subjects Issue</h1>";
    
    // Check if there are any Chinese subjects in database
    $chinese_check = $db->prepare("SELECT COUNT(*) as count FROM subjects WHERE subject_name LIKE '%Chinese%' OR subject_code LIKE '%CHI%' OR subject_name LIKE '%Mandarin%'");
    $chinese_check->execute();
    $chinese_count = $chinese_check->fetch(PDO::FETCH_ASSOC)['count'];
    
    echo "<h2>Chinese Subjects in Database: " . $chinese_count . "</h2>";
    
    if ($chinese_count > 0) {
        echo "<div style='background-color: #f8d7da; padding: 15px; border-left: 4px solid #dc3545;'>";
        echo "<h3>⚠️ Chinese Subjects Still Found!</h3>";
        
        // Show the Chinese subjects
        $stmt = $db->prepare("SELECT subject_id, subject_name, subject_code FROM subjects WHERE subject_name LIKE '%Chinese%' OR subject_code LIKE '%CHI%' OR subject_name LIKE '%Mandarin%' ORDER BY subject_name");
        $stmt->execute();
        $chinese_subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<h4>Chinese Subjects:</h4>";
        echo "<table border='1'>";
        echo "<tr><th>Subject ID</th><th>Subject Name</th><th>Subject Code</th></tr>";
        
        foreach ($chinese_subjects as $subject) {
            echo "<tr>";
            echo "<td>" . $subject['subject_id'] . "</td>";
            echo "<td>" . $subject['subject_name'] . "</td>";
            echo "<td>" . $subject['subject_code'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        echo "</div>";
    }
    
    // Check current subjects.php query
    echo "<h2>Current subjects.php Query:</h2>";
    echo "<div style='background-color: #e7f3ff; padding: 15px; border-left: 4px solid #2196f3;'>";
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
    
    // Check if there are other subject tables or sources
    echo "<h2>Database Investigation:</h2>";
    
    // Check if there are multiple subject tables
    $tables_query = $db->query("SHOW TABLES LIKE '%subject%'");
    $tables = $tables_query->fetchAll(PDO::FETCH_COLUMN);
    
    echo "<h4>Subject-related Tables:</h4>";
    echo "<ul>";
    foreach ($tables as $table) {
        echo "<li>" . $table[0] . "</li>";
    }
    echo "</ul>";
    
    // Check if there are hardcoded Chinese subjects elsewhere
    echo "<h2>Looking for Hardcoded Subjects:</h2>";
    
    // Check add_subject.php for hardcoded Chinese subjects
    if (file_exists('add_subject.php')) {
        $add_subject_content = file_get_contents('add_subject.php');
        if (strpos($add_subject_content, 'Chinese') !== false) {
            echo "<div style='background-color: #fff3cd; padding: 15px; border-left: 4px solid #ffc107;'>";
            echo "<h3>⚠️ Hardcoded Chinese Subject Found!</h3>";
            echo "<p>Chinese subject found in add_subject.php file</p>";
            echo "</div>";
        }
    }
    
    // Check other files that might add Chinese subjects
    $files = glob('*subject*.php');
    echo "<h4>Subject-related PHP Files:</h4>";
    echo "<ul>";
    foreach ($files as $file) {
        echo "<li>" . basename($file) . "</li>";
    }
    echo "</ul>";
    
} catch(Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
