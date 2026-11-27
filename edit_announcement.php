<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
include("db_connection.php");

// Check if the required session variables are set
if (!isset($_POST['ann_name']) || !isset($_POST['ann_details']) || !isset($_POST['course']) || !isset($_POST['ann_id'])) {
    // Redirect the user to the homepage when error occurs
    $error[] = "error";
    header('location: homepage.php?pageid=Home');
    exit;
}

// Taking all values from the form data(input)
$ann_name = $_POST['ann_name'];
$ann_details = $_POST['ann_details'];
$course = $_POST['course'];
$ann_yr = $_POST['yr'];
$ann_id = $_POST['ann_id'];

// Update announcement in tblannouncement using prepared statements
$updateQuery = "UPDATE tblannouncement 
                SET ann_name=?, 
                    ann_details=?, 
                    course=?,
                    yr=?
                WHERE ann_id=?";

if ($stmt = $conn->prepare($updateQuery)) {
    $stmt->bind_param("ssssi", $ann_name, $ann_details, $course, $ann_yr, $ann_id);
    if ($stmt->execute()) {
        // Redirect to the homepage or any other desired page after successful update
        header('location: homepage.php?pageid=Home');
        exit;
    } else {
        // Error in update query execution
        echo "Error updating announcement: " . $stmt->error;
    }
    $stmt->close();
} else {
    // Error preparing the statement
    echo "Error preparing the update statement: " . $conn->error;
}

// Close connection
mysqli_close($conn);
?>
