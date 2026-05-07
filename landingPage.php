<?php
include('abreconexao.php');

// 1. Atualiza viagens que estão para começar para 'a_decorrer'
// (quando a hora atual é igual ou maior que a hora de partida)
$sqlUpdate1 = "UPDATE Viagem 
              SET estado = 'a_decorrer' 
              WHERE estado = 'para_decorrer' 
              AND (
                  data_partida < CURDATE() 
                  OR 
                  (data_partida = CURDATE() AND hora <= CURTIME())
              )";

if ($conn->query($sqlUpdate1)) {
    error_log("Viagens atualizadas para 'a_decorrer': " . $conn->affected_rows);
} else {
    error_log("Erro ao atualizar viagens para 'a_decorrer': " . $conn->error);
}

// 2. Atualiza viagens que já terminaram para 'concluido'
// (quando a hora atual é maior que hora de partida + duração)
$sqlUpdate2 = "UPDATE Viagem 
              SET estado = 'concluido' 
              WHERE estado IN ('a_decorrer', 'para_decorrer') 
              AND (
                  data_partida < CURDATE() 
                  OR 
                  (
                      data_partida = CURDATE() 
                      AND 
                      ADDTIME(hora, duracao) < CURTIME()
                  )
              )";

if ($conn->query($sqlUpdate2)) {
    error_log("Viagens atualizadas para 'concluido': " . $conn->affected_rows);
} else {
    error_log("Erro ao atualizar viagens para 'concluido': " . $conn->error);
}

?>


<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();
include('abreconexao.php');

// Fetch user data (assuming user ID is stored in a session)
$userName = ''; // Inicializa a variável para evitar erros
if (isset($_SESSION['user_id'])) {
    $userId = $_SESSION['user_id'];
    
    // Buscar o nome do utilizador na base de dados
    $stmt = $conn->prepare("SELECT nome FROM Utilizador WHERE id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $userName = htmlspecialchars($row['nome']); // Sanitiza o nome para evitar XSS
    }
    $stmt->close();
}

$currentUserId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;

// Buscar dados das viagens para o mapa de pesquisa (antes de fechar a conexão)
$sqlMapViagens = "SELECT v.id, v.origem, v.destino, v.origem_latitude, v.origem_longitude, 
                         v.destino_latitude, v.destino_longitude, v.preco, v.data_partida, 
                         v.hora, u.nome as nome_condutor, v.condutor_id, v.lugares_disponiveis,
                         v.duracao, v.estado
                  FROM Viagem v
                  JOIN Condutor c ON v.condutor_id = c.id
                  JOIN Utilizador u ON c.id = u.id
                  WHERE v.estado IN ('para_decorrer', 'a_decorrer')
                  AND v.origem_latitude IS NOT NULL 
                  AND v.origem_longitude IS NOT NULL";

$resultMapViagens = $conn->query($sqlMapViagens);
$viagensParaMapa = [];

if ($resultMapViagens->num_rows > 0) {
    while($row = $resultMapViagens->fetch_assoc()) {
        $viagensParaMapa[] = $row;
    }
}


$conn->close();
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EcoRide</title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">


    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="index.css">

    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
		integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY="
		crossorigin=""/>

    <link href="notificacoes.css" rel="stylesheet">

    <!-- JavaScript -->
    <script src="script.js"></script>

    <style>
        /* Modal do Mapa */
        .map-modal {
            display: none;
            position: fixed;
            z-index: 2000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.7);
            backdrop-filter: blur(3px);
        }

        .map-modal-content {
            background-color: #fefefe;
            margin: 2% auto;
            padding: 0;
            border-radius: 15px;
            width: 90%;
            max-width: 900px;
            height: 80%;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            overflow: hidden;
            animation: modalSlideIn 0.3s ease-out;
        }

        @keyframes modalSlideIn {
            from {
                opacity: 0;
                transform: translateY(-50px) scale(0.95);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .map-modal-header {
            background: linear-gradient(135deg, #2E8B57 0%, #3CB371 100%);
            color: white;
            padding: 20px 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .map-modal-header h3 {
            margin: 0;
            font-size: 1.4rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .map-modal-close {
            color: white;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            border: none;
            background: none;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
        }

        .map-modal-close:hover {
            background-color: rgba(255, 255, 255, 0.2);
            transform: rotate(90deg);
        }

        .map-modal-body {
            padding: 0;
            height: calc(100% - 80px);
            position: relative;
        }

        #modalMap {
            width: 100%;
            height: 100%;
        }

        .trip-info-overlay {
            position: absolute;
            top: 20px;
            left: 20px;
            background: rgba(255, 255, 255, 0.95);
            padding: 15px 20px;
            border-radius: 10px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
            z-index: 1000;
            max-width: 300px;
            backdrop-filter: blur(10px);
        }

        .trip-info-overlay h5 {
            margin: 0 0 10px 0;
            color: #2E8B57;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .trip-info-overlay p {
            margin: 5px 0;
            font-size: 0.9rem;
            color: #555;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .trip-info-overlay .price {
            color: #2E8B57;
            font-weight: 600;
            font-size: 1.1rem;
        }

        /* Botão do mapa de pesquisa */
        .map-toggle-container {
            text-align: center;
        }

        .map-toggle-container .btn {
            border: 2px solid #2E8B57;
            color: #2E8B57;
            font-weight: 600;
            padding: 15px 30px;
            border-radius: 12px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(46, 139, 87, 0.1);
        }

        .map-toggle-container .btn:hover {
            background: linear-gradient(135deg, #2E8B57, #3CB371);
            border-color: #2E8B57;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(46, 139, 87, 0.3);
        }

        /* Modal do mapa de pesquisa */
        .search-map-modal {
            display: none;
            position: fixed;
            z-index: 2500;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.8);
            backdrop-filter: blur(5px);
        }

        .search-map-modal-content {
            background-color: #fefefe;
            margin: 1% auto;
            padding: 0;
            border-radius: 15px;
            width: 95%;
            max-width: 1200px;
            height: 90%;
            box-shadow: 0 25px 80px rgba(0, 0, 0, 0.4);
            overflow: hidden;
            animation: modalSlideIn 0.4s ease-out;
        }

        .search-map-modal-header {
            background: linear-gradient(135deg, #2E8B57 0%, #3CB371 100%);
            color: white;
            padding: 20px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .search-map-modal-header h3 {
            margin: 0;
            font-size: 1.5rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .search-map-modal-close {
            color: white;
            font-size: 30px;
            font-weight: bold;
            cursor: pointer;
            border: none;
            background: none;
            width: 45px;
            height: 45px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
        }

        .search-map-modal-close:hover {
            background-color: rgba(255, 255, 255, 0.2);
            transform: rotate(90deg);
        }

        .search-map-modal-body {
            padding: 0;
            height: calc(100% - 80px);
            position: relative;
        }

        #searchMapModal {
            width: 100%;
            height: 100%;
        }

        /* Popup customizado */
        .custom-popup .leaflet-popup-content-wrapper {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            border: none;
        }

        .custom-popup .leaflet-popup-content {
            margin: 20px 22px;
            line-height: 1.5;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .custom-popup .leaflet-popup-tip {
            background: white;
            border: none;
            box-shadow: 0 3px 14px rgba(0, 0, 0, 0.15);
        }

        .popup-title {
            font-weight: 700;
            color: #2E8B57;
            font-size: 1.2rem;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
            border-bottom: 2px solid #e9ecef;
            padding-bottom: 8px;
        }

        .popup-info {
            color: #555;
            font-size: 0.95rem;
            margin: 8px 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .popup-info i {
            width: 16px;
            text-align: center;
        }

        .popup-price {
            color: #2E8B57;
            font-weight: 700;
            font-size: 1.3rem;
            background: linear-gradient(135deg, #e8f5e8, #f0f8f0);
            padding: 8px 12px;
            border-radius: 8px;
            margin: 10px 0;
            border-left: 4px solid #2E8B57;
        }

        .popup-btn {
            background: linear-gradient(135deg, #2E8B57, #3CB371);
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 8px;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            margin-top: 15px;
            transition: all 0.3s ease;
            width: 100%;
            box-shadow: 0 4px 15px rgba(46, 139, 87, 0.3);
        }

        .popup-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(46, 139, 87, 0.4);
        }

        .popup-btn:active {
            transform: translateY(0);
        }

        .own-trip-notice {
            text-align: center;
            color: #888;
            font-size: 0.85rem;
            margin-top: 12px;
            padding: 8px;
            background: #f8f9fa;
            border-radius: 6px;
            border: 1px dashed #ddd;
        }
        /* Ícone do mapa na tabela */
        .map-icon-btn {
            background: linear-gradient(135deg, #2E8B57, #3CB371);
            color: white;
            border: none;
            width: 35px;
            height: 35px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 14px;
        }

        .map-icon-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(46, 139, 87, 0.4);
            color: white;
        }

        .map-icon-btn:active {
            transform: translateY(0);
        }

        /* Responsivo */
        @media (max-width: 768px) {
            .map-modal-content {
                width: 95%;
                height: 85%;
                margin: 5% auto;
            }

            .trip-info-overlay {
                left: 10px;
                top: 10px;
                max-width: calc(100% - 20px);
                padding: 12px 15px;
            }
        }


        /* Container dos botões com espaçamento adequado */
        .buttons-container {
            display: flex;
            align-items: center;
            gap: 15px; /* Espaço entre os botões */
            width: 100%;
        }

        /* Botão do mapa na barra de pesquisa */
        .map-search-btn {
            width: 50px;
            height: 38px;
            border: 2px solid #2E8B57;
            color: #2E8B57;
            font-weight: 600;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            font-size: 16px;
            flex-shrink: 0; /* Impede que o botão encolha */
        }

        .map-search-btn:hover {
            background: linear-gradient(135deg, #2E8B57, #3CB371);
            border-color: #2E8B57;
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(46, 139, 87, 0.3);
        }

        .map-search-btn:active {
            transform: translateY(0);
        }

        /* Botão de procurar */
        .search-btn {
            flex: 1;
            min-width: 130px; /* Largura mínima garantida */
            height: 38px;
        }

        /* Espaçamento nos inputs */
        .search-bar .form-control {
            height: 38px; /* Altura consistente com os botões */
        }

        /* Responsivo para tablet */
        @media (min-width: 769px) and (max-width: 1199px) {
            .buttons-container {
                gap: 12px;
            }
            
            .map-search-btn {
                width: 48px;
            }
        }

        /* Responsivo para mobile */
        @media (max-width: 768px) {
            .buttons-container {
                flex-direction: column;
                gap: 12px;
                margin-top: 15px;
            }
            
            .map-search-btn {
                width: 100%;
                height: 45px;
                font-size: 18px;
                order: 2; /* Mapa fica em baixo */
            }
            
            .search-btn {
                width: 100%;
                height: 45px;
                min-width: auto;
                order: 1; /* Pesquisar fica em cima */
            }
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
    <h1>Bem-vindo ao EcoRide</h1>
    <p>Explore uma nova forma de viajar de maneira sustentável.</p>

    <!-- Seleção de Viagem -->
    <div class="travel-selection">
    <h2>Escolha a sua Viagem</h2>
    



    <!-- Barra de Pesquisa -->
    <div class="search-bar mb-4">
        <form id="searchForm" class="row g-3 align-items-center">
            <div class="col-md-2">
                <label for="origem" class="form-label">De</label>
                <input type="text" class="form-control" id="origem" name="origem" placeholder="Origem">
            </div>
            <div class="col-md-2">
                <label for="destino" class="form-label">Para</label>
                <input type="text" class="form-control" id="destino" name="destino" placeholder="Destino">
            </div>
            <div class="col-md-2">
                <label for="data" class="form-label">Data</label>
                <input type="date" class="form-control" id="data" name="data" min="<?php echo date('Y-m-d'); ?>">
            </div>
            <div class="col-md-2">
                <label for="preco" class="form-label">Limite de Preço €</label>
                <input type="number" class="form-control" id="preco" name="preco" placeholder="Máx" min="0" step="0.01">
            </div>
            <div class="col-md-4 col-sm-12">
                <div class="buttons-container">
                    <button type="submit" class="btn btn-success search-btn">
                        <i class="fas fa-search me-2"></i>Procurar
                    </button>
                    <button type="button" class="btn btn-outline-success map-search-btn" onclick="openSearchMapModal()" title="Ver no Mapa">
                        <i class="fas fa-map-marked-alt"></i>
                    </button>
                </div>
            </div>
        </form>
    </div>

</div> <!-- Esta linha fecha .travel-selection -->

    <?php
    // Reabrir conexão (já que foi fechada anteriormente)
    include('abreconexao.php');
    
    // Consulta para obter viagens com estado 'a_decorrer' ou 'para_decorrer', ordenadas por data e hora mais recente, adicionado consulta para obter viagens com coordenadas
    $sql = "SELECT v.*, ve.num_lugares, v.lugares_disponiveis, u.nome as nome_condutor,
                v.origem_latitude, v.origem_longitude, v.destino_latitude, v.destino_longitude 
        FROM Viagem v
        JOIN Veiculo ve ON v.veiculo_id = ve.id
        JOIN Condutor c ON v.condutor_id = c.id
        JOIN Utilizador u ON c.id = u.id
        WHERE v.estado IN ('para_decorrer', 'a_decorrer')
        ORDER BY v.data_partida ASC, v.hora ASC";
    
    $result = $conn->query($sql);
    
    if ($result->num_rows > 0) {
        echo '<div class="table-responsive">';
        echo '<table class="table table-hover">';
        echo '<thead class="table-success">';
        echo '<tr>';
        echo '<th>De</th>';
        echo '<th>Para</th>';
        echo '<th>Data</th>';
        echo '<th>Hora</th>';
        echo '<th>Condutor</th>';
        echo '<th>Preço</th>';
        echo '<th>Duração</th>';
        echo '<th>Estado</th>';
        echo '<th>Lugares</th>';
        echo '<th>Mapa</th>';
        echo '<th>Ação</th>';
        echo '</tr>';
        echo '</thead>';
        echo '<tbody>';
        
        while($row = $result->fetch_assoc()) {
            echo '<tr>';
            echo '<td>' . htmlspecialchars($row['origem']) . '</td>';
            echo '<td>' . htmlspecialchars($row['destino']) . '</td>';
            echo '<td>' . htmlspecialchars($row['data_partida']) . '</td>';
            echo '<td>' . htmlspecialchars($row['hora']) . '</td>';
            // Coluna Condutor (clicável)
            echo '<td><a href="perfil_alheio.php?id=' . $row['condutor_id'] . '" class="text-decoration-none">' . htmlspecialchars($row['nome_condutor']) . '</a></td>';
            echo '<td>' . htmlspecialchars($row['preco']) . ' €</td>';
            // Coluna Duração
            echo '<td>' . htmlspecialchars($row['duracao']) . '</td>';
            echo '<td>' . htmlspecialchars($row['estado']) . '</td>';
            echo '<td>' . htmlspecialchars($row['lugares_disponiveis']) . '</td>';


            // Nova coluna do mapa
            echo '<td>';
            echo '<button class="map-icon-btn" onclick="openMapModal(' . 
                 htmlspecialchars($row['origem_latitude']) . ', ' . 
                 htmlspecialchars($row['origem_longitude']) . ', ' . 
                 htmlspecialchars($row['destino_latitude']) . ', ' . 
                 htmlspecialchars($row['destino_longitude']) . ', \'' . 
                 htmlspecialchars($row['origem'], ENT_QUOTES) . '\', \'' . 
                 htmlspecialchars($row['destino'], ENT_QUOTES) . '\', \'' . 
                 htmlspecialchars($row['preco']) . '\', \'' . 
                 htmlspecialchars($row['data_partida']) . '\', \'' . 
                 htmlspecialchars($row['hora']) . '\', \'' . 
                 htmlspecialchars($row['nome_condutor'], ENT_QUOTES) . '\')" title="Ver no Mapa">';
            echo '<i class="fas fa-map-marked-alt"></i>';
            echo '</button>';
            echo '</td>';

            echo '<td>';
            
            
            // Verifica se o usuário atual é o condutor da viagem
            if (isset($_SESSION['user_id']) && $_SESSION['user_id'] == $row['condutor_id']) {
                echo '<button class="btn btn-secondary" disabled>Viagem Sua</button>';
            } else {
                // Botão de reserva com interação dinâmica
                echo '<button class="btn btn-success btn-reserva" 
                    data-preco="' . htmlspecialchars($row['preco']) . '"
                    data-max-lugares="' . htmlspecialchars($row['lugares_disponiveis']) . '"
                    data-viagem-id="' . htmlspecialchars($row['id']) . '">
                    Reservar
                </button>';
            }
            
            echo '</td>';
            echo '</tr>';
        }
        
        echo '</tbody>';
        echo '</table>';
        echo '</div>';
        
        // Navegação entre páginas (se houver muitas viagens)
        echo '<div class="d-flex justify-content-center mt-3">';
        echo '<nav aria-label="Page navigation">';
        echo '<ul class="pagination">';
        echo '<li class="page-item"><a class="page-link" href="#" aria-label="Previous"><span aria-hidden="true">&laquo;</span></a></li>';
        echo '<li class="page-item active"><a class="page-link" href="#">1</a></li>';
        // Adicione mais páginas conforme necessário
        echo '<li class="page-item"><a class="page-link" href="#" aria-label="Next"><span aria-hidden="true">&raquo;</span></a></li>';
        echo '</ul>';
        echo '</nav>';
        echo '</div>';
    } else {
        echo '<div class="alert alert-info">Nenhuma viagem disponível no momento.</div>';
    }
    
    $conn->close();
    ?>
</div>

<!-- Modal do Mapa -->
<div id="mapModal" class="map-modal">
    <div class="map-modal-content">
        <div class="map-modal-header">
            <h3><i class="fas fa-route"></i>Rota da Viagem</h3>
            <button class="map-modal-close" onclick="closeMapModal()">&times;</button>
        </div>
        <div class="map-modal-body">
            <div id="modalMap"></div>
            <div class="trip-info-overlay">
                <h5><i class="fas fa-info-circle"></i>Detalhes da Viagem</h5>
                <p><i class="fas fa-map-marker-alt" style="color: #007bff;"></i><strong>De:</strong> <span id="tripOrigem"></span></p>
                <p><i class="fas fa-map-marker" style="color: #28a745;"></i><strong>Para:</strong> <span id="tripDestino"></span></p>
                <p><i class="fas fa-calendar"></i><strong>Data:</strong> <span id="tripData"></span></p>
                <p><i class="fas fa-clock"></i><strong>Hora:</strong> <span id="tripHora"></span></p>
                <p><i class="fas fa-user"></i><strong>Condutor:</strong> <span id="tripCondutor"></span></p>
                <p><i class="fas fa-euro-sign"></i><strong>Preço:</strong> <span id="tripPreco" class="price"></span> €</p>
            </div>
        </div>
    </div>
</div>

<!-- Modal do Mapa de Pesquisa -->
<div id="searchMapModal" class="search-map-modal">
    <div class="search-map-modal-content">
        <div class="search-map-modal-header">
            <h3><i class="fas fa-map-marked-alt"></i>Todas as Viagens Disponíveis</h3>
            <button class="search-map-modal-close" onclick="closeSearchMapModal()">&times;</button>
        </div>
        <div class="search-map-modal-body">
            <div id="searchMapModalContent"></div>
        </div>
    </div>
</div>


<div class="login-modal" id="loginModal">
    <div class="login-modal-content">
        <h3>Faça log in para poder reservar viagens</h3>
        <button class="login-modal-btn" id="loginModalBtn">OK</button>
    </div>
</div>







    <!-- Vantagens de Usar EcoRide -->
    <div class="advantages">
        <h2>Vantagens de Usar EcoRide</h2>
        <div class="row">
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Sustentabilidade</h5>
                        <p>Viaje de forma ecológica e contribua para a preservação do meio ambiente.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Economia</h5>
                        <p>Aproveite preços acessíveis para viagens dentro de várias cidades.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Conveniência</h5>
                        <p>Reserve viagens com facilidade e gerencie o seu itinerário online.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Avaliações -->
    <div class="reviews">
        <h2>Avaliações dos Utilizadores</h2>
        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Carlos M.</h5>
                        <p>"Excelente plataforma! A viagem foi rápida, confortável e sustentável."</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Ana L.</h5>
                        <p>"Muito fácil de usar e uma ótima opção para quem se preocupa com o meio ambiente."</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Contacto -->
    <div class="contact">
        <h2>Entre em Contacto Conosco</h2>
        <p>Se tiver dúvidas ou sugestões, não hesite em contactar-nos. Estamos aqui para ajudar!</p>
        <form>
            <input type="text" class="form-control" placeholder="O Seu Nome" required>
            <input type="email" class="form-control" placeholder="O Seu E-mail" required>
            <textarea class="form-control" placeholder="A Sua Mensagem" rows="4" required></textarea>
            <button type="submit" class="btn btn-primary">Enviar Mensagem</button>
        </form>
    </div>
</div>

<!-- Footer -->
<footer class="bg-dark text-white pt-5 pb-3">
    <div class="container">
        <div class="row">
            <!-- Informações sobre o EcoRide -->
            <div class="col-md-4">
                <h5>Sobre o EcoRide</h5>
                <p>EcoRide é uma plataforma dedicada a promover viagens sustentáveis e acessíveis, oferecendo uma alternativa ecológica e económica para a mobilidade urbana.</p>
            </div>

            <!-- Links úteis -->
            <div class="col-md-4">
                <h5>Links Úteis</h5>
                <ul class="list-unstyled">
                    <li><a href="landingPage.php" class="text-white">Página Inicial</a></li>
                    <li><a href="login.php" class="text-white">Login</a></li>
                    <li><a href="registar.php" class="text-white">Registar</a></li>
                    <li><a href="contato.html" class="text-white">Contacto</a></li>
                </ul>
            </div>

            <!-- Redes Sociais -->
            <div class="col-md-4">
                <h5>Redes Sociais</h5>
                <ul class="list-unstyled d-flex">
                    <li><a href="#" class="text-white me-3"><i class="fab fa-facebook-f"></i> Facebook</a></li>
                    <li><a href="#" class="text-white me-3"><i class="fab fa-twitter"></i> Twitter</a></li>
                    <li><a href="#" class="text-white me-3"><i class="fab fa-instagram"></i> Instagram</a></li>
                </ul>
            </div>
        </div>

        <div class="text-center mt-4">
            <p>&copy; 2025 EcoRide. Todos os direitos reservados.</p>
        </div>
    </div>
</footer>



<!-- Modal para mensagens de sucesso/erro -->
<div class="custom-modal" id="customModal">
    <div class="custom-modal-content">
        <h3 id="modalTitle"></h3>
        <p id="modalMessage"></p>
        <button class="custom-modal-btn" id="modalOkBtn">Ok</button>
    </div>
</div>

<script>
// ===== FUNÇÕES GLOBAIS =====

function showCustomModal(title, message) {
    const customModal = document.getElementById('customModal');
    const modalTitle = document.getElementById('modalTitle');
    const modalMessage = document.getElementById('modalMessage');
    const modalOkBtn = document.getElementById('modalOkBtn');

    if (customModal && modalTitle && modalMessage && modalOkBtn) {
        modalTitle.textContent = title;
        modalMessage.textContent = message;
        customModal.style.display = 'flex';
        
        modalOkBtn.onclick = function() {
            customModal.style.display = 'none';
        };
    }
}

function escapeHtml(unsafe) {
    if (!unsafe) return '';
    return unsafe.toString()
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}

function handleReservaClick(e) {
    <?php if (!isset($_SESSION['user_id'])): ?>
        const loginModal = document.getElementById('loginModal');
        if (loginModal) {
            loginModal.style.display = 'flex';
        }
        return;
    <?php endif; ?>
    
    const botao = e.currentTarget;
    
    if (botao.classList.contains('reserva-expandida')) {
        return;
    }
    
    const textoOriginal = botao.innerHTML;
    const precoUnitario = parseFloat(botao.getAttribute('data-preco'));
    const maxLugares = parseInt(botao.getAttribute('data-max-lugares'));
    const viagemId = botao.getAttribute('data-viagem-id');
    
    let lugares = 1;
    let precoTotal = precoUnitario;
    
    const htmlExpandido = `
        <div class="contador-lugares">
            <button class="btn-contador btn-diminuir">⬇️</button>
            <span class="num-lugares">1</span>
            <button class="btn-contador btn-aumentar">⬆️</button>
        </div>
        <span class="preco-total">${precoTotal.toFixed(2)} €</span>
        <button class="btn-confirmar">✅</button>
        <button class="btn-cancelar">❌</button>
    `;
    
    botao.innerHTML = htmlExpandido;
    botao.classList.add('reserva-expandida');
    
    const btnAumentar = botao.querySelector('.btn-aumentar');
    const btnDiminuir = botao.querySelector('.btn-diminuir');
    const numLugares = botao.querySelector('.num-lugares');
    const precoTotalSpan = botao.querySelector('.preco-total');
    const btnConfirmar = botao.querySelector('.btn-confirmar');
    const btnCancelar = botao.querySelector('.btn-cancelar');

    function updateLugares(increment) {
        const newLugares = lugares + increment;
        if (newLugares >= 1 && newLugares <= maxLugares) {
            lugares = newLugares;
            numLugares.textContent = lugares;
            precoTotal = precoUnitario * lugares;
            precoTotalSpan.textContent = precoTotal.toFixed(2) + ' €';
        }
    }
    
    btnAumentar.addEventListener('click', function(e) {
        e.stopPropagation();
        updateLugares(1);
    });
    
    btnDiminuir.addEventListener('click', function(e) {
        e.stopPropagation();
        updateLugares(-1);
    });
    
    function resetButton() {
        botao.innerHTML = textoOriginal;
        botao.classList.remove('reserva-expandida');
        const newButton = botao.cloneNode(true);
        botao.parentNode.replaceChild(newButton, botao);
        newButton.addEventListener('click', handleReservaClick);
    }
    
    btnConfirmar.addEventListener('click', function(e) {
        e.stopPropagation();
        
        fetch('verificar_reserva.php?viagem_id=' + viagemId)
        .then(response => response.json())
        .then(data => {
            if (data.exists) {
                showCustomModal('Atenção', 'Só pode efetuar 1 pedido de reserva');
                resetButton();
                return;
            }
            
            fetch('processar_reserva.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `viagem_id=${viagemId}&num_lugares=${lugares}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showCustomModal(
                        'Pedido de Reserva', 
                        `Pedido de Reserva de ${lugares} lugar(es) da viagem ID ${viagemId} efetuado com sucesso, espere o condutor aceitar`
                    );
                    resetButton();
                    
                    setTimeout(() => {
                        location.reload();
                    }, 3500);
                } else {
                    showCustomModal('Erro', 'Erro ao processar reserva: ' + data.message);
                    resetButton();
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showCustomModal('Erro', 'Ocorreu um erro ao processar a reserva.');
                resetButton();
            });
        })
        .catch(error => {
            console.error('Error:', error);
            showCustomModal('Erro', 'Erro ao verificar reservas existentes.');
            resetButton();
        });
    });
    
    btnCancelar.addEventListener('click', function(e) {
        e.stopPropagation();
        resetButton();
    });
    
    botao.addEventListener('click', function(e) {
        e.stopPropagation();
    });
}

// ===== INICIALIZAÇÃO =====
document.addEventListener('DOMContentLoaded', function() {
    console.log('🚀 Sistema carregado');

    // Login modal
    const loginModal = document.getElementById('loginModal');
    const loginModalBtn = document.getElementById('loginModalBtn');
    
    if (loginModalBtn) {
        loginModalBtn.addEventListener('click', function() {
            if (loginModal) {
                loginModal.style.display = 'none';
            }
        });
    }

    // Botões de reserva iniciais
    const botoesReservaIniciais = document.querySelectorAll('.btn-reserva:not([disabled])');
    botoesReservaIniciais.forEach(botao => {
        botao.addEventListener('click', handleReservaClick);
    });

    // SISTEMA DE PESQUISA
    const searchForm = document.getElementById('searchForm');
    console.log('🔍 Formulário encontrado:', !!searchForm);
    
    if (!searchForm) {
        console.error('❌ Formulário de pesquisa não encontrado!');
        return;
    }
    
    searchForm.addEventListener('submit', function(e) {
        e.preventDefault();
        console.log('🚀 PESQUISA INICIADA!');
        
        const formData = new FormData(searchForm);
        const params = new URLSearchParams();
        
        formData.forEach((value, key) => {
            if (value && value.trim()) {
                params.append(key, value.trim());
                console.log(`📝 Parâmetro: ${key} = ${value}`);
            }
        });
        
        const url = 'pesquisar_viagens.php?' + params.toString();
        console.log('🌐 URL:', url);
        
        showLoadingIndicator();
        
        fetch(url)
            .then(response => {
                console.log('📡 Status:', response.status);
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                return response.json();
            })
            .then(data => {
                console.log('✅ Dados recebidos:', data);
                hideLoadingIndicator();
                updateViagensTable(data);
            })
            .catch(error => {
                console.error('❌ Erro:', error);
                hideLoadingIndicator();
                showCustomModal('Erro', 'Erro ao pesquisar: ' + error.message);
            });
    });
    
    function showLoadingIndicator() {
        const tbody = document.querySelector('.table tbody');
        if (tbody) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="11" class="text-center py-4">
                        <div class="spinner-border text-success" role="status">
                            <span class="visually-hidden">Carregando...</span>
                        </div>
                        <div class="mt-2">Pesquisando viagens...</div>
                    </td>
                </tr>
            `;
        }
    }
    
    function hideLoadingIndicator() {
        // Removido quando tabela é atualizada
    }
    
    function updateViagensTable(viagens) {
        console.log('📊 Atualizando tabela com', viagens.length, 'viagens');
        
        const tbody = document.querySelector('.table tbody');
        
        if (!tbody) {
            console.error('❌ Tabela não encontrada!');
            showCustomModal('Erro', 'Tabela não encontrada');
            return;
        }
        
        tbody.innerHTML = '';
        
        if (!viagens || viagens.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="11" class="text-center py-4">
                        <div class="alert alert-info mb-0">
                            <i class="fas fa-info-circle me-2"></i>
                            Nenhuma viagem encontrada com os critérios especificados.
                        </div>
                    </td>
                </tr>
            `;
            return;
        }
        
        viagens.forEach(viagem => {
            const row = document.createElement('tr');
            const isOwnTrip = viagem.condutor_id == <?php echo isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 'null' ?>;
            
            row.innerHTML = `
                <td>${escapeHtml(viagem.origem)}</td>
                <td>${escapeHtml(viagem.destino)}</td>
                <td>${escapeHtml(viagem.data_partida)}</td>
                <td>${escapeHtml(viagem.hora)}</td>
                <td><a href="perfil_alheio.php?id=${viagem.condutor_id}" class="text-decoration-none">${escapeHtml(viagem.nome_condutor)}</a></td>
                <td>${parseFloat(viagem.preco).toFixed(2)} €</td>
                <td>${escapeHtml(viagem.duracao)}</td>
                <td>${escapeHtml(viagem.estado)}</td>
                <td>${parseInt(viagem.lugares_disponiveis)}</td>
                <td>
                    <button class="map-icon-btn" onclick="openMapModal(${viagem.origem_latitude || 0}, ${viagem.origem_longitude || 0}, ${viagem.destino_latitude || 0}, ${viagem.destino_longitude || 0}, '${escapeHtml(viagem.origem)}', '${escapeHtml(viagem.destino)}', '${escapeHtml(viagem.preco)}', '${escapeHtml(viagem.data_partida)}', '${escapeHtml(viagem.hora)}', '${escapeHtml(viagem.nome_condutor)}')" title="Ver no Mapa">
                        <i class="fas fa-map-marked-alt"></i>
                    </button>
                </td>
                <td>
                    ${isOwnTrip ? 
                        '<button class="btn btn-secondary" disabled>Viagem Sua</button>' : 
                        `<button class="btn btn-success btn-reserva" 
                            data-preco="${escapeHtml(viagem.preco)}"
                            data-max-lugares="${parseInt(viagem.lugares_disponiveis)}"
                            data-viagem-id="${parseInt(viagem.id)}">
                            Reservar
                        </button>`}
                </td>
            `;
            
            tbody.appendChild(row);
        });
        
        // Reativar listeners
        const botoesReserva = document.querySelectorAll('.btn-reserva:not([disabled])');
        botoesReserva.forEach(botao => {
            botao.addEventListener('click', handleReservaClick);
        });
        
        console.log('✅ Tabela atualizada!');
    }

    // Filtros de input
    const origemInput = document.getElementById('origem');
    const destinoInput = document.getElementById('destino');
    
    if (origemInput) {
        origemInput.addEventListener('input', function() {
            this.value = this.value.replace(/[<>'"]/g, '');
        });
    }

    if (destinoInput) {
        destinoInput.addEventListener('input', function() {
            this.value = this.value.replace(/[<>'"]/g, '');
        });
    }
});
</script>


<!-- Leaflet JS -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
    integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
    crossorigin=""></script>

<script>

// Dados das viagens para o mapa (vindos do PHP)
const viagensParaMapa = <?php echo json_encode($viagensParaMapa, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
const currentUserId = <?php echo isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 'null'; ?>;
let searchMapInstance = null;

// Função de escape para prevenir XSS
function escapeHtml(unsafe) {
    return unsafe ? 
        unsafe.toString()
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;") : '';
}

// Função para mostrar o modal personalizado
function showCustomModal(title, message) {
    const customModal = document.getElementById('customModal');
    const modalTitle = document.getElementById('modalTitle');
    const modalMessage = document.getElementById('modalMessage');
    const modalOkBtn = document.getElementById('modalOkBtn');

    if (customModal && modalTitle && modalMessage && modalOkBtn) {
        modalTitle.textContent = title;
        modalMessage.textContent = message;
        customModal.style.display = 'flex';
        
        // Adicionar animação de entrada
        customModal.style.opacity = '0';
        customModal.style.transform = 'scale(0.9)';
        
        setTimeout(() => {
            customModal.style.transition = 'all 0.3s ease';
            customModal.style.opacity = '1';
            customModal.style.transform = 'scale(1)';
        }, 10);
        
        modalOkBtn.onclick = function() {
            customModal.style.opacity = '0';
            customModal.style.transform = 'scale(0.9)';
            setTimeout(() => {
                customModal.style.display = 'none';
                customModal.style.transition = '';
            }, 300);
        };
    }
}

// Função para mostrar o modal de login
function showLoginModal() {
    const loginModal = document.getElementById('loginModal');
    if (loginModal) {
        loginModal.style.display = 'flex';
    }
}

// Função para reservar viagem diretamente do mapa
function reservarViagemMapa(viagemId, precoUnitario, maxLugares) {
    <?php if (!isset($_SESSION['user_id'])): ?>
        showLoginModal();
        return;
    <?php endif; ?>
    
    // Verificar se já existe uma reserva pendente para esta viagem
    fetch('verificar_reserva.php?viagem_id=' + viagemId)
    .then(response => response.json())
    .then(data => {
        if (data.exists) {
            showCustomModal('Atenção', 'Só pode efetuar 1 pedido de reserva para esta viagem');
            return;
        }
        
        // Mostrar interface de seleção de lugares no popup
        mostrarSeletorLugares(viagemId, precoUnitario, maxLugares);
    })
    .catch(error => {
        console.error('Erro ao verificar reserva:', error);
        showCustomModal('Erro', 'Erro ao verificar reservas existentes');
    });
}

// Função para mostrar o seletor de lugares no popup
function mostrarSeletorLugares(viagemId, precoUnitario, maxLugares) {
    // Criar modal específico para seleção de lugares
    const selectorModal = document.createElement('div');
    selectorModal.id = 'lugarSelectorModal';
    selectorModal.style.cssText = `
        position: fixed;
        z-index: 3000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0, 0, 0, 0.8);
        display: flex;
        align-items: center;
        justify-content: center;
        backdrop-filter: blur(5px);
    `;
    
    let lugares = 1;
    let precoTotal = precoUnitario;
    
    selectorModal.innerHTML = `
        <div style="
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            max-width: 400px;
            width: 90%;
            text-align: center;
            position: relative;
        ">
            <button onclick="fecharSeletorLugares()" style="
                position: absolute;
                top: 15px;
                right: 15px;
                background: none;
                border: none;
                font-size: 24px;
                cursor: pointer;
                color: #666;
                width: 30px;
                height: 30px;
                display: flex;
                align-items: center;
                justify-content: center;
                border-radius: 50%;
                transition: all 0.3s ease;
            " onmouseover="this.style.backgroundColor='#f0f0f0'" onmouseout="this.style.backgroundColor='transparent'">&times;</button>
            
            <div style="margin-bottom: 25px;">
                <i class="fas fa-users" style="font-size: 2.5em; color: #2E8B57; margin-bottom: 15px;"></i>
                <h3 style="color: #2E8B57; margin: 0; font-weight: 600;">Selecione o número de lugares</h3>
            </div>
            
            <div style="
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 20px;
                margin: 25px 0;
                background: #f8f9fa;
                padding: 20px;
                border-radius: 10px;
            ">
                <button id="btnDiminuir" onclick="alterarLugares(-1)" style="
                    width: 45px;
                    height: 45px;
                    border: 2px solid #2E8B57;
                    background: white;
                    color: #2E8B57;
                    font-size: 20px;
                    font-weight: bold;
                    border-radius: 50%;
                    cursor: pointer;
                    transition: all 0.3s ease;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                " onmouseover="this.style.background='#2E8B57'; this.style.color='white'" onmouseout="this.style.background='white'; this.style.color='#2E8B57'">−</button>
                
                <div style="
                    min-width: 80px;
                    text-align: center;
                ">
                    <div id="numLugares" style="
                        font-size: 2em;
                        font-weight: bold;
                        color: #2E8B57;
                        margin-bottom: 5px;
                    ">1</div>
                    <div style="
                        font-size: 0.9em;
                        color: #666;
                    ">${maxLugares > 1 ? 'lugares' : 'lugar'}</div>
                </div>
                
                <button id="btnAumentar" onclick="alterarLugares(1)" style="
                    width: 45px;
                    height: 45px;
                    border: 2px solid #2E8B57;
                    background: white;
                    color: #2E8B57;
                    font-size: 20px;
                    font-weight: bold;
                    border-radius: 50%;
                    cursor: pointer;
                    transition: all 0.3s ease;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                " onmouseover="this.style.background='#2E8B57'; this.style.color='white'" onmouseout="this.style.background='white'; this.style.color='#2E8B57'">+</button>
            </div>
            
            <div style="
                background: linear-gradient(135deg, #e8f5e8, #f0f8f0);
                padding: 15px;
                border-radius: 10px;
                margin: 20px 0;
                border-left: 4px solid #2E8B57;
            ">
                <div style="color: #666; font-size: 0.9em; margin-bottom: 5px;">Preço Total</div>
                <div id="precoTotal" style="
                    font-size: 1.8em;
                    font-weight: bold;
                    color: #2E8B57;
                ">${precoTotal.toFixed(2)} €</div>
            </div>
            
            <div style="display: flex; gap: 15px; margin-top: 25px;">
                <button onclick="fecharSeletorLugares()" style="
                    flex: 1;
                    padding: 12px 20px;
                    border: 2px solid #ddd;
                    background: white;
                    color: #666;
                    border-radius: 8px;
                    font-weight: 600;
                    cursor: pointer;
                    transition: all 0.3s ease;
                " onmouseover="this.style.borderColor='#999'; this.style.color='#333'" onmouseout="this.style.borderColor='#ddd'; this.style.color='#666'">Cancelar</button>
                
                <button onclick="confirmarReservaMapa(${viagemId})" style="
                    flex: 2;
                    padding: 12px 20px;
                    border: none;
                    background: linear-gradient(135deg, #2E8B57, #3CB371);
                    color: white;
                    border-radius: 8px;
                    font-weight: 600;
                    cursor: pointer;
                    transition: all 0.3s ease;
                    box-shadow: 0 4px 15px rgba(46, 139, 87, 0.3);
                " onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 6px 20px rgba(46, 139, 87, 0.4)'" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 4px 15px rgba(46, 139, 87, 0.3)'">
                    <i class="fas fa-check me-2"></i>Confirmar Reserva
                </button>
            </div>
        </div>
    `;
    
    document.body.appendChild(selectorModal);
    
    // Funções globais para o seletor
    window.alterarLugares = function(incremento) {
        const novoLugares = lugares + incremento;
        if (novoLugares >= 1 && novoLugares <= maxLugares) {
            lugares = novoLugares;
            document.getElementById('numLugares').textContent = lugares;
            precoTotal = precoUnitario * lugares;
            document.getElementById('precoTotal').textContent = precoTotal.toFixed(2) + ' €';
            
            // Atualizar estado dos botões
            const btnDiminuir = document.getElementById('btnDiminuir');
            const btnAumentar = document.getElementById('btnAumentar');
            
            btnDiminuir.style.opacity = lugares <= 1 ? '0.5' : '1';
            btnDiminuir.style.cursor = lugares <= 1 ? 'not-allowed' : 'pointer';
            
            btnAumentar.style.opacity = lugares >= maxLugares ? '0.5' : '1';
            btnAumentar.style.cursor = lugares >= maxLugares ? 'not-allowed' : 'pointer';
        }
    };
    
    window.fecharSeletorLugares = function() {
        const modal = document.getElementById('lugarSelectorModal');
        if (modal) {
            modal.remove();
        }
    };
    
    window.confirmarReservaMapa = function(viagemId) {
        // Mostrar loading no botão
        const btnConfirmar = document.querySelector(`button[onclick="confirmarReservaMapa(${viagemId})"]`);
        if (btnConfirmar) {
            btnConfirmar.disabled = true;
            btnConfirmar.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Processando...';
        }
        
        fetch('processar_reserva.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `viagem_id=${viagemId}&num_lugares=${lugares}`
        })
        .then(response => response.json())
        .then(data => {
            fecharSeletorLugares();
            
            if (data.success) {
                // Fechar o mapa imediatamente
                closeSearchMapModal();
                
                // Mostrar mensagem de sucesso
                showCustomModal(
                    '✅ Reserva Efetuada!', 
                    `Pedido de reserva de ${lugares} lugar(es) efetuado com sucesso! Aguarde a confirmação do condutor.`
                );
                
                // Recarregar a página após 4 segundos para dar tempo de ler a mensagem
                setTimeout(() => {
                    location.reload();
                }, 4000);
            } else {
                showCustomModal('❌ Erro', 'Erro ao processar reserva: ' + data.message);
            }
        })
        .catch(error => {
            fecharSeletorLugares();
            console.error('Error:', error);
            showCustomModal('❌ Erro', 'Ocorreu um erro ao processar a reserva.');
        });
    };
    
    // Inicializar estado dos botões
    setTimeout(() => {
        window.alterarLugares(0);
    }, 100);
}

// Função para abrir o modal do mapa de pesquisa
function openSearchMapModal() {
    const modal = document.getElementById('searchMapModal');
    if (!modal) {
        console.error('Modal de pesquisa não encontrado');
        return;
    }
    
    modal.style.display = 'block';
    
    // Pequeno delay para garantir que o modal está visível
    setTimeout(() => {
        initSearchMapModal();
    }, 200);
}

// Função para fechar o modal do mapa de pesquisa
function closeSearchMapModal() {
    const modal = document.getElementById('searchMapModal');
    if (modal) {
        modal.style.display = 'none';
    }
    
    if (searchMapInstance) {
        try {
            searchMapInstance.remove();
        } catch (e) {
            console.warn('Erro ao remover instância do mapa:', e);
        }
        searchMapInstance = null;
    }
}

// Função para inicializar o mapa dentro do modal
function initSearchMapModal() {
    // Limpar instância anterior se existir
    if (searchMapInstance) {
        try {
            searchMapInstance.remove();
        } catch (e) {
            console.warn('Erro ao remover mapa anterior:', e);
        }
        searchMapInstance = null;
    }
    
    // Criar o container do mapa se não existir
    const modalBody = document.querySelector('.search-map-modal-body');
    if (!modalBody) {
        console.error('Corpo do modal não encontrado');
        return;
    }
    
    // Limpar o conteúdo anterior e criar novo div para o mapa
    modalBody.innerHTML = '<div id="searchMapContent" style="width: 100%; height: 100%;"></div>';
    
    try {
        // Criar nova instância do mapa no elemento correto
        searchMapInstance = L.map('searchMapContent').setView([39.5, -8.0], 7);
        
        // Adicionar tile layer
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 18,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }).addTo(searchMapInstance);
        
        // Filtrar viagens - mostrar apenas as que NÃO são do utilizador logado
        const viagensFiltradas = viagensParaMapa.filter(viagem => {
            // Se não há utilizador logado, mostrar todas as viagens
            if (currentUserId === null) {
                return true;
            }
            // Se há utilizador logado, filtrar as suas próprias viagens
            return parseInt(viagem.condutor_id) !== currentUserId;
        });
        
        // Verificar se existem viagens filtradas
        if (!viagensFiltradas || viagensFiltradas.length === 0) {
            console.warn('Nenhuma viagem disponível para reserva no mapa');
            
            // Mostrar mensagem adequada baseada no estado do utilizador
            const messageDiv = document.createElement('div');
            messageDiv.style.cssText = `
                position: absolute;
                top: 50%;
                left: 50%;
                transform: translate(-50%, -50%);
                background: rgba(255, 255, 255, 0.95);
                padding: 30px;
                border-radius: 15px;
                text-align: center;
                z-index: 1000;
                box-shadow: 0 8px 25px rgba(0,0,0,0.15);
                max-width: 400px;
                width: 90%;
            `;
            
            if (currentUserId === null) {
                // Utilizador não logado
                messageDiv.innerHTML = `
                    <i class="fas fa-info-circle" style="font-size: 3em; color: #2E8B57; margin-bottom: 20px;"></i>
                    <h4 style="color: #2E8B57; margin-bottom: 15px;">Nenhuma viagem disponível</h4>
                    <p style="color: #666; margin-bottom: 20px;">Não há viagens com coordenadas para mostrar no mapa no momento.</p>
                    <p style="color: #888; font-size: 0.9em;"><i class="fas fa-lightbulb"></i> Faça login para ver mais opções de viagem!</p>
                `;
            } else {
                // Utilizador logado mas só há as suas próprias viagens
                const totalViagens = viagensParaMapa.length;
                messageDiv.innerHTML = `
                    <i class="fas fa-car" style="font-size: 3em; color: #2E8B57; margin-bottom: 20px;"></i>
                    <h4 style="color: #2E8B57; margin-bottom: 15px;">Apenas as suas viagens</h4>
                    <p style="color: #666; margin-bottom: 15px;">
                        ${totalViagens > 0 ? 
                            `Encontrámos ${totalViagens} viagem(ns), mas ${totalViagens === 1 ? 'é a sua própria viagem' : 'são as suas próprias viagens'}.` : 
                            'Não há viagens disponíveis no momento.'
                        }
                    </p>
                    <p style="color: #888; font-size: 0.9em;">
                        <i class="fas fa-lightbulb"></i> 
                        ${totalViagens > 0 ? 
                            'Aguarde que outros condutores publiquem viagens!' : 
                            'Seja o primeiro a publicar uma viagem!'
                        }
                    </p>
                `;
            }
            
            modalBody.appendChild(messageDiv);
            return;
        }
        
        const markers = [];
        
        // Criar marcadores para cada viagem filtrada
        viagensFiltradas.forEach((viagem, index) => {
            // Validar coordenadas
            if (!viagem.origem_latitude || !viagem.origem_longitude || 
                isNaN(viagem.origem_latitude) || isNaN(viagem.origem_longitude)) {
                console.warn(`Viagem ${viagem.id} tem coordenadas inválidas`);
                return;
            }
            
            // Criar ícone personalizado
            const customIcon = L.divIcon({
                html: '<div class="custom-marker">' +
                      '<i class="fas fa-car"></i>' +
                      '<div class="marker-badge">' + (parseInt(viagem.lugares_disponiveis) || 0) + '</div>' +
                      '</div>',
                iconSize: [40, 40],
                iconAnchor: [20, 40],
                className: 'custom-div-icon'
            });
            
            try {
                const marker = L.marker([
                    parseFloat(viagem.origem_latitude), 
                    parseFloat(viagem.origem_longitude)
                ], { 
                    icon: customIcon 
                }).addTo(searchMapInstance);
                
                markers.push(marker);
                
                // Criar conteúdo do popup - agora sabemos que não é viagem própria
                const popupContent = `
                    <div class="popup-title">
                        <i class="fas fa-route"></i>
                        ${escapeHtml(viagem.origem)} → ${escapeHtml(viagem.destino)}
                    </div>
                    <div class="popup-info">
                        <i class="fas fa-calendar-alt" style="color: #3498db;"></i>
                        <strong>Data:</strong> ${escapeHtml(viagem.data_partida)}
                    </div>
                    <div class="popup-info">
                        <i class="fas fa-clock" style="color: #e74c3c;"></i>
                        <strong>Hora:</strong> ${escapeHtml(viagem.hora)}
                    </div>
                    <div class="popup-info">
                        <i class="fas fa-user-circle" style="color: #9b59b6;"></i>
                        <strong>Condutor:</strong> ${escapeHtml(viagem.nome_condutor)}
                    </div>
                    <div class="popup-info">
                        <i class="fas fa-users" style="color: #f39c12;"></i>
                        <strong>Lugares:</strong> ${parseInt(viagem.lugares_disponiveis) || 0} disponíveis
                    </div>
                    <div class="popup-info">
                        <i class="fas fa-clock" style="color: #27ae60;"></i>
                        <strong>Duração:</strong> ${escapeHtml(viagem.duracao)}
                    </div>
                    <div class="popup-price">
                        <i class="fas fa-euro-sign"></i>
                        ${parseFloat(viagem.preco).toFixed(2)} € por pessoa
                    </div>
                    <div style="display: flex; gap: 10px; margin-top: 15px;">
                        <button class="popup-btn" onclick="scrollToTripAndClose(${parseInt(viagem.id)})" style="flex: 1; background: #6c757d;">
                            <i class="fas fa-eye"></i> Ver Lista
                        </button>
                        ${currentUserId !== null ? 
                            `<button class="popup-btn" onclick="reservarViagemMapa(${parseInt(viagem.id)}, ${parseFloat(viagem.preco)}, ${parseInt(viagem.lugares_disponiveis)})" style="flex: 2;">
                                <i class="fas fa-ticket-alt"></i> Reservar
                            </button>` : 
                            `<button class="popup-btn" onclick="showLoginModal()" style="flex: 2; background: #17a2b8;">
                                <i class="fas fa-sign-in-alt"></i> Login p/ Reservar
                            </button>`
                        }
                    </div>
                `;
                
                marker.bindPopup(popupContent, {
                    className: 'custom-popup',
                    maxWidth: 320,
                    closeButton: true
                });
                
            } catch (e) {
                console.error(`Erro ao criar marcador para viagem ${viagem.id}:`, e);
            }
        });
        
        // Ajustar o zoom para mostrar todos os marcadores
        if (markers.length > 0) {
            try {
                const group = new L.featureGroup(markers);
                searchMapInstance.fitBounds(group.getBounds().pad(0.1));
            } catch (e) {
                console.warn('Erro ao ajustar bounds do mapa:', e);
                // Fallback para coordenadas de Portugal
                searchMapInstance.setView([39.5, -8.0], 7);
            }
        } else {
            // Se não há marcadores, mostrar Portugal
            searchMapInstance.setView([39.5, -8.0], 7);
        }
        
        // Invalidar o tamanho do mapa após um pequeno delay
        setTimeout(() => {
            if (searchMapInstance) {
                searchMapInstance.invalidateSize();
            }
        }, 100);
        
        // Mostrar estatísticas no console para debug
        console.log(`Total de viagens: ${viagensParaMapa.length}`);
        console.log(`Viagens filtradas (não próprias): ${viagensFiltradas.length}`);
        console.log(`Marcadores criados: ${markers.length}`);
        
    } catch (error) {
        console.error('Erro ao inicializar mapa de pesquisa:', error);
        
        // Mostrar mensagem de erro
        const errorDiv = document.createElement('div');
        errorDiv.style.cssText = `
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: rgba(255, 255, 255, 0.95);
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            z-index: 1000;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        `;
        errorDiv.innerHTML = `
            <i class="fas fa-exclamation-triangle" style="font-size: 2em; color: #e74c3c; margin-bottom: 10px;"></i>
            <h5>Erro ao carregar mapa</h5>
            <p>Ocorreu um erro ao inicializar o mapa. Tente novamente.</p>
        `;
        modalBody.appendChild(errorDiv);
    }
}

// Função para rolar até a viagem e fechar o modal
function scrollToTripAndClose(viagemId) {
    if (!viagemId || isNaN(viagemId)) {
        console.error('ID da viagem inválido:', viagemId);
        return;
    }
    
    closeSearchMapModal();
    
    setTimeout(() => {
        const button = document.querySelector(`[data-viagem-id="${parseInt(viagemId)}"]`);
        if (button) {
            try {
                button.scrollIntoView({ 
                    behavior: 'smooth', 
                    block: 'center' 
                });
                
                // Destacar a linha
                const row = button.closest('tr');
                if (row) {
                    row.style.backgroundColor = '#e8f5e8';
                    row.style.transition = 'background-color 0.3s ease';
                    
                    setTimeout(() => {
                        row.style.backgroundColor = '';
                    }, 3000);
                }
            } catch (e) {
                console.error('Erro ao fazer scroll para viagem:', e);
            }
        } else {
            console.warn(`Botão para viagem ${viagemId} não encontrado`);
        }
    }, 300);
}

// Event listeners para fechar modais
document.addEventListener('DOMContentLoaded', function() {
    // Fechar modal ao clicar no X
    const closeBtn = document.querySelector('.search-map-modal-close');
    if (closeBtn) {
        closeBtn.addEventListener('click', closeSearchMapModal);
    }
    
    // Fechar modal ao clicar fora
    const modal = document.getElementById('searchMapModal');
    if (modal) {
        modal.addEventListener('click', function(event) {
            if (event.target === modal) {
                closeSearchMapModal();
            }
        });
    }
    
    // Adicionar CSS para os marcadores personalizados
    if (!document.getElementById('custom-marker-styles')) {
        const style = document.createElement('style');
        style.id = 'custom-marker-styles';
        style.textContent = `
            .custom-marker {
                background: linear-gradient(135deg, #2E8B57, #3CB371);
                width: 40px;
                height: 40px;
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                border: 4px solid white;
                box-shadow: 0 4px 15px rgba(46, 139, 87, 0.4);
                position: relative;
                cursor: pointer;
                animation: pulse 2s infinite;
            }
            
            .custom-marker i {
                color: white;
                font-size: 14px;
            }
            
            .marker-badge {
                position: absolute;
                top: -8px;
                right: -8px;
                background: #ff4757;
                color: white;
                border-radius: 50%;
                width: 18px;
                height: 18px;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 10px;
                font-weight: bold;
                border: 2px solid white;
            }
            
            @keyframes pulse {
                0% { 
                    box-shadow: 0 4px 15px rgba(46, 139, 87, 0.4);
                    transform: scale(1);
                }
                50% { 
                    box-shadow: 0 4px 25px rgba(46, 139, 87, 0.7);
                    transform: scale(1.05);
                }
                100% { 
                    box-shadow: 0 4px 15px rgba(46, 139, 87, 0.4);
                    transform: scale(1);
                }
            }
            
            .custom-div-icon {
                background: transparent !important;
                border: none !important;
            }
            
            .popup-btn {
                background: linear-gradient(135deg, #2E8B57, #3CB371);
                color: white;
                border: none;
                padding: 10px 15px;
                border-radius: 6px;
                font-size: 0.85rem;
                font-weight: 600;
                cursor: pointer;
                transition: all 0.3s ease;
                box-shadow: 0 3px 10px rgba(46, 139, 87, 0.3);
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 5px;
            }
            
            .popup-btn:hover {
                transform: translateY(-1px);
                box-shadow: 0 5px 15px rgba(46, 139, 87, 0.4);
            }
            
            .popup-btn:active {
                transform: translateY(0);
            }
        `;
        document.head.appendChild(style);
    }
});

let modalMap = null;

function openMapModal(origemLat, origemLng, destinoLat, destinoLng, origem, destino, preco, data, hora, condutor) {
    document.getElementById('mapModal').style.display = 'block';
    
    document.getElementById('tripOrigem').textContent = origem;
    document.getElementById('tripDestino').textContent = destino;
    document.getElementById('tripData').textContent = data;
    document.getElementById('tripHora').textContent = hora;
    document.getElementById('tripCondutor').textContent = condutor;
    document.getElementById('tripPreco').textContent = preco;
    
    setTimeout(() => {
        initModalMap(origemLat, origemLng, destinoLat, destinoLng, origem, destino);
    }, 1000);
}

function closeMapModal() {
    document.getElementById('mapModal').style.display = 'none';
    if (modalMap) {
        modalMap.remove();
        modalMap = null;
    }
}

function initModalMap(origemLat, origemLng, destinoLat, destinoLng, origem, destino) {
    if (modalMap) modalMap.remove();
    
    modalMap = L.map('modalMap');
    
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 18,
        attribution: '&copy; OpenStreetMap'
    }).addTo(modalMap);
    
    const origemIcon = L.divIcon({
        html: `<div style="background-color: #007bff; width: 35px; height: 35px; border-radius: 50%; display: flex; align-items: center; justify-content: center; border: 3px solid white; box-shadow: 0 3px 10px rgba(0,0,0,0.3);"><i class="fas fa-map-marker-alt" style="color: white; font-size: 16px;"></i></div>`,
        iconSize: [35, 35],
        iconAnchor: [17, 35]
    });
    
    const destinoIcon = L.divIcon({
        html: `<div style="background-color: #28a745; width: 35px; height: 35px; border-radius: 50%; display: flex; align-items: center; justify-content: center; border: 3px solid white; box-shadow: 0 3px 10px rgba(0,0,0,0.3);"><i class="fas fa-map-marker" style="color: white; font-size: 16px;"></i></div>`,
        iconSize: [35, 35],
        iconAnchor: [17, 35]
    });
    
    const origemMarker = L.marker([origemLat, origemLng], { icon: origemIcon }).addTo(modalMap);
    const destinoMarker = L.marker([destinoLat, destinoLng], { icon: destinoIcon }).addTo(modalMap);
    
    origemMarker.bindPopup(`<strong>🚩 Origem</strong><br>${origem}`);
    destinoMarker.bindPopup(`<strong>🏁 Destino</strong><br>${destino}`);
    
    L.polyline([[origemLat, origemLng], [destinoLat, destinoLng]], {
        color: '#2E8B57',
        weight: 4,
        opacity: 0.8,
        dashArray: '10, 5'
    }).addTo(modalMap);
    
    const group = L.featureGroup([origemMarker, destinoMarker]);
    modalMap.fitBounds(group.getBounds().pad(0.1));
}

// Fechar modal ao clicar fora
window.onclick = function(event) {
    const searchModal = document.getElementById('searchMapModal');
    const routeModal = document.getElementById('mapModal');
    
    if (event.target === searchModal) {
        closeSearchMapModal();
    }
    if (event.target === routeModal) {
        closeMapModal();
    }
}
</script>



<!-- Font Awesome para ícones das redes sociais -->
<script src="https://kit.fontawesome.com/a076d05399.js"></script>


<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<!-- ////////// Trip State Updater ////////// -->
<script src="javascript/trip_state_updater.js"></script>
<!-- ////////// Notifications system ////////// -->
<script src="javascript/notifications.js"></script>

</body>
</html>
