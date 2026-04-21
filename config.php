<?php
session_start();

$host = 'localhost';
$dbname = 'inventory_db';
$username = 'user';
$password = 'pass';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Błąd połączenia: " . $e->getMessage());
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function getUserId() {
    return $_SESSION['user_id'];
}

function getUserRole() {
    return $_SESSION['role'] ?? 'user';
}

?>