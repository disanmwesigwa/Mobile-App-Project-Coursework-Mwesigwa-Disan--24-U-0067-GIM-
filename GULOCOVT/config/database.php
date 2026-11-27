<?php
$host = 'localhost';
$dbname = 'gulocovt_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    session_start();
    // REMOVED: echo "Database connection successful!";
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}
?>