<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Página de Administração - EcoRide</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            font-family: 'Arial', sans-serif;
            background-color: #f7f7f7;
            color: #333;
        }
        .container {
            margin-top: 30px;
        }
        h2, h4 {
            color: #2E8B57;
            margin-bottom: 20px;
        }
        label {
            font-weight: bold;
        }
        .form-control {
            border-radius: 5px;
        }
        .btn-custom {
            background-color: #2E8B57;
            color: white;
            border-radius: 5px;
            padding: 8px 20px;
            font-size: 16px;
            border-color: #2E8B57;
        }
        .btn-custom:hover {
            background-color: #228B22;
            border-color: #228B22;
        }
        .btn-danger {
            background-color: #dc3545;
            border-color: #dc3545;
        }
        .btn-danger:hover {
            background-color: #c82333;
            border-color: #bd2130;
        }
        .btn-warning {
            color: white;
        }
        .logo {
            height: 50px;
            width: auto;
        }
        .navbar-custom {
            background-color: #2E8B57;
            margin-bottom: 30px;
        }
        .navbar-custom .navbar-brand img {
            height: 50px;
        }
        .panel {
            background-color: white;
            padding: 25px;
            margin-top: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        }
        .table {
            margin-top: 15px;
        }
        .table th {
            background-color: #f4f4f4;
        }
        .search-results {
            margin-top: 20px;
            padding: 15px;
            background-color: #f4f4f4;
            border-radius: 8px;
        }
        .nav-tabs .nav-link {
            color: #6c757d;
        }
        .nav-tabs .nav-link.active {
            color: #2E8B57;
            font-weight: bold;
        }
        .tab-content {
            padding: 20px 0;
        }
        .flag-icon {
            color: #ffc107;
            margin-right: 5px;
        }
        .delete-icon {
            color: #dc3545;
            margin-right: 5px;
        }
        .stat-card {
            background-color: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            transition: transform 0.3s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .stat-card h5 {
            color: #2E8B57;
        }
        .stat-card .stat-value {
            font-size: 2rem;
            font-weight: bold;
            margin: 10px 0;
            color: #333;
        }
        .suspicious-marker {
            background-color: #fff3cd;
        }
        .badge {
            font-size: 85%;
        }
        .export-btn {
            background-color: #6c757d;
            border-color: #6c757d;
        }
        .export-btn:hover {
            background-color: #5a6268;
            border-color: #545b62;
        }
        #chart-container {
            height: 300px;
            margin-top: 20px;
        }
    </style>
</head>
<body>

    <!-- Notificação -->
    <div id="notification-container" class="notification-container"></div>

    <!-- Barra de Navegação -->
    <nav class="navbar navbar-expand-lg navbar-custom">
        <div class="container-fluid">
            <a class="navbar-brand" href="landingPage.php">
                <img src="imagens/ecocar6.png" alt="EcoRide Logo">
            </a>
            <div class="auth-buttons">
                <a href="logout.php" class="text-white">Sair</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <!-- Título -->
        <div class="row mb-4">
            <div class="col-md-12">
                <h2><i class="fas fa-tachometer-alt me-2"></i>Painel de Administração - EcoRide</h2>
                <p>Gerencie utilizadores, viagens e monitore a plataforma</p>
            </div>
        </div>

        <!-- Tabs de Navegação -->
        <ul class="nav nav-tabs" id="adminTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="dashboard-tab" data-bs-toggle="tab" data-bs-target="#dashboard" type="button" role="tab" aria-controls="dashboard" aria-selected="true">
                    <i class="fas fa-chart-line me-2"></i>Dashboard
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="trips-tab" data-bs-toggle="tab" data-bs-target="#trips" type="button" role="tab" aria-controls="trips" aria-selected="false">
                    <i class="fas fa-car me-2"></i>Viagens
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="users-tab" data-bs-toggle="tab" data-bs-target="#users" type="button" role="tab" aria-controls="users" aria-selected="false">
                    <i class="fas fa-users me-2"></i>Utilizadores
                </button>
            </li>
            <!-- <li class="nav-item" role="presentation">
                <button class="nav-link" id="reports-tab" data-bs-toggle="tab" data-bs-target="#reports" type="button" role="tab" aria-controls="reports" aria-selected="false">
                    <i class="fas fa-file-alt me-2"></i>Relatórios
                </button>
            </li> -->
        </ul>

        <!-- Conteúdo das Tabs -->
        <div class="tab-content" id="adminTabsContent">
            <!-- Dashboard -->
            <div class="tab-pane fade show active" id="dashboard" role="tabpanel" aria-labelledby="dashboard-tab">
                <div class="row">
                    <!-- Cards de Estatísticas -->
                    <div class="col-md-3">
                        <div class="stat-card">
                            <h5><i class="fas fa-users me-2"></i>Utilizadores</h5>
                            <div class="stat-value">
                                <?php
                                    include "abreconexao.php";
                                    $sql = "SELECT COUNT(*) as total FROM Utilizador";
                                    $result = $conn->query($sql);
                                    $row = $result->fetch_assoc();
                                    echo $row['total'];
                                ?>
                            </div>
                            <div class="stat-text">Utilizadores registados</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <h5><i class="fas fa-car me-2"></i>Viagens</h5>
                            <div class="stat-value">
                                <?php
                                    $sql = "SELECT COUNT(*) as total FROM Viagem";
                                    $result = $conn->query($sql);
                                    $row = $result->fetch_assoc();
                                    echo $row['total'];
                                ?>
                            </div>
                            <div class="stat-text">Total de viagens</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <h5><i class="fas fa-check-circle me-2"></i>Concluídas</h5>
                            <div class="stat-value">
                                <?php
                                    $sql = "SELECT COUNT(*) as total FROM Viagem WHERE estado = 'concluido'";
                                    $result = $conn->query($sql);
                                    $row = $result->fetch_assoc();
                                    echo $row['total'];
                                ?>
                            </div>
                            <div class="stat-text">Viagens concluídas</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <h5><i class="fas fa-exclamation-triangle me-2"></i>Suspeitas</h5>
                            <div class="stat-value">
                                <?php
                                    $sql = "SELECT COUNT(*) as total FROM Viagem WHERE flag_suspeita = 1";
                                    $result = $conn->query($sql);
                                    $row = $result->fetch_assoc();
                                    echo $row['total'];
                                ?>
                            </div>
                            <div class="stat-text">Viagens marcadas como suspeitas</div>
                        </div>
                    </div>
                </div>

                <!-- Estatísticas Detalhadas -->
                <div class="row mt-4">
                    <div class="col-md-12">
                        <div class="panel">
                            <h4>Estatísticas da Plataforma</h4>
                            <div class="row">
                                <div class="col-md-6">
                                    <table class="table table-bordered">
                                        <thead>
                                            <tr>
                                                <th scope="col">Estatística</th>
                                                <th scope="col">Valor</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                                // // Total de Utilizadores
                                                // $sql = "SELECT COUNT(*) as total_utilizadores FROM Utilizador";
                                                // $result = $conn->query($sql);
                                                // $row = $result->fetch_assoc();
                                                // echo "<tr><td>Total de Utilizadores</td><td>" . $row['total_utilizadores'] . "</td></tr>";
                                                
                                                // // Total de Viagens Registradas
                                                // $sql = "SELECT COUNT(*) as total_viagens FROM Viagem";
                                                // $result = $conn->query($sql);
                                                // $row = $result->fetch_assoc();
                                                // echo "<tr><td>Total de Viagens Registradas</td><td>" . $row['total_viagens'] . "</td></tr>";
                                                
                                                // // Total de Viagens Concluídas
                                                // $sql = "SELECT COUNT(*) as total_concluidas FROM Viagem WHERE estado = 'concluido'";
                                                // $result = $conn->query($sql);
                                                // $row = $result->fetch_assoc();
                                                // echo "<tr><td>Total de Viagens Concluídas</td><td>" . $row['total_concluidas'] . "</td></tr>";
                                                
                                                // // Total de Viagens Canceladas
                                                // $sql = "SELECT COUNT(*) as total_canceladas FROM Viagem WHERE estado = 'cancelado'";
                                                // $result = $conn->query($sql);
                                                // $row = $result->fetch_assoc();
                                                // echo "<tr><td>Total de Viagens Canceladas</td><td>" . $row['total_canceladas'] . "</td></tr>";

                                                // // Total de Viagens a Decorrer
                                                // $sql = "SELECT COUNT(*) as total_decorrer FROM Viagem WHERE estado = 'a_decorrer'";
                                                // $result = $conn->query($sql);
                                                // $row = $result->fetch_assoc();
                                                // echo "<tr><td>Total de Viagens a Decorrer</td><td>" . $row['total_decorrer'] . "</td></tr>";

                                                // // Total de Viagens para acontecer
                                                // $sql = "SELECT COUNT(*) as total_acontecer FROM Viagem WHERE estado = 'para_decorrer'";
                                                // $result = $conn->query($sql);
                                                // $row = $result->fetch_assoc();
                                                // echo "<tr><td>Total de Viagens para Acontecer</td><td>" . $row['total_acontecer'] . "</td></tr>";

                                                // Array of SQL queries and corresponding labels
                                                $queries = [
                                                    "SELECT COUNT(*) as total_utilizadores FROM Utilizador" => "Total de Utilizadores",
                                                    "SELECT COUNT(*) as total_viagens FROM Viagem" => "Total de Viagens Registradas",
                                                    "SELECT COUNT(*) as total_concluidas FROM Viagem WHERE estado = 'concluido'" => "Total de Viagens Concluídas",
                                                    "SELECT COUNT(*) as total_canceladas FROM Viagem WHERE estado = 'cancelado'" => "Total de Viagens Canceladas",
                                                    "SELECT COUNT(*) as total_decorrer FROM Viagem WHERE estado = 'a_decorrer'" => "Total de Viagens a Decorrer",
                                                    "SELECT COUNT(*) as total_acontecer FROM Viagem WHERE estado = 'para_decorrer'" => "Total de Viagens para Acontecer"
                                                ];

                                                foreach ($queries as $sql => $label) {
                                                    $result = $conn->query($sql);
                                                    
                                                    if ($result === false) {
                                                        // echo "<tr><td>$label</td><td>Erro: " . $conn->error . "</td></tr>";
                                                        echo "<tr><td style='color: red;'>$label - ERRO!</td><td style='color: red;'>" . $conn->error . "</td></tr>";
                                                    } else {
                                                        $row = $result->fetch_assoc();
                                                        echo "<tr><td>$label</td><td>" . reset($row) . "</td></tr>";
                                                        $result->free();
                                                    }
                                                }
                                            ?>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="col-md-6">
                                    <div id="chart-container">
                                        <!-- Canvas para o gráfico -->
                                        <canvas id="tripsChart"></canvas>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Alertas do Sistema -->
                <div class="row mt-4">
                    <div class="col-md-12">
                        <div class="panel">
                            <h4><i class="fas fa-bell me-2"></i>Alertas do Sistema</h4>
                            <div class="alert alert-warning">
                                <strong>Atenção!</strong> Existem 3 viagens marcadas como suspeitas que precisam de revisão.
                            </div>
                            <div class="alert alert-info">
                                <strong>Info!</strong> 10 novos utilizadores registraram-se na última semana.
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Viagens -->
            <div class="tab-pane fade" id="trips" role="tabpanel" aria-labelledby="trips-tab">
                <div class="panel">
                    <h4><i class="fas fa-search me-2"></i>Pesquisa Avançada de Viagens</h4>
                    <form action="" method="POST" id="tripSearchForm">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="search-origin" class="form-label">Origem</label>
                                    <input type="text" class="form-control" id="search-origin" name="search-origin" placeholder="Localidade de origem">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="search-destination" class="form-label">Destino</label>
                                    <input type="text" class="form-control" id="search-destination" name="search-destination" placeholder="Localidade de destino">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="search-driver" class="form-label">Condutor</label>
                                    <input type="text" class="form-control" id="search-driver" name="search-driver" placeholder="Nome do condutor" onkeyup="showHint(this.value, 'nameHintViagens', 'get_user_names.php')">
                                    <p class="mt-1"><small>Sugestões: <span id="nameHintViagens"></span></small></p>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="search-start-date" class="form-label">Data Início</label>
                                    <input type="date" class="form-control" id="search-start-date" name="search-start-date">
                                </div>
                            </div>
                            <!-- <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="search-end-date" class="form-label">Data Fim</label>
                                    <input type="date" class="form-control" id="search-end-date" name="search-end-date">
                                </div>
                            </div> -->
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="search-status" class="form-label">Status</label>
                                    <select class="form-control" id="search-status" name="search-status">
                                        <option value="">Todos</option>
                                        <option value="para_decorrer">Para Decorrer</option>
                                        <option value="a_decorrer">A Decorrer</option>
                                        <option value="concluido">Concluído</option>
                                        <option value="cancelado">Cancelado</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="search-flag" class="form-label">Marcação</label>
                                    <select class="form-control" id="search-flag" name="search-flag">
                                        <option value="">Todas</option>
                                        <option value="1">Suspeitas</option>
                                        <option value="0">Normais</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12">
                                <button type="submit" class="btn btn-custom" name="search-trips">Pesquisar</button>
                                <button type="button" class="btn btn-secondary" onclick="resetForm('tripSearchForm')">Limpar</button>
                                <!-- <button type="button" class="btn export-btn text-white float-end" onclick="exportTrips()">
                                    <i class="fas fa-file-export me-1"></i> Exportar Resultados
                                </button> -->
                            </div>
                        </div>
                    </form>

                    <?php
                        // Pesquisa Avançada de Viagens
                        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['search-trips'])) {
                            include "abreconexao.php";
                            
                            $conditions = array();
                            $params = array();
                            $types = "";
                            
                            if (!empty($_POST['search-origin'])) {
                                $conditions[] = "origem LIKE ?";
                                $params[] = "%" . $_POST['search-origin'] . "%";
                                $types .= "s";
                            }
                            
                            if (!empty($_POST['search-destination'])) {
                                $conditions[] = "destino LIKE ?";
                                $params[] = "%" . $_POST['search-destination'] . "%";
                                $types .= "s";
                            }
                            
                            if (!empty($_POST['search-driver'])) {
                                $conditions[] = "condutor_id IN (SELECT id FROM Utilizador WHERE nome LIKE ?)";
                                $params[] = "%" . $_POST['search-driver'] . "%";
                                $types .= "s";
                            }
                            
                            if (!empty($_POST['search-start-date'])) {
                                $conditions[] = "data_partida >= ?";
                                $params[] = $_POST['search-start-date'];
                                $types .= "s";
                            }
                            
                            if (!empty($_POST['search-status'])) {
                                $conditions[] = "estado = ?";
                                $params[] = $_POST['search-status'];
                                $types .= "s";
                            }
                            
                            if (isset($_POST['search-flag']) && $_POST['search-flag'] !== "") {
                                $conditions[] = "flag_suspeita = ?";
                                $params[] = $_POST['search-flag'];
                                $types .= "i";
                            }
                            
                            $sql = "SELECT v.*, u.nome as nome_condutor FROM Viagem v
                                    LEFT JOIN Utilizador u ON v.condutor_id = u.id";
                            
                            if (count($conditions) > 0) {
                                $sql .= " WHERE " . implode(" AND ", $conditions);
                            }
                            
                            $stmt = $conn->prepare($sql);
                            
                            if (count($params) > 0) {
                                $stmt->bind_param($types, ...$params);
                            }
                            
                            $stmt->execute();
                            $result = $stmt->get_result();
                            
                            echo "<div class='mt-4'>";
                            echo "<h5>Resultados da Pesquisa: " . $result->num_rows . " viagens encontradas</h5>";
                            
                            if ($result->num_rows > 0) {
                                echo "<div class='table-responsive'>";
                                echo "<table class='table table-striped table-hover'>";
                                echo "<thead>";
                                echo "<tr>";
                                echo "<th>ID</th>";
                                echo "<th>Origem</th>";
                                echo "<th>Destino</th>";
                                echo "<th>Data</th>";
                                echo "<th>Condutor</th>";
                                echo "<th>Status</th>";
                                echo "<th>Lugares</th>";
                                echo "<th>Ações</th>";
                                echo "</tr>";
                                echo "</thead>";
                                echo "<tbody>";
                                
                                while($row = $result->fetch_assoc()) {
                                    $rowClass = $row['flag_suspeita'] == 1 ? "suspicious-marker" : "";
                                    
                                    echo "<tr class='" . $rowClass . "'>";
                                    echo "<td>" . $row['id'] . "</td>";
                                    echo "<td>" . $row['origem'] . "</td>";
                                    echo "<td>" . $row['destino'] . "</td>";
                                    echo "<td>" . $row['data_partida'] . "</td>";
                                    echo "<td>" . $row['nome_condutor'] . "</td>";
                                    
                                    // Status com badges
                                    $statusBadge = "";
                                    switch($row['estado']) {
                                        case 'para_decorrer':
                                            $statusBadge = "<span class='badge bg-primary'>Para Decorrer</span>";
                                            break;
                                        case 'a_decorrer':
                                            $statusBadge = "<span class='badge bg-warning'>A Decorrer</span>";
                                            break;
                                        case 'concluido':
                                            $statusBadge = "<span class='badge bg-success'>Concluída</span>";
                                            break;
                                        case 'cancelado':
                                            $statusBadge = "<span class='badge bg-danger'>Cancelada</span>";
                                            break;
                                        default:
                                            $statusBadge = "<span class='badge bg-secondary'>Desconhecido</span>";
                                    }
                                    
                                    echo "<td>" . $statusBadge . "</td>";
                                    echo "<td>" . $row['lugares_disponiveis'] . "</td>";
                                    
                                    // Botões de ação
                                    echo "<td>";
                                    echo "<button type='button' class='btn btn-sm btn-info me-1' onclick='viewTrip(" . $row['id'] . ")'><i class='fas fa-eye'></i></button>";
                                    
                                    if ($row['flag_suspeita'] == 1) {
                                        echo "<button type='button' class='btn btn-sm btn-warning me-1' onclick='unflagTrip(" . $row['id'] . ")'><i class='fas fa-check'></i> Remover Flag</button>";
                                    } else {
                                        echo "<button type='button' class='btn btn-sm btn-warning me-1' onclick='flagTrip(" . $row['id'] . ")'><i class='fas fa-flag'></i> Marcar</button>";
                                    }
                                    
                                    echo "<button type='button' class='btn btn-sm btn-danger' onclick='deleteTrip(" . $row['id'] . ")'><i class='fas fa-trash'></i> Eliminar</button>";
                                    echo "</td>";
                                    echo "</tr>";
                                }
                                
                                echo "</tbody>";
                                echo "</table>";
                                echo "</div>";
                            } else {
                                echo "<div class='alert alert-info'>Nenhuma viagem encontrada com os critérios especificados.</div>";
                            }
                            
                            echo "</div>";
                            
                            $conn->close();
                        }
                    ?>
                </div>

                <!-- Viagens Suspeitas -->
                <div class="panel mt-4">
                    <h4><i class="fas fa-exclamation-triangle me-2"></i>Viagens Suspeitas</h4>
                    <p>Viagens marcadas como potencialmente falsas ou suspeitas que necessitam de revisão.</p>
                    
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Origem</th>
                                    <th>Destino</th>
                                    <th>Data</th>
                                    <th>Condutor</th>
                                    <th>Motivo</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                    include "abreconexao.php";
                                    
                                    $sql = "SELECT v.*, u.nome as nome_condutor, v.comentarios
                                            FROM Viagem v
                                            LEFT JOIN Utilizador u ON v.condutor_id = u.id
                                            WHERE v.flag_suspeita = 1
                                            ORDER BY v.data_partida DESC";
                                    
                                    $result = $conn->query($sql);
                                    
                                    if ($result->num_rows > 0) {
                                        while($row = $result->fetch_assoc()) {
                                            echo "<tr>";
                                            echo "<td>" . $row['id'] . "</td>";
                                            echo "<td>" . $row['origem'] . "</td>";
                                            echo "<td>" . $row['destino'] . "</td>";
                                            echo "<td>" . $row['data_partida'] . "</td>";
                                            echo "<td>" . $row['nome_condutor'] . "</td>";
                                            echo "<td>" . ($row['comentarios'] ? $row['comentarios'] : "Não especificado") . "</td>";
                                            
                                            echo "<td>";
                                            echo "<button type='button' class='btn btn-sm btn-info me-1' onclick='viewTrip(" . $row['id'] . ")'><i class='fas fa-eye'></i></button>";
                                            echo "<button type='button' class='btn btn-sm btn-warning me-1' onclick='unflagTrip(" . $row['id'] . ")'><i class='fas fa-check'></i></button>";
                                            echo "<button type='button' class='btn btn-sm btn-danger' onclick='deleteTrip(" . $row['id'] . ")'><i class='fas fa-trash'></i></button>";
                                            echo "</td>";
                                            echo "</tr>";
                                        }
                                    } else {
                                        echo "<tr><td colspan='7' class='text-center'>Nenhuma viagem suspeita encontrada.</td></tr>";
                                    }
                                    
                                    $conn->close();
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Utilizadores -->
            <div class="tab-pane fade" id="users" role="tabpanel" aria-labelledby="users-tab">
                <div class="panel">
                    <h4><i class="fas fa-users me-2"></i>Gestão de Utilizadores</h4>
                    <form action="" method="POST" id="userSearchForm">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="search-user-name" class="form-label">Nome</label>
                                    <input type="text" class="form-control" id="search-user-name" name="search-user-name" placeholder="Nome do utilizador" onkeyup="showHint(this.value, 'nameHintUsers', 'get_user_names.php')">
                                    <p class="mt-1"><small>Sugestões: <span id="nameHintUsers"></span></small></p>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="search-user-email" class="form-label">Email</label>
                                    <input type="email" class="form-control" id="search-user-email" name="search-user-email" placeholder="Email do utilizador" onkeyup="showHint(this.value, 'emailHint', 'get_user_emails.php')">
                                    <p class="mt-1"><small>Sugestões: <span id="emailHint"></span></small></p>
                                </div>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-custom" name="search-users">Pesquisar</button>
                        <button type="button" class="btn btn-secondary" onclick="resetForm('userSearchForm')">Limpar</button>
                        <!-- Export thing -->
                        <!-- <button type="button" class="btn export-btn text-white float-end" onclick="exportUsers()">
                            <i class="fas fa-file-export me-1"></i> Exportar Utilizadores
                        </button> -->
                    </form>

                    <!-- Resultados da Pesquisa de Utilizadores -->
                    <?php
                        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['search-users'])) {
                            include "abreconexao.php";

                            $conditions = array();
                            $params = array();
                            $types = "";

                            if (!empty($_POST['search-user-name'])) {
                                $conditions[] = "nome LIKE ?";
                                $params[] = "%" . $_POST['search-user-name'] . "%";
                                $types .= "s";
                            }

                            if (!empty($_POST['search-user-email'])) {
                                $conditions[] = "email LIKE ?";
                                $params[] = "%" . $_POST['search-user-email'] . "%";
                                $types .= "s";
                            }

                            if (!empty($_POST['search-user-role'])) {
                                $conditions[] = "role = ?";
                                $params[] = $_POST['search-user-role'];
                                $types .= "s";
                            }

                            $sql = "SELECT id, nome, email, num_tel, NIF FROM Utilizador";

                            if (count($conditions) > 0) {
                                $sql .= " WHERE " . implode(" AND ", $conditions);
                            }

                            $stmt = $conn->prepare($sql);

                            if (count($params) > 0) {
                                $stmt->bind_param($types, ...$params);
                            }

                            $stmt->execute();
                            $result = $stmt->get_result();

                            echo "<div class='mt-4'>";
                            echo "<h5>Resultados da Pesquisa: " . $result->num_rows . " utilizadores encontrados</h5>";

                            if ($result->num_rows > 0) {
                                echo "<div class='table-responsive'>";
                                echo "<table class='table table-striped table-hover'>";
                                echo "<thead>";
                                echo "<tr>";
                                echo "<th>ID</th>";
                                echo "<th>Nome</th>";
                                echo "<th>Email</th>";
                                echo "<th>Telefone</th>";
                                echo "<th>NIF</th>";
                                echo "<th>Ações</th>"; // Kept the Ações column
                                echo "</tr>";
                                echo "</thead>";
                                echo "<tbody>";

                                while($row = $result->fetch_assoc()) {
                                    echo "<tr>";
                                    echo "<td>" . $row['id'] . "</td>";
                                    echo "<td>" . $row['nome'] . "</td>";
                                    echo "<td>" . $row['email'] . "</td>";
                                    echo "<td>" . $row['num_tel'] . "</td>";
                                    echo "<td>" . $row['NIF'] . "</td>";
                                    echo "<td>"; // Actions Column
                                    echo "<button type='button' class='btn btn-sm btn-info me-1' onclick='viewUser(" . $row['id'] . ")'><i class='fas fa-eye'></i></button>";
                                    echo "<button type='button' class='btn btn-sm btn-danger' onclick='deleteUser(" . $row['id'] . ")'><i class='fas fa-trash'></i></button>";
                                    echo "</td>";
                                    echo "</tr>";
                                }

                                echo "</tbody>";
                                echo "</table>";
                                echo "</div>";
                            } else {
                                echo "<div class='alert alert-info'>Nenhum utilizador encontrado com os critérios especificados.</div>";
                            }

                            echo "</div>";

                            $conn->close();
                        }
                    ?>
                </div>
            </div>


    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>console.log('Bootstrap JS loaded');</script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        // document.addEventListener('DOMContentLoaded', function() {
        //     // Check if Bootstrap's tab functionality is working
        //     var triggerTabList = [].slice.call(document.querySelectorAll('#adminTabs button'))
        //     triggerTabList.forEach(function (triggerEl) {
        //         console.log('Tab initialized:', triggerEl.id);
        //         triggerEl.addEventListener('click', function (event) {
        //             event.preventDefault()
        //             console.log('Tab clicked:', this.id);
        //             var tab = new bootstrap.Tab(triggerEl)
        //             tab.show()
        //         })
        //     })
        // });
        // Inicializar gráfico principal no dashboard
        document.addEventListener('DOMContentLoaded', function() {
            // Verificar se o elemento canvas existe antes de inicializar
            const tripsChartEl = document.getElementById('tripsChart');
            if (tripsChartEl) {
                const ctx = tripsChartEl.getContext('2d');
                
                // Dados do PHP para o gráfico (exemplo)
                // Na implementação real, você deve gerar esses dados do PHP
                const data = {
                    labels: ['Concluídas', 'A Decorrer', 'Para Decorrer', 'Canceladas'],
                    datasets: [{
                        label: 'Status das Viagens',
                        data: [
                            <?php
                                include "abreconexao.php";
                                $sql = "SELECT COUNT(*) as total FROM Viagem WHERE estado = 'concluido'";
                                $result = $conn->query($sql);
                                $row = $result->fetch_assoc();
                                echo $row['total'] . ", ";
                                
                                $sql = "SELECT COUNT(*) as total FROM Viagem WHERE estado = 'a_decorrer'";
                                $result = $conn->query($sql);
                                $row = $result->fetch_assoc();
                                echo $row['total'] . ", ";
                                
                                $sql = "SELECT COUNT(*) as total FROM Viagem WHERE estado = 'para_decorrer'";
                                $result = $conn->query($sql);
                                $row = $result->fetch_assoc();
                                echo $row['total'] . ", ";
                                
                                $sql = "SELECT COUNT(*) as total FROM Viagem WHERE estado = 'cancelado'";
                                $result = $conn->query($sql);
                                $row = $result->fetch_assoc();
                                echo $row['total'];
                                
                                $conn->close();
                            ?>
                        ],
                        backgroundColor: [
                            'rgba(75, 192, 192, 0.7)',
                            'rgba(255, 206, 86, 0.7)',
                            'rgba(54, 162, 235, 0.7)',
                            'rgba(255, 99, 132, 0.7)'
                        ],
                        borderColor: [
                            'rgba(75, 192, 192, 1)',
                            'rgba(255, 206, 86, 1)',
                            'rgba(54, 162, 235, 1)',
                            'rgba(255, 99, 132, 1)'
                        ],
                        borderWidth: 1
                    }]
                };
                
                new Chart(ctx, {
                    type: 'bar',
                    data: data,
                    options: {
                        responsive: true,
                        scales: {
                            y: {
                                beginAtZero: true
                            }
                        },
                        plugins: {
                            title: {
                                display: true,
                                text: 'Distribuição de Viagens por Status'
                            }
                        }
                    }
                });
            }
        });

        // Função para limpar formulários
        function resetForm(formId) {
            document.getElementById(formId).reset();
            // Clear name suggestions
            const nameHintSpan = document.getElementById("nameHint");
            if (nameHintSpan) {
                nameHintSpan.innerHTML = "";
            }
            // Clear email suggestions
            const emailHintSpan = document.getElementById("emailHint");
            if (emailHintSpan) {
                emailHintSpan.innerHTML = "";
            }
        }

        // Funções para gerenciar viagens
        function viewTrip(id) {
            // Redirecionar para a página de detalhes da viagem ou mostrar modal
            alert('Ver detalhes da viagem ID: ' + id);
            // Implementação real: window.location.href = 'ver_viagem.php?id=' + id;
        }
        
        function flagTrip(id) {
            if (confirm('Tem certeza que deseja marcar esta viagem como suspeita?')) {
                // Ajax para marcar viagem como suspeita
                fetch('marcar_suspeita.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'id=' + id + '&action=flag'
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Viagem marcada como suspeita com sucesso!');
                        location.reload();
                    } else {
                        alert('Erro ao marcar viagem: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Erro:', error);
                    alert('Ocorreu um erro ao processar a solicitação.');
                });
            }
        }
        
        function unflagTrip(id) {
            if (confirm('Tem certeza que deseja remover a marcação suspeita desta viagem?')) {
                // Ajax para remover marcação suspeita
                fetch('marcar_suspeita.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'id=' + id + '&action=unflag'
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Marcação removida com sucesso!');
                        location.reload();
                    } else {
                        alert('Erro ao remover marcação: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Erro:', error);
                    alert('Ocorreu um erro ao processar a solicitação.');
                });
            }
        }
        
        function deleteTrip(id) {
            const modal = document.createElement('div');
            modal.classList.add('modal'); // Removed 'fade' class
            modal.setAttribute('tabindex', '-1');
            modal.setAttribute('id', 'deleteTripModal'); // Using id for label association

            modal.innerHTML = `
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="deleteTripModalLabel">Confirmar Eliminação</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <p>Tem certeza que deseja eliminar esta viagem? Esta ação não pode ser desfeita.</p>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                            <button type="button" class="btn btn-danger" id="confirmDeleteBtn">Eliminar</button>
                        </div>
                    </div>
                </div>
            `;

            const mainContent = document.querySelector('.your-main-content-selector'); // Replace with your main content selector

            document.body.appendChild(modal);
            const modalInstance = new bootstrap.Modal(modal);

            modal.addEventListener('show.bs.modal', () => {
                modal.removeAttribute('aria-hidden'); // Ensure aria-hidden is not present when shown
                if (mainContent) {
                    mainContent.inert = true;
                }
            });

            modal.addEventListener('hide.bs.modal', () => {
                if (mainContent) {
                    mainContent.inert = false;
                }
                modal.remove(); // Removed the separate hidden.bs.modal listener for immediate removal
            });

            const confirmDeleteBtn = modal.querySelector('#confirmDeleteBtn');
            confirmDeleteBtn.addEventListener('click', () => {
                fetch('eliminar_viagem.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'id=' + id
                })
                .then(response => response.json())
                .then(data => {
                    modalInstance.hide(); // Trigger the hide event
                    if (data.success) {
                        alert('Viagem eliminada com sucesso!');
                        location.reload();
                    } else {
                        alert('Erro ao eliminar viagem: ' + data.message);
                    }
                })
                .catch(error => {
                    modalInstance.hide(); // Trigger the hide event on error as well
                    console.error('Erro:', error);
                    alert('Ocorreu um erro ao processar a solicitação.');
                });
            });

            modalInstance.show();
        }

        // Funções para gerenciar utilizadores
        function viewUser(id) {
            alert('Ver detalhes do utilizador ID: ' + id);
            // Implementação real: window.location.href = 'ver_utilizador.php?id=' + id;
        }

        function createConfirmationModal(title, message, onConfirm) {
            const modal = document.createElement('div');
            modal.classList.add('modal');
            modal.setAttribute('tabindex', '-1');
            modal.setAttribute('id', 'confirmationModal');

            modal.innerHTML = `
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="confirmationModalLabel">${title}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <p>${message}</p>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                            <button type="button" class="btn btn-danger" id="confirmBtn">Confirmar</button>
                        </div>
                    </div>
                </div>
            `;

            const mainContent = document.querySelector('.your-main-content-selector'); // Replace with your main content selector

            document.body.appendChild(modal);
            const modalInstance = new bootstrap.Modal(modal);

            modal.addEventListener('show.bs.modal', () => {
                modal.removeAttribute('aria-hidden');
                if (mainContent) {
                    mainContent.inert = true;
                }
            });

            modal.addEventListener('hide.bs.modal', () => {
                if (mainContent) {
                    mainContent.inert = false;
                }
                modal.remove();
            });

            const confirmButton = modal.querySelector('#confirmBtn');
            confirmButton.addEventListener('click', () => {
                onConfirm();
                modalInstance.hide();
            });

            modalInstance.show();
        }

        function deleteUser(id) {
            createConfirmationModal(
                'Confirmar Eliminação de Utilizador',
                'Tem certeza que deseja eliminar este utilizador? Esta ação não pode ser desfeita.',
                () => {
                    fetch('eliminar_user.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: 'id=' + id
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            alert('Utilizador eliminado com sucesso!');
                            location.reload();
                        } else {
                            alert('Erro ao eliminar utilizador: ' + data.message);
                        }
                    })
                    .catch(error => {
                        console.error('Erro:', error);
                        alert('Ocorreu um erro ao processar a solicitação.');
                    });
                }
            );
        }

        function showHint(str, targetId, url) {
            var xhttp;
            if (str.length == 0) {
                document.getElementById(targetId).innerHTML = "";
                return;
            }
            xhttp = new XMLHttpRequest();
            xhttp.onreadystatechange = function() {
                if (this.readyState == 4 && this.status == 200) {
                    document.getElementById(targetId).innerHTML = this.responseText;
                }
            };
            xhttp.open("GET", url + "?q=" + str, true);
            xhttp.send();
        }

        // se calhar quereremos :3 (ativar e desativar users) ///////////////////////////////////////////////////
        // function activateUser(id) {
        //     if (confirm('Tem certeza que deseja ativar este utilizador?')) {
        //         // Ajax para ativar utilizador
        //         fetch('ativar_utilizador.php', {
        //             method: 'POST',
        //             headers: {
        //                 'Content-Type': 'application/x-www-form-urlencoded',
        //             },
        //             body: 'id=' + id + '&action=activate'
        //         })
        //         .then(response => response.json())
        //         .then(data => {
        //             if (data.success) {
        //                 alert('Utilizador ativado com sucesso!');
        //                 location.reload();
        //             } else {
        //                 alert('Erro ao ativar utilizador: ' + data.message);
        //             }
        //         })
        //         .catch(error => {
        //             console.error('Erro:', error);
        //             alert('Ocorreu um erro ao processar a solicitação.');
        //         });
        //     }
        // }
        
        // function deactivateUser(id) {
        //     if (confirm('Tem certeza que deseja desativar este utilizador?')) {
        //         // Ajax para desativar utilizador
        //         fetch('ativar_utilizador.php', {
        //             method: 'POST',
        //             headers: {
        //                 'Content-Type': 'application/x-www-form-urlencoded',
        //             },
        //             body: 'id=' + id + '&action=deactivate'
        //         })
        //         .then(response => response.json())
        //         .then(data => {
        //             if (data.success) {
        //                 alert('Utilizador desativado com sucesso!');
        //                 location.reload();
        //             } else {
        //                 alert('Erro ao desativar utilizador: ' + data.message);
        //             }
        //         })
        //         .catch(error => {
        //             console.error('Erro:', error);
        //             alert('Ocorreu um erro ao processar a solicitação.');
        //         });
        //     }
        // }

        /////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////

        // Funções para relatórios
        // function generateReport(type) {
        //     const period = document.getElementById('reportPeriodFilter').value || 'all';
        //     const format = document.getElementById('reportFormatSelect').value || 'pdf';
            
        //     window.location.href = 'gerar_relatorio.php?type=' + type + '&period=' + period + '&format=' + format;
        // }

        function downloadReport(id) {
            window.location.href = 'download_relatorio.php?id=' + id;
        }

        // Funções para exportar dados
        // function exportData(section, format) {
        //     const filters = {};
            
        //     // Coletar filtros ativos dependendo da seção
        //     if (section === 'trips') {
        //         const statusFilter = document.getElementById('tripStatusFilter');
        //         if (statusFilter) {
        //             filters.status = statusFilter.value;
        //         }
        //     } else if (section === 'users') {
        //         const statusFilter = document.getElementById('userStatusFilter');
        //         if (statusFilter) {
        //             filters.status = statusFilter.value;
        //         }
        //     }
            
        //     // Construir URL de query string
        //     let queryString = '?section=' + section + '&format=' + format;
        //     Object.keys(filters).forEach(key => {
        //         if (filters[key]) {
        //             queryString += '&' + key + '=' + filters[key];
        //         }
        //     });
            
        //     // Redirecionar para script de exportação
        //     window.location.href = 'exportar_dados.php' + queryString;
        // }

        // Atualizar indicadores do dashboard
        function refreshDashboardStats() {
            fetch('get_dashboard_stats.php')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('totalTripsCounter').textContent = data.totalTrips;
                    document.getElementById('activeUsersCounter').textContent = data.activeUsers;
                    document.getElementById('totalRevenueCounter').textContent = data.totalRevenue + '€';
                    // Atualizar outros indicadores conforme necessário
                    
                    // Recarregar gráficos
                    initDashboardCharts();
                } else {
                    console.error('Erro ao obter estatísticas:', data.message);
                }
            })
            .catch(error => {
                console.error('Erro:', error);
            });
        }

        // Adicionar evento aos links das tabs para manter o histórico do navegador
        document.querySelectorAll('.nav-link').forEach(tab => {
            tab.addEventListener('click', function() {
                const tabId = this.getAttribute('aria-controls');
                if (history.pushState) {
                    history.pushState(null, null, `?tab=${tabId}`);
                }
            });
        });

        // Verificar se há parâmetro de tab na URL ao carregar a página
        document.addEventListener('DOMContentLoaded', function() {
            const urlParams = new URLSearchParams(window.location.search);
            const tabParam = urlParams.get('tab');
            
            if (tabParam) {
                const tab = document.querySelector(`#${tabParam}-tab`);
                if (tab) {
                    const tabInstance = new bootstrap.Tab(tab);
                    tabInstance.show();
                }
            }
        });
    </script>
</body>
</html>