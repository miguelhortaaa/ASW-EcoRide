<?php
require_once "../nusoap/lib/nusoap.php";

// Check if this is a POST request from the HTML form
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['latitude']) && isset($_POST['longitude'])) {
    $latitude = floatval($_POST['latitude']);
    $longitude = floatval($_POST['longitude']);
} else {
    // Default FCUL coordinates for testing
	$latitude = 38.750663;
    $longitude = -9.158335;
}

// Create SOAP client - adjust the URL to point to your actual server
$client = new nusoap_client(
    'http://appserver-01.alunos.di.fc.ul.pt/~asw16/projeto/ListaViagens.php'
);

// Check for client creation errors
$error = $client->getError();
if ($error) {
    echo "<h2>Erro do Cliente SOAP</h2>";
    echo "<p style='color: red;'>Erro na criação do cliente: $error</p>";
    exit;
}

// Call the SOAP service
$result = $client->call('ListaViagens', array(
    'LatitudeCiencias' => $latitude,
    'LongitudeCiencias' => $longitude
));

// Check for faults
if ($client->fault) {
    echo "<h2>Erro SOAP</h2>";
    echo "<p style='color: red;'>SOAP Fault: ";
    print_r($result);
    echo "</p>";
} else {
    // Check for errors
    $error = $client->getError();
    if ($error) {
        echo "<h2>Erro</h2>";
        echo "<p style='color: red;'>Erro: $error</p>";
    } else {
        // Display successful result
        echo "<h3>Viagens com origem ou destino na FCUL</h3>";
        echo "<p><strong>Coordenadas consultadas:</strong> Latitude: $latitude, Longitude: $longitude</p>";
        echo "<div>$result</div>";
    }
}

// Debug information (comment out in production)
/*
echo "<h3>Debug Information</h3>";
echo "<h4>Pedido SOAP:</h4>";
echo "<pre>" . htmlspecialchars($client->request, ENT_QUOTES) . "</pre>";
echo "<h4>Resposta SOAP:</h4>";
echo "<pre>" . htmlspecialchars($client->response, ENT_QUOTES) . "</pre>";
*/
?>