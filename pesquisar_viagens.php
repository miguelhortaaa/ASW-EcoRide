<?php
include('abreconexao.php');
header('Content-Type: application/json');

// Debug - registrar parâmetros recebidos
error_log("Pesquisa recebida - GET: " . print_r($_GET, true));

// Obter parâmetros da pesquisa
$origem = isset($_GET['origem']) ? trim($_GET['origem']) : '';
$destino = isset($_GET['destino']) ? trim($_GET['destino']) : '';
$data = isset($_GET['data']) ? trim($_GET['data']) : '';
$preco = isset($_GET['preco']) ? floatval($_GET['preco']) : 0;

// VERSÃO 2: Assumindo que Condutor.id = Utilizador.id (como na landingPage.php)
$sql = "SELECT v.*, ve.num_lugares, v.lugares_disponiveis, u.nome as nome_condutor,
               v.origem_latitude, v.origem_longitude, v.destino_latitude, v.destino_longitude,
               v.condutor_id
        FROM Viagem v
        JOIN Veiculo ve ON v.veiculo_id = ve.id
        JOIN Condutor c ON v.condutor_id = c.id
        JOIN Utilizador u ON c.id = u.id
        WHERE v.estado IN ('para_decorrer', 'a_decorrer')";

$conditions = [];
$params = [];
$types = '';

// Adicionar condições conforme os parâmetros fornecidos
if (!empty($origem)) {
    $conditions[] = "v.origem LIKE ?";
    $params[] = '%' . $origem . '%';
    $types .= 's';
    error_log("Filtro origem: " . $origem);
}

if (!empty($destino)) {
    $conditions[] = "v.destino LIKE ?";
    $params[] = '%' . $destino . '%';
    $types .= 's';
    error_log("Filtro destino: " . $destino);
}

if (!empty($data)) {
    $conditions[] = "v.data_partida = ?";
    $params[] = $data;
    $types .= 's';
    error_log("Filtro data: " . $data);
}

if ($preco > 0) {
    $conditions[] = "v.preco <= ?";
    $params[] = $preco;
    $types .= 'd';
    error_log("Filtro preço: " . $preco);
}

// Combinar condições
if (!empty($conditions)) {
    $sql .= " AND " . implode(" AND ", $conditions);
}

$sql .= " ORDER BY v.data_partida ASC, v.hora ASC";

error_log("SQL final: " . $sql);

try {
    // Preparar e executar a consulta
    $stmt = $conn->prepare($sql);

    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();
    $result = $stmt->get_result();

    $viagens = [];
    while ($row = $result->fetch_assoc()) {
        // Debug - verificar se o nome do condutor está presente
        error_log("Viagem ID: " . $row['id'] . " - Condutor: " . ($row['nome_condutor'] ?? 'NULL'));
        $viagens[] = $row;
    }

    error_log("Resultados encontrados: " . count($viagens));

    $stmt->close();
    $conn->close();

    // Retornar resultados
    echo json_encode($viagens, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);

} catch (Exception $e) {
    error_log("Erro na pesquisa: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'error' => 'Erro na pesquisa: ' . $e->getMessage(),
        'viagens' => []
    ]);
}
?>