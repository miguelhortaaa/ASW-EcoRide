<?php
include('abreconexao.php');
session_start();

if (!isset($_SESSION['user_id'])) {
    die(json_encode(['error' => 'Usuário não autenticado']));
}

$userId = $_SESSION['user_id'];
$checkNewOnly = isset($_GET['check_new']);

try {
    if ($checkNewOnly) {
        $stmt = $conn->prepare("SELECT COUNT(*) as unread_count FROM Notifications WHERE user_id = ? AND is_read = 0");
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $count = $result->fetch_assoc()['unread_count'];
        
        echo json_encode(['unread_count' => $count]);
        exit;
    }

    // Modified query to include reserva_id if available
    $stmt = $conn->prepare("
        SELECT 
            n.id, 
            n.user_id,
            n.user2_id,
            n.message, 
            n.created_at,
            n.is_read,
            n.link,
            n.trip_id,
            n.reserva_id,
            n.context_type,
            TIMESTAMPDIFF(SECOND, n.created_at, NOW()) as seconds_ago,
            u2.nome as sender_name
        FROM Notifications n
        LEFT JOIN Utilizador u2 ON n.user2_id = u2.id
        LEFT JOIN Reserva r ON r.viagem_id = n.trip_id AND r.passageiro_id = ? AND r.estado = 'aceite'
        WHERE n.user_id = ?
        ORDER BY n.created_at DESC
        LIMIT 20
    ");
    $stmt->bind_param('ii', $userId, $userId);
    $stmt->execute();
    $result = $stmt->get_result();

    $notifications = [];
    while ($row = $result->fetch_assoc()) {
        // Calculate time ago
        $timeAgo = '';
        if ($row['seconds_ago'] < 60) {
            $timeAgo = 'há alguns segundos';
        } elseif ($row['seconds_ago'] < 3600) {
            $minutes = floor($row['seconds_ago'] / 60);
            $timeAgo = "há $minutes minuto" . ($minutes > 1 ? 's' : '');
        } elseif ($row['seconds_ago'] < 86400) {
            $hours = floor($row['seconds_ago'] / 3600);
            $timeAgo = "há $hours hora" . ($hours > 1 ? 's' : '');
        } else {
            $days = floor($row['seconds_ago'] / 86400);
            $timeAgo = "há $days dia" . ($days > 1 ? 's' : '');
        }

        $notifications[] = [
            'id' => $row['id'],
            'user_id' => $row['user_id'],
            'user2_id' => $row['user2_id'],
            'message' => $row['message'],
            'time_ago' => $timeAgo,
            'is_read' => (bool)$row['is_read'],
            'link' => $row['link'],
            'trip_id' => $row['trip_id'],
            'reserva_id' => $row['reserva_id'],
            'context_type' => $row['context_type'],
        ];
    }

    echo json_encode($notifications);
} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>