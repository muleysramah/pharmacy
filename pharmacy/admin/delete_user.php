<?php
require_once '../config/db.php';
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../index.php");
    exit();
}

$id = $_GET['id'] ?? 0;
$action = $_GET['action'] ?? '';

if($action == 'delete') {
    // Delete user and their sales
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'cashier'");
    $stmt->execute([$id]);
    header("Location: users.php?success=deleted");
} elseif($action == 'deactivate') {
    $stmt = $pdo->prepare("UPDATE users SET is_active = 0 WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: users.php?success=deactivated");
} elseif($action == 'activate') {
    $stmt = $pdo->prepare("UPDATE users SET is_active = 1 WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: users.php?success=activated");
} else {
    header("Location: users.php");
}
exit();
?>