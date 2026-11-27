<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
include("db_connection.php");

// Check if the required session variables are set
if (!isset($_POST['ann_id'])) {
    // Redirect the user to the homepage when error occurs
    $error[] = "error";
    header('location: homepage.php?pageid=Home');
    exit;
}

// Taking all values from the form data(input)
$ann_id = $_POST['ann_id'];

// Update status of announcement in tblannouncement to 0 (deleted)
$deleteQuery = "DELETE FROM tblannouncement 
                WHERE ann_id = '$ann_id'";

// Execute the update query
if (mysqli_query($conn, $deleteQuery)) {
    // Redirect to the homepage or any other desired page after successful update
    header('location: archives.php?pageid=Archives');
    exit;
} else {
    // Error in update query execution
    echo "Error deleting announcement: " . mysqli_error($conn);
}

// Close connection
mysqli_close($conn);
?>
