<?php
/**
 * Test Attendance API - Debug Database Issues
 */

require_once '../backend/config/database.php';
$database = new Database();
$db = $database->getConnection();

header('Content-Type: application/json');

// Test 1: Check if attendance table exists
echo "=== Testing Database Tables ===\n";

try {
    $stmt = $db->query("SHOW TABLES LIKE 'attendance'");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (in_array('attendance', $tables)) {
        echo "✅ Attendance table exists\n";
        
        // Test 2: Check table structure
        echo "\n=== Attendance Table Structure ===\n";
        $stmt = $db->query("DESCRIBE attendance");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($columns as $column) {
            echo "- {$column['Field']} ({$column['Type']})\n";
        }
        
        // Test 3: Try to insert test record
        echo "\n=== Test Insert ===\n";
        
        $test_data = [
            'rfid_uid' => '3110AB7B',
            'location' => 'Test Location'
        ];
        
        // Get student ID for test
        $stmt = $db->prepare("SELECT student_id, first_name, last_name FROM students WHERE rfid_uid = :rfid_uid AND is_active = 1");
        $stmt->bindParam(':rfid_uid', $test_data['rfid_uid']);
        $stmt->execute();
        $student = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($student) {
            echo "✅ Found student: {$student['first_name']} {$student['last_name']}\n";
            
            // Check if already marked
            $today = date('Y-m-d');
            $stmt = $db->prepare("SELECT COUNT(*) as count FROM attendance WHERE student_id = :student_id AND DATE(check_in_time) = :today");
            $stmt->bindParam(':student_id', $student['student_id']);
            $stmt->bindParam(':today', $today);
            $stmt->execute();
            $count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
            
            echo "Existing attendance today: $count\n";
            
            if ($count == 0) {
                // Try to insert
                $stmt = $db->prepare("INSERT INTO attendance (student_id, check_in_time, location, status, recorded_by) VALUES (:student_id, NOW(), :location, 'present', 1)");
                $stmt->bindParam(':student_id', $student['student_id']);
                $stmt->bindParam(':location', $test_data['location']);
                
                if ($stmt->execute()) {
                    echo "✅ Test attendance inserted successfully\n";
                } else {
                    echo "❌ Failed to insert attendance\n";
                    print_r($stmt->errorInfo());
                }
            } else {
                echo "ℹ️ Attendance already exists for today\n";
            }
        } else {
            echo "❌ Student not found for RFID: {$test_data['rfid_uid']}\n";
        }
        
    } else {
        echo "❌ Attendance table does not exist\n";
        
        // Create attendance table
        echo "\n=== Creating Attendance Table ===\n";
        $create_sql = "
        CREATE TABLE IF NOT EXISTS attendance (
            attendance_id INT AUTO_INCREMENT PRIMARY KEY,
            student_id INT NOT NULL,
            check_in_time DATETIME NOT NULL,
            location VARCHAR(100),
            status ENUM('present', 'absent', 'late') DEFAULT 'present',
            recorded_by INT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (student_id) REFERENCES students(student_id)
        )";
        
        if ($db->exec($create_sql)) {
            echo "✅ Attendance table created successfully\n";
        } else {
            echo "❌ Failed to create attendance table\n";
            print_r($db->errorInfo());
        }
    }
    
} catch (Exception $e) {
    echo "❌ Database error: " . $e->getMessage() . "\n";
}

echo "\n=== Test Complete ===\n";
?>
