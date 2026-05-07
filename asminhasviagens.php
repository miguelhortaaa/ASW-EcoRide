<?php
session_start();
include('abreconexao.php');
include('createNotification.php');

// Verificar se o usuário está logado
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error_message'] = "Precisa de estar logado para aceder a esta página";
    header('Location: login.php');
    exit;
}

// Obter nome do usuário para mostrar na navbar
$userName = '';
if (isset($_SESSION['user_id'])) {
    $stmt = $conn->prepare("SELECT nome FROM Utilizador WHERE id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $userName = htmlspecialchars($row['nome']);
    }
    $stmt->close();
}

// Processar cancelamento de viagem
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancelar_viagem'])) {
    $viagem_id = intval($_POST['viagem_id']);

    // Iniciar transação
    $conn->begin_transaction();

    try {
        // 1. Obter detalhes da viagem para a notificação
        $stmtViagem = $conn->prepare("
            SELECT destino, condutor_id 
            FROM Viagem 
            WHERE id = ? AND condutor_id = ?
        ");
        $stmtViagem->bind_param("ii", $viagem_id, $_SESSION['user_id']);
        $stmtViagem->execute();
        $result = $stmtViagem->get_result();
        
        if ($result->num_rows === 0) {
            throw new Exception("Viagem não encontrada ou não pertence ao utilizador");
        }
        
        $viagem = $result->fetch_assoc();
        $destino = $viagem['destino'];
        $stmtViagem->close();
        
        // 2. Cancelar a viagem
        // $stmt = $conn->prepare("UPDATE Viagem SET estado = 'cancelado' WHERE id = ? AND condutor_id = ?");
        // $stmt->bind_param("ii", $viagem_id, $_SESSION['user_id']);
        $stmt = $conn->prepare("UPDATE Viagem SET estado = 'cancelado' WHERE id = ?");
        $stmt->bind_param("i", $viagem_id);
        $stmt->execute();
        $stmt->close();
        
        // 3. Get all passengers with reservations for this trip
        $stmtPassageiros = $conn->prepare("
            SELECT r.passageiro_id, u.nome as passageiro_nome, r.num_lugares, r.id as reserva_id
            FROM Reserva r
            JOIN Utilizador u ON r.passageiro_id = u.id
            WHERE r.viagem_id = ?
        ");

        if (!$stmtPassageiros) {
            throw new Exception("Erro ao preparar consulta de passageiros: " . $conn->error);
        }

        $stmtPassageiros->bind_param("i", $viagem_id);

        if (!$stmtPassageiros->execute()) {
            throw new Exception("Erro ao executar consulta de passageiros: " . $stmtPassageiros->error);
        }

        $result = $stmtPassageiros->get_result();

        if (!$result) {
            throw new Exception("Erro ao obter resultados de passageiros");
        }

        // 4. Send notification to each passenger
        try {
            while ($passageiro = $result->fetch_assoc()) {
                $message = "O condutor cancelou a viagem para $destino onde tinha uma reserva de {$passageiro['num_lugares']} lugar(es) para $destino.";
                
                if (!createNotification(
                    $conn,
                    $passageiro['passageiro_id'],  // Passenger who receives notification
                    $_SESSION['user_id'],          // Driver who sends
                    $viagem_id,                    // Trip ID
                    $passageiro['reserva_id'],     // Reservation ID (now included)
                    $message,                      // Message
                    "asminhasviagens.php",         // Link
                    null                           // Context (changed from null)
                )) {
                    // Log failed notification but don't stop the process
                    error_log("Failed to create notification for passenger {$passageiro['passageiro_id']}");
                }
                
                // Optional: You might want to update the reservation state to 'canceled' here
                // since the trip was canceled
            }
        } finally {
            $stmtPassageiros->close();
        }
        
        $conn->commit();
        $_SESSION['success_message'] = "Viagem cancelada com sucesso!";
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['error_message'] = $e->getMessage();
    }
    
    header("Location: asminhasviagens.php");
    exit;
}

// Processar atualização de viagem
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['atualizar_viagem'])) {
    $viagem_id = intval($_POST['viagem_id']);
    $origem = htmlspecialchars(trim($_POST['origem']));
    $destino = htmlspecialchars(trim($_POST['destino']));
    $data_partida = $_POST['data_partida'];
    $hora = $_POST['hora'];
    $preco = floatval($_POST['preco']);
    
    // Validar dados
    if (empty($origem) || empty($destino) || empty($data_partida) || empty($hora) || $preco <= 0) {
        $_SESSION['error_message'] = "Por favor, preencha todos os campos corretamente";
    } else {
        try {
            // Iniciar transação
            $conn->begin_transaction();

            // 1. Atualizar viagem
            $stmt = $conn->prepare("UPDATE Viagem SET origem = ?, destino = ?, data_partida = ?, hora = ?, preco = ? WHERE id = ? AND condutor_id = ?");
            $stmt->bind_param("ssssdii", $origem, $destino, $data_partida, $hora, $preco, $viagem_id, $_SESSION['user_id']);
            
            if (!$stmt->execute()) {
                throw new Exception("Erro ao atualizar viagem: " . $stmt->error);
            }
            $stmt->close();

            // 2. Obter todos os passageiros com reservas nesta viagem
            $stmtPassageiros = $conn->prepare("
                SELECT r.passageiro_id, u.nome as passageiro_nome
                FROM Reserva r
                JOIN Utilizador u ON r.passageiro_id = u.id
                WHERE r.viagem_id = ?
            ");
            $stmtPassageiros->bind_param("i", $viagem_id);
            $stmtPassageiros->execute();
            $result = $stmtPassageiros->get_result();

            // 3. Enviar notificação para cada passageiro
            while ($passageiro = $result->fetch_assoc()) {
                $message = "Os detalhes da viagem para $destino foram atualizados. Verifique as novas informações.";
                createNotification(
                    $conn,
                    $passageiro['passageiro_id'],   // Passageiro
                    $_SESSION['user_id'],           // Condutor
                    $viagem_id,                     // ID viagem
                    null,                           // ID reserva
                    $message,                       // Mensagem
                    "asminhasviagens.php",          // Link para a viagem
                    null                            // Contexto
                );
            }
            $stmtPassageiros->close();

            // 4. Finalizar transação
            $conn->commit();
            $_SESSION['success_message'] = "Viagem atualizada com sucesso!";

        } catch (Exception $e) {
            $conn->rollback();
            $_SESSION['error_message'] = $e->getMessage();
        }
    }
    
    header("Location: asminhasviagens.php");
    exit;
}

// Processar ações nas reservas (confirmar/cancelar)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['confirmar_reserva']) || isset($_POST['cancelar_reserva']))) {
    $reserva_id = intval($_POST['reserva_id']);
    $nova_estado = isset($_POST['confirmar_reserva']) ? 'aceite' : 'cancelada';
    
    // Iniciar transação
    $conn->begin_transaction();
    
    try {
        // 1. Obter detalhes da reserva
            $stmtCheck = $conn->prepare("
                SELECT r.passageiro_id, r.num_lugares, r.viagem_id, v.lugares_disponiveis, v.destino
                FROM Reserva r
                JOIN Viagem v ON r.viagem_id = v.id
                WHERE r.id = ?
            ");
            $stmtCheck->bind_param("i", $reserva_id);
            $stmtCheck->execute();
            $result = $stmtCheck->get_result();
            
            if ($result->num_rows === 0) {
                throw new Exception("Reserva não encontrada");
            }
            
            $reserva = $result->fetch_assoc();
            $reserva_THE_ID = $reserva['id'];
            $passageiro_id = $reserva['passageiro_id'];
            $viagem_id = $reserva['viagem_id'];
            $destino = $reserva['destino'];
            $stmtCheck->close();

        if ($nova_estado === 'aceite') {
            
            if ($reserva['num_lugares'] > $reserva['lugares_disponiveis']) {
                throw new Exception("Não há lugares suficientes disponíveis");
            }
            
            // 2. Atualizar lugares disponíveis
            $stmtUpdate = $conn->prepare("
                UPDATE Viagem 
                SET lugares_disponiveis = lugares_disponiveis - ? 
                WHERE id = (SELECT viagem_id FROM Reserva WHERE id = ?)
            ");
            $stmtUpdate->bind_param("ii", $reserva['num_lugares'], $reserva_id);
            
            if (!$stmtUpdate->execute()) {
                throw new Exception("Erro ao atualizar lugares disponíveis");
            }
            $stmtUpdate->close();
        }
        
        // 3. Atualizar estado da reserva
        $stmtReserva = $conn->prepare("UPDATE Reserva SET estado = ? WHERE id = ?");
        $stmtReserva->bind_param("si", $nova_estado, $reserva_id);
        
        if (!$stmtReserva->execute()) {
            throw new Exception("Erro ao atualizar reserva");
        }
        $stmtReserva->close();
        
        // 4. Enviar notificação ao passageiro
        $action = $nova_estado === 'aceite' ? 'aceite' : 'recusada';
        $message = "A sua reserva de {$reserva['num_lugares']} lugar(es) para $destino foi $action";
        
        createNotification(
            $conn,
            $passageiro_id,                     // Passageiro que recebe
            $_SESSION['user_id'],               // Condutor que envia
            $viagem_id,                         // ID viagem
            null,                               // ID reserva
            $message,                           // Mensagem
            "asminhasviagens.php",              // Link
            null                                // Contexto
        );

        $conn->commit();
        $_SESSION['success_message'] = "Reserva " . $nova_estado . " com sucesso!";
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['error_message'] = $e->getMessage();
    }
    
    header("Location: asminhasviagens.php");
    exit;
}

// Obter viagens como condutor
$viagens_condutor = [];
$stmt = $conn->prepare("
    SELECT v.id, v.origem, v.destino, v.data_partida, v.hora, v.preco, v.estado, ve.num_lugares 
    FROM Viagem v
    JOIN Veiculo ve ON v.veiculo_id = ve.id
    WHERE v.condutor_id = ?
    ORDER BY 
        CASE WHEN v.estado IN ('para_decorrer', 'a_decorrer') THEN 0 ELSE 1 END,
        v.data_partida ASC, 
        v.hora ASC
");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $viagens_condutor[] = $row;
}
$stmt->close();

// Obter viagens como passageiro (reservas aceites)
$viagens_passageiro = [];
$stmt = $conn->prepare("
    SELECT v.id, v.origem, v.destino, v.data_partida, v.hora, v.preco, v.estado, ve.num_lugares, r.num_lugares as lugares_reservados
    FROM Reserva r
    JOIN Viagem v ON r.viagem_id = v.id
    JOIN Veiculo ve ON v.veiculo_id = ve.id
    WHERE r.passageiro_id = ? AND r.estado = 'aceite'
    ORDER BY v.data_partida ASC, v.hora ASC
");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $viagens_passageiro[] = $row;
}
$stmt->close();

// Obter pedidos de reserva (como condutor)
$pedidos_reserva = [];
$stmt = $conn->prepare("
    SELECT r.id as reserva_id, r.num_lugares, r.estado as estado_reserva,
           v.id as viagem_id, v.origem, v.destino, v.data_partida, v.hora,
           u.nome as passageiro_nome
    FROM Reserva r
    JOIN Viagem v ON r.viagem_id = v.id
    JOIN Utilizador u ON r.passageiro_id = u.id
    WHERE v.condutor_id = ?
    ORDER BY v.data_partida ASC, v.hora ASC
");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $pedidos_reserva[] = $row;
}
$stmt->close();

$conn->close();
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>As Minhas Viagens - EcoRide</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Flatpickr -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link href="notificacoes.css" rel="stylesheet">

    <style>
        body {
            font-family: 'Arial', sans-serif;
            background-color: #f7f7f7;
            color: #333;
        }
        .navbar-custom {
            background-color: #2E8B57;
        }
        .navbar-custom .navbar-brand img {
            height: 50px;
        }
        .navbar-custom .auth-buttons a {
            color: white;
            margin-left: 20px;
        }
        .navbar-custom .auth-buttons a:hover {
            text-decoration: underline;
        }
        h1, h2 {
            color: #2E8B57;
        }
        .btn-primary {
            background-color: #2E8B57;
            border-color: #2E8B57;
        }
        .btn-primary:hover {
            background-color: #228B22;
            border-color: #228B22;
        }
        .panel {
            background-color: white;
            padding: 30px;
            margin-bottom: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        }
        .panel-title {
            color: #2E8B57;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #2E8B57;
        }
        .table-responsive {
            margin-top: 20px;
        }
        .table th {
            background-color: #2E8B57;
            color: white;
        }
        .btn-orange {
            background-color: #FFA500;
            color: white;
            border: none;
        }
        .btn-orange:hover {
            background-color: #e69500;
            color: white;
        }
        .btn-red {
            background-color: #dc3545;
            color: white;
            border: none;
        }
        .btn-red:hover {
            background-color: #c82333;
            color: white;
        }
        .edit-form {
            display: none;
            background-color: #f8f9fa;
            padding: 20px;
            margin-top: 10px;
            border-radius: 5px;
            border: 1px solid #dee2e6;
        }
        .pagination {
            justify-content: center;
            margin-top: 20px;
        }
        .page-item.active .page-link {
            background-color: #2E8B57;
            border-color: #2E8B57;
        }
        .page-link {
            color: #2E8B57;
        }
        .no-viagens {
            text-align: center;
            padding: 20px;
            color: #6c757d;
        }
        
        .navbar-custom .container-fluid {
            display: flex;
            justify-content: space-between;
            align-items: center;
            width: 100%;
        }

        .navbar-custom .navbar-brand {
            margin-right: 0;
        }

        .navbar-custom .nav-link {
            font-family: 'Arial', sans-serif;
            font-weight: 500;
            font-size: 1.05rem;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            padding: 0.5rem 0.8rem;
        }
    </style>
</head>
<body>

<!-- Barra de Navegação -->
<nav class="navbar navbar-expand-lg navbar-custom">
    <div class="container-fluid">
        <div class="d-flex align-items-center"> <!-- Novo container flex para logo + menu -->
            <a class="navbar-brand" href="landingPage.php">
                <img src="imagens/ecocar6.png" alt="EcoRide Logo">
            </a>
            
            <!-- Menu alinhado à esquerda -->
            <div class="d-flex align-items-center ms-3"> <!-- ms-3 dá um pequeno espaço após o logo -->
                <a href="registarviagem.php" class="nav-link me-4 text-white">
                    <i class="fas fa-plus me-1"></i> Publicar Viagem
                </a>
                <a href="asminhasviagens.php" class="nav-link text-white">
                    <i class="fas fa-route me-1"></i> As minhas Viagens
                </a>
            </div>
        </div>
        
        <div class="auth-buttons d-flex align-items-center">
            <?php if (isset($_SESSION['user_id'])) { ?>
                <!-- Notificações -->
                <div class="dropdown" style="margin-right: 15px;">
                    <button class="btn btn-link text-white dropdown-toggle" type="button" id="notificationsDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fas fa-bell"></i>
                        <span id="notificationCount" class="badge bg-danger"></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end notification-dropdown" aria-labelledby="notificationsDropdown">
                        <div class="notification-loader text-center py-3">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                        </div>
                    </ul>
                </div>
                <!-- Nome do utilizador -->
                <span class="text-white me-2"><?php echo $userName; ?></span>
                <a href="perfil.php" class="login">Perfil</a>
            <?php } else { ?>
                <a href="login.php" class="login">Log In</a>
                <a href="registar.php" class="sign-in">Sign In</a>
            <?php } ?>
        </div>
    </div>
</nav>

<!-- Conteúdo Principal -->
<div class="container mt-5">
    <?php if (isset($_SESSION['error_message'])): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <?php 
                echo $_SESSION['error_message']; 
                unset($_SESSION['error_message']);
            ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['success_message'])): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <?php 
                echo $_SESSION['success_message']; 
                unset($_SESSION['success_message']);
            ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <!-- Painel 1: As Minhas Viagens -->
    <div class="panel">
        <h2 class="panel-title"><i class="fas fa-car me-2"></i>As Minhas Viagens</h2>
        
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>De</th>
                        <th>Para</th>
                        <th>Data</th>
                        <th>Hora</th>
                        <th>Preço</th>
                        <th>Estado</th>
                        <th>Lugares</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($viagens_condutor) && empty($viagens_passageiro)): ?>
                        <tr>
                            <td colspan="8" class="no-viagens">Não tem viagens registadas</td>
                        </tr>
                    <?php else: ?>
                        <!-- Viagens como condutor -->
                        <?php foreach ($viagens_condutor as $viagem): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($viagem['origem']); ?></td>
                                <td><?php echo htmlspecialchars($viagem['destino']); ?></td>
                                <td><?php echo htmlspecialchars($viagem['data_partida']); ?></td>
                                <td><?php echo htmlspecialchars($viagem['hora']); ?></td>
                                <td><?php echo htmlspecialchars($viagem['preco']); ?> €</td>
                                <td><?php echo htmlspecialchars($viagem['estado']); ?></td>
                                <td><?php echo htmlspecialchars($viagem['num_lugares']); ?></td>
                                <td>
                                    <?php if ($viagem['estado'] === 'para_decorrer' || $viagem['estado'] === 'a_decorrer'): ?>
                                        <button class="btn btn-orange btn-sm btn-alterar" data-viagem-id="<?php echo $viagem['id']; ?>">Alterar</button>
                                        <form method="post" style="display: inline;">
                                            <input type="hidden" name="viagem_id" value="<?php echo $viagem['id']; ?>">
                                            <button type="submit" name="cancelar_viagem" class="btn btn-red btn-sm">Cancelar</button>

                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <tr id="edit-form-<?php echo $viagem['id']; ?>" class="edit-form">
                                <td colspan="8">
                                    <form method="post">
                                        <input type="hidden" name="viagem_id" value="<?php echo $viagem['id']; ?>">
                                        <div class="row g-3">
                                            <div class="col-md-3">
                                                <label class="form-label">Origem</label>
                                                <input type="text" class="form-control" name="origem" value="<?php echo htmlspecialchars($viagem['origem']); ?>" required>
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label">Destino</label>
                                                <input type="text" class="form-control" name="destino" value="<?php echo htmlspecialchars($viagem['destino']); ?>" required>
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label">Data</label>
                                                <input type="date" class="form-control" name="data_partida" value="<?php echo htmlspecialchars($viagem['data_partida']); ?>" required>
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label">Hora</label>
                                                <input type="time" class="form-control" name="hora" value="<?php echo htmlspecialchars($viagem['hora']); ?>" required>
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label">Preço</label>
                                                <input type="number" step="0.01" class="form-control" name="preco" value="<?php echo htmlspecialchars($viagem['preco']); ?>" required>
                                            </div>
                                            <div class="col-12 text-end">
                                                <button type="submit" name="atualizar_viagem" class="btn btn-primary">Confirmar</button>
                                                <button type="button" class="btn btn-secondary btn-cancelar-edit" data-viagem-id="<?php echo $viagem['id']; ?>">Cancelar</button>
                                            </div>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        
                        <!-- Viagens como passageiro -->
                        <?php foreach ($viagens_passageiro as $viagem): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($viagem['origem']); ?></td>
                                <td><?php echo htmlspecialchars($viagem['destino']); ?></td>
                                <td><?php echo htmlspecialchars($viagem['data_partida']); ?></td>
                                <td><?php echo htmlspecialchars($viagem['hora']); ?></td>
                                <td><?php echo htmlspecialchars($viagem['preco']); ?> €</td>
                                <td><?php echo htmlspecialchars($viagem['estado']); ?></td>
                                <td><?php echo htmlspecialchars($viagem['lugares_reservados']); ?> / <?php echo htmlspecialchars($viagem['num_lugares']); ?></td>
                                <td>
                                    <?php if ($viagem['estado'] === 'para_decorrer' || $viagem['estado'] === 'a_decorrer'): ?>
                                        <button class="btn btn-orange btn-sm btn-alterar" 
                                                data-viagem-id="<?php echo $viagem['id']; ?>" 
                                                onclick="openChatViagem(<?php echo $viagem['id']; ?>)">
                                            <i class="fas fa-comment-alt"></i> <!-- Message icon -->
                                        </button>
                                    <?php endif; ?>
                                    <script>
                                        // Abrir chat
                                        function openChatViagem(viagemId) {
                                            
                                            localStorage.removeItem('viagem_id');
                                            localStorage.removeItem('reserva_id');

                                            // if (localStorage.getItem('reserva_id')) {
                                            //     localStorage.removeItem('reserva_id');
                                            // }
                                            
                                            localStorage.setItem('viagem_id', viagemId);

                                            window.location.href = "chat.php";
                                        }
                                    </script>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Paginação -->
        <nav aria-label="Page navigation">
            <ul class="pagination">
                <li class="page-item"><a class="page-link" href="#"><i class="fas fa-chevron-left"></i></a></li>
                <li class="page-item active"><a class="page-link" href="#">1</a></li>
                <li class="page-item"><a class="page-link" href="#"><i class="fas fa-chevron-right"></i></a></li>
            </ul>
        </nav>
    </div>

    <!-- Painel 2: Pedidos de Reserva -->
    <div class="panel">
        <h2 class="panel-title"><i class="fas fa-user-clock me-2"></i>Pedidos de Reserva</h2>
        
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>De</th>
                        <th>Para</th>
                        <th>Data</th>
                        <th>Hora</th>
                        <th>Estado</th>
                        <th>Passageiro</th>
                        <th>Lugares</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($pedidos_reserva)): ?>
                        <tr>
                            <td colspan="8" class="no-viagens">Não tem pedidos de reserva</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($pedidos_reserva as $reserva): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($reserva['origem']); ?></td>
                                <td><?php echo htmlspecialchars($reserva['destino']); ?></td>
                                <td><?php echo htmlspecialchars($reserva['data_partida']); ?></td>
                                <td><?php echo htmlspecialchars($reserva['hora']); ?></td>
                                <td><?php echo htmlspecialchars($reserva['estado_reserva']); ?></td>
                                <td><?php echo htmlspecialchars($reserva['passageiro_nome']); ?></td>
                                <td><?php echo htmlspecialchars($reserva['num_lugares']); ?></td>
                                <td>
                                    <?php if ($reserva['estado_reserva'] === 'pendente'): ?>
                                        <form method="post" style="display: inline;">
                                            <input type="hidden" name="reserva_id" value="<?php echo $reserva['reserva_id']; ?>">
                                            <button type="submit" name="confirmar_reserva" class="btn btn-success btn-sm">Confirmar</button>
                                        </form>
                                        <form method="post" style="display: inline;">
                                            <input type="hidden" name="reserva_id" value="<?php echo $reserva['reserva_id']; ?>">
                                            <button type="submit" name="cancelar_reserva" class="btn btn-red btn-sm">Cancelar</button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if ($reserva['estado_reserva'] === 'aceite'): ?>
                                        <button class="btn btn-orange btn-sm btn-alterar" 
                                                data-reserva-id="<?php echo $reserva['reserva_id']; ?>" 
                                                onclick="openChatReserva(<?php echo $reserva['reserva_id']; ?>)">
                                            <i class="fas fa-comment-alt"></i> <!-- Message icon -->
                                        </button>
                                    <?php endif; ?>
                                    <script>
                                        // Abrir chat
                                        function openChatReserva(reservaId) {
                                            
                                            localStorage.removeItem('viagem_id');
                                            localStorage.removeItem('reserva_id');

                                            // if (localStorage.getItem('viagem_id')) {
                                            //     localStorage.removeItem('viagem_id');
                                            // }
                                            
                                            localStorage.setItem('reserva_id', reservaId);

                                            window.location.href = "chat.php";
                                        }
                                    </script>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Paginação -->
        <nav aria-label="Page navigation">
            <ul class="pagination">
                <li class="page-item"><a class="page-link" href="#"><i class="fas fa-chevron-left"></i></a></li>
                <li class="page-item active"><a class="page-link" href="#">1</a></li>
                <li class="page-item"><a class="page-link" href="#"><i class="fas fa-chevron-right"></i></a></li>
            </ul>
        </nav>
    </div>
</div>

<!-- Footer -->
<footer class="bg-dark text-white pt-5 pb-3">
    <div class="container">
        <div class="row">
            <div class="col-md-4">
                <h5>Sobre o EcoRide</h5>
                <p>EcoRide é uma plataforma dedicada a promover viagens sustentáveis e acessíveis, oferecendo uma alternativa ecológica e económica para a mobilidade urbana.</p>
            </div>

            <div class="col-md-4">
                <h5>Links Úteis</h5>
                <ul class="list-unstyled">
                    <li><a href="landingPage.php" class="text-white">Página Inicial</a></li>
                    <li><a href="login.php" class="text-white">Login</a></li>
                    <li><a href="registar.php" class="text-white">Registar</a></li>
                    <li><a href="contato.html" class="text-white">Contacto</a></li>
                </ul>
            </div>

            <div class="col-md-4">
                <h5>Redes Sociais</h5>
                <ul class="list-unstyled d-flex">
                    <li><a href="#" class="text-white me-3"><i class="fab fa-facebook-f"></i></a></li>
                    <li><a href="#" class="text-white me-3"><i class="fab fa-twitter"></i></a></li>
                    <li><a href="#" class="text-white me-3"><i class="fab fa-instagram"></i></a></li>
                </ul>
            </div>
        </div>

        <div class="text-center mt-4">
            <p>&copy; 2025 EcoRide. Todos os direitos reservados.</p>
        </div>
    </div>
</footer>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<!-- Flatpickr JS -->
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://npmcdn.com/flatpickr/dist/l10n/pt.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<!-- ////////// Trip State Updater ////////// -->
<script src="javascript/trip_state_updater.js"></script>
<!-- ////////// Notifications system ////////// -->
<script src="javascript/notifications.js"></script>

<script>

    // Abrir chat
    function openChat(viagemId, reservaId) {
        // Check and handle viagemId
        if (viagemId === null || viagemId === '' || typeof viagemId === 'undefined') {
            localStorage.removeItem('viagem_id');
            console.log("viagem_id was null/empty/undefined, removed from localStorage.");
        } else {
            localStorage.setItem('viagem_id', viagemId);
            console.log("viagem_id set:", viagemId);
        }

        // Check and handle reservaId
        if (reservaId === null || reservaId === '' || typeof reservaId === 'undefined') {
            localStorage.removeItem('reserva_id');
            console.log("reserva_id was null/empty/undefined, removed from localStorage.");
        } else {
            localStorage.setItem('reserva_id', reservaId);
            console.log("reserva_id set:", reservaId);
        }

        window.location.href = "chat.php";
    }

    // Mostrar/ocultar formulário de edição
    document.querySelectorAll('.btn-alterar').forEach(btn => {
        btn.addEventListener('click', function() {
            const viagemId = this.getAttribute('data-viagem-id');
            document.getElementById('edit-form-' + viagemId).style.display = 'table-row';
        });
    });

    // Cancelar edição
    document.querySelectorAll('.btn-cancelar-edit').forEach(btn => {
        btn.addEventListener('click', function() {
            const viagemId = this.getAttribute('data-viagem-id');
            document.getElementById('edit-form-' + viagemId).style.display = 'none';
        });
    });

    // Validar inputs para evitar caracteres perigosos
    document.querySelectorAll('input[type="text"]').forEach(input => {
        input.addEventListener('input', function() {
            this.value = this.value.replace(/[\'^£$%&*()}"{@#?><>|=_+¬-]/g, '');
        });
    });
</script>

</body>
</html>