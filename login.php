<?php
session_start();
include('abreconexao.php');

// Função para verificar caracteres especiais
function containsSpecialChars($string) {
    return preg_match('/[\'^£$%&*()}:;"{><>,|=_+¬-]/', $string);
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'];
    $senha = $_POST['senha'];

    // Verificar se os campos estão preenchidos e não contêm caracteres especiais
    if (empty($email) || empty($senha)) {
        $error = 'Preencha todos os campos';
    } elseif (containsSpecialChars($email) || containsSpecialChars($senha)) {
        $error = 'Não utilize caracteres especiais nos campos';
    } else {
        // Preparar e executar a consulta
        $stmt = $conn->prepare("SELECT * FROM Utilizador WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();

            // Verificar a senha encriptada
            if (password_verify($senha, $row['passwd'])) {
                $_SESSION['user_id'] = $row['id'];
                
                // Configurar o cookie com parâmetros seguros
                setcookie(
                    "user_email", 
                    $email, 
                    [
                        'expires' => time() + (86400 * 30),
                        'path' => '/',
                        'domain' => '',
                        'secure' => true,
                        'httponly' => true,
                        'samesite' => 'Strict'
                    ]
                );
                
                // Redirecionar com JavaScript para garantir que o cookie seja definido
                echo '<script>
                        window.location.href = "landingPage.php";
                      </script>';
                exit();
            } else {
                $error = 'Password incorreta';
            }
        } else {
            $error = 'Utilizador não encontrado';
        }

        $stmt->close();
        $conn->close();
    }
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - EcoRide</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">

    <style>
        body {
            font-family: 'Arial', sans-serif;
            background-color: #f4f4f4;
            color: #333;
            padding-bottom: 50px;
        }

        .navbar-custom {
            background-color: #2E8B57;
            padding: 10px 20px;
        }

        .navbar-custom .navbar-brand img {
            height: 50px;
            transition: transform 0.3s ease;
        }

        .navbar-custom .navbar-brand:hover img {
            transform: scale(1.05);
        }

        .login-container {
            max-width: 480px;
            margin: 80px auto;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            background-color: white;
            position: relative;
            overflow: hidden;
        }

        .login-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
            background: linear-gradient(to right, #2E8B57, #5cb85c);
        }

        h2 {
            color: #2E8B57;
            font-weight: bold;
            margin-bottom: 25px;
            text-align: center;
            font-size: 28px;
        }

        .form-label {
            font-weight: 600;
            color: #555;
            margin-bottom: 8px;
        }

        .form-control {
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 12px;
            transition: all 0.3s ease;
            box-shadow: none;
        }

        .form-control:focus {
            border-color: #2E8B57;
            box-shadow: 0 0 0 0.2rem rgba(46, 139, 87, 0.25);
        }

        .input-group {
            position: relative;
            margin-bottom: 20px;
        }

        .input-icon {
            position: absolute;
            top: 50%;
            left: 15px;
            transform: translateY(-50%);
            color: #2E8B57;
            z-index: 10;
        }

        .icon-input {
            padding-left: 45px;
        }

        .btn-custom {
            background-color: #2E8B57;
            color: white;
            border: none;
            border-radius: 50px;
            padding: 12px 25px;
            font-size: 16px;
            font-weight: bold;
            letter-spacing: 0.5px;
            width: 100%;
            margin-top: 10px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 6px rgba(50, 50, 93, 0.11), 0 1px 3px rgba(0, 0, 0, 0.08);
        }

        .btn-custom:hover {
            background-color: #228B22;
            transform: translateY(-2px);
            box-shadow: 0 7px 14px rgba(50, 50, 93, 0.1), 0 3px 6px rgba(0, 0, 0, 0.08);
        }

        .error-message {
            color: #dc3545;
            background-color: rgba(220, 53, 69, 0.1);
            padding: 10px;
            border-radius: 5px;
            margin-top: 15px;
            font-weight: 500;
            text-align: center;
            border-left: 4px solid #dc3545;
        }

        .register-link {
            text-align: center;
            margin-top: 25px;
            font-size: 15px;
        }

        .register-link a {
            color: #2E8B57;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .register-link a:hover {
            color: #228B22;
            text-decoration: underline;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .password-toggle {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #6c757d;
            z-index: 10;
        }

        .password-toggle:hover {
            color: #2E8B57;
        }

        @media (max-width: 576px) {
            .login-container {
                margin: 40px 15px;
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <!-- Barra de Navegação -->
    <nav class="navbar navbar-expand-lg navbar-custom">
        <div class="container-fluid">
            <a class="navbar-brand" href="landingPage.php">
                <img src="imagens/ecocar6.png" alt="EcoRide Logo">
            </a>
        </div>
    </nav>

    <!-- Conteúdo Principal -->
    <div class="container">
        <div class="login-container">
            <h2>Bem-vindo à EcoRide</h2>
            <form action="login.php" method="POST">
                <div class="form-group">
                    <label for="email" class="form-label">Email:</label>
                    <div class="input-group">
                        <span class="input-icon">
                            <i class="fas fa-envelope"></i>
                        </span>
                        <input type="email" id="email" name="email" class="form-control icon-input" placeholder="Insira o seu email" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="senha" class="form-label">Password:</label>
                    <div class="input-group">
                        <span class="input-icon">
                            <i class="fas fa-lock"></i>
                        </span>
                        <input type="password" id="senha" name="senha" class="form-control icon-input" placeholder="Insira a sua password" required>
                        <span class="password-toggle" onclick="togglePassword()">
                            <i class="fas fa-eye" id="toggleIcon"></i>
                        </span>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-custom">
                    <i class="fas fa-sign-in-alt me-2"></i>Entrar
                </button>
                
                <?php if (!empty($error)) { ?>
                    <div class="error-message">
                        <i class="fas fa-exclamation-circle me-2"></i>
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php } ?>
            </form>
            
            <div class="register-link">
                Ainda não tem conta? <a href="registar.php">Registe-se aqui</a>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function togglePassword() {
            const passwordInput = document.getElementById('senha');
            const toggleIcon = document.getElementById('toggleIcon');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.classList.remove('fa-eye');
                toggleIcon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                toggleIcon.classList.remove('fa-eye-slash');
                toggleIcon.classList.add('fa-eye');
            }
        }
    </script>
</body>
</html>