<?php

include("db_connection.php");
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
$userType = $_SESSION['userType'];
$yr = $_SESSION['yr'];
$course = $_SESSION['course'];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Check if month and year parameters are set
    if (isset($_POST["month"]) && isset($_POST["year"])) {
        $month = $_POST["month"];
        $year = $_POST["year"];
        
        if ($userType == "Student") {
            $query = "SELECT DISTINCT EV.event_id, EV.date_start, EV.event_name 
                      FROM tblevent EV
                      WHERE MONTH(EV.date_start) = ? 
                      AND YEAR(EV.date_start) = ? 
                      AND EV.isCancelled = 0 
                      AND (
                            (EV.course = ? AND EV.yr = ?) OR 
                            (EV.course = ? AND EV.yr = 'All Year Levels') OR 
                            (EV.course = 'All Engineering Programs' AND EV.yr = ?) OR
                            (EV.course = 'All Engineering Programs' AND EV.yr = 'All Year Levels')
                          )";
            $statement = $conn->prepare($query);
            $statement->bind_param("iissss", $month, $year, $course, $yr, $course, $yr);
        } else if ($userType == "Faculty" || $userType == "CES Representative") {
            $query = "SELECT DISTINCT EV.event_id, EV.date_start, EV.event_name 
                      FROM tblevent EV
                      WHERE MONTH(EV.date_start) = ? 
                      AND YEAR(EV.date_start) = ? 
                      AND EV.isCancelled = 0 
                      AND (EV.course = 'All Engineering Programs' OR EV.course = ?)";
            $statement = $conn->prepare($query);
            $statement->bind_param("iis", $month, $year, $course);
        } else {
            $query = "SELECT DISTINCT EV.event_id, EV.date_start, EV.event_name 
                      FROM tblevent EV
                      WHERE MONTH(EV.date_start) = ? AND YEAR(EV.date_start) = ? AND EV.isCancelled = 0";
            $statement = $conn->prepare($query);
            $statement->bind_param("ii", $month, $year);
        }

        $statement->execute();
        $result = $statement->get_result();

        // Check if there are any events
        if ($result->num_rows > 0) {
            // Loop through each event and display its details
            while ($row = $result->fetch_assoc()) {
                echo '<div class="content-box">';
                echo '<p class="field-title">Date Start</p>';
                echo '<p style="margin-bottom: 5px"><b>' . date('F d, Y (l)', strtotime($row['date_start'])) . '</b></p>';
                echo '<p class="field-title">Event Title</p>';
                // echo '<p><b><span contenteditable style="pointer-events: none; ">' .$row['event_name'].'</span></b></p>';
                echo '<pre class="event-message" style="white-space: pre-wrap; color: black; overflow: auto"><b>' .$row['event_name'].'</b></pre>';
                echo '</div>';
            }
        } else {
            // If there are no events, display a message
            echo '<p>No events found for this month.</p>';
        }
    } else {
        // If month and year parameters are not set, display an error message
        echo 'Error: Month and year parameters are required.';
    }
} else {
    // If the request method is not POST, display an error message
    echo 'Error: Invalid request method.';
}

?>
