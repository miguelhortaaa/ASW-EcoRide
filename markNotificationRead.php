<?php
include('abreconexao.php');
session_start();

if (!isset($_SESSION['user_id'])) {
    die(json_encode(['success' => false, 'error' => 'Usuário não autenticado']));
}

if (!isset($_POST['notification_id'])) {
    die(json_encode(['success' => false, 'error' => 'ID da notificação não fornecido']));
}

$userId = $_SESSION['user_id'];
$notificationId = $_POST['notification_id'];

try {
    $stmt = $conn->prepare("UPDATE Notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
    $stmt->bind_param('ii', $notificationId, $userId);
    $stmt->execute();
    
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>