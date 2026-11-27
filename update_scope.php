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
// Student and Faculty have no access to this page
if($userType == 'Student' || $userType == 'Faculty'){
    header('location: homepage.php?pageid=Home');
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $scope_id = $_POST['scope_id'];
    $scope = $_POST['scope'];
    $scope_points = $_POST['scope_points'];

    if ($scope == null || $scope_points == null) {
        $error = "Please enter the necessary fields";
    } else {
        // Prepare the update statement
        $stmt = $conn->prepare("UPDATE tblevent_scope SET scope = ?, scope_points = ? WHERE scope_id = ?");
        $stmt->bind_param("ssi", $scope, $scope_points, $scope_id);

        // Execute the statement
        if ($stmt->execute()) {
            // Redirect back to the points system page or display a success message
            $success = "Scope updated successfully!";
        } else {
            echo "Error: " . $stmt->error;
        }

        // Close the statement
        $stmt->close();
    }
}

// Redirect back to the profile page with error or success message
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
