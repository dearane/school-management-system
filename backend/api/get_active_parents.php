<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../../backend/config/database.php';
require_once '../../backend/classes/UserManager.php';

$database = new Database();
$db = $database->getConnection();
$userManager = new UserManager($database);

try {
    // Get only active parents
    $sql = "SELECT u.user_id, u.username, u.email, u.first_name, u.last_name, u.phone, u.created_at
            FROM users u 
            WHERE u.role = 'parent' AND u.is_active = 1 
            ORDER BY u.created_at DESC";
    
    $stmt = $db->prepare($sql);
    $stmt->execute();
    $parents = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Format the data for the frontend
    $formattedParents = [];
    foreach ($parents as $parent) {
        // Count students for this parent (you may need to adjust this query based on your schema)
        $studentCount = 0; // This would come from a parent-student relationship table
        
        $formattedParents[] = [
            'id' => $parent['user_id'],
            'name' => $parent['first_name'] . ' ' . $parent['last_name'],
            'email' => $parent['email'],
            'phone' => $parent['phone'],
            'students' => $studentCount,
            'dateAdded' => $parent['created_at'],
            'status' => 'active'
        ];
    }
    
    echo json_encode([
        'success' => true,
        'parents' => $formattedParents
    ]);
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>
