<?php

include("db_connection.php");

// Check if all required fields are set
if (isset($_POST['user_id'], $_POST['user_name'], $_POST['pass1'], $_POST['pass2'])) {
    // Sanitize input data
    $user_id = $_POST['user_id'];
    $user_name = $_POST['user_name'];
    $new_password = $_POST['pass1'];
    $confirm_password = $_POST['pass2'];

    // Check if passwords match
    if ($new_password !== $confirm_password) {
        // Passwords do not match
        $error = "Passwords do not match.";
    } elseif (strlen($new_password) < 6) {
        // Password is less than 6 characters
        $error = "Password must be at least 6 characters long.";
    } else {
        // Passwords match and meet requirements, update the password in the database
        $hashed_password = md5($new_password);

        // Prepare the update statement
        $stmt = $conn->prepare("UPDATE tblusers SET pass1 = ? WHERE user_id = ? AND user_name = ?");
        if ($stmt === false) {
            $error = "Failed to prepare the statement.";
        } else {
            // Bind the parameters
            $stmt->bind_param("sis", $hashed_password, $user_id, $user_name);

            // Execute the statement
            if ($stmt->execute()) {
                // Password updated successfully
                $success = "Password updated successfully.";
            } else {
                // Failed to update password
                $error = "Failed to update password.";
            }

            // Close the statement
            $stmt->close();
        }
    }
} else {
    // Required fields not set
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
