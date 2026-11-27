<?php
include("db_connection.php");
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Check if the required session variables are set
if (!isset($_SESSION['userType']) || !isset($_SESSION['course']) || !isset($_SESSION['user_id'])) {
    // Redirect the user to the login.php if user is not in session
    header('location: login.php?pageid=Login');
    exit;
}

$userType = $_SESSION['userType'];
$course = $_SESSION['course'];
$user_id = $_SESSION['user_id'];

// Redirect user to homepage.php if userType is Student or Faculty
// Student and Faculty has no access to this page
if($userType == 'Student' || $userType == 'Faculty'){
    header('location: homepage.php?pageid=Home');
    exit;
}

// Form submission logic
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $app = $_POST['app'];
    $app_points = $_POST['app_points'];

    if ($app == null || $app_points == null) {
        $error = "Please enter the necessary fields";
    } else {
        // Insert new approach into the database using prepared statements
        $stmt = $conn->prepare("INSERT INTO tblevent_app (app, app_points) VALUES (?, ?)");
        $stmt->bind_param("si", $app, $app_points);

        if ($stmt->execute()) {
            // Redirect back to previous page with success message
            $success = "Approach added successfully!";
        } else {
            echo "Error: " . $stmt->error;
        }

        $stmt->close();
    }
}

// Redirect back to the view_points_system page with error or success message
if (isset($error)) {
    header("Location: view_points_system.php?error=" . urlencode($error));
    exit();
} elseif (isset($success)) {
    header("Location: view_points_system.php?success=" . urlencode($success));
    exit();
} else {
    header("Location: view_points_system.php");
    exit();
}

mysqli_close($conn);
?>
