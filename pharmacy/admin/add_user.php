<?php
require_once '../config/db.php';
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../index.php");
    exit();
}

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = $_POST['full_name'];
    $username = $_POST['username'];
    $email = $_POST['email'] ?: null;
    $phone = $_POST['phone'] ?: null;
    $password = md5('123456'); // Default password
    
    // Check if username exists
    $check = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $check->execute([$username]);
    if($check->fetch()) {
        header("Location: users.php?error=username_exists");
        exit();
    }
    
    $stmt = $pdo->prepare("INSERT INTO users (full_name, username, email, phone, password, role) VALUES (?, ?, ?, ?, ?, 'cashier')");
    if($stmt->execute([$full_name, $username, $email, $phone, $password])) {
        header("Location: users.php?success=added");
    } else {
        header("Location: users.php?error=failed");
    }
}
?>