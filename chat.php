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
$conn->close();
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat - EcoRide</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css" rel="stylesheet">
    <link href="notificacoes.css" rel="stylesheet">

    <style>
        body {
            font-family: 'Arial', sans-serif;
            background-color: #f4f4f4;
            color: #333;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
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

        .chat-container {
            background-color: #ffffff;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            max-width: 800px;
            margin: 0 auto;
            height: 600px;
            display: flex;
            flex-direction: column;
        }

        .chat-header {
            background-color: #2E8B57;
            color: white;
            padding: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .user-label {
            font-weight: bold;
            margin: 0 10px;
        }


        .profile-photo {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            border: 3px solid white;
            object-fit: cover;
            box-shadow: 0 2px 8px rgba(0,0,0,0.2);
        }

        .chat-arrow {
            font-size: 24px;
            color: white;
            font-weight: bold;
        }

        .chat-box {
            flex: 1;
            padding: 20px;
            overflow-y: auto;
            background-color: #fafafa;
            max-height: 400px;
        }

        .message-container {
            display: flex;
            margin-bottom: 15px;
            align-items: flex-end;
        }

        .message {
            padding: 12px 16px;
            border-radius: 18px;
            max-width: 70%;
            font-size: 14px;
            line-height: 1.4;
            word-wrap: break-word;
            position: relative;
        }

        .sent {
            background-color: #2E8B57;
            color: white;
            margin-left: auto;
            border-bottom-right-radius: 4px;
        }

        .received {
            background-color: #e9ecef;
            color: #333;
            margin-right: auto;
            border-bottom-left-radius: 4px;
        }

        .timestamp {
            font-size: 10px;
            opacity: 0.7;
            margin-top: 4px;
            text-align: right;
        }

        .sent .timestamp {
            color: rgba(255,255,255,0.8);
        }

        .received .timestamp {
            color: #666;
            text-align: left;
        }

        .chat-input-container {
            padding: 20px;
            background-color: white;
            border-top: 1px solid #e0e0e0;
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .chat-input {
            flex: 1;
            padding: 12px 16px;
            border: 1px solid #ddd;
            border-radius: 25px;
            font-size: 14px;
            outline: none;
            transition: all 0.3s ease;
        }

        .chat-input:focus {
            border-color: #2E8B57;
            box-shadow: 0 0 0 0.2rem rgba(46, 139, 87, 0.25);
        }

        .send-btn {
            background-color: #2E8B57;
            border: none;
            color: white;
            width: 45px;
            height: 45px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 16px;
        }

        .send-btn:hover {
            background-color: #228B22;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.2);
        }

        .back-btn {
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

        .back-btn:hover {
            background-color: #2E8B57;
            color: white;
            transform: translateY(-2px);
        }

        .footer {
            background-color: #333;
            color: #fff;
            padding: 20px 0;
            margin-top: auto;
        }

        .chat-box::-webkit-scrollbar {
            width: 6px;
        }

        .chat-box::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 3px;
        }

        .chat-box::-webkit-scrollbar-thumb {
            background: #2E8B57;
            border-radius: 3px;
        }

        .chat-box::-webkit-scrollbar-thumb:hover {
            background: #228B22;
        }

        @media (max-width: 768px) {
            .chat-container {
                margin: 10px;
                height: calc(100vh - 200px);
                border-radius: 8px;
            }
            
            .chat-header {
                padding: 15px;
            }
            
            .profile-photo {
                width: 40px;
                height: 40px;
            }
            
            .message {
                max-width: 85%;
                font-size: 13px;
            }
            
            .chat-input-container {
                padding: 15px;
            }
        }

        .container-wrapper {
            flex: 1;
            display: flex;
            flex-direction: column;
            padding: 30px 0;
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
<div class="container-wrapper">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fas fa-comments me-2"></i>Chat</h2>
            <a href="#" onclick="goBack()" class="back-btn">
                <i class="fas fa-arrow-left"></i> Voltar
            </a>
        </div>

        <div class="chat-container">
            <div class="chat-header">
                <span class="user-label">You</span>
                <img id="user-photo" class="profile-photo" src="imagens/placeholder.jpg" alt="Utilizador 1">
                <span class="chat-arrow">→</span>
                <img id="user2-photo" class="profile-photo" src="imagens/placeholder.jpg" alt="Utilizador 2">
                <span id="user2-name" class="user-label"></span> <!-- Dynamically updated name -->
            </div>


            <div id="chat-box" class="chat-box"></div>

            <div class="chat-input-container">
                <input type="text" id="message" class="chat-input" placeholder="Escreva a sua mensagem..." maxlength="500">
                <button id="sendButton" class="send-btn">
                    <i class="fas fa-paper-plane"></i>
                </button>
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
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<!-- ////////// Trip State Updater ////////// -->
<script src="javascript/trip_state_updater.js"></script>
<!-- ////////// Notifications system ////////// -->
<script src="javascript/notifications.js"></script>
<script>
    let userId, user2Id, viagemID, reservaID;

    $(document).ready(function() {
        getUserIdsAndPhotos(); // Run on page load
        $('#sendButton').off('click').on('click', sendMessage); // Ensures only one event listener
        
        // Allow sending message with Enter key
        $('#message').on('keypress', function(e) {
            if (e.which === 13) { // Enter key
                sendMessage();
            }
        });
        
        setInterval(fetchMessages, 100); // Keep fetching messages
    });        

    function getUserIdsAndPhotos() {
        let requestData = {};

        // Check both possible storage locations
        if (localStorage.getItem('viagem_id')) {
            requestData.viagem_id = localStorage.getItem('viagem_id');
            localStorage.setItem('og', "viagem");
        }
        if (localStorage.getItem('reserva_id')) {
            requestData.reserva_id = localStorage.getItem('reserva_id');
            localStorage.setItem('og', "reserva");
        }

        // If neither exists, show error
        if (Object.keys(requestData).length === 0) {
            console.error("No viagem_id or reserva_id found in localStorage");
            $('#chat-box').html('<div class="alert alert-danger">Erro: Nenhuma conversa selecionada</div>');
            return;
        }

        $.ajax({
            url: 'get_user_info.php',
            type: 'GET',
            data: requestData,
            success: function(data) {
                console.log("Raw Response:", data);

                // Check if the response contains an authentication error
                if (data.error && data.error === "Usuário não autenticado") {
                    window.location.href = "login.php";
                    return;
                } else if (data.error) {
                    console.log("ViagemID:", viagemID);
                    console.log("ReservaID:", reservaID);
                    console.log(data.error);
                    return;
                }
                // If `data` is already an object, don't parse
                if (typeof data === "object") {
                    console.log("Data is already an object:", data);
                } else {
                    try {
                        data = JSON.parse(data); // Only parse if it's a string
                    } catch (error) {
                        console.error("JSON Parse Error:", error);
                        return;
                    }
                }

                viagemID = data.viagem_id;
                userId = data.user_id;
                user2Id = data.user2_id;

                // When loading the chat, store the other participant's ID
                if (user2Id) {
                    localStorage.setItem('current_chat_participant', user2Id);
                } else {
                    console.error("User2 ID not found in data:", data);
                }

                if (data.user_photo !== "data:image/jpeg;base64,") {
                    $('#user-photo').attr('src', data.user_photo);
                }
                if (data.user2_photo !== "data:image/jpeg;base64,") {
                    $('#user2-photo').attr('src', data.user2_photo);
                }
                // console.log(data.user_photo);
                // console.log(data.user2_photo);
                $('#user2-name').text(data.user2_name);

                fetchMessages();
            }
        }).fail(function(jqXHR, textStatus, errorThrown) {
            console.error("AJAX Request Failed:", textStatus, errorThrown);
        });
    }

    function fetchMessages() {
        // console.log("Fetching messages for viagem_id:", viagemID, "and user_id:", userId, "and user2_id:", user2Id);
        $.ajax({
            url: 'fetch_messages.php',
            type: 'GET',
            data: { viagem_id: viagemID, user_id: userId, user2_id: user2Id },
            success: function(data) {
                $('#chat-box').html(data);
                // Auto scroll to bottom
                $('#chat-box').scrollTop($('#chat-box')[0].scrollHeight);
                // console.log("Messages fetched:", data);
            }
        });
    }

    function sendMessage() {
        const message = $('#message').val();
        if (message.trim() === '') return;

        console.log("Attempting to send message:", message);

        $.ajax({
            url: 'send_message.php',
            type: 'POST',
            data: { viagem_id: viagemID, user_id: userId, user2_id: user2Id, message: message, og: localStorage.getItem('og') },
            success: function(response) {
                console.log("Message sent successfully!", response);
                $('#message').val('');
                fetchMessages();
            }
        }).fail(function(jqXHR, textStatus, errorThrown) {
            console.error("Message sending failed:", textStatus, errorThrown);
        });
    }

    // Function to go back to the previous page
    function goBack() {
        window.history.back();
    }

    // When leaving chat page
    window.addEventListener('beforeunload', function() {
        localStorage.removeItem('current_chat_participant');
    });
</script>

</body>
</html>