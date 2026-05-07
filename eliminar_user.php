<?php
// eliminar_user.php

// Incluir o arquivo de conexão com a base de dados
include 'abreconexao.php';

// Verificar se o ID do utilizador foi enviado via POST
if (isset($_POST['id']) && is_numeric($_POST['id'])) {
    $id_utilizador = intval($_POST['id']);

    // Preparar a query SQL para eliminar o utilizador
    $sql = "DELETE FROM Utilizador WHERE id = ?";

    // Preparar a declaração SQL
    $stmt = $conn->prepare($sql);

    if ($stmt) {
        // Bind do parâmetro ID
        $stmt->bind_param("i", $id_utilizador);

        // Executar a declaração
        if ($stmt->execute()) {
            // Verificar se alguma linha foi afetada (indicando sucesso na exclusão)
            if ($stmt->affected_rows > 0) {
                $response = array('success' => true);
            } else {
                $response = array('success' => false, 'message' => 'Nenhum utilizador encontrado com o ID fornecido.');
            }
        } else {
            $response = array('success' => false, 'message' => 'Erro ao executar a query: ' . $stmt->error);
        }

        // Fechar a declaração
        $stmt->close();
    } else {
        $response = array('success' => false, 'message' => 'Erro ao preparar a query: ' . $conn->error);
    }
} else {
    $response = array('success' => false, 'message' => 'ID do utilizador inválido ou não fornecido.');
}

// Fechar a conexão com a base de dados
$conn->close();

// Enviar a resposta como JSON
header('Content-Type: application/json');
echo json_encode($response);
?>