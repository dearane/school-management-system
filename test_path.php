<?php
// Test API file paths
echo "<h2>Testing API File Paths</h2>";

$paths = [
    '../backend/api/teacher_students.php',
    'backend/api/teacher_students.php',
    './backend/api/teacher_students.php',
    '/backend/api/teacher_students.php'
];

foreach ($paths as $path) {
    echo "<p>Path: '$path' - ";
    if (file_exists($path)) {
        echo "<span style='color: green;'>EXISTS</span>";
    } else {
        echo "<span style='color: red;'>NOT FOUND</span>";
    }
    echo "</p>";
}

// Also test from parent directory perspective
echo "<h3>From parent directory perspective:</h3>";
$parentPaths = [
    'backend/api/teacher_students.php',
    '../backend/api/teacher_students.php'
];

foreach ($parentPaths as $path) {
    echo "<p>Path: '$path' - ";
    if (file_exists($path)) {
        echo "<span style='color: green;'>EXISTS</span>";
    } else {
        echo "<span style='color: red;'>NOT FOUND</span>";
    }
    echo "</p>";
}

// Check current directory
echo "<h3>Current directory info:</h3>";
echo "<p>Current working directory: " . getcwd() . "</p>";
echo "<p>Script directory: " . __DIR__ . "</p>";
?>
