<?php
session_start();
include('abreconexao.php');

// Verificar se o usuário está logado
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error_message'] = "Precisa de estar logado para publicar uma viagem";
    header('Location: login.php');
    exit;
}

// Buscar o último veículo usado pelo utilizador
$ultimoVeiculo = null;
if (isset($_SESSION['user_id'])) {
    $stmtUltimoVeiculo = $conn->prepare("
        SELECT v.matricula, v.marca, v.modelo, v.num_lugares 
        FROM Viagem vg 
        JOIN Veiculo v ON vg.veiculo_id = v.id 
        WHERE vg.condutor_id = ? 
        ORDER BY vg.data_partida DESC, vg.hora DESC 
        LIMIT 1
    ");
    $stmtUltimoVeiculo->bind_param('i', $_SESSION['user_id']);
    $stmtUltimoVeiculo->execute();
    $resultUltimoVeiculo = $stmtUltimoVeiculo->get_result();
    
    if ($resultUltimoVeiculo->num_rows > 0) {
        $ultimoVeiculo = $resultUltimoVeiculo->fetch_assoc();
        // Separar a matrícula em partes (XX-XX-XX)
        $matriculaParts = explode('-', $ultimoVeiculo['matricula']);
        if (count($matriculaParts) === 3) {
            $ultimoVeiculo['matricula1'] = $matriculaParts[0];
            $ultimoVeiculo['matricula2'] = $matriculaParts[1];
            $ultimoVeiculo['matricula3'] = $matriculaParts[2];
        }
    }
    $stmtUltimoVeiculo->close();
}

// Função para limpar e validar dados
function validarDados($data) {
    // Remover espaços extras
    $data = trim($data);
    // Converter caracteres especiais para entidades HTML
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

// Função para validar endereços (mais permissiva)
function validarEndereco($data) {
    $data = trim($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    // Remove apenas caracteres realmente perigosos
    $data = preg_replace('/[<>"\'\(\){}]/', '', $data);
    return $data;
}

// Processar o formulário quando enviado
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $erro = false;
    
    // Lista de campos obrigatórios
    $camposObrigatorios = ['origem', 'destino', 'dataHora', 'lugares', 'preco', 'matricula1', 'matricula2', 'matricula3', 'marca', 'modelo','origem_lat', 'origem_lng', 'destino_lat', 'destino_lng', 'duracao'];
    
    // Validar cada campo
    foreach ($camposObrigatorios as $campo) {
        if (!isset($_POST[$campo]) || empty($_POST[$campo])) {
            $_SESSION['error_message'] = "Por favor, preencha todos os campos obrigatórios";
            $erro = true;
            break;
        }
        

        // Validar contra caracteres perigosos (exceto para origem e destino)
        if ($campo !== 'dataHora' && $campo !== 'origem' && $campo !== 'destino' && $campo !== 'duracao' &&
            preg_match('/[\'^£$%&*()}"{@#?><>|=_+¬]/', $_POST[$campo])) {
            $_SESSION['error_message'] = "Caracteres inválidos no campo " . ucfirst($campo);
            $erro = true;
            break;
        }
    }

    // Validações específicas
    if (!$erro) {
        // Validar formato da data/hora
        $dataHora = DateTime::createFromFormat('Y-m-d H:i', $_POST['dataHora']);
        if (!$dataHora) {
            $_SESSION['error_message'] = "Formato de data/hora inválido";
            $erro = true;
        }

        // Validar duração (formato HH:MM)
        if (!preg_match('/^([01]?[0-9]|2[0-3]):[0-5][0-9]$/', $_POST['duracao'])) {
            $_SESSION['error_message'] = "Formato de duração inválido. Use HH:MM (00:00 a 23:59)";
            $erro = true;
        }

        // Validar preço (apenas números e ponto decimal)
        if (!preg_match('/^\d+(\.\d{1,2})?$/', $_POST['preco']) || $_POST['preco'] <= 0) {
            $_SESSION['error_message'] = "Preço inválido. Deve ser um número positivo";
            $erro = true;
        }

        // Validar número de lugares (apenas números)
        if (!ctype_digit($_POST['lugares']) || $_POST['lugares'] < 1 || $_POST['lugares'] > 30) {
            $_SESSION['error_message'] = "Número de lugares inválido. Deve ser entre 1 e 8";
            $erro = true;
        }

        // Validar matrícula (apenas letras e números)
        $matriculaPartes = [$_POST['matricula1'], $_POST['matricula2'], $_POST['matricula3']];
        foreach ($matriculaPartes as $parte) {
            if (!ctype_alnum($parte)) {
                $_SESSION['error_message'] = "Matrícula inválida. Use apenas letras e números";
                $erro = true;
                break;
            }
        }
    }

    if (!$erro) {
        // Preparar os dados sanitizados
        $origem = validarEndereco($_POST['origem']);
        $destino = validarEndereco($_POST['destino']);
        $origem_lat = (float)$_POST['origem_lat'];
        $origem_lng = (float)$_POST['origem_lng'];
        $destino_lat = (float)$_POST['destino_lat'];
        $destino_lng = (float)$_POST['destino_lng'];
        $dataHora = $_POST['dataHora']; // Já validado
        $preco = (float)$_POST['preco'];
        $lugares = (int)$_POST['lugares'];
        $marca = validarDados($_POST['marca']);
        $modelo = validarDados($_POST['modelo']);
        $duracao = $_POST['duracao']; // Já validado
        $matricula = strtoupper($_POST['matricula1'] . '-' . $_POST['matricula2'] . '-' . $_POST['matricula3']);
        $condutor_id = (int)$_SESSION['user_id'];

        // Separar data e hora
        $dataHoraArray = explode(' ', $dataHora);
        $data_partida = $dataHoraArray[0];
        $hora = $dataHoraArray[1];

        // Iniciar transação
        $conn->begin_transaction();

        try {
            // 1. Verificar e criar condutor se necessário
            $stmtCheckCondutor = $conn->prepare("SELECT id FROM Condutor WHERE id = ?");
            $stmtCheckCondutor->bind_param('i', $condutor_id);
            $stmtCheckCondutor->execute();
            $result = $stmtCheckCondutor->get_result();
            
            if ($result->num_rows == 0) {
                $stmtInsertCondutor = $conn->prepare("INSERT INTO Condutor (id) VALUES (?)");
                $stmtInsertCondutor->bind_param('i', $condutor_id);
                
                if (!$stmtInsertCondutor->execute()) {
                    throw new Exception("Erro ao cadastrar condutor: " . $stmtInsertCondutor->error);
                }
                $stmtInsertCondutor->close();
            }
            $stmtCheckCondutor->close();

            // 2. Inserir o veículo
            $stmtVeiculo = $conn->prepare("INSERT INTO Veiculo (matricula, marca, modelo, num_lugares) VALUES (?, ?, ?, ?)");
            $stmtVeiculo->bind_param('sssi', $matricula, $marca, $modelo, $lugares);
            
            if (!$stmtVeiculo->execute()) {
                throw new Exception("Erro ao inserir veículo: " . $stmtVeiculo->error);
            }
            
            $veiculo_id = $stmtVeiculo->insert_id;
            $stmtVeiculo->close();

            // 3. Inserir a viagem
            $stmtViagem = $conn->prepare("INSERT INTO Viagem (origem, origem_latitude, origem_longitude, destino, destino_latitude, destino_longitude, data_partida, hora, preco, condutor_id, veiculo_id, lugares_disponiveis, duracao) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmtViagem->bind_param('ssssssssdiiis', $origem, $origem_lat, $origem_lng, $destino, $destino_lat, $destino_lng, $data_partida, $hora, $preco, $condutor_id, $veiculo_id, $lugares, $duracao);
            
            if (!$stmtViagem->execute()) {
                throw new Exception("Erro ao inserir viagem: " . $stmtViagem->error);
            }
            
            $stmtViagem->close();

            $conn->commit();
            $_SESSION['success_message'] = "Viagem publicada com sucesso!";
            header('Location: landingPage.php');
            exit;

        } catch (Exception $e) {
            $conn->rollback();
            $_SESSION['error_message'] = $e->getMessage();
            $erro = true;
        }
    }
    
    // Armazenar dados do formulário para repopular
        $_SESSION['form_data'] = [
            'origem' => $_POST['origem'] ?? '',
            'destino' => $_POST['destino'] ?? '',
            'origem_lat' => $_POST['origem_lat'] ?? '',
            'origem_lng' => $_POST['origem_lng'] ?? '',
            'destino_lat' => $_POST['destino_lat'] ?? '',
            'destino_lng' => $_POST['destino_lng'] ?? '',
            'dataHora' => $_POST['dataHora'] ?? '',
            'lugares' => $_POST['lugares'] ?? '',
            'preco' => $_POST['preco'] ?? '',
            'matricula1' => $_POST['matricula1'] ?? '',
            'matricula2' => $_POST['matricula2'] ?? '',
            'matricula3' => $_POST['matricula3'] ?? '',
            'marca' => $_POST['marca'] ?? '',
            'modelo' => $_POST['modelo'] ?? '',
            'duracao' => $_POST['duracao'] ?? ''
        ];
        
        header('Location: registarviagem.php');
        exit;
    }   
     


// Processar dados do formulário para repopular campos
$form_data = [
    'origem' => '',
    'destino' => '',
    'origem_lat' => '',
    'origem_lng' => '',
    'destino_lat' => '',
    'destino_lng' => '',
    'dataHora' => '',
    'lugares' => '',
    'matricula1' => '',
    'matricula2' => '',
    'matricula3' => '',
    'marca' => '',
    'modelo' => '',
    'duracao' => ''
];

// Se há dados salvos na sessão (em caso de erro), usar esses dados
if (isset($_SESSION['form_data'])) {
    $form_data = array_merge($form_data, $_SESSION['form_data']);
    unset($_SESSION['form_data']);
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
$conn->close();
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Publicar Viagem - EcoRide</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Flatpickr -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">

    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
		integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY="
		crossorigin=""/>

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
        
        
        
        
        .navbar-custom .container-fluid {
            display: flex;
            justify-content: space-between;
            align-items: center;
            width: 100%;
        }

        .navbar-custom .navbar-brand {
            margin-right: 0; /* Remove a margem padrão direita do logo */
        }

        /* Mantenha os outros estilos que já tinha anteriormente */
        .navbar-custom .nav-link {
            font-family: 'Arial', sans-serif;
            font-weight: 500;
            font-size: 1.05rem;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            padding: 0.5rem 0.8rem;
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
        .travel-form {
            background-color: white;
            padding: 40px;
            margin: 40px auto;
            border-radius: 15px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.12);
            max-width: 1000px;
            border: 1px solid #e0e0e0;
        }
        .form-header {
            text-align: center;
            margin-bottom: 30px;
            position: relative;
        }
        .form-header h2 {
            display: inline-block;
            background: linear-gradient(135deg, #2E8B57 0%, #3CB371 100%);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            font-weight: 700;
        }
        .form-header::after {
            content: '';
            display: block;
            width: 100px;
            height: 4px;
            background: linear-gradient(90deg, #2E8B57, #3CB371);
            margin: 15px auto;
            border-radius: 2px;
        }
        .form-icon {
            font-size: 1.4rem;
            margin-right: 12px;
            color: #2E8B57;
            vertical-align: middle;
        }
        .form-group-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 25px;
            margin-bottom: 25px;
        }
        .form-group-wide {
            grid-column: span 2;
        }
        .form-label {
            font-weight: 600;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            color: #555;
        }
        .form-control {
            border-radius: 8px;
            padding: 12px 15px;
            border: 1px solid #ddd;
            transition: all 0.3s;
        }
        .form-control:focus {
            border-color: #2E8B57;
            box-shadow: 0 0 0 0.25rem rgba(46, 139, 87, 0.25);
        }
        .matricula-container {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .matricula-input {
            flex: 1;
            text-align: center;
            text-transform: uppercase;
            font-weight: bold;
            letter-spacing: 1px;
        }
        .matricula-separator {
            font-weight: bold;
            color: #777;
            font-size: 1.2rem;
        }
        #publishBtn {
            padding: 12px 30px;
            font-size: 1.1rem;
            border-radius: 8px;
            font-weight: 600;
            letter-spacing: 0.5px;
            transition: all 0.3s;
            margin-top: 20px;
        }
        #publishBtn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none !important;
        }
        #publishBtn:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(46, 139, 87, 0.3);
        }
        .price-input-container {
            position: relative;
        }
        .price-icon {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #777;
        }
        .price-input {
            padding-left: 35px;
        }
        @media (max-width: 768px) {
            .form-group-grid {
                grid-template-columns: 1fr;
            }
            .form-group-wide {
                grid-column: span 1;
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
        
        <div class="auth-buttons">
            <?php if (isset($_SESSION['user_id'])) { ?>
                <span class="text-white me-2"><?php echo $userName; ?></span>
                <a href="perfil.php" class="login">Perfil</a>
            <?php } else { ?>
                <a href="login.php" class="login">Log In</a>
                <a href="registar.php" class="sign-in">Sign In</a>
            <?php } ?>
        </div>
    </div>
</nav>




<!-- Formulário de Publicação de Viagem -->
<div class="container">
    <div class="travel-form">
        <div class="form-header">
            <h2><i class="fas fa-road form-icon"></i>Publicar Nova Viagem</h2>
        </div>

        
        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-danger">
                <?php 
                    echo $_SESSION['error_message']; 
                    unset($_SESSION['error_message']);
                ?>
            </div>
        <?php endif; ?>
        
        <form action="registarviagem.php" method="POST" id="travelForm">

            <!-- Campos ocultos para coordenadas -->
            <input type="hidden" id="origem_lat" name="origem_lat" value="">
            <input type="hidden" id="origem_lng" name="origem_lng" value="">
            <input type="hidden" id="destino_lat" name="destino_lat" value="">
            <input type="hidden" id="destino_lng" name="destino_lng" value="">

            <div class="form-group-grid">
                <!-- Origem -->
                <div class="form-group">
                    <label for="origem" class="form-label">
                        <i class="fas fa-map-marker-alt form-icon"></i>Origem
                    </label>
                    <input type="text" class="form-control" id="origem" name="origem" value="<?php echo $form_data['origem']; ?>" placeholder="Ex: Lisboa, Av. da Liberdade" required>
                </div>
                
                <!-- Destino -->
                <div class="form-group">
                    <label for="destino" class="form-label">
                        <i class="fas fa-map-marker form-icon"></i>Destino
                    </label>
                    <input type="text" class="form-control" id="destino" name="destino" value="<?php echo $form_data['destino']; ?>" placeholder="Ex: Porto, Praça da Liberdade" required>
                </div>
                
                <!-- mapa -->
                <div class="form-group-wide">
                    <label class="form-label">
                        <i class="fas fa-map form-icon"></i>Selecionar Localização no Mapa
                    </label>
                    <div id="mapa" style="width:100%;height:400px;border-radius:8px;border:1px solid #ddd;"></div>
                </div>


                
                <!-- Data e Hora -->
                <div class="form-group">
                    <label for="dataHora" class="form-label">
                        <i class="far fa-calendar-alt form-icon"></i>Data e Hora
                    </label>
                    <input type="text" class="form-control" id="dataHora" name="dataHora" value="<?php echo $form_data['dataHora']; ?>" placeholder="Selecione a data e hora" required>
                </div>
                
                <!-- Número de Lugares -->
                <div class="form-group">
                    <label for="lugares" class="form-label">
                        <i class="fas fa-users form-icon"></i>Lugares Disponíveis
                    </label>
                    <input type="number" class="form-control" id="lugares" name="lugares" value="<?php echo $form_data['lugares']; ?>" min="1" max="30" placeholder="1-30" required>
                </div>
                
                <!-- Preço -->
                <div class="form-group">
                    <label for="preco" class="form-label">
                        <i class="fas fa-tag form-icon"></i>Preço por Pessoa
                    </label>
                    <div class="price-input-container">
                        <span class="price-icon">€</span>
                        <input type="number" class="form-control price-input" id="preco" name="preco" value="<?php echo $form_data['preco']; ?>" min="1" step="0.01" placeholder="0.00" required>
                    </div>
                </div>
                


                <!-- Duração -->
                <div class="form-group">
                    <label for="duracao" class="form-label">
                        <i class="fas fa-clock form-icon"></i>Duração Estimada
                    </label>
                    <input type="text" class="form-control" id="duracao" name="duracao" value="<?php echo $form_data['duracao']; ?>" placeholder="HH:MM" required>
                </div>


                <!-- Matrícula -->
                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-car form-icon"></i>Matrícula
                        <?php if ($ultimoVeiculo): ?>
                            <button type="button" class="btn btn-sm btn-outline-success ms-2" id="btnUltimoVeiculo" 
                                    data-bs-toggle="tooltip" data-bs-placement="top" 
                                    title="Usar último veículo: <?php echo htmlspecialchars($ultimoVeiculo['marca'] . ' ' . $ultimoVeiculo['modelo'] . ' (' . $ultimoVeiculo['matricula'] . ')'); ?>">
                                <i class="fas fa-history me-1"></i>Último veículo
                            </button>
                        <?php endif; ?>
                    </label>
                    <div class="matricula-container">
                        <input type="text" class="form-control matricula-input" id="matricula1" name="matricula1" value="<?php echo $form_data['matricula1']; ?>" maxlength="2" pattern="[A-Za-z0-9]{2}" required>
                        <span class="matricula-separator">-</span>
                        <input type="text" class="form-control matricula-input" id="matricula2" name="matricula2" value="<?php echo $form_data['matricula2']; ?>" maxlength="2" pattern="[A-Za-z0-9]{2}" required>
                        <span class="matricula-separator">-</span>
                        <input type="text" class="form-control matricula-input" id="matricula3" name="matricula3" value="<?php echo $form_data['matricula3']; ?>" maxlength="2" pattern="[A-Za-z0-9]{2}" required>
                    </div>
                </div>
            </div>
            
            <!-- Marca e Modelo -->
            <div class="form-group-grid">
                <div class="form-group">
                    <label for="marca" class="form-label">
                        <i class="fas fa-industry form-icon"></i>Marca do Veículo
                    </label>
                    <input type="text" class="form-control" id="marca" name="marca" value="<?php echo $form_data['marca']; ?>" placeholder="Ex: Toyota, BMW" required>
                </div>
                
                <div class="form-group">
                    <label for="modelo" class="form-label">
                        <i class="fas fa-car-side form-icon"></i>Modelo do Veículo
                    </label>
                    <input type="text" class="form-control" id="modelo" name="modelo" value="<?php echo $form_data['modelo']; ?>" placeholder="Ex: Prius, X5" required>
                </div>
            </div>
            
            <div class="text-center">
                <button type="submit" class="btn btn-primary" id="publishBtn">
                    <i class="fas fa-paper-plane me-2"></i>Publicar Viagem
                </button>
            </div>
        </form>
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


<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
	integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
	crossorigin=""></script>

<script>

document.addEventListener('DOMContentLoaded', function() {
    // Verificar se o Leaflet foi carregado
    if (typeof L === 'undefined') {
        console.error('Leaflet não foi carregado!');
        return;
    }

    // Coordenadas de Lisboa como padrão
    const coord = [38.7223, -9.1393];
    
    // Inicializar o mapa
    var map = L.map('mapa').setView(coord, 13);
    
    // Adicionar camada de tiles
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 18,
        attribution: '&copy; <a href="http://www.openstreetmap.org/copyright">OpenStreetMap</a>'
    }).addTo(map);
    
    // Variáveis para armazenar marcadores
    var origemMarker = null;
    var destinoMarker = null;
    var modoSelecao = null; // 'origem' ou 'destino'
    
    // Elementos dos campos
    const origemInput = document.getElementById('origem');
    const destinoInput = document.getElementById('destino');
    
    // Criar container principal dos botões (FORA DO MAPA)
    const botoesContainer = document.createElement('div');
    botoesContainer.style.cssText = `
        display: flex; 
        flex-direction: row;
        align-items: center;
        gap: 15px;
        background: rgba(255, 255, 255, 0.95);
        padding: 15px 20px;
        margin-bottom: 10px;
        border-radius: 10px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        backdrop-filter: blur(5px);
        border: 1px solid #e0e0e0;
    `;
    
    // Criar título para os botões
    const titulo = document.createElement('div');
    titulo.innerHTML = '<i class="fas fa-map-marked-alt"></i> Selecionar:';
    titulo.style.cssText = `
        font-size: 14px;
        font-weight: 600;
        color: #555;
        display: flex;
        align-items: center;
        gap: 5px;
    `;
    
    const botaoOrigem = document.createElement('button');
    botaoOrigem.innerHTML = '<i class="fas fa-map-marker-alt"></i> Origem';
    botaoOrigem.type = 'button';
    botaoOrigem.style.cssText = `
        background-color: #007bff;
        color: white;
        border: none;
        padding: 10px 16px;
        border-radius: 6px;
        font-size: 13px;
        font-weight: 500;
        transition: all 0.3s ease;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        min-width: 110px;
    `;
    
    const botaoDestino = document.createElement('button');
    botaoDestino.innerHTML = '<i class="fas fa-map-marker"></i> Destino';
    botaoDestino.type = 'button';
    botaoDestino.style.cssText = `
        background-color: #28a745;
        color: white;
        border: none;
        padding: 10px 16px;
        border-radius: 6px;
        font-size: 13px;
        font-weight: 500;
        transition: all 0.3s ease;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        min-width: 110px;
    `;
    
    const botaoLimpar = document.createElement('button');
    botaoLimpar.innerHTML = '<i class="fas fa-trash"></i> Limpar';
    botaoLimpar.type = 'button';
    botaoLimpar.style.cssText = `
        background-color: #dc3545;
        color: white;
        border: none;
        padding: 10px 16px;
        border-radius: 6px;
        font-size: 13px;
        font-weight: 500;
        transition: all 0.3s ease;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        min-width: 110px;
    `;
    
    // Adicionar efeitos hover
    [botaoOrigem, botaoDestino, botaoLimpar].forEach(botao => {
        botao.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-1px)';
            this.style.boxShadow = '0 3px 8px rgba(0,0,0,0.2)';
        });
        
        botao.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
            this.style.boxShadow = 'none';
        });
    });
    
    botoesContainer.appendChild(titulo);
    botoesContainer.appendChild(botaoOrigem);
    botoesContainer.appendChild(botaoDestino);
    botoesContainer.appendChild(botaoLimpar);
    
    // Inserir os botões ANTES do mapa, não dentro dele
    const mapaContainer = document.getElementById('mapa');
    mapaContainer.parentNode.insertBefore(botoesContainer, mapaContainer);
    
    // Criar indicador de status
    const statusIndicador = document.createElement('div');
    statusIndicador.style.cssText = `
        position: absolute; 
        top: 15px; 
        right: 15px; 
        z-index: 1000;
        background: rgba(255, 255, 255, 0.95);
        padding: 10px 15px;
        border-radius: 8px;
        box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
        font-size: 12px;
        font-weight: 500;
        color: #666;
        display: none;
        backdrop-filter: blur(5px);
    `;
    statusIndicador.innerHTML = '<i class="fas fa-info-circle"></i> Clique no mapa para selecionar';
    document.getElementById('mapa').appendChild(statusIndicador);
    
    // Função para criar ícones personalizados
    function criarIcone(cor, tipo) {
        return L.divIcon({
            html: `<div style="background-color: ${cor}; width: 30px; height: 30px; border-radius: 50%; display: flex; align-items: center; justify-content: center; border: 3px solid white; box-shadow: 0 3px 10px rgba(0,0,0,0.3);">
                     <i class="fas fa-${tipo}" style="color: white; font-size: 14px;"></i>
                   </div>`,
            className: 'custom-div-icon',
            iconSize: [30, 30],
            iconAnchor: [15, 30]
        });
    }
    
    // Event listeners para os botões
    botaoOrigem.addEventListener('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        
        modoSelecao = 'origem';
        
        this.style.backgroundColor = '#0056b3';
        this.style.boxShadow = '0 0 0 3px rgba(0, 123, 255, 0.25)';
        botaoDestino.style.backgroundColor = '#28a745';
        botaoDestino.style.boxShadow = 'none';
        
        map.getContainer().style.cursor = 'crosshair';
        statusIndicador.style.display = 'block';
        statusIndicador.innerHTML = '<i class="fas fa-map-marker-alt" style="color: #007bff;"></i> Clique no mapa para definir a ORIGEM';
        statusIndicador.style.borderLeft = '4px solid #007bff';
    });
    
    botaoDestino.addEventListener('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        
        modoSelecao = 'destino';
        
        this.style.backgroundColor = '#1e7e34';
        this.style.boxShadow = '0 0 0 3px rgba(40, 167, 69, 0.25)';
        botaoOrigem.style.backgroundColor = '#007bff';
        botaoOrigem.style.boxShadow = 'none';
        
        map.getContainer().style.cursor = 'crosshair';
        statusIndicador.style.display = 'block';
        statusIndicador.innerHTML = '<i class="fas fa-map-marker" style="color: #28a745;"></i> Clique no mapa para definir o DESTINO';
        statusIndicador.style.borderLeft = '4px solid #28a745';
    });
    
    botaoLimpar.addEventListener('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        
        if (origemMarker) {
            map.removeLayer(origemMarker);
            origemMarker = null;
        }
        if (destinoMarker) {
            map.removeLayer(destinoMarker);
            destinoMarker = null;
        }
        origemInput.value = '';
        destinoInput.value = '';
        modoSelecao = null;
        
        // Limpar coordenadas dos campos ocultos
        document.getElementById('origem_lat').value = '';
        document.getElementById('origem_lng').value = '';
        document.getElementById('destino_lat').value = '';
        document.getElementById('destino_lng').value = '';
        
        map.getContainer().style.cursor = '';
        statusIndicador.style.display = 'none';
        botaoOrigem.style.backgroundColor = '#007bff';
        botaoOrigem.style.boxShadow = 'none';
        botaoDestino.style.backgroundColor = '#28a745';
        botaoDestino.style.boxShadow = 'none';
    });
    
    // Função para geocodificação reversa
    async function obterEndereco(lat, lng) {
        try {
            const response = await fetch(`https://nominatim.openstreetmap.org/reverse?lat=${lat}&lon=${lng}&format=json&addressdetails=1`);
            const data = await response.json();
            
            let endereco = '';
            if (data.address) {
                const parts = [];
                if (data.address.road) parts.push(data.address.road);
                if (data.address.house_number) parts.push(data.address.house_number);
                if (data.address.city || data.address.town || data.address.village) {
                    parts.push(data.address.city || data.address.town || data.address.village);
                }
                endereco = parts.join(', ') || data.display_name;
            }
            
            return endereco || data.display_name;
        } catch (error) {
            console.error('Erro na geocodificação:', error);
            return `${lat.toFixed(5)}, ${lng.toFixed(5)}`;
        }
    }
    
    // Função para mostrar notificações
    function mostrarNotificacao(mensagem, tipo = 'info') {
        const notificacao = document.createElement('div');
        notificacao.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 2000;
            padding: 12px 20px;
            border-radius: 8px;
            color: white;
            font-weight: 500;
            font-size: 14px;
            transform: translateX(400px);
            transition: transform 0.3s ease;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        `;
        
        const cores = {
            success: '#28a745',
            error: '#dc3545',
            info: '#17a2b8'
        };
        
        notificacao.style.backgroundColor = cores[tipo] || cores.info;
        notificacao.innerHTML = `<i class="fas fa-${tipo === 'success' ? 'check' : 'info'}-circle"></i> ${mensagem}`;
        
        document.body.appendChild(notificacao);
        
        setTimeout(() => {
            notificacao.style.transform = 'translateX(0)';
        }, 100);
        
        setTimeout(() => {
            notificacao.style.transform = 'translateX(400px)';
            setTimeout(() => document.body.removeChild(notificacao), 300);
        }, 3000);
    }
    
    // Função para clique no mapa
    async function onMapClick(e) {
        if (!modoSelecao) {
            return;
        }
        
        const endereco = await obterEndereco(e.latlng.lat, e.latlng.lng);
        
        if (modoSelecao === 'origem') {
            if (origemMarker) map.removeLayer(origemMarker);
            
            origemMarker = L.marker(e.latlng, {
                icon: criarIcone('#007bff', 'map-marker-alt')
            }).addTo(map);
            
            origemMarker.bindPopup(`<strong>🚩 Origem:</strong><br>${endereco}`);
            origemInput.value = endereco;
            
            // Salvar coordenadas nos campos ocultos
            document.getElementById('origem_lat').value = e.latlng.lat;
            document.getElementById('origem_lng').value = e.latlng.lng;
            
            origemMarker.openPopup();
            console.log('Origem salva:', e.latlng.lat, e.latlng.lng);
            
        } else if (modoSelecao === 'destino') {
            if (destinoMarker) map.removeLayer(destinoMarker);
            
            destinoMarker = L.marker(e.latlng, {
                icon: criarIcone('#28a745', 'map-marker')
            }).addTo(map);
            
            destinoMarker.bindPopup(`<strong>🏁 Destino:</strong><br>${endereco}`);
            destinoInput.value = endereco;
            
            // Salvar coordenadas nos campos ocultos
            document.getElementById('destino_lat').value = e.latlng.lat;
            document.getElementById('destino_lng').value = e.latlng.lng;
            
            destinoMarker.openPopup();
            console.log('Destino salvo:', e.latlng.lat, e.latlng.lng);
        }
        
        // Resetar modo de seleção
        modoSelecao = null;
        map.getContainer().style.cursor = '';
        statusIndicador.style.display = 'none';
        botaoOrigem.style.backgroundColor = '#007bff';
        botaoOrigem.style.boxShadow = 'none';
        botaoDestino.style.backgroundColor = '#28a745';
        botaoDestino.style.boxShadow = 'none';
        
        mostrarNotificacao('Localização selecionada com sucesso!', 'success');
    }
    
    // Adicionar evento de clique ao mapa
    map.on('click', onMapClick);
    
    // Função para buscar localizações (apenas Portugal)
    async function buscarLocalizacao(query) {
        if (query.length < 3) return [];
        
        try {
            const response = await fetch(`https://nominatim.openstreetmap.org/search?q=${encodeURIComponent(query)}&format=json&limit=5&countrycodes=pt&addressdetails=1`);
            const data = await response.json();
            
            return data.map(item => ({
                nome: item.display_name,
                lat: parseFloat(item.lat),
                lng: parseFloat(item.lon)
            }));
        } catch (error) {
            console.error('Erro na busca:', error);
            return [];
        }
    }
    
    // Função para criar container de sugestões
    function criarContainerSugestoes(input) {
        const container = document.createElement('div');
        container.style.cssText = `
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: white;
            border: 1px solid #ddd;
            border-top: none;
            border-radius: 0 0 8px 8px;
            max-height: 200px;
            overflow-y: auto;
            z-index: 1000;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: none;
        `;
        
        input.parentElement.style.position = 'relative';
        input.parentElement.appendChild(container);
        
        return container;
    }
    
    // Configurar autocompletar para origem
    const sugestoesOrigem = criarContainerSugestoes(origemInput);
    let timeoutOrigem;
    
    origemInput.addEventListener('input', function() {
        clearTimeout(timeoutOrigem);
        const query = this.value;
        
        if (query.length < 3) {
            sugestoesOrigem.style.display = 'none';
            return;
        }
        
        timeoutOrigem = setTimeout(async () => {
            const resultados = await buscarLocalizacao(query);
            
            sugestoesOrigem.innerHTML = '';
            
            if (resultados.length > 0) {
                resultados.forEach(resultado => {
                    const item = document.createElement('div');
                    item.style.cssText = `
                        padding: 10px;
                        cursor: pointer;
                        border-bottom: 1px solid #eee;
                        transition: background-color 0.2s;
                    `;
                    item.innerHTML = `
                        <i class="fas fa-map-marker-alt" style="color: #007bff; margin-right: 8px;"></i>
                        ${resultado.nome}
                    `;
                    
                    item.addEventListener('mouseenter', () => {
                        item.style.backgroundColor = '#f8f9fa';
                    });
                    
                    item.addEventListener('mouseleave', () => {
                        item.style.backgroundColor = 'white';
                    });
                    
                    item.addEventListener('click', () => {
                        origemInput.value = resultado.nome;
                        sugestoesOrigem.style.display = 'none';
                        
                        if (origemMarker) map.removeLayer(origemMarker);
                        
                        origemMarker = L.marker([resultado.lat, resultado.lng], {
                            icon: criarIcone('#007bff', 'map-marker-alt')
                        }).addTo(map);
                        
                        origemMarker.bindPopup(`<strong>🚩 Origem:</strong><br>${resultado.nome}`);
                        
                        // Salvar coordenadas nos campos ocultos
                        document.getElementById('origem_lat').value = resultado.lat;
                        document.getElementById('origem_lng').value = resultado.lng;
                        
                        console.log('Origem salva via autocompletar:', resultado.lat, resultado.lng);
                        
                        if (destinoMarker) {
                            const group = L.featureGroup([origemMarker, destinoMarker]);
                            map.fitBounds(group.getBounds().pad(0.1));
                        } else {
                            map.setView([resultado.lat, resultado.lng], 15);
                        }
                        
                        mostrarNotificacao('Origem selecionada!', 'success');
                    });
                    
                    sugestoesOrigem.appendChild(item);
                });
                
                sugestoesOrigem.style.display = 'block';
            } else {
                sugestoesOrigem.style.display = 'none';
            }
        }, 300);
    });
    
    // Configurar autocompletar para destino
    const sugestoesDestino = criarContainerSugestoes(destinoInput);
    let timeoutDestino;
    
    destinoInput.addEventListener('input', function() {
        clearTimeout(timeoutDestino);
        const query = this.value;
        
        if (query.length < 3) {
            sugestoesDestino.style.display = 'none';
            return;
        }
        
        timeoutDestino = setTimeout(async () => {
            const resultados = await buscarLocalizacao(query);
            
            sugestoesDestino.innerHTML = '';
            
            if (resultados.length > 0) {
                resultados.forEach(resultado => {
                    const item = document.createElement('div');
                    item.style.cssText = `
                        padding: 10px;
                        cursor: pointer;
                        border-bottom: 1px solid #eee;
                        transition: background-color 0.2s;
                    `;
                    item.innerHTML = `
                        <i class="fas fa-map-marker" style="color: #28a745; margin-right: 8px;"></i>
                        ${resultado.nome}
                    `;
                    
                    item.addEventListener('mouseenter', () => {
                        item.style.backgroundColor = '#f8f9fa';
                    });
                    
                    item.addEventListener('mouseleave', () => {
                        item.style.backgroundColor = 'white';
                    });
                    
                    item.addEventListener('click', () => {
                        destinoInput.value = resultado.nome;
                        sugestoesDestino.style.display = 'none';
                        
                        if (destinoMarker) map.removeLayer(destinoMarker);
                        
                        destinoMarker = L.marker([resultado.lat, resultado.lng], {
                            icon: criarIcone('#28a745', 'map-marker')
                        }).addTo(map);
                        
                        destinoMarker.bindPopup(`<strong>🏁 Destino:</strong><br>${resultado.nome}`);
                        
                        // Salvar coordenadas nos campos ocultos
                        document.getElementById('destino_lat').value = resultado.lat;
                        document.getElementById('destino_lng').value = resultado.lng;
                        
                        console.log('Destino salvo via autocompletar:', resultado.lat, resultado.lng);
                        
                        if (origemMarker) {
                            const group = L.featureGroup([origemMarker, destinoMarker]);
                            map.fitBounds(group.getBounds().pad(0.1));
                        } else {
                            map.setView([resultado.lat, resultado.lng], 15);
                        }
                        
                        mostrarNotificacao('Destino selecionado!', 'success');
                    });
                    
                    sugestoesDestino.appendChild(item);
                });
                
                sugestoesDestino.style.display = 'block';
            } else {
                sugestoesDestino.style.display = 'none';
            }
        }, 300);
    });
    
    // Esconder sugestões ao clicar fora
    document.addEventListener('click', function(e) {
        if (!origemInput.contains(e.target) && !sugestoesOrigem.contains(e.target)) {
            sugestoesOrigem.style.display = 'none';
        }
        if (!destinoInput.contains(e.target) && !sugestoesDestino.contains(e.target)) {
            sugestoesDestino.style.display = 'none';
        }
    });
    
    console.log('Sistema de mapa inicializado com sucesso!');

    // Configuração do Flatpickr para data e hora
    flatpickr("#dataHora", {
        enableTime: true,
        dateFormat: "Y-m-d H:i",
        minDate: "today",
        time_24hr: true,
        locale: "pt",
        minuteIncrement: 5,
        static: true,
        defaultHour: 12,
        defaultMinute: 0
    });



    // Configuração do campo de duração
    document.getElementById('duracao').addEventListener('input', function(e) {
        // Remove caracteres não numéricos
        let value = this.value.replace(/[^0-9]/g, '');
        
        // Formata como HH:MM
        if (value.length > 2) {
            value = value.substring(0, 2) + ':' + value.substring(2, 4);
        }
        
        // Limita a 5 caracteres (HH:MM)
        if (value.length > 5) {
            value = value.substring(0, 5);
        }
        
        this.value = value;
    });

    // Validação do formato HH:MM
    document.getElementById('duracao').addEventListener('blur', function() {
        if (!/^([01]?[0-9]|2[0-3]):[0-5][0-9]$/.test(this.value)) {
            this.setCustomValidity("Por favor, insira uma duração válida no formato HH:MM (00:00 a 23:59)");
        } else {
            this.setCustomValidity("");
        }
    });




    // Função para navegação automática da matrícula
    document.querySelectorAll('.matricula-input').forEach((input, index, inputs) => {
        input.addEventListener('input', function() {
            this.value = this.value.toUpperCase();
            
            if (this.value.length === this.maxLength && index < inputs.length - 1) {
                inputs[index + 1].focus();
            }
        });
        
        input.addEventListener('keydown', function(e) {
            if (e.key === 'Backspace' && this.value.length === 0 && index > 0) {
                inputs[index - 1].focus();
            }
            
            if (e.key === 'ArrowLeft' && index > 0) {
                inputs[index - 1].focus();
                e.preventDefault();
            }
            
            if (e.key === 'ArrowRight' && index < inputs.length - 1) {
                inputs[index + 1].focus();
                e.preventDefault();
            }
        });
    });

    // Validar formulário para habilitar o botão
    const form = document.getElementById('travelForm');
    const publishBtn = document.getElementById('publishBtn');
    
    if (form && publishBtn) {
        form.addEventListener('input', function() {
            let allFilled = true;
            const inputs = form.querySelectorAll('input[required], select[required], textarea[required]');
            
            inputs.forEach(input => {
                if (!input.value.trim()) {
                    allFilled = false;
                }
            });
            
            publishBtn.disabled = !allFilled;
        });
    }
});
    // Configuração do Flatpickr para data e hora
    flatpickr("#dataHora", {
        enableTime: true,
        dateFormat: "Y-m-d H:i",
        minDate: "today",
        time_24hr: true,
        locale: "pt",
        minuteIncrement: 5,
        static: true,
        defaultHour: 12,
        defaultMinute: 0
    });

    // Função para navegação automática da matrícula
    document.querySelectorAll('.matricula-input').forEach((input, index, inputs) => {
        // Foco automático ao digitar
        input.addEventListener('input', function() {
            this.value = this.value.toUpperCase();
            
            // Mover para o próximo campo quando atingir o maxLength
            if (this.value.length === this.maxLength && index < inputs.length - 1) {
                inputs[index + 1].focus();
            }
        });
        
        // Navegação com teclado (backspace e setas)
        input.addEventListener('keydown', function(e) {
            // Backspace no campo vazio volta para o anterior
            if (e.key === 'Backspace' && this.value.length === 0 && index > 0) {
                inputs[index - 1].focus();
            }
            
            // Seta para esquerda
            if (e.key === 'ArrowLeft' && index > 0) {
                inputs[index - 1].focus();
                e.preventDefault();
            }
            
            // Seta para direita
            if (e.key === 'ArrowRight' && index < inputs.length - 1) {
                inputs[index + 1].focus();
                e.preventDefault();
            }
        });
    });

    // Validar formulário para habilitar o botão
    const form = document.getElementById('travelForm');
    const publishBtn = document.getElementById('publishBtn');
    
    form.addEventListener('input', function() {
        let allFilled = true;
        const inputs = form.querySelectorAll('input[required], select[required], textarea[required]');
        
        inputs.forEach(input => {
            if (!input.value.trim()) {
                allFilled = false;
            }
        });
        
        publishBtn.disabled = !allFilled;
    });


<?php if ($ultimoVeiculo): ?>
    // Funcionalidade para usar último veículo
    const btnUltimoVeiculo = document.getElementById('btnUltimoVeiculo');
    
    if (btnUltimoVeiculo) {
        // Inicializar tooltip do Bootstrap
        new bootstrap.Tooltip(btnUltimoVeiculo);
        
        btnUltimoVeiculo.addEventListener('click', function() {
            // Preencher os campos com os dados do último veículo
            document.getElementById('matricula1').value = '<?php echo $ultimoVeiculo['matricula1']; ?>';
            document.getElementById('matricula2').value = '<?php echo $ultimoVeiculo['matricula2']; ?>';
            document.getElementById('matricula3').value = '<?php echo $ultimoVeiculo['matricula3']; ?>';
            document.getElementById('marca').value = '<?php echo htmlspecialchars($ultimoVeiculo['marca'], ENT_QUOTES); ?>';
            document.getElementById('modelo').value = '<?php echo htmlspecialchars($ultimoVeiculo['modelo'], ENT_QUOTES); ?>';
            document.getElementById('lugares').value = '<?php echo $ultimoVeiculo['num_lugares']; ?>';
            
            // Animação visual
            this.innerHTML = '<i class="fas fa-check me-1"></i>Aplicado!';
            this.className = 'btn btn-sm btn-success ms-2';
            
            setTimeout(() => {
                this.innerHTML = '<i class="fas fa-history me-1"></i>Último veículo';
                this.className = 'btn btn-sm btn-outline-success ms-2';
            }, 2000);
            
            // Mostrar notificação
            mostrarNotificacao('Dados do último veículo aplicados!', 'success');
        });
    }
    
    // Função para mostrar notificações (se não existir)
    function mostrarNotificacao(mensagem, tipo = 'info') {
        const notificacao = document.createElement('div');
        notificacao.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 2000;
            padding: 12px 20px;
            border-radius: 8px;
            color: white;
            font-weight: 500;
            transform: translateX(400px);
            transition: transform 0.3s ease;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        `;
        
        const cores = {
            success: '#28a745',
            error: '#dc3545',
            info: '#17a2b8'
        };
        
        notificacao.style.backgroundColor = cores[tipo] || cores.info;
        notificacao.innerHTML = `<i class="fas fa-${tipo === 'success' ? 'check' : 'info'}-circle me-2"></i>${mensagem}`;
        
        document.body.appendChild(notificacao);
        
        setTimeout(() => {
            notificacao.style.transform = 'translateX(0)';
        }, 100);
        
        setTimeout(() => {
            notificacao.style.transform = 'translateX(400px)';
            setTimeout(() => document.body.removeChild(notificacao), 300);
        }, 3000);
    }
<?php endif; ?>
</script>

</body>
</html>