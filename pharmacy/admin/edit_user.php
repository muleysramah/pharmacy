<?php
require_once '../config/db.php';
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../index.php");
    exit();
}

if($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = $_POST['id'];
    $full_name = $_POST['full_name'];
    $username = $_POST['username'];
    $email = $_POST['email'] ?: null;
    $phone = $_POST['phone'] ?: null;
    $password = $_POST['password'];
    
    if(!empty($password)) {
        $password = md5($password);
        $stmt = $pdo->prepare("UPDATE users SET full_name=?, username=?, email=?, phone=?, password=? WHERE id=?");
        $stmt->execute([$full_name, $username, $email, $phone, $password, $id]);
    } else {
        $stmt = $pdo->prepare("UPDATE users SET full_name=?, username=?, email=?, phone=? WHERE id=?");
        $stmt->execute([$full_name, $username, $email, $phone, $id]);
    }
    
    header("Location: users.php?success=updated");
}
?>