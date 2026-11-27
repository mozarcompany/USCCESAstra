<?php 
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
include("db_connection.php");

// Check if the required session variables are set
if (!isset($_REQUEST['user_id'])) {
    // Redirect the user to the homepage when error occurs
    $error[] = "error";
    header('location: homepage.php?pageid=Home');
    exit;
}

// Taking all values from the form data(input)
$uid = $_REQUEST['user_id'];
$eventid = $_REQUEST['event_id'];

// Performing delete
$sql = "DELETE FROM tblsubmission WHERE event_id = $eventid AND uid = $uid";

// Execute the query
if(mysqli_query($conn, $sql)){
    // Check if any rows were affected
    if(mysqli_affected_rows($conn) > 0) {
        // Successful deletion
        header('location: homepage.php?pageid=Home');
        exit;
    } else {
        // Submission does not exist
        echo "Submission does not exist";
    }
} else {
    // Error in query execution
    echo "Error: " . mysqli_error($conn);
}

// Close connection
mysqli_close($conn);
?>
