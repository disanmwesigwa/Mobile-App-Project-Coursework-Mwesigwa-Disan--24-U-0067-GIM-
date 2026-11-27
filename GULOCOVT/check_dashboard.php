<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/database.php';

echo "Session data:<br>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

echo "Dashboard would load here...";
?>