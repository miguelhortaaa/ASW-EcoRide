<?php
session_start();
include('abreconexao.php');
include('createNotification.php');

header('Content-Type: application/json');

// Verificar se o usuário está logado
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Precisa de estar logado para reservar viagens']);
    exit;
}

// Verificar se os dados foram enviados
if (!isset($_POST['viagem_id']) || !isset($_POST['num_lugares'])) {
    echo json_encode(['success' => false, 'message' => 'Dados incompletos']);
    exit;
}

$userId = $_SESSION['user_id'];
$viagemId = intval($_POST['viagem_id']);
$numLugares = intval($_POST['num_lugares']);

// Iniciar transação
$conn->begin_transaction();

try {
    // 1. Verificar e criar passageiro se necessário
    $stmtCheckPassageiro = $conn->prepare("SELECT id FROM Passageiro WHERE id = ?");
    $stmtCheckPassageiro->bind_param('i', $userId);
    $stmtCheckPassageiro->execute();
    $result = $stmtCheckPassageiro->get_result();
    
    if ($result->num_rows == 0) {
        $stmtInsertPassageiro = $conn->prepare("INSERT INTO Passageiro (id) VALUES (?)");
        $stmtInsertPassageiro->bind_param('i', $userId);
        
        if (!$stmtInsertPassageiro->execute()) {
            throw new Exception("Erro ao cadastrar passageiro: " . $stmtInsertPassageiro->error);
        }
        $stmtInsertPassageiro->close();
    }
    $stmtCheckPassageiro->close();

    // 2. Verificar se há lugares disponíveis na viagem e obter condutor e destino
    $stmtCheckViagem = $conn->prepare("
        SELECT lugares_disponiveis, condutor_id, destino
        FROM Viagem
        WHERE id = ?
        ");
    $stmtCheckViagem->bind_param('i', $viagemId);
    $stmtCheckViagem->execute();
    $result = $stmtCheckViagem->get_result();

    if ($result->num_rows == 0) {
    throw new Exception("Viagem não encontrada");
    }

    $viagem = $result->fetch_assoc();
    $lugaresDisponiveis = $viagem['lugares_disponiveis'];
    $condutorId = $viagem['condutor_id'];
    $destino = $viagem['destino'];

    if ($numLugares > $lugaresDisponiveis) {
    throw new Exception("Não há lugares suficientes disponíveis");
    }

    $stmtCheckViagem->close();

    // 2.1. Obter nome do passageiro
    $stmtPassageiroNome = $conn->prepare("SELECT nome FROM Utilizador WHERE id = ?");
    $stmtPassageiroNome->bind_param('i', $userId);
    $stmtPassageiroNome->execute();
    $result = $stmtPassageiroNome->get_result();
    $passageiro = $result->fetch_assoc();
    $passageiroNome = $passageiro['nome'];
    $stmtPassageiroNome->close();

    // 3. Inserir a reserva
    $stmtReserva = $conn->prepare("
        INSERT INTO Reserva (passageiro_id, viagem_id, num_lugares, estado) 
        VALUES (?, ?, ?, 'pendente')
        ON DUPLICATE KEY UPDATE num_lugares = VALUES(num_lugares)
    ");
    $stmtReserva->bind_param('iii', $userId, $viagemId, $numLugares);
    
    if (!$stmtReserva->execute()) {
        throw new Exception("Erro ao inserir reserva: " . $stmtReserva->error);
    }
    
    $stmtReserva->close();

    // 4. Create notification for driver
    $message = "$passageiroNome solicitou reservar $numLugares lugar(es) na sua viagem para $destino";
    createNotification(
        $conn,
        $condutorId,            // Driver ID (recipient)
        $userId,                // Passenger ID (sender)
        $viagemId,              // Trip ID
        null,                   // Reservation ID
        $message,               // Notification message
        "asminhasviagens.php",  // Link to trip requests page
        null                    // Context type
    );

    $conn->commit();
    echo json_encode(['success' => true, 'message' => 'Reserva efetuada com sucesso']);
    
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

$conn->close();
?>