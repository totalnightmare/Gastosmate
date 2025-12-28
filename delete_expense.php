<?php
require_once 'config.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$expense_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($expense_id > 0) {
    // Verify expense belongs to user and delete
    $stmt = $conn->prepare("DELETE FROM expenses WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $expense_id, $user_id);
    $stmt->execute();
    $stmt->close();
}

header('Location: index.php');
exit();
?>
