<?php
session_start();
include('abreconexao.php');

// Função para verificar caracteres especiais
function containsSpecialChars($string) {
    return preg_match('/[\'^£$%&*()}":;{#~?><>,|=_+¬-]/', $string);
}

// Função para limpar dados
function limparDados($data) {
    return htmlspecialchars(trim($data));
}

// Inicializar variáveis para os valores do formulário
$nome = '';
$email = '';
$nif = '';
$telemovel = '';
$ano = '';

// Recuperar valores da sessão se existirem (após um erro)
if (isset($_SESSION['form_data'])) {
    $nome = $_SESSION['form_data']['nome'] ?? '';
    $email = $_SESSION['form_data']['email'] ?? '';
    $nif = $_SESSION['form_data']['nif'] ?? '';
    $telemovel = $_SESSION['form_data']['telemovel'] ?? '';
    $ano = $_SESSION['form_data']['ano'] ?? '';
    
    // Limpar os dados da sessão após recuperá-los
    unset($_SESSION['form_data']);
}

// Processar o formulário quando enviado
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $erro = false;
    
    // Armazenar os dados do formulário para recuperação em caso de erro
    $_SESSION['form_data'] = [
        'nome' => $_POST['nome'] ?? '',
        'email' => $_POST['email'] ?? '',
        'nif' => $_POST['nif'] ?? '',
        'telemovel' => $_POST['telemovel'] ?? '',
        'ano' => $_POST['ano'] ?? ''
    ];
    
    // Validar cada campo
    $campos = ['nome', 'email', 'senha', 'nif', 'telemovel', 'ano'];
    foreach ($campos as $campo) {
        if (!isset($_POST[$campo]) || empty($_POST[$campo])) {
            $_SESSION['error_message'] = "Por favor, preencha todos os campos obrigatórios";
            $erro = true;
            break;
        }
    }

    if (!$erro) {
        // Verificar caracteres especiais nos campos de texto
        $camposTexto = ['nome', 'email', 'senha'];
        foreach ($camposTexto as $campo) {
            if (containsSpecialChars($_POST[$campo])) {
                $_SESSION['error_message'] = "Por favor, não utilize caracteres especiais no campo " . ucfirst($campo);
                $erro = true;
                break;
            }
        }
    }

    if (!$erro && !filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
        $_SESSION['error_message'] = "Por favor, insira um email válido";
        $erro = true;
    }

    if (!$erro && ($_POST['nif'] < 100000000 || $_POST['nif'] > 999999999)) {
        $_SESSION['error_message'] = "NIF inválido. Deve ter 9 dígitos";
        $erro = true;
    }

    if (!$erro && ($_POST['telemovel'] < 100000000 || $_POST['telemovel'] > 999999999)) {
        $_SESSION['error_message'] = "Número de telemóvel inválido. Deve ter 9 dígitos";
        $erro = true;
    }

    if (!$erro && ($_POST['ano'] < 1900 || $_POST['ano'] > 2017)) {
        $_SESSION['error_message'] = "Ano de nascimento inválido";
        $erro = true;
    }

    // Validar a imagem se foi enviada
    if (!$erro && isset($_FILES['imagem']) && $_FILES['imagem']['error'] == 0) {
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
        $fileInfo = finfo_open(FILEINFO_MIME_TYPE);
        $detectedType = finfo_file($fileInfo, $_FILES['imagem']['tmp_name']);
        finfo_close($fileInfo);

        if (!in_array($detectedType, $allowedTypes)) {
            $_SESSION['error_message'] = "Tipo de arquivo não permitido. Apenas imagens JPEG, PNG ou GIF são aceites";
            $erro = true;
        }
    }

    if (!$erro) {
        // Limpar e preparar os dados
        $nome = limparDados($_POST['nome']);
        $email = limparDados($_POST['email']);
        $senha = $_POST['senha']; // Não limpar para não interferir com o hash
        $nif = limparDados($_POST['nif']);
        $telemovel = limparDados($_POST['telemovel']);

        // Verificar se o email já existe
        $stmt = $conn->prepare("SELECT email FROM Utilizador WHERE email = ?");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $_SESSION['error_message'] = "Este email já está registado.";
            $erro = true;
        }
        $stmt->close();
    }

    if (!$erro) {
        // Hash da senha
        $senha_hash = password_hash($senha, PASSWORD_BCRYPT);

        // Processar a imagem (se enviada)
        $foto = null;
        if (!empty($_FILES['imagem']['tmp_name'])) {
            $foto = file_get_contents($_FILES['imagem']['tmp_name']);
        }

        // Inserir os dados na BD
        $stmt = $conn->prepare("INSERT INTO Utilizador (nome, num_tel, email, passwd, NIF, foto) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param('sissss', $nome, $telemovel, $email, $senha_hash, $nif, $foto);

        if ($stmt->execute()) {
            // Limpar os dados do formulário da sessão após sucesso
            unset($_SESSION['form_data']);
            
            $_SESSION['user_id'] = $stmt->insert_id;

            // Adicionar aqui o código para definir o cookie (como no login.php)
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

            header('Location: landingPage.php');
            exit;
        } else {
            $_SESSION['error_message'] = "Erro no registo: " . $conn->error;
            $erro = true;
        }

        $stmt->close();
        $conn->close();
    }
    
    // Se chegou aqui com erro, redireciona de volta para a página de registro
    if ($erro) {
        header('Location: registar.php');
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registo - EcoRide</title>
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

        .container {
            margin-top: 40px;
            margin-bottom: 40px;
        }

        .registration-container {
            background-color: white;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            padding: 0;
            max-width: 800px;
            margin: 0 auto;
        }

        .form-header {
            background: linear-gradient(to right, #2E8B57, #5cb85c);
            padding: 25px;
            color: white;
            text-align: center;
        }

        .form-header h2 {
            margin: 0;
            font-weight: bold;
            font-size: 28px;
        }

        .form-content {
            padding: 30px;
        }

        .form-group {
            margin-bottom: 20px;
            position: relative;
        }

        .form-label {
            font-weight: 600;
            color: #2E8B57;
            margin-bottom: 8px;
            display: block;
        }

        .form-control {
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 12px 12px 12px 40px;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            border-color: #2E8B57;
            box-shadow: 0 0 0 0.2rem rgba(46, 139, 87, 0.25);
        }

        .input-icon {
            position: absolute;
            top: 48px;
            left: 15px;
            color: #2E8B57;
        }

        .btn-custom {
            background-color: #2E8B57;
            color: white;
            border: none;
            border-radius: 50px;
            padding: 12px 30px;
            font-size: 16px;
            font-weight: bold;
            width: 100%;
            margin-top: 15px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 6px rgba(50, 50, 93, 0.11), 0 1px 3px rgba(0, 0, 0, 0.08);
        }

        .btn-custom:hover {
            background-color: #228B22;
            transform: translateY(-2px);
            box-shadow: 0 7px 14px rgba(50, 50, 93, 0.1), 0 3px 6px rgba(0, 0, 0, 0.08);
        }

        .profile-pic-preview {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            margin: 0 auto 15px;
            display: block;
            border: 3px solid #2E8B57;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        .upload-btn-wrapper {
            position: relative;
            overflow: hidden;
            display: inline-block;
            width: 100%;
            text-align: center;
        }

        .btn-upload {
            border: 2px dashed #2E8B57;
            color: #2E8B57;
            background-color: white;
            padding: 10px 15px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: bold;
            width: 100%;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-upload:hover {
            background-color: rgba(46, 139, 87, 0.1);
        }

        .upload-btn-wrapper input[type=file] {
            font-size: 100px;
            position: absolute;
            left: 0;
            top: 0;
            opacity: 0;
            cursor: pointer;
            width: 100%;
            height: 100%;
        }

        .login-link {
            text-align: center;
            margin-top: 20px;
            font-size: 15px;
        }

        .login-link a {
            color: #2E8B57;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .login-link a:hover {
            color: #228B22;
            text-decoration: underline;
        }

        .form-row {
            display: flex;
            flex-wrap: wrap;
            margin-right: -15px;
            margin-left: -15px;
        }

        .form-col {
            flex: 0 0 50%;
            max-width: 50%;
            padding-right: 15px;
            padding-left: 15px;
            box-sizing: border-box;
        }

        .alert {
            margin-bottom: 20px;
            border-radius: 8px;
        }

        @media (max-width: 768px) {
            .form-col {
                flex: 0 0 100%;
                max-width: 100%;
            }
            
            .form-content {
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
        <div class="registration-container">
            <div class="form-header">
                <h2><i class="fas fa-user-plus me-2"></i>Junte-se à EcoRide</h2>
            </div>
            <div class="form-content">
                <?php if (isset($_SESSION['error_message'])): ?>
                <div class="alert alert-danger" role="alert">
                    <?php 
                        echo $_SESSION['error_message']; 
                        unset($_SESSION['error_message']);
                    ?>
                </div>
                <?php endif; ?>

                <form action="registar.php" method="POST" enctype="multipart/form-data">
                    <div class="text-center mb-4">
                        <img src="imagens/placeholder.jpg" alt="Foto de Perfil" class="profile-pic-preview" id="profile-pic-preview">
                        <div class="upload-btn-wrapper">
                            <button class="btn-upload" type="button">
                                <i class="fas fa-camera me-2"></i>Selecionar foto de perfil
                            </button>
                            <input type="file" id="imagem" name="imagem" accept="image/*" onchange="previewImage()">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-col">
                            <div class="form-group">
                                <label for="nome" class="form-label">Nome Completo</label>
                                <i class="fas fa-user input-icon"></i>
                                <input type="text" id="nome" name="nome" class="form-control" value="<?php echo $nome; ?>" required>
                            </div>
                        </div>
                        <div class="form-col">
                            <div class="form-group">
                                <label for="ano" class="form-label">Ano de Nascimento</label>
                                <i class="fas fa-calendar-alt input-icon"></i>
                                <input type="number" id="ano" name="ano" class="form-control" min="1900" max="2017" value="<?php echo $ano; ?>" required>
                            </div>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-col">
                            <div class="form-group">
                                <label for="email" class="form-label">Email</label>
                                <i class="fas fa-envelope input-icon"></i>
                                <input type="email" id="email" name="email" class="form-control" value="<?php echo $email; ?>" required>
                            </div>
                        </div>
                        <div class="form-col">
                            <div class="form-group">
                                <label for="senha" class="form-label">Senha</label>
                                <i class="fas fa-lock input-icon"></i>
                                <input type="password" id="senha" name="senha" class="form-control" required>
                            </div>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-col">
                            <div class="form-group">
                                <label for="nif" class="form-label">NIF</label>
                                <i class="fas fa-id-card input-icon"></i>
                                <input type="number" id="nif" name="nif" class="form-control" min="100000000" max="999999999" value="<?php echo $nif; ?>" required>
                            </div>
                        </div>
                        <div class="form-col">
                            <div class="form-group">
                                <label for="telemovel" class="form-label">Número de Telemóvel</label>
                                <i class="fas fa-phone input-icon"></i>
                                <input type="number" id="telemovel" name="telemovel" class="form-control" min="100000000" max="999999999" value="<?php echo $telemovel; ?>" required>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-custom">
                        <i class="fas fa-user-check me-2"></i>Concluir Registo
                    </button>
                </form>

                <div class="login-link">
                    Já tem uma conta? <a href="login.php">Entrar</a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function previewImage() {
            const file = document.getElementById('imagem').files[0];
            const preview = document.getElementById('profile-pic-preview');
            
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.src = e.target.result;
                }
                reader.readAsDataURL(file);
            } else {
                preview.src = "imagens/profile-placeholder.jpg";
            }
        }
    </script>
</body>
</html>