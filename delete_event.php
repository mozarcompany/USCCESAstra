<?php
include("db_connection.php");

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['event_id'])) {
    // Sanitize the event_id
    $event_id = mysqli_real_escape_string($conn, $_POST['event_id']);

    // Delete the event from tblevent
    $deleteEventQuery = "DELETE FROM tblevent WHERE event_id = $event_id";
    if (mysqli_query($conn, $deleteEventQuery)) {
        // Fetch submissions for the event
        $fetchSubmissionsQuery = "SELECT uid FROM tblsubmission WHERE event_id = $event_id";
        $resultSubmissions = mysqli_query($conn, $fetchSubmissionsQuery);
        
        if ($resultSubmissions && mysqli_num_rows($resultSubmissions) > 0) {
            while ($row = mysqli_fetch_assoc($resultSubmissions)) {
                // Fetch idnum associated with each submission
                $uid = $row['uid'];
                $fetchIdnumQuery = "SELECT idnum FROM tblusers WHERE user_id = $uid";
                $resultIdnum = mysqli_query($conn, $fetchIdnumQuery);
                if ($resultIdnum && mysqli_num_rows($resultIdnum) > 0) {
                    $idnumRow = mysqli_fetch_assoc($resultIdnum);
                    $idnum = $idnumRow['idnum'];
                    
                    // Construct the path to the user's submission directory
                    $targetDir = "uploads/" . $idnum;

                    // Delete submissions from tblsubmission
                    $deleteSubmissionsQuery = "DELETE FROM tblsubmission WHERE event_id = $event_id AND uid = $uid";
                    if (mysqli_query($conn, $deleteSubmissionsQuery)) {
                        // Loop through files in the directory and delete them
                        $files = glob($targetDir . '/*');
                        foreach ($files as $file) {
                            if (is_file($file)) {
                                unlink($file);
                            }
                        }
                    } else {
                        // Error in deleting submissions
                        echo "Error deleting submissions: " . mysqli_error($conn);
                    }
                } else {
                    // Error fetching idnum
                    echo "Error fetching idnum: " . mysqli_error($conn);
                }
            }
        } else {
            // No submissions found
            echo "No submissions found for this event";
        }

        // Redirect to the archives page
        header('location: archives.php?pageid=Archives');
        exit;
    } else {
        // Error in deleting event
        echo "Error deleting event: " . mysqli_error($conn);
    }
} else {
    // event_id not set or invalid request method
    echo "Invalid request";
}

// Close connection
mysqli_close($conn);
?>
