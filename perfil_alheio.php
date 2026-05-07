<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
include('abreconexao.php');
if (!$conn) {
    die("Erro na conexão com a base de dados: " . mysqli_connect_error());
}

session_start();
if (!isset($_SESSION['user_id'])) {
    die("Erro: Usuário não autenticado.");
}
$user1Id = $_SESSION['user_id'];
$query = "SELECT nome, num_tel, email, foto, NIF FROM Utilizador WHERE id = ?";
$stmt = $conn->prepare($query);
if (!$stmt) {
    die("Erro ao preparar a consulta: " . $conn->error);
}
$stmt->bind_param('i', $user1Id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    die("Erro: Usuário não encontrado.");
}
$user1 = $result->fetch_assoc();

$userName = $user1['nome'];

$stmt->close();
// Debug: Show what we're receiving
// echo "DEBUG - GET data: "; print_r($_GET); echo "<br>";
// echo "DEBUG - ID received: " . ($_GET['id'] ?? 'NOT SET') . "<br>";

// Check if user ID is provided
if (!isset($_GET['id']) || empty($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Erro: ID do utilizador não fornecido ou inválido. ID recebido: " . ($_GET['id'] ?? 'NENHUM'));
}

$userId = intval($_GET['id']);
// echo "DEBUG - Processed userId: " . $userId . "<br>";

// Fetch user data
$query = "SELECT nome, num_tel, email, foto, NIF FROM Utilizador WHERE id = ?";
$stmt = $conn->prepare($query);
if (!$stmt) {
    die("Erro ao preparar a consulta: " . $conn->error);
}
$stmt->bind_param('i', $userId);
if (!$stmt->execute()) {
    die("Erro ao executar a consulta: " . $stmt->error);
}
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    die("Erro: Utilizador não encontrado. ID procurado: " . $userId);
}
$user = $result->fetch_assoc();

// Debug: Show what user data we got
// echo "DEBUG - User data: "; print_r($user); echo "<br>";

// Optional: Get user's trip statistics
$tripStatsQuery = "SELECT 
    COUNT(*) as total_trips,
    COUNT(CASE WHEN data_partida >= CURDATE() THEN 1 END) as upcoming_trips
    FROM Viagem 
    WHERE condutor_id = ?";
$tripStmt = $conn->prepare($tripStatsQuery);
$tripStmt->bind_param('i', $userId);
$tripStmt->execute();
$tripStats = $tripStmt->get_result()->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perfil do Utilizador - <?php echo htmlspecialchars($user['nome']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">

    <style>
        body {
            font-family: 'Arial', sans-serif;
            background-color: #f4f4f4;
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

        h2 {
            color: #2E8B57;
            font-weight: bold;
        }

        .profile-card {
            background-color: #ffffff;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
        }

        .stats-card {
            background-color: #ffffff;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
            border-left: 4px solid #2E8B57;
        }

        .profile-card .form-label {
            font-weight: bold;
            color: #2E8B57;
            margin-bottom: 5px;
        }

        .profile-info {
            background-color: #f8f9fa;
            padding: 12px 15px;
            border-radius: 8px;
            border-left: 3px solid #2E8B57;
            margin-bottom: 15px;
            font-size: 1.1rem;
        }

        .btn-back {
            background-color: transparent;
            border: 1px solid #2E8B57;
            color: #2E8B57;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: bold;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-back:hover {
            background-color: #2E8B57;
            color: white;
            transform: translateY(-2px);
        }

        .btn-contact {
            background-color: #17a2b8;
            border-color: #17a2b8;
            color: white;
            padding: 10px 25px;
            font-weight: bold;
            transition: all 0.3s ease;
        }

        .btn-contact:hover {
            background-color: #138496;
            border-color: #138496;
            color: white;
            transform: translateY(-2px);
        }

        .profile-img-container {
            position: relative;
            width: 160px;
            height: 160px;
            margin: 0 auto 20px;
        }

        .profile-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 50%;
            border: 4px solid #2E8B57;
            transition: all 0.3s ease;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }

        .profile-img:hover {
            transform: scale(1.03);
            box-shadow: 0 6px 12px rgba(0,0,0,0.15);
        }

        .footer {
            background-color: #333;
            color: #fff;
            padding: 20px 0;
            margin-top: 40px;
        }

        .field-icon {
            color: #2E8B57;
            margin-right: 8px;
            width: 20px;
        }

        .stat-item {
            text-align: center;
            padding: 15px;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: #2E8B57;
            display: block;
        }

        .stat-label {
            color: #666;
            font-size: 0.9rem;
            margin-top: 5px;
        }

        .rating-stars {
            color: #ffc107;
            font-size: 1.2rem;
        }

        .user-badge {
            background-color: #2E8B57;
            color: white;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            display: inline-block;
            margin-top: 10px;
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

<!-- Conteúdo Principal -->
<div class="container mt-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-user me-2"></i>Perfil do Utilizador</h2>
        <button onclick="goBack()" class="btn btn-back">
            <i class="fas fa-arrow-left"></i> Voltar
        </button>
    </div>

    <div class="row justify-content-center">
        <!-- Profile Information Card -->
        <div class="col-md-8 profile-card">
            <!-- Profile Photo Section -->
            <div class="text-center mb-4">
                <div class="profile-img-container">
                    <img src="<?php echo !empty($user['foto']) ? 'data:image/jpeg;base64,' . base64_encode($user['foto']) : 'imagens/placeholder.jpg'; ?>" 
                        alt="Foto de Perfil" 
                        class="profile-img">
                </div>
                <h3 class="text-center" style="color: #2E8B57;"><?php echo htmlspecialchars($user['nome']); ?></h3>
                <div class="user-badge">
                    <i class="fas fa-car"></i> Condutor EcoRide
                </div>
            </div>

            <!-- User Details Section -->
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">
                        <i class="fas fa-user field-icon"></i>Nome:
                    </label>
                    <div class="profile-info">
                        <?php echo htmlspecialchars($user['nome']); ?>
                    </div>
                </div>
                
                <div class="col-md-6 mb-3">
                    <label class="form-label">
                        <i class="fas fa-phone field-icon"></i>Contacto:
                    </label>
                    <div class="profile-info">
                        <?php echo htmlspecialchars($user['num_tel']); ?>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-12 mb-3">
                    <label class="form-label">
                        <i class="fas fa-envelope field-icon"></i>Email:
                    </label>
                    <div class="profile-info">
                        <?php echo htmlspecialchars($user['email']); ?>
                    </div>
                </div>
            </div>

            <!-- Contact Button -->
            <div class="text-center mt-4">
                <a href="mailto:<?php echo htmlspecialchars($user['email']); ?>" class="btn btn-contact">
                    <i class="fas fa-envelope"></i> Contactar Utilizador
                </a>
            </div>
        </div>
    </div>

    <!-- Statistics Card -->
    <div class="row justify-content-center mt-4">
        <div class="col-md-8 stats-card">
            <h4 class="text-center mb-4" style="color: #2E8B57;">
                <i class="fas fa-chart-bar"></i> Estatísticas do Condutor
            </h4>
            <div class="row">
                <div class="col-md-6 stat-item">
                    <span class="stat-number"><?php echo $tripStats['total_trips'] ?? 0; ?></span>
                    <div class="stat-label">Viagens Realizadas</div>
                </div>
                <div class="col-md-6 stat-item">
                    <span class="stat-number"><?php echo $tripStats['upcoming_trips'] ?? 0; ?></span>
                    <div class="stat-label">Viagens Futuras</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Footer -->
<footer class="footer">
    <div class="container text-center">
        <p>&copy; 2025 EcoRide. Todos os direitos reservados.</p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Function to go back to the previous page
    function goBack() {
        window.history.back();
    }
</script>
</body>
</html>