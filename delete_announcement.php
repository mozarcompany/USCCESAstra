<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
include("db_connection.php");

// Check if the required POST variable is set
if (!isset($_POST['ann_id'])) {
    // Redirect the user to the homepage when error occurs
    header('location: homepage.php?pageid=Home');
    exit;
}

// Taking all values from the form data(input)
$ann_name = $_POST['ann_name'];
$ann_details = $_POST['ann_details'];
$course = $_POST['course'];
$ann_id = $_POST['ann_id'];

// Update status of announcement in tblannouncement to 0 (deleted)
$updateQuery = "UPDATE tblannouncement 
                SET status = 0
                WHERE ann_id = ?";

if ($stmt = $conn->prepare($updateQuery)) {
    $stmt->bind_param("i", $ann_id);
    if ($stmt->execute()) {
        // Redirect to the homepage or any other desired page after successful update
        header('location: homepage.php?pageid=Home');
        exit;
    } else {
        // Error in update query execution
        echo "Error deleting announcement: " . $stmt->error;
    }
    $stmt->close();
} else {
    // Error preparing the statement
    echo "Error preparing the update statement: " . $conn->error;
}

// Close connection
mysqli_close($conn);
?>
