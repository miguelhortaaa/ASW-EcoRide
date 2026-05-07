<?php
require_once "../nusoap/lib/nusoap.php";

function ListaViagens($LatitudeCiencias, $LongitudeCiencias)
{
    // Database connection parameters - adjust these to your actual database settings
    $dbhost = "appserver-01.alunos.di.fc.ul.pt";
    $dbuser = "asw16";  // Replace with your actual username
    $dbpass = "aswgrupo16";  // Replace with your actual password
    $dbname = "asw16";  // Replace with your actual database name
    
    // Create database connection
    $conn = mysqli_connect($dbhost, $dbuser, $dbpass, $dbname);
    
    // Check connection
    if (mysqli_connect_error()) {
        return "Database connection failed: " . mysqli_connect_error();
    }
    
    // SQL query to find trips where origin OR destination matches FCUL coordinates
    // Using a small tolerance (0.001 degrees ≈ 100m) for coordinate matching
    $tolerance = 0.001;
    $sql = "SELECT v.id, v.origem, v.origem_latitude, v.origem_longitude, 
                   v.destino, v.destino_latitude, v.destino_longitude,
                   v.data_partida, v.hora, v.duracao, v.preco, v.avaliacao,
                   v.comentarios, v.estado, v.condutor_id, v.veiculo_id,
                   v.lugares_disponiveis
            FROM Viagem v 
            WHERE (ABS(v.origem_latitude - $LatitudeCiencias) <= $tolerance 
                   AND ABS(v.origem_longitude - $LongitudeCiencias) <= $tolerance)
               OR (ABS(v.destino_latitude - $LatitudeCiencias) <= $tolerance 
                   AND ABS(v.destino_longitude - $LongitudeCiencias) <= $tolerance)
            ORDER BY v.data_partida, v.hora";
    
    $result = mysqli_query($conn, $sql);
    
    if (!$result) {
        mysqli_close($conn);
        return "Query error: " . mysqli_error($conn);
    }
    
    $viagens = array();
    while ($row = mysqli_fetch_assoc($result)) {
        $viagens[] = array(
            'id' => $row['id'],
            'origem' => $row['origem'],
            'origem_latitude' => $row['origem_latitude'],
            'origem_longitude' => $row['origem_longitude'],
            'destino' => $row['destino'],
            'destino_latitude' => $row['destino_latitude'],
            'destino_longitude' => $row['destino_longitude'],
            'data_partida' => $row['data_partida'],
            'hora' => $row['hora'],
            'duracao' => $row['duracao'],
            'preco' => $row['preco'],
            'avaliacao' => $row['avaliacao'],
            'comentarios' => $row['comentarios'],
            'estado' => $row['estado'],
            'condutor_id' => $row['condutor_id'],
            'veiculo_id' => $row['veiculo_id'],
            'lugares_disponiveis' => $row['lugares_disponiveis']
        );
    }
    
    mysqli_close($conn);
    
    // Format the response as HTML table for better presentation
    if (empty($viagens)) {
        return "<p>Nenhuma viagem encontrada com origem ou destino na FCUL.</p>";
    }
    
    $html = "<table border='1' cellpadding='5' cellspacing='0'>";
    $html .= "<tr><th>ID</th><th>Origem</th><th>Destino</th><th>Data</th><th>Hora</th>";
    $html .= "<th>Preço</th><th>Lugares</th><th>Estado</th><th>Condutor ID</th></tr>";
    
    foreach ($viagens as $viagem) {
        $html .= "<tr>";
        $html .= "<td>" . htmlspecialchars($viagem['id']) . "</td>";
        $html .= "<td>" . htmlspecialchars($viagem['origem']) . "</td>";
        $html .= "<td>" . htmlspecialchars($viagem['destino']) . "</td>";
        $html .= "<td>" . htmlspecialchars($viagem['data_partida']) . "</td>";
        $html .= "<td>" . htmlspecialchars($viagem['hora']) . "</td>";
        $html .= "<td>€" . htmlspecialchars($viagem['preco']) . "</td>";
        $html .= "<td>" . htmlspecialchars($viagem['lugares_disponiveis']) . "</td>";
        $html .= "<td>" . htmlspecialchars($viagem['estado']) . "</td>";
        $html .= "<td>" . htmlspecialchars($viagem['condutor_id']) . "</td>";
        $html .= "</tr>";
    }
    
    $html .= "</table>";
    
    return $html;
}

// Create SOAP server
$server = new soap_server();

// Configure WSDL
$server->configureWSDL('ListaViagensFCUL', 'urn:listaviagensfcul');

// Register the function
$server->register("ListaViagens", // method name
    array('LatitudeCiencias' => 'xsd:double', 'LongitudeCiencias' => 'xsd:double'), // input parameters
    array('return' => 'xsd:string'), // output
    'urn:listaviagensfcul', // namespace
    'urn:listaviagensfcul#ListaViagens', // SOAPAction
    'rpc', // style
    'encoded' // use
);

// Process the request
@$server->service(file_get_contents("php://input"));
?>