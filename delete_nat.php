<?php
include("db_connection.php");
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Check if the required session variables are set
if (!isset($_SESSION['userType']) || !isset($_SESSION['course']) || !isset($_SESSION['user_id'])) {
    // Redirect the user to the login page or display an error message
    header('location: login.php?pageid=Login');
    exit;
}

$userType = $_SESSION['userType'];
$course = $_SESSION['course'];
$user_id = $_SESSION['user_id'];

// Redirect user if userType is Student or Faculty
// Student and Faculty has no access to this page
if($userType == 'Student' || $userType == 'Faculty'){
    header('location: homepage.php?pageid=Home');
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nat_id = $_POST['nat_id'];
    $nat = $_POST['nat'];
    $nat_points = $_POST['nat_points'];

    // Delete nat in the database
    $updateQuery = "DELETE FROM tblevent_nat WHERE nat_id = '$nat_id'";
    if (mysqli_query($conn, $updateQuery)) {
        // Redirect back to the points system page or display a success message
        header("Location: view_points_system.php");
    } else {
        echo "Error: " . mysqli_error($conn);
    }
}

mysqli_close($conn);
?>
