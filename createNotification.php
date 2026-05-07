<?php
function createNotification($conn, $userId, $senderId, $tripId, $reservaId, $message, $link = null, $contextType = null) {
    // Validate inputs
    if (!$userId || !$message) {
        error_log("Invalid parameters for createNotification");
        return false;
    }

    // Prepare the SQL statement
    $stmt = $conn->prepare("
        INSERT INTO Notifications 
        (user_id, user2_id, trip_id, reserva_id, message, link, context_type) 
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    
    if (!$stmt) {
        error_log("Prepare failed: " . $conn->error);
        return false;
    }

    // Bind parameters
    // Convert empty values to NULL for database
    $senderId = $senderId ?: null;
    $tripId = $tripId ?: null;
    $reservaId = $reservaId ?: null;
    $link = $link ?: null;
    
    $stmt->bind_param(
        'iiiisss', 
        $userId, 
        $senderId, 
        $tripId, 
        $reservaId, 
        $message, 
        $link, 
        $contextType
    );

    // Execute and return result
    $result = $stmt->execute();
    
    if (!$result) {
        error_log("Notification creation failed: " . $stmt->error);
    }

    $stmt->close();
    return $result;
}
?>