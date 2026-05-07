<?php
header('Content-Type: application/json');

error_reporting(E_ALL);
ini_set('display_startup_errors', 1);
ini_set('display_errors', 1);

session_start();
if (!isset($_SESSION['user_id'])) {
    echo json_encode(["error" => "Usuário não autenticado"]);
    exit;
}

$userId = $_SESSION['user_id']; // Replace with actual session variable

include('abreconexao.php');

if (isset($_GET['viagem_id'])) { // The sender is the drivee
    
    $viagem_id = $_GET['viagem_id'];

    // Fetch user and driver IDs based on viagem_id
    $stmt = $conn->prepare("SELECT condutor_id FROM Viagem WHERE id = ?");
    $stmt->bind_param("i", $viagem_id);
    $stmt->execute();
    $viagem_result = $stmt->get_result();
    $viagem_data = $viagem_result->fetch_assoc();

    $user2Id = $viagem_data['condutor_id'];

    $stmt->close();

} else if (isset($_GET['reserva_id'])) { // The sender is the driver
    
    $reserva_id = $_GET['reserva_id'];


    $stmt = $conn->prepare("SELECT passageiro_id, viagem_id FROM Reserva WHERE id = ?");
    $stmt->bind_param("i", $reserva_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $data = $result->fetch_assoc();

    $user2Id = $data['passageiro_id'];
    $viagem_id = $data['viagem_id'];

    $stmt->close();

    
} else {
    die(json_encode(["error" => "viagem_id or reserva_id not provided"]));
}

// Fetch user1 data
$user_stmt = $conn->prepare("SELECT id, foto FROM Utilizador WHERE id = ?");
$user_stmt->bind_param("i", $userId);
$user_stmt->execute();
$user_result = $user_stmt->get_result();
$user_data = $user_result->fetch_assoc();

// Fetch user2 data
$user2_stmt = $conn->prepare("SELECT id, nome, foto FROM Utilizador WHERE id = ?");
$user2_stmt->bind_param("i", $user2Id);
$user2_stmt->execute();
$user2_result = $user2_stmt->get_result();
$user2_data = $user2_result->fetch_assoc();

if (!$user_data || !$user2_data) {
    die(json_encode(["error" => "User or User2 data not found"]));
}

$user_photo = base64_encode($user_data['foto']);
$user2_photo = base64_encode($user2_data['foto']);

echo json_encode([
    'viagem_id' => $viagem_id,
    'user_id' => $user_data['id'], 
    'user2_id' => $user2_data['id'],
    'user2_name' => $user2_data['nome'],
    'user_photo' => 'data:image/jpeg;base64,' . $user_photo,
    'user2_photo' => 'data:image/jpeg;base64,' . $user2_photo
]);


$user_stmt->close();
$user2_stmt->close();
$conn->close();
?>