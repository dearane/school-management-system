<?php
// Test direct API file access
echo "<h2>Direct API File Access Test</h2>";

// Test if API files can be included directly
try {
    echo "<h3>Testing teacher_students.php direct inclusion:</h3>";
    include_once 'backend/api/teacher_students.php';
    echo "<p style='color: green;'>✓ File can be included</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Error including file: " . $e->getMessage() . "</p>";
}

try {
    echo "<h3>Testing teacher_grades.php direct inclusion:</h3>";
    include_once 'backend/api/teacher_grades.php';
    echo "<p style='color: green;'>✓ File can be included</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Error including file: " . $e->getMessage() . "</p>";
}

// Check file permissions
echo "<h3>File Permissions:</h3>";
$files = [
    'backend/api/teacher_students.php',
    'backend/api/teacher_grades.php'
];

foreach ($files as $file) {
    if (file_exists($file)) {
        echo "<p style='color: green;'>✓ $file exists</p>";
        echo "<p>Readable: " . (is_readable($file) ? 'Yes' : 'No') . "</p>";
        echo "<p>Writable: " . (is_writable($file) ? 'Yes' : 'No') . "</p>";
    } else {
        echo "<p style='color: red;'>✗ $file not found</p>";
    }
}

// Check Apache modules
echo "<h3>Apache/PHP Info:</h3>";
echo "<p>PHP Version: " . phpversion() . "</p>";
echo "<p>Server Software: " . ($_SERVER['SERVER_SOFTWARE'] ?? 'Unknown') . "</p>";
echo "<p>Document Root: " . ($_SERVER['DOCUMENT_ROOT'] ?? 'Unknown') . "</p>";
?>
