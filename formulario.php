<?php

session_start();
include('abreconexao.php');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Função para limpar os dados
    function limparDados($data) {
        return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
    }

    // Recebendo e limpando os dados do formulário
    $nome = limparDados($_POST['nome']);
    $ano = limparDados($_POST['ano']);
    $email = limparDados($_POST['email']);
    $senha = limparDados($_POST['senha']);
    $nif = limparDados($_POST['nif']);
    $telemovel = limparDados($_POST['telemovel']);

    // Verificar se o e-mail já está registrado
    $query = "SELECT * FROM Utilizador WHERE email = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        echo "E-mail já registado.";
        exit;
    }

    // Armazenando a senha de forma segura
    $hashed_password = password_hash($senha, PASSWORD_BCRYPT);

    // Verificar se uma imagem foi enviada
    $foto = NULL;
    if (isset($_FILES['imagem']) && $_FILES['imagem']['error'] === UPLOAD_ERR_OK) {
        $foto = file_get_contents($_FILES['imagem']['tmp_name']);
    }

    // Inserindo os dados na base de dados
    $query = "INSERT INTO Utilizador (nome, num_tel, email, passwd, NIF, foto) VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($query);
    $stmt->bind_param('sisssb', $nome, $telemovel, $email, $hashed_password, $nif, $foto);
    $stmt->send_long_data(5, $foto);

    if ($stmt->execute()) {
        // Get the ID of the newly inserted user
        $user_id = $conn->insert_id;
    
        // Save user ID in session
        $_SESSION['user_id'] = $user_id;
    
        echo "Registo efetuado com sucesso.";
        header('Location: perfil.php'); // Redirect to the profile page
        exit;
    } else {
        echo "Erro ao registar: " . $stmt->error;
    }

    // Fechar a conexão
    $stmt->close();
    $conn->close();
}
?>
