<?php
include('abreconexao.php');
if (!$conn) {
    die("Erro na conexão com a base de dados: " . mysqli_connect_error());
}

// Fetch user data (assuming user ID is stored in a session)
session_start();
if (!isset($_SESSION['user_id'])) {
    die("Erro: Usuário não autenticado.");
}
$userId = $_SESSION['user_id']; // Replace with actual session variable
$query = "SELECT nome, num_tel, email, foto, NIF FROM Utilizador WHERE id = ?";
$stmt = $conn->prepare($query);
if (!$stmt) {
    die("Erro ao preparar a consulta: " . $conn->error);
}
$stmt->bind_param('i', $userId);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    die("Erro: Usuário não encontrado.");
}
$user = $result->fetch_assoc();

$userName = $user['nome'];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nome = htmlspecialchars(trim($_POST['nome']), ENT_QUOTES, 'UTF-8');
    $telemovel = htmlspecialchars(trim($_POST['telemovel']), ENT_QUOTES, 'UTF-8');
    $senha = !empty($_POST['senha']) ? password_hash($_POST['senha'], PASSWORD_BCRYPT) : null;
    
    // Check if a new image is uploaded
    $foto = null;
    $updateFoto = false;
    if (isset($_FILES['imagem']) && $_FILES['imagem']['error'] === UPLOAD_ERR_OK) {
        $foto = file_get_contents($_FILES['imagem']['tmp_name']);
        $updateFoto = true;
    }

    // Update query
    if ($updateFoto) {
        // Update all fields including the photo
        $updateQuery = "UPDATE Utilizador SET nome = ?, num_tel = ?, passwd = IFNULL(?, passwd), foto = ? WHERE id = ?";
        $stmt = $conn->prepare($updateQuery);
        $stmt->bind_param('ssbsi', $nome, $telemovel, $senha, $foto, $userId);
    } else {
        // Update all fields except the photo
        $updateQuery = "UPDATE Utilizador SET nome = ?, num_tel = ?, passwd = IFNULL(?, passwd) WHERE id = ?";
        $stmt = $conn->prepare($updateQuery);
        $stmt->bind_param('sssi', $nome, $telemovel, $senha, $userId);
    }

    if ($stmt->execute()) {
        // echo "<script>alert('Perfil atualizado com sucesso!');</script>";
        header("Refresh:0");
    } else {
        echo "<script>alert('Erro ao atualizar o perfil.');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alteração de Perfil</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <link href="notificacoes.css" rel="stylesheet">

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

        .profile-form {
            background-color: #ffffff;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            margin-bottom: 40px;
        }

        .profile-form .form-label {
            font-weight: bold;
            color: #2E8B57;
        }

        .profile-form .btn-primary {
            background-color: #2E8B57;
            border-color: #2E8B57;
            padding: 10px 25px;
            font-weight: bold;
            transition: all 0.3s ease;
        }

        .profile-form .btn-primary:hover {
            background-color: #228B22;
            border-color: #228B22;
            transform: translateY(-2px);
        }

        .btn-danger {
            padding: 10px 25px;
            font-weight: bold;
            transition: all 0.3s ease;
        }

        .btn-danger:hover {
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

        .img-upload-btn {
            display: block;
            width: 100%;
            margin-top: 10px;
            font-size: 0.9rem;
            color: #2E8B57;
            cursor: pointer;
            text-align: center;
        }

        .form-control {
            padding: 10px;
            border-radius: 8px;
            border: 1px solid #ddd;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            border-color: #2E8B57;
            box-shadow: 0 0 0 0.2rem rgba(46, 139, 87, 0.25);
        }

        .form-control:disabled {
            background-color: #f8f8f8;
            color: #666;
        }

        .footer {
            background-color: #333;
            color: #fff;
            padding: 20px 0;
            margin-top: 40px;
        }

        .btn-action-row {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            margin-top: 25px;
        }

        .btn-back {
            border: 1px solid #ddd;
            color: #555;
            transition: all 0.3s ease;
        }

        .btn-back:hover {
            background-color: #f8f8f8;
            color: #333;
            transform: translateY(-2px);
        }

        .field-icon {
            color: #2E8B57;
            margin-right: 8px;
            width: 20px;
        }

        @media (max-width: 768px) {
            .profile-img-container {
                width: 120px;
                height: 120px;
            }
            
            .profile-form {
                padding: 20px;
            }
            
            .btn-action-row {
                flex-direction: column;
            }
            
            .btn-action-row .btn {
                margin-bottom: 10px;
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
    <h2 class="text-center mb-4">Alteração de Perfil</h2>

    <div class="row justify-content-center">
        <div class="col-md-8 profile-form">
            <form action="" method="POST" enctype="multipart/form-data">
                <!-- Profile Photo Section -->
                <div class="text-center mb-4">
                    <div class="profile-img-container">
                        <img src="<?php echo !empty($user['foto']) ? 'data:image/jpeg;base64,' . base64_encode($user['foto']) : 'imagens/placeholder.jpg'; ?>" 
                            alt="Foto de Perfil" 
                            class="profile-img">
                    </div>
                    <label for="imagem" class="img-upload-btn">
                        <i class="fas fa-camera"></i> Alterar Foto
                    </label>
                    <input type="file" id="imagem" name="imagem" class="form-control d-none" accept="image/*">
                </div>

                <!-- User Details Section -->
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="nome" class="form-label">
                            <i class="fas fa-user field-icon"></i>Nome:
                        </label>
                        <input type="text" id="nome" name="nome" class="form-control" value="<?php echo $user['nome']; ?>" required>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="telemovel" class="form-label">
                            <i class="fas fa-phone field-icon"></i>Número de Telemóvel:
                        </label>
                        <input type="text" id="telemovel" name="telemovel" class="form-control" value="<?php echo $user['num_tel']; ?>" required>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="email" class="form-label">
                            <i class="fas fa-envelope field-icon"></i>Email:
                        </label>
                        <input type="email" id="email" name="email" class="form-control" value="<?php echo $user['email']; ?>" disabled>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="nif" class="form-label">
                            <i class="fas fa-id-card field-icon"></i>NIF:
                        </label>
                        <input type="text" id="nif" name="nif" class="form-control" value="<?php echo $user['NIF']; ?>" disabled>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="senha" class="form-label">
                        <i class="fas fa-lock field-icon"></i>Nova Senha:
                    </label>
                    <input type="password" id="senha" name="senha" class="form-control" placeholder="Deixe em branco para não alterar">
                </div>

                <!-- Action Buttons -->
                <div class="btn-action-row">
                    <div>
                        <button type="button" onclick="goBack()" class="btn btn-back">
                            <i class="fas fa-arrow-left"></i> Voltar
                        </button>
                    </div>
                    <div class="d-flex gap-3">
                        <a href="logout.php" class="btn btn-danger">
                            <i class="fas fa-sign-out-alt"></i> Terminar Sessão
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Atualizar Perfil
                        </button>
                    </div>
                </div>
            </form>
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
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<!-- ////////// Trip State Updater ////////// -->
<script src="javascript/trip_state_updater.js"></script>
<!-- ////////// Notifications system ////////// -->
<script src="javascript/notifications.js"></script>
<script>
    // JavaScript to handle custom file input
    document.querySelector('.img-upload-btn').addEventListener('click', function() {
        document.getElementById('imagem').click();
    });
    
    document.getElementById('imagem').addEventListener('change', function() {
        if (this.files && this.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                document.querySelector('.profile-img').src = e.target.result;
            };
            reader.readAsDataURL(this.files[0]);
        }
    });
    
    // Function to go back to the previous page
    function goBack() {
        window.history.back();
    }
</script>
</body>
</html>