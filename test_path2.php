<?php
echo "Current working directory: " . __DIR__ . "\n";
echo "File exists check:\n";
echo "- backend/config/database.php: " . (file_exists('backend/config/database.php') ? 'YES' : 'NO') . "\n";
echo "- ../config/database.php: " . (file_exists('../config/database.php') ? 'YES' : 'NO') . "\n";
echo "- __DIR__ . '/../config/database.php': " . (file_exists(__DIR__ . '/../config/database.php') ? 'YES' : 'NO') . "\n";

echo "\nFrom backend/api directory:\n";
echo "- ../config/database.php: " . (file_exists('backend/api/../config/database.php') ? 'YES' : 'NO') . "\n";
echo "- __DIR__ . '/../config/database.php' (from api): " . (file_exists('backend/api/../config/database.php') ? 'YES' : 'NO') . "\n";
?>
