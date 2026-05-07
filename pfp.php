<?php 
session_start();
include('abreconexao.php');

// Check if the user is authenticated
if (!isset($_SESSION['user_id'])) {
    http_response_code(403); // Forbidden
    echo "Usuário não autenticado.";
    exit;
}
$userId = $_SESSION['user_id'];
// Fetch the profile photo from the database
$query = "SELECT foto FROM Utilizador WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param('i', $userId);
$stmt->execute();
$stmt->store_result();
$stmt->bind_result($foto);
$stmt->fetch();
$stmt->close();
$conn->close();

if (!empty($foto)) {
    header("Content-Type: image/jpeg"); // Default MIME type (adjust as needed)
    echo $foto;
} else {
    echo "No image found.";
}
?>