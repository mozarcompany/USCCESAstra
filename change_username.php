<?php
include("db_connection.php");
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (isset($_POST['user_name'])) {
    // Retrieve user ID and new username from the form
    $user_id = $_SESSION['user_id'];
    $new_username = $_POST['user_name'];

    // Check if the new username already exists
    $check_query = $conn->prepare("SELECT * FROM tblusers WHERE user_name = ? AND user_id != ?");
    $check_query->bind_param("si", $new_username, $user_id);
    $check_query->execute();
    $check_result = $check_query->get_result();

    if ($check_result && mysqli_num_rows($check_result) > 0) {
        // Username already exists, display error message
        $error = "Username already exists. Please make a new one.";
    } else {
        // Update the username in the database
        $update_query = $conn->prepare("UPDATE tblusers SET user_name = ? WHERE user_id = ?");
        $update_query->bind_param("si", $new_username, $user_id);
        $update_result = $update_query->execute();

        if ($update_result) {
            // Fetch the updated user information
            $fetch_query = $conn->prepare("SELECT * FROM tblusers WHERE user_id = ?");
            $fetch_query->bind_param("i", $user_id);
            $fetch_query->execute();
            $fetch_result = $fetch_query->get_result();

            if ($fetch_result && mysqli_num_rows($fetch_result) > 0) {
                $row = mysqli_fetch_assoc($fetch_result);
                // Update the session variable with the new username
                $_SESSION['user_name'] = $row['user_name'];  // Add this line
                // Update the $user_name variable with the new username
                $user_name = $row['user_name'];
                // Redirect back to the profile page with a success message
                $success = "Username updated successfully.";
            } else {
                // Handle error fetching updated user information
                $error = "Failed to fetch updated user information.";
            }
        } else {
            // Handle error updating username in the database
            $error = "Failed to update username.";
        }
    }

    // Close prepared statements
    $check_query->close();
    $update_query->close();
    $fetch_query->close();
} else {
    // Handle invalid request
    $error = "All fields are required.";
}

// Redirect back to the profile page with error or success message
if (isset($error)) {
    header("Location: my_profile.php?error=" . urlencode($error));
    exit();
} elseif (isset($success)) {
    header("Location: my_profile.php?success=" . urlencode($success));
    exit();
} else {
    header("Location: my_profile.php");
    exit();
}
?>
