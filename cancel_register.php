<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
include("db_connection.php");

// Check if the required session variables are set
if (!isset($_REQUEST['user_id']) || !isset($_REQUEST['event_id']) || !isset($_REQUEST['idnum'])) {
    // Redirect the user to the homepage when error occurs
    $error[] = "error";
    header('location: homepage.php?pageid=Home');
    exit;
}

// Taking all values from the form data(input)
$uid = $_REQUEST['user_id'];
$eventid = $_REQUEST['event_id'];
$idnum = $_REQUEST['idnum'];

// Performing delete
$sql = "SELECT * FROM tblsubmission WHERE event_id = $eventid AND uid = $uid";

// Execute the query
if(mysqli_query($conn, $sql)){
    // Check if any rows were affected
    if(mysqli_affected_rows($conn) > 0) {
        // Check user's isWaitingList
        $checkWaitingListQuery = $conn->prepare("SELECT isWaitingList FROM tblsubmission WHERE uid = ? AND event_id = ?");
        $checkWaitingListQuery->bind_param("ii", $uid, $eventid);
        $checkWaitingListQuery->execute();
        $waitingListResult = $checkWaitingListQuery->get_result();
        $userWaitingList = $waitingListResult->fetch_assoc()['isWaitingList'];

        if ($userWaitingList == 0) {
            $updateQuery = $conn->prepare("UPDATE tblevent SET current_participant_count = current_participant_count - 1 WHERE event_id = ?");
            $updateQuery->bind_param("i", $eventid);
            $updateQuery->execute();
        } else if ($userWaitingList == 1) {
            // Update the waiting_list_count
            $updateWaitingListCountQuery = $conn->prepare("UPDATE tblevent SET waiting_list_count = waiting_list_count - 1 WHERE event_id = ?");
            $updateWaitingListCountQuery->bind_param("i", $eventid);
            $updateWaitingListCountQuery->execute();
        }
        
        // Construct the path to the folder in the "uploads" directory based on the idnum of the user
        $targetDir = "uploads/" . $idnum;

        // Fetch filenames from tblsubmission
        $fetchFilesQuery = "SELECT file_attached, file_attachedA, file_attachedB, file_attachedC, file_donation_receipt FROM tblsubmission WHERE event_id = $eventid AND uid = $uid";
        $resultFiles = mysqli_query($conn, $fetchFilesQuery);
        
        if ($resultFiles && mysqli_num_rows($resultFiles) > 0) {
            while ($row = mysqli_fetch_assoc($resultFiles)) {
                // Get the filenames from the fetched row and convert BLOB data to string
                $file_attached = $row['file_attached'];
                $file_attachedA = $row['file_attachedA'];
                $file_attachedB = $row['file_attachedB'];
                $file_attachedC = $row['file_attachedC'];
                $file_donation_receipt = $row['file_donation_receipt'];
                // Delete each file from the specified folder
                if ($file_attached !== null) {
                    unlink($targetDir . "/" . $file_attached);
                }
                if ($file_attachedA !== null) {
                    unlink($targetDir . "/" . $file_attachedA);
                }
                if ($file_attachedB !== null) {
                    unlink($targetDir . "/" . $file_attachedB);
                }
                if ($file_attachedC !== null) {
                    unlink($targetDir . "/" . $file_attachedC);
                }
                if ($file_donation_receipt !== null) {
                    unlink($targetDir . "/" . $file_donation_receipt);
                }

                $sqlDelete = "DELETE FROM tblsubmission WHERE event_id = $eventid AND uid = $uid";
                $resultDelete = mysqli_query($conn, $sqlDelete);
            }
        }
        
        // Redirect to the homepage
        header('location: homepage.php?pageid=Home');
        exit;
    } else {
        // Submission does not exist
        echo "Submission does not exist";
    }
} else {
    // Error in query execution
    echo "Error: " . mysqli_error($conn);
}

// Close connection
mysqli_close($conn);
?>
