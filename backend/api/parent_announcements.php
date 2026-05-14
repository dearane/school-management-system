<?php
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/Auth.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    $auth = new Auth($database);
    
    if (!$auth->isLoggedIn() || !$auth->hasRole('parent')) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Parent authentication required']);
        exit;
    }
    
    // Get current parent
    $current_parent = $auth->getCurrentUser();
    
    if (!$current_parent) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Parent not authenticated']);
        exit;
    }
    
    // Handle GET request - fetch announcements
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $parentCondition = "a.target_audience IN ('parents', 'all')";
        
        try {
            $columnCheck = $db->query("SHOW COLUMNS FROM announcements LIKE 'for_parent'");
            if ($columnCheck && $columnCheck->fetch()) {
                $parentCondition = "(a.target_audience IN ('parents', 'all') OR a.for_parent = 1)";
            }
        } catch (PDOException $e) {
            // Ignore if the legacy column does not exist.
        }

        $stmt = $db->prepare("\n            SELECT a.announcement_id AS id, a.title, a.content, a.created_by, a.created_at, a.target_audience,\n                   u.first_name as teacher_name, u.last_name as teacher_last_name\n            FROM announcements a\n            LEFT JOIN users u ON a.created_by = u.user_id\n            WHERE a.is_active = 1\n              AND {$parentCondition}\n              AND u.role = 'teacher'\n            ORDER BY a.created_at DESC\n            LIMIT 10\n        ");
        
        $stmt->execute();
        $announcements = [];
        
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $announcements[] = [
                'id' => $row['id'],
                'title' => $row['title'],
                'content' => $row['content'],
                'created_by' => $row['created_by'],
                'created_at' => $row['created_at'],
                'teacher_name' => trim(($row['teacher_name'] ?? '') . ' ' . ($row['teacher_last_name'] ?? '')),
                'created_by_name' => trim(($row['teacher_name'] ?? '') . ' ' . ($row['teacher_last_name'] ?? '')),
                'target_audience' => $row['target_audience'] ?? 'parents'
            ];
        }
        
        echo json_encode(['success' => true, 'data' => $announcements]);
    }
    
    // Handle POST request - create announcement
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        
        // Validate required fields
        if (!isset($input['title']) || !isset($input['content'])) {
            echo json_encode(['success' => false, 'message' => 'Title and content are required']);
            exit;
        }
        
        // Get current user (teacher)
        $current_user = $auth->getCurrentUser();
        if (!$current_user || $current_user['role'] !== 'teacher') {
            echo json_encode(['success' => false, 'message' => 'Only teachers can create announcements']);
            exit;
        }
        
        // Insert announcement for parent portal
        $stmt = $db->prepare('
            INSERT INTO announcements (title, content, target_audience, created_by, created_at)
            VALUES (?, ?, "all", ?, NOW())
        ');
        
        $stmt->bindParam(1, $input['title']);
        $stmt->bindParam(2, $input['content']);
        $stmt->bindParam(3, $current_user['user_id']);
        $stmt->execute();
        
        $announcement_id = $db->lastInsertId();
        
        echo json_encode(['success' => true, 'message' => 'Announcement created successfully', 'id' => $announcement_id]);
    }
    
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
