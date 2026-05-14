<?php
require_once 'backend/config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    echo "<h1>🔗 Announcement Connection Solution</h1>";
    
    // Test current announcement system
    echo "<h2>Current Announcement System:</h2>";
    
    // Get recent announcements
    $stmt = $db->query("SELECT * FROM announcements ORDER BY created_at DESC LIMIT 3");
    $announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>Recent Announcements:</h3>";
    echo "<table border='1'>";
    echo "<tr><th>ID</th><th>Title</th><th>Content</th><th>Created By</th><th>For Parent</th></tr>";
    
    foreach ($announcements as $announcement) {
        echo "<tr>";
        echo "<td>" . $announcement['id'] . "</td>";
        echo "<td>" . htmlspecialchars($announcement['title']) . "</td>";
        echo "<td>" . htmlspecialchars(substr($announcement['content'], 0, 100)) . "...</td>";
        echo "<td>" . $announcement['created_by'] . "</td>";
        echo "<td>" . $announcement['created_at'] . "</td>";
        echo "<td>" . ($announcement['for_parent'] ? 'Yes' : 'No') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Check parent portal integration
    echo "<h2>Parent Portal Integration:</h2>";
    
    // Create API endpoint for parent announcements
    echo "<h3>API Endpoint: parent_announcements.php</h3>";
    echo "<pre>";
    echo "&lt;?php
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/Auth.php';

try {
    \$database = new Database();
    \$db = \$database->getConnection();
    \$auth = new Auth(\$database);
    
    // Require parent login
    \$auth->requireLogin();
    \$auth->requireRole('parent');
    
    // Get current parent
    \$current_parent = \$auth->getCurrentUser();
    
    if (!\$current_parent) {
        echo json_encode(['success' => false, 'message' => 'Parent not authenticated']);
        exit;
    }
    
    // Handle GET request - fetch announcements
    if (\$_SERVER['REQUEST_METHOD'] === 'GET') {
        \$stmt = \$db->prepare('
            SELECT a.id, a.title, a.content, a.created_by, a.created_at, a.for_parent,
                   u.first_name as teacher_name, u.last_name as teacher_last_name
            FROM announcements a
            LEFT JOIN users u ON a.created_by = u.user_id
            WHERE a.for_parent = 1
            ORDER BY a.created_at DESC
        ');
        
        \$stmt->execute();
        \$announcements = [];
        
        while (\$row = \$stmt->fetch(PDO::FETCH_ASSOC)) {
            \$announcements[] = [
                'id' => \$row['id'],
                'title' => \$row['title'],
                'content' => \$row['content'],
                'created_by' => \$row['created_by'],
                'created_at' => \$row['created_at'],
                'teacher_name' => \$row['teacher_name'] . ' ' . \$row['teacher_last_name'],
                'for_parent' => \$row['for_parent']
            ];
        }
        
        echo json_encode(['success' => true, 'data' => \$announcements]);
    }
    
} catch(PDOException \$e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . \$e->getMessage()]);
}
?&gt;";
    echo "</pre>";
    echo "</div>";
    
    // Create parent portal integration
    echo "<h3>Parent Portal Integration:</h3>";
    echo "<p><strong>Step 1:</strong> Add this API endpoint to parent portal JavaScript</p>";
    echo "<pre>";
    echo "// Add to parent.js loadAnnouncementsData() function:
async loadAnnouncementsData() {
    try {
        const response = await fetch('backend/api/parent_announcements.php', {
            method: 'GET',
            credentials: 'include'
        });
        
        const result = await response.json();
        
        if (result.success) {
            this.announcementsData = result.data || [];
            console.log('Announcements data loaded:', this.announcementsData);
            this.renderAnnouncementsList();
        } else {
            console.error('Failed to load announcements data:', result.message);
            this.announcementsData = [];
        }
    } catch (error) {
        console.error('Error loading announcements data:', error);
        this.announcementsData = [];
    }
}";
    echo "</pre>";
    echo "</div>";
    
} catch(Exception \$e) {
    echo "Error: " . \$e->getMessage();
}
?>
