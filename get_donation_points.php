<?php
include("db_connection.php");

if (isset($_GET['event_id'])) {
    $eventId = $_GET['event_id'];
    
    $pointsQuery = "SELECT amount, points FROM tblevent_donation_points WHERE event_id = ? ORDER BY amount ASC";
    $stmt = $conn->prepare($pointsQuery);
    $stmt->bind_param("i", $eventId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $options = array();
    while ($row = $result->fetch_assoc()) {
        $options[] = array(
            'amount' => $row['amount'],
            'points' => $row['points']
        );
    }
    
    header('Content-Type: application/json');
    echo json_encode($options);
} else {
    http_response_code(400);
    echo json_encode(['error' => 'Event ID not provided']);
}
?>