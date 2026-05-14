<?php
require_once 'backend/config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    echo "<h1>🔗 Create Test Announcement</h1>";
    
    // Create test announcement from teacher "mia ling" for parent "Darlene Rane Bongon"
    $test_announcement = [
        'title' => 'Test Announcement from Teacher mia ling',
        'content' => 'This is a test announcement to verify the connection between teacher announcements and parent portal. When you see this, it means the system is working correctly.',
        'created_by' => 'teacher_G01-006',
        'for_parent' => 1
    ];
    
    $stmt = $db->prepare("INSERT INTO announcements (title, content, created_by, created_at, for_parent) VALUES (?, ?, ?, ?, 1)");
    $stmt->bindParam(1, $test_announcement['title']);
    $stmt->bindParam(2, $test_announcement['content']);
    $stmt->bindParam(3, $test_announcement['created_by']);
    $stmt->bindParam(4, $test_announcement['for_parent']);
    $stmt->execute();
    
    $announcement_id = $db->lastInsertId();
    
    echo "<h2>✅ Test Announcement Created</h2>";
    echo "<p><strong>Announcement ID:</strong> " . $announcement_id . "</p>";
    echo "<p><strong>Title:</strong> " . $test_announcement['title'] . "</p>";
    echo "<p><strong>For Parent:</strong> Yes</p>";
    echo "<p><strong>Created By:</strong> teacher_G01-006 (mia ling)</p>";
    echo "<p><strong>Created At:</strong> " . date('Y-m-d H:i:s') . "</p>";
    
    echo "<h3>🎯 Next Steps:</h3>";
    echo "<ol>";
    echo "<li><strong>1. Refresh Parent Portal:</strong> Log in as Darlene Rane Bongon and refresh the page</li>";
    echo "<li><strong>2. Check Announcements Section:</strong> Look for the new test announcement</li>";
    echo "<li><strong>3. Verify Real-time Display:</strong> The announcement should appear automatically without page refresh</li>";
    echo "</ol>";
    
    echo "<h3>📊 Expected Results:</h3>";
    echo "<ul>";
    echo "<li><strong>✅ Success:</strong> Parent should see the test announcement immediately</li>";
    echo "<li><strong>✅ Connection Working:</strong> This proves the teacher-to-parent announcement system is functional</li>";
    echo "</ul>";
    
} catch(Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
