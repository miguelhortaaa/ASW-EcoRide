<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include('abreconexao.php');

if (!isset($_GET['viagem_id'])) {
    die(json_encode(["error" => "viagem_id not provided"]));
}
if (!isset($_GET['user_id'])) {
    die(json_encode(["error" => "user_id not provided"]));
}
if (!isset($_GET['user2_id'])) {
    die(json_encode(["error" => "user2_id not provided"]));
}

$viagem_id = $_GET['viagem_id'];
$user_id = $_GET['user_id'];
$user2_id = $_GET['user2_id'];


$stmt = $conn->prepare("
    SELECT * FROM Mensagem 
    WHERE viagem_id = ? 
    AND ((remetente_id = ? AND destinatario_id = ?) OR (remetente_id = ? AND destinatario_id = ?)) 
    ORDER BY timestamp ASC
");
$stmt->bind_param("iiiii", $viagem_id, $user_id, $user2_id, $user2_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();


if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        // var_dump($row);

        $class = ($row['remetente_id'] == $user_id) ? 'sent' : 'received';

        echo "<div class='message-container'>";
        echo "<div class='message $class'>" . htmlspecialchars($row['conteudo']) . "</div>";
        echo "<div class='timestamp'>" . date('H:i', strtotime($row['timestamp'])) . "</div>";
        echo "</div>";
    }
} else {
    // Optional: Display a message if no messages are found
    echo "<div class='no-messages'>Este é o início da vossa conversa fantástica!</div>";
}

$stmt->close();
$conn->close();
?>