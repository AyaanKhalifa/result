<?php
$host = 'localhost';
$dbname = 'schoolresults'; // Single-word database name
$username = 'root'; // Change as per your setup
$password = '4432'; // Change as per your setup

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}
?>