<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include('abreconexao.php');
include('createNotification.php');

$viagem_id = $_POST['viagem_id'];
$user_id = $_POST['user_id'];
$user2_id = $_POST['user2_id'];
$message = $conn->real_escape_string($_POST['message']);

// Insert the message
$stmt = $conn->prepare("INSERT INTO Mensagem (viagem_id, remetente_id, destinatario_id, conteudo) VALUES (?, ?, ?, ?)");
$stmt->bind_param("iiis", $viagem_id, $user_id, $user2_id, $message);

if (!$stmt->execute()) {
    die(json_encode(["error" => "SQL execution failed: " . $stmt->error]));
}

// Get sender's name for the notification
$stmt = $conn->prepare("SELECT nome FROM Utilizador WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$sender = $result->fetch_assoc();
$senderName = $sender['nome'];


// Check if there's a reservation associated with this trip and users
$reservaId = null;

// First close the previous statement if it exists
if (isset($stmt) && $stmt instanceof mysqli_stmt) {
    $stmt->close();
}

// New query joining with Viagem table to get the driver
$query = "SELECT r.id 
          FROM Reserva r
          JOIN Viagem v ON r.viagem_id = v.id
          WHERE r.viagem_id = ?
          AND (
              (r.passageiro_id = ? AND v.condutor_id = ?)
              OR
              (r.passageiro_id = ? AND v.condutor_id = ?)
          )
          LIMIT 1";

$stmt = $conn->prepare($query);
if ($stmt === false) {
    die(json_encode(["error" => "SQL prepare failed: " . $conn->error]));
}

// Bind parameters - note the order matches the ? placeholders
$bindSuccess = $stmt->bind_param("iiiii", 
    $viagem_id, 
    $user_id,    // passenger_id in first condition
    $user2_id,   // condutor_id in first condition
    $user2_id,   // passenger_id in second condition
    $user_id     // condutor_id in second condition
);

if (!$bindSuccess) {
    die(json_encode(["error" => "SQL bind failed: " . $stmt->error]));
}

$executeSuccess = $stmt->execute();
if (!$executeSuccess) {
    die(json_encode(["error" => "SQL execute failed: " . $stmt->error]));
}

$reservaResult = $stmt->get_result();
if ($reservaResult && $reservaResult->num_rows > 0) {
    $reserva = $reservaResult->fetch_assoc();
    $reservaId = $reserva['id'];
}

// Free result before reusing statement
if ($reservaResult) {
    $reservaResult->free();
}


// Check if there are existing unread message notifications
$stmt = $conn->prepare("SELECT id, message FROM Notifications 
                       WHERE user_id = ? AND user2_id = ?
                       AND (trip_id = ? OR reserva_id = ?)
                       AND link = 'http://appserver-01.alunos.di.fc.ul.pt/~asw16/projeto/chat.php' AND is_read = 0");
$stmt->bind_param("iiii", $user2_id, $user_id, $viagem_id, $reservaId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    // Update existing notification
    $row = $result->fetch_assoc();
    $notificationId = $row['id'];
    $existingMessage = $row['message'];
    
    // Extract current count if exists
    $count = 1;
    if (preg_match('/Tem (\d+) novas mensagens/', $existingMessage, $matches)) {
        $count = (int)$matches[1] + 1;
    }
    
    $newMessage = "Tem $count novas mensagens de $senderName";
    
    $stmt = $conn->prepare("UPDATE Notifications SET message = ?, created_at = NOW() WHERE id = ?");
    $stmt->bind_param("si", $newMessage, $notificationId);
    $stmt->execute();
} else {
    // Create new notification
    $messageText = "Tem 1 nova mensagem de $senderName";
    if ($_POST['og'] == "reserva") { // Se for reserva dás ao contrario porque é o outro utilizador que vai ver
        createNotification($conn, $user2_id, $user_id, $viagem_id, null, $messageText, "http://appserver-01.alunos.di.fc.ul.pt/~asw16/projeto/chat.php", "trip");
    } else if ($_POST['og'] == "viagem") {
        createNotification($conn, $user2_id, $user_id, null, $reservaId, $messageText, "http://appserver-01.alunos.di.fc.ul.pt/~asw16/projeto/chat.php", "reservation");
    } else {
        die(json_encode(["error" => "Invalid og parameter"]));
    }
    
}

$stmt->close();
$conn->close();

echo json_encode(["success" => true]);
?>
