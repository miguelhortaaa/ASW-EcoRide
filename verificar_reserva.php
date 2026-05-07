<?php
session_start();
include('abreconexao.php');

header('Content-Type: application/json');

// Verificar se o usuário está logado
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['exists' => false]);
    exit;
}

// Verificar se o viagem_id foi enviado
if (!isset($_GET['viagem_id'])) {
    echo json_encode(['exists' => false]);
    exit;
}

$userId = $_SESSION['user_id'];
$viagemId = intval($_GET['viagem_id']);

// Verificar se já existe uma reserva pendente para esta viagem
$stmt = $conn->prepare("
    SELECT id FROM Reserva 
    WHERE passageiro_id = ? AND viagem_id = ? AND estado = 'pendente'
");
$stmt->bind_param('ii', $userId, $viagemId);
$stmt->execute();
$result = $stmt->get_result();

echo json_encode(['exists' => $result->num_rows > 0]);

$stmt->close();
$conn->close();
?>