<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
include("db_connection.php");

if (isset($_POST['selectedUsers'])) {
    // Handle multiple deletions
    $selectedUsers = json_decode($_POST['selectedUsers'], true);
    $confirmType = $_POST['confirmType'];

    if ($confirmType !== "Confirm") {
        echo "Confirmation text does not match. User deletion aborted.";
        exit();
    }

    foreach ($selectedUsers as $user) {
        $user_id = $user['user_id'];
        $idnum = $user['idnum'];

        // Delete user folder
        $userFolder = "uploads/" . $idnum;
        if (is_dir($userFolder)) {
            if (!is_writable($userFolder) || !rrmdir($userFolder)) {
                echo "Failed to delete user folder for user with ID $user_id. User deletion aborted.";
                exit();
            }
        }

        // Delete user submissions
        $deleteSubmissionQuery = "DELETE FROM tblsubmission WHERE uid = '$user_id'";
        if (!mysqli_query($conn, $deleteSubmissionQuery)) {
            echo "Error deleting submissions for user with ID $user_id: " . mysqli_error($conn);
            exit();
        }

        // Delete user
        $deleteUserQuery = "DELETE FROM tblusers WHERE user_id = '$user_id'";
        if (!mysqli_query($conn, $deleteUserQuery)) {
            echo "Error deleting user with ID $user_id: " . mysqli_error($conn);
            exit();
        }
    }

    // Redirect back to previous page
    header("Location: {$_SERVER['HTTP_REFERER']}");
} elseif (isset($_POST['user_id'])) {
    // Handle single deletion
    $user_id = $_POST['user_id'];
    $idnum = $_POST['idnum'];
    $confirmType = $_POST['confirmType'];

    if ($confirmType !== "Confirm") {
        echo "Confirmation text does not match. User deletion aborted.";
        exit();
    }

    // Delete user folder
    $userFolder = "uploads/" . $idnum;
    if (is_dir($userFolder)) {
        if (!is_writable($userFolder) || !rrmdir($userFolder)) {
            echo "Failed to delete user folder. User deletion aborted.";
            exit();
        }
    }

    // Delete user submissions
    $deleteSubmissionQuery = "DELETE FROM tblsubmission WHERE uid = '$user_id'";
    if (!mysqli_query($conn, $deleteSubmissionQuery)) {
        echo "Error deleting submissions: " . mysqli_error($conn);
        exit();
    }

    // Delete user
    $deleteUserQuery = "DELETE FROM tblusers WHERE user_id = '$user_id'";
    if (!mysqli_query($conn, $deleteUserQuery)) {
        echo "Error deleting user: " . mysqli_error($conn);
        exit();
    }
    
    // Redirect back to previous page
    header("Location: {$_SERVER['HTTP_REFERER']}");
} else {
    echo "No user ID provided.";
}

// Recursive function to delete a folder
function rrmdir($dir) {
    if (is_dir($dir)) {
        $objects = scandir($dir);
        foreach ($objects as $object) {
            if ($object != "." && $object != "..") {
                $filePath = $dir . DIRECTORY_SEPARATOR . $object;
                if (is_dir($filePath)) {
                    rrmdir($filePath);
                } else {
                    unlink($filePath);
                }
            }
        }
        return rmdir($dir);
    }
    return false;
}
?>
