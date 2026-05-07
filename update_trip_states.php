<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include('abreconexao.php');
include('createNotification.php');
session_start();

header('Content-Type: application/json');

try {
    $response = ['success' => true, 'updated' => []];
    
    // 1. Update trips that should be 'a_decorrer'
    $sqlUpdate1 = "UPDATE Viagem 
                  SET estado = 'a_decorrer' 
                  WHERE estado = 'para_decorrer' 
                  AND (
                      data_partida < CURDATE() 
                      OR 
                      (data_partida = CURDATE() AND hora <= CURTIME())
                  )";

    if ($conn->query($sqlUpdate1)) {
        $affectedRows = $conn->affected_rows;
        if ($affectedRows > 0) {
            // Get the trips that were updated
            $sqlGetUpdated = "SELECT id, condutor_id, destino FROM Viagem 
                             WHERE estado = 'a_decorrer' 
                             AND (
                                 data_partida < CURDATE() 
                                 OR 
                                 (data_partida = CURDATE() AND hora <= CURTIME())
                             )";
            $result = $conn->query($sqlGetUpdated);
            
            while ($trip = $result->fetch_assoc()) {
                // Create notification for driver
                createNotification(
                    $conn,
                    $trip['condutor_id'],
                    null, // sender (null=system)
                    $trip['id'],
                    null, // reservaID
                    "Sua viagem para {$trip['destino']} começou agora!",
                    "asminhasviagens.php"
                );
                
                // Get all passengers for this trip
                $sqlPassengers = "SELECT passageiro_id FROM Reserva 
                                  WHERE viagem_id = {$trip['id']} 
                                  AND estado = 'aceite'";
                $passengersResult = $conn->query($sqlPassengers);
                
                while ($passenger = $passengersResult->fetch_assoc()) {
                    createNotification(
                        $conn,
                        $passenger['passageiro_id'],
                        $trip['condutor_id'],
                        $trip['id'],
                        null, // reservaID
                        "A viagem para {$trip['destino']} começou agora!",
                        "asminhasviagens.php"
                    );
                    // "trip_details.php?id={$trip['id']}"
                }
            }
            
            $response['updated']['a_decorrer'] = $affectedRows;
        }
    } else {
        throw new Exception("Erro ao atualizar viagens para 'a_decorrer': " . $conn->error);
    }

    // 2. Update trips that should be 'concluido'
    $sqlUpdate2 = "UPDATE Viagem 
                  SET estado = 'concluido' 
                  WHERE estado IN ('a_decorrer', 'para_decorrer') 
                  AND (
                      data_partida < CURDATE() 
                      OR 
                      (
                          data_partida = CURDATE() 
                          AND 
                          ADDTIME(hora, duracao) < CURTIME()
                      )
                  )";

    if ($conn->query($sqlUpdate2)) {
        $affectedRows = $conn->affected_rows;
        if ($affectedRows > 0) {
            // Get the trips that were updated to completed
            $sqlGetCompleted = "SELECT id, condutor_id, origem, destino FROM Viagem 
                               WHERE estado = 'concluido' 
                               AND (
                                   data_partida < CURDATE() 
                                   OR 
                                   ADDTIME(hora, duracao) < CURTIME()
                               )";
            $result = $conn->query($sqlGetCompleted);
            
            while ($trip = $result->fetch_assoc()) {
                // // Create notification for driver
                // createNotification(
                //     $conn,
                //     $trip['condutor_id'],
                //     null,
                //     $trip['id'],
                //     "Sua viagem #{$trip['id']} foi concluída! Por favor, avalie os passageiros.",
                //     "ratingDummy.php?trip={$trip['id']}"
                // );
                
                // Get all passengers for this trip
                $sqlPassengers = "SELECT passageiro_id FROM Reserva 
                                 WHERE viagem_id = {$trip['id']} 
                                 AND estado = 'aceite'";
                $passengersResult = $conn->query($sqlPassengers);
                
                while ($passenger = $passengersResult->fetch_assoc()) {
                    createNotification(
                        $conn,
                        $passenger['passageiro_id'],
                        $trip['condutor_id'],
                        $trip['id'],
                        null, // reservaID
                        "A viagem de {$trip['origem']} a {$trip['destino']} foi concluída! Por favor, avalie o condutor.",
                        "ratingDummy.php?trip={$trip['id']}"
                    );
                }
            }
            
            $response['updated']['concluido'] = $affectedRows;
        }
    } else {
        throw new Exception("Erro ao atualizar viagens para 'concluido': " . $conn->error);
    }

    // 3. Check for trips starting in 24 hours
    $sql24HourTrips = "SELECT id, condutor_id, destino FROM Viagem 
                      WHERE estado = 'para_decorrer'
                      AND (
                          (data_partida = CURDATE() AND hora BETWEEN TIME(DATE_ADD(NOW(), INTERVAL 24 HOUR)) AND TIME(DATE_ADD(NOW(), INTERVAL 25 HOUR)))
                          OR
                          (data_partida = DATE_ADD(CURDATE(), INTERVAL 1 DAY) AND TIME(hora) = TIME(DATE_ADD(NOW(), INTERVAL 24 HOUR)))
                      )";
    
    $result = $conn->query($sql24HourTrips);
    while ($trip = $result->fetch_assoc()) {
        // Create notification for driver
        createNotification(
            $conn,
            $trip['condutor_id'],
            null,
            $trip['id'],
            null, // reservaID
            "Sua viagem para {$trip['destino']} começará em 24 horas!",
            "asminhasviagens.php"
        );
        
        // Get all passengers for this trip
        $sqlPassengers = "SELECT passageiro_id FROM Reserva 
                         WHERE viagem_id = {$trip['id']} 
                         AND estado = 'aceite'";
        $passengersResult = $conn->query($sqlPassengers);
        
        while ($passenger = $passengersResult->fetch_assoc()) {
            createNotification(
                $conn,
                $passenger['passageiro_id'],
                $trip['condutor_id'],
                $trip['id'],
                null, // reservaID
                "A viagem para {$trip['destino']} começará em 24 horas!",
                "asminhasviagens.php"
            );
        }
    }

    echo json_encode($response);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>