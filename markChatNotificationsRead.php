<?php
include('abreconexao.php');
session_start();

if (!isset($_SESSION['user_id'])) {
    die(json_encode(['success' => false, 'error' => 'User not authenticated']));
}

$userId = $_SESSION['user_id'];
$viagemId = $_POST['viagem_id'];
$reservaId = $_POST['reserva_id'];
$currentChatParticipant = $_POST['current_chat_participant'];
// echo "userId: $userId, viagemId: $viagemId, reservaId: $reservaId, currentChatParticipant: $currentChatParticipant";

// try a select first
// try {
//     $stmt = $conn->prepare("SELECT * FROM Notifications WHERE user_id = ? AND link LIKE '%chat.php' AND is_read = 0 AND user2_id = ? AND (trip_id = ? OR reserva_id = ?)");
//     $stmt->bind_param("iiii", $userId, $currentChatParticipant, $viagemId, $reservaId);
//     $stmt->execute();
//     $result = $stmt->get_result();
//     $count = $result->num_rows;
//     echo json_encode(['success' => true, 'count' => $count]);
// } catch (Exception $e) {
//     echo json_encode(['success' => false, 'error' => $e->getMessage()]);
// }

try {
    // Build the query based on available IDs
    $query = "UPDATE Notifications 
        SET is_read = 1 
        WHERE user_id = ? 
        AND link LIKE '%chat.php' 
        AND is_read = 0
        AND user2_id = ?
        AND (trip_id = ? OR reserva_id = ?);";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("iiii", $userId, $currentChatParticipant, $viagemId, $reservaId);
    
    if ($stmt->execute()) {
        echo json_encode([
            'success' => true,
            'updated' => $stmt->affected_rows
        ]);
    } else {
        throw new Exception("Update failed: " . $stmt->error);
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>