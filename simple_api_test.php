<?php
// Simple API test without authentication
header('Content-Type: application/json');

// Test if we can reach the API file
echo json_encode([
    'success' => true,
    'message' => 'API is accessible',
    'timestamp' => date('Y-m-d H:i:s'),
    'server_info' => [
        'document_root' => $_SERVER['DOCUMENT_ROOT'] ?? 'Unknown',
        'request_uri' => $_SERVER['REQUEST_URI'] ?? 'Unknown',
        'script_name' => $_SERVER['SCRIPT_NAME'] ?? 'Unknown'
    ]
]);
?>
