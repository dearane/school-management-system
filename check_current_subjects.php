<?php
require_once 'backend/config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    echo "<h2>Current Subjects in Database</h2>";
    
    // Get all subjects
    $stmt = $db->query("SELECT subject_id, subject_name, subject_code, grade_level FROM subjects ORDER BY subject_name");
    $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>All Subjects:</h3>";
    echo "<table border='1'>";
    echo "<tr><th>Subject ID</th><th>Subject Name</th><th>Subject Code</th><th>Grade Level</th><th>Is Chinese?</th></tr>";
    
    foreach ($subjects as $subject) {
        $is_chinese = (stripos($subject['subject_name'], 'Chinese') !== false || 
                       stripos($subject['subject_code'], 'CHI') !== false ||
                       stripos($subject['subject_name'], 'Mandarin') !== false) ? 'Yes' : 'No';
        
        echo "<tr>";
        echo "<td>" . $subject['subject_id'] . "</td>";
        echo "<td>" . $subject['subject_name'] . "</td>";
        echo "<td>" . $subject['subject_code'] . "</td>";
        echo "<td>" . $subject['grade_level'] . "</td>";
        echo "<td>" . $is_chinese . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Count Chinese vs Non-Chinese
    $chinese_count = 0;
    $non_chinese_count = 0;
    
    foreach ($subjects as $subject) {
        if (stripos($subject['subject_name'], 'Chinese') !== false || 
            stripos($subject['subject_code'], 'CHI') !== false ||
            stripos($subject['subject_name'], 'Mandarin') !== false) {
            $chinese_count++;
        } else {
            $non_chinese_count++;
        }
    }
    
    echo "<h3>Summary:</h3>";
    echo "<p><strong>Chinese Subjects:</strong> " . $chinese_count . "</p>";
    echo "<p><strong>Non-Chinese Subjects:</strong> " . $non_chinese_count . "</p>";
    
} catch(Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
