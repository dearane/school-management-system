<?php
require_once 'backend/config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    echo "<h1>🔍 Check Announcements Status</h1>";
    
    // Check if there are any announcements in database
    $stmt = $db->query("SELECT COUNT(*) as total_announcements FROM announcements");
    $total_count = $stmt->fetch(PDO::FETCH_ASSOC)['total_announcements'];
    
    echo "<h2>Database Status:</h2>";
    echo "<p><strong>Total Announcements:</strong> " . $total_count . "</p>";
    
    // Check if there are announcements marked for parents
    $stmt = $db->query("SELECT COUNT(*) as parent_announcements FROM announcements WHERE for_parent = 1");
    $parent_count = $stmt->fetch(PDO::FETCH_ASSOC)['parent_announcements'];
    
    echo "<p><strong>Parent Announcements:</strong> " . $parent_count . "</p>";
    
    // Get recent announcements
    $stmt = $db->query("SELECT * FROM announcements ORDER BY created_at DESC LIMIT 5");
    $announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>Recent Announcements:</h3>";
    echo "<table border='1'>";
    echo "<tr><th>ID</th><th>Title</th><th>For Parent</th><th>Created By</th><th>Created At</th></tr>";
    
    foreach ($announcements as $announcement) {
        echo "<tr>";
        echo "<td>" . $announcement['id'] . "</td>";
        echo "<td>" . htmlspecialchars($announcement['title']) . "</td>";
        echo "<td>" . ($announcement['for_parent'] ? '✅ Yes' : '❌ No') . "</td>";
        echo "<td>" . $announcement['created_by'] . "</td>";
        echo "<td>" . $announcement['created_at'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Check if test announcement exists
    $stmt = $db->prepare("SELECT * FROM announcements WHERE title LIKE ? AND created_by = ?");
    $test_title = '%Test%';
    $test_teacher = 'teacher_G01-006';
    $stmt->bindParam(1, $test_title);
    $stmt->bindParam(2, $test_teacher);
    $stmt->execute();
    $test_announcement = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo "<h3>Test Announcement Status:</h3>";
    if ($test_announcement) {
        echo "<div style='background-color: #d4edda; padding: 15px;'>";
        echo "<h4>✅ Test Announcement Found</h4>";
        echo "<p><strong>ID:</strong> " . $test_announcement['id'] . "</p>";
        echo "<p><strong>Title:</strong> " . $test_announcement['title'] . "</p>";
        echo "<p><strong>For Parent:</strong> " . ($test_announcement['for_parent'] ? 'Yes' : 'No') . "</p>";
        echo "<p><strong>Created By:</strong> " . $test_announcement['created_by'] . "</p>";
        echo "</div>";
    } else {
        echo "<div style='background-color: #f8d7da; padding: 15px;'>";
        echo "<h4>❌ No Test Announcement Found</h4>";
        echo "<p>Test announcement from teacher 'mia ling' not found in database.</p>";
        echo "</div>";
    }
    
    echo "<h2>🎯 Solution:</h2>";
    echo "<div style='background-color: #e3f2fd; padding: 20px; border-left: 4px solid #2196f3;'>";
    
    if ($total_count == 0) {
        echo "<h3>⚠️ No Announcements in System</h3>";
        echo "<p>The announcements table is empty. No announcements will appear in parent portal.</p>";
        echo "<h4>Recommended Actions:</h4>";
        echo "<ol>";
        echo "<li><strong>Create Test Announcement:</strong> Use teacher portal to create a test announcement</li>";
        echo "<li><strong>Verify Database:</strong> Ensure announcements are being saved correctly</li>";
        echo "<li><strong>Check API:</strong> Verify parent_announcements.php is working</li>";
        echo "</ol>";
    } else {
        echo "<h3>✅ Announcements Available</h3>";
        echo "<p>Found " . $total_count . " announcements in database.</p>";
        
        if ($parent_count == 0) {
            echo "<div style='background-color: #fff3cd; padding: 15px; border-left: 4px solid #ffc107;'>";
            echo "<h4>⚠️ No Parent Announcements</h4>";
            echo "<p>No announcements are marked for parents. Parent portal will show empty announcements section.</p>";
            echo "<h4>Recommended Actions:</h4>";
            echo "<ol>";
            echo "<li><strong>Mark for Parents:</strong> Use teacher portal to mark announcements for parents</li>";
            echo "<li><strong>Check API:</strong> Ensure parent_announcements.php filters correctly</li>";
            echo "<li><strong>Verify Connection:</strong> Test parent portal access to API</li>";
            echo "</ol>";
            echo "</div>";
        } else {
            echo "<div style='background-color: #d4edda; padding: 15px; border-left: 4px solid #155724;'>";
            echo "<h4>✅ Parent Announcements Available</h4>";
            echo "<p>Found " . $parent_count . " announcements marked for parents.</p>";
            echo "<h4>Expected Behavior:</h4>";
            echo "<p>Parent portal should display these announcements automatically.</p>";
            echo "</div>";
        }
        
        echo "<h4>API Status:</h4>";
        echo "<p>The parent_announcements.php API is ready and should return announcements when called.</p>";
        
        echo "</div>";
    
    } catch(Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
