<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
include("db_connection.php");

// Retrieve form data
$user_id = $_POST['user_id'];
$year = $_POST['yr'];
$user_type = $_POST['userType'];

// Check if userType is 'CES Representative' or 'CES Coordinator'
$is_admin = ($user_type === 'CES Representative' || $user_type === 'CES Coordinator') ? '1' : '0';

// Update query
$updateQuery = "UPDATE tblusers SET 
                yr = '$year',
                userType = '$user_type',
                isAdmin = '$is_admin'
                WHERE user_id = '$user_id'";

if (mysqli_query($conn, $updateQuery)) {
    header("Location: manage_users.php?pageid=ManageUsers");
    exit();
} else {
    // Handle the case where the update query fails
    $error[] = "Error updating record: " . mysqli_error($conn);
}
?>
