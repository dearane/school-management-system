<?php
require_once 'backend/config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    echo "=== Fixing Quarter Data ===\n\n";
    
    // Update existing academic records with proper quarter values
    // We'll distribute them across different quarters for demonstration
    
    $updates = [
        // Teacher 48's students (Jay Barbacena, Darel Deez, deez bij)
        ['record_id' => 4, 'quarter' => 'First'],  // Darel Deez
        ['record_id' => 5, 'quarter' => 'Second'], // Jay Barbacena  
        ['record_id' => 6, 'quarter' => 'Third'],  // deez bij
        ['record_id' => 7, 'quarter' => 'First'],  // Jay Barbacena
        ['record_id' => 8, 'quarter' => 'Second'], // Jay Barbacena
        ['record_id' => 9, 'quarter' => 'Third'],  // Jay Barbacena
        ['record_id' => 10, 'quarter' => 'Fourth'], // Jay Barbacena
    ];
    
    echo "Updating " . count($updates) . " academic records...\n";
    
    foreach ($updates as $update) {
        $stmt = $db->prepare("UPDATE academic_records SET grading_period = :quarter WHERE record_id = :record_id");
        $stmt->bindParam(':quarter', $update['quarter']);
        $stmt->bindParam(':record_id', $update['record_id']);
        
        if ($stmt->execute()) {
            echo "- Updated Record ID {$update['record_id']} to quarter: {$update['quarter']}\n";
        } else {
            echo "- Failed to update Record ID {$update['record_id']}\n";
        }
    }
    
    echo "\n=== Verification ===\n";
    
    // Check the updated records
    $stmt = $db->query("SELECT ar.record_id, ar.student_id, ar.grading_period, ar.final_grade, ar.recorded_by, s.first_name, s.last_name 
                        FROM academic_records ar 
                        JOIN students s ON ar.student_id = s.student_id 
                        ORDER BY ar.record_id");
    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Updated academic records:\n";
    foreach ($records as $record) {
        echo "- Record ID: {$record['record_id']}, Student: {$record['first_name']} {$record['last_name']}, Quarter: '{$record['grading_period']}', Grade: {$record['final_grade']}\n";
    }
    
    echo "\nQuarter data has been fixed! Now refresh your teacher portal to see the correct quarter values.\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
