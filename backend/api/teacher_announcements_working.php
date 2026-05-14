<?php
// Set session cookie path to work across subdirectories
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'domain' => '',
    'secure' => false,
    'httponly' => true,
    'samesite' => 'Lax'
]);
session_start();

// Set proper CORS headers
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://' . $_SERVER['HTTP_HOST']);
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Access-Control-Allow-Credentials: true');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once '../config/database.php';
require_once '../classes/Auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($database);

if (!$auth->isLoggedIn() || !$auth->hasRole('teacher')) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$current_teacher = $auth->getCurrentUser();
$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        // Get announcements
        try {
            $stmt = $db->prepare("SELECT a.*, u.first_name as created_by_name, u.last_name as created_by_last_name
                                 FROM announcements a
                                 LEFT JOIN users u ON a.created_by = u.user_id
                                 WHERE a.is_active = 1 
                                 AND (a.target_audience = 'all' OR a.target_audience = 'teachers')
                                 AND (a.expires_at IS NULL OR a.expires_at > NOW())
                                 ORDER BY a.priority DESC, a.created_at DESC
                                 LIMIT 10");
            $stmt->execute();
            
            $announcements = [];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $announcements[] = [
                    'id' => $row['announcement_id'],
                    'title' => $row['title'],
                    'type' => $row['type'] ?? 'general', // Use actual type column
                    'message' => $row['content'],
                    'date' => $row['created_at'],
                    'author' => ($row['created_by_name'] && $row['created_by_last_name']) ? 
                               $row['created_by_name'] . ' ' . $row['created_by_last_name'] : 'System'
                ];
            }
            
            echo json_encode(['success' => true, 'data' => $announcements]);
        } catch(PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;
        
    case 'POST':
        // Create new announcement - simplified and working version
        error_log('POST request received');
        
        // Get the raw POST data
        $raw_input = file_get_contents('php://input');
        error_log('Raw input: ' . $raw_input);
        
        // Try to decode JSON
        $data = json_decode($raw_input, true);
        
        // If JSON fails, try to get from POST
        if (!$data || !is_array($data)) {
            error_log('JSON decode failed, trying POST data');
            $data = $_POST;
        }
        
        // If still no data, try to parse as form data
        if (!$data || !is_array($data)) {
            error_log('POST data failed, trying parse_str');
            parse_str($raw_input, $data);
        }
        
        error_log('Final data: ' . print_r($data, true));
        
        // Simple validation - check if we have the basic fields
        if (!isset($data['title']) || !isset($data['message'])) {
            error_log('Missing title or message');
            echo json_encode(['success' => false, 'message' => 'Title and message are required']);
            exit;
        }
        
        // Clean the data
        $title = trim($data['title'] ?? '');
        $message = trim($data['message'] ?? '');
        $type = trim($data['type'] ?? 'general');
        
        if (empty($title) || empty($message)) {
            error_log('Empty title or message');
            echo json_encode(['success' => false, 'message' => 'Title and message cannot be empty']);
            exit;
        }
        
        try {
            // Insert with all columns including type
            $stmt = $db->prepare("INSERT INTO announcements (title, content, type, target_audience, created_by, is_active, created_at) 
                                 VALUES (?, ?, ?, ?, ?, ?, NOW())");
            
            $result = $stmt->execute([
                $title,
                $message,
                $type,
                'all',
                $current_teacher['user_id'],
                1
            ]);
            
            error_log('Insert result: ' . ($result ? 'success' : 'failed'));
            
            if ($result) {
                $announcement_id = $db->lastInsertId();
                error_log('Announcement created with ID: ' . $announcement_id);
                echo json_encode(['success' => true, 'message' => 'Announcement created successfully', 'id' => $announcement_id]);
            } else {
                error_log('Insert failed - no error info');
                echo json_encode(['success' => false, 'message' => 'Failed to create announcement']);
            }
        } catch(PDOException $e) {
            error_log('Database error: ' . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;
        
    case 'PUT':
        // Update existing announcement
        $announcement_id = $_GET['id'] ?? null;
        
        if (!$announcement_id) {
            echo json_encode(['success' => false, 'message' => 'Announcement ID required']);
            exit;
        }
        
        // Get the raw POST data
        $raw_input = file_get_contents('php://input');
        $data = json_decode($raw_input, true);
        
        // If JSON fails, try to get from POST
        if (!$data || !is_array($data)) {
            $data = $_POST;
        }
        
        // If still no data, try to parse as form data
        if (!$data || !is_array($data)) {
            parse_str($raw_input, $data);
        }
        
        // Clean the data
        $title = trim($data['title'] ?? '');
        $message = trim($data['message'] ?? '');
        $type = trim($data['type'] ?? 'general');
        
        if (empty($title) || empty($message)) {
            echo json_encode(['success' => false, 'message' => 'Title and message cannot be empty']);
            exit;
        }
        
        try {
            // Update the announcement
            $stmt = $db->prepare("UPDATE announcements SET title = ?, content = ?, type = ?, updated_at = NOW() 
                                 WHERE announcement_id = ? AND created_by = ?");
            
            $result = $stmt->execute([
                $title,
                $message,
                $type,
                $announcement_id,
                $current_teacher['user_id']
            ]);
            
            if ($result && $stmt->rowCount() > 0) {
                echo json_encode(['success' => true, 'message' => 'Announcement updated successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Announcement not found or no changes made']);
            }
        } catch(PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;
        
    case 'DELETE':
        // Delete announcement
        $announcement_id = $_GET['id'] ?? null;
        
        if (!$announcement_id) {
            echo json_encode(['success' => false, 'message' => 'Announcement ID required']);
            exit;
        }
        
        try {
            // Soft delete by setting is_active to 0
            $stmt = $db->prepare("UPDATE announcements SET is_active = 0, updated_at = NOW() 
                                 WHERE announcement_id = ? AND created_by = ?");
            
            $result = $stmt->execute([
                $announcement_id,
                $current_teacher['user_id']
            ]);
            
            if ($result && $stmt->rowCount() > 0) {
                echo json_encode(['success' => true, 'message' => 'Announcement deleted successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Announcement not found']);
            }
        } catch(PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}
?>
