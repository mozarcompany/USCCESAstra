<?php 
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
include("db_connection.php");

// Check if the required session variables are set
if (!isset($_REQUEST['user_id'])) {
    header('location: homepage.php?pageid=Home');
    exit;
}

// Taking values from the form data
$uid = $_REQUEST['user_id'];
$desc_name = $_REQUEST['desc_name'];
$file_details = $_REQUEST['details'];
$eventid = $_REQUEST['event_id'];
$course = $_REQUEST['course'];
$yr = $_REQUEST['yr'];

// Validate input
if (empty($uid) || empty($desc_name) || empty($file_details) || empty($eventid) || empty($course) || empty($yr)) {
    header('location: homepage.php?pageid=Home');
    exit;
}

// Start transaction to ensure data consistency
$conn->begin_transaction();

try {
    // Check for existing submission - using FOR UPDATE to lock the row
    $selectCheckQuery = $conn->prepare("SELECT * FROM tblsubmission WHERE event_id = ? AND uid = ? FOR UPDATE");
    $selectCheckQuery->bind_param("ii", $eventid, $uid);
    $selectCheckQuery->execute();
    $resultCheck = $selectCheckQuery->get_result();

    if ($resultCheck->num_rows > 0) {
        throw new Exception("Already registered");
    }

    // Check participant limit - using FOR UPDATE to lock the row
    $checkLimitQuery = $conn->prepare("SELECT participant_limit, isDiscipline, current_participant_count FROM tblevent WHERE event_id = ? FOR UPDATE");
    $checkLimitQuery->bind_param("i", $eventid);
    $checkLimitQuery->execute();
    $limitResult = $checkLimitQuery->get_result();
    $eventData = $limitResult->fetch_assoc();

    if ($eventData['current_participant_count'] >= $eventData['participant_limit']) {
        throw new Exception("Event is full");
    }
    
    // Check user's total points
    $checkPointsQuery = $conn->prepare("SELECT IFNULL(SUM(Points), 0) as total_points FROM tblsubmission WHERE uid = ?");
    $checkPointsQuery->bind_param("i", $uid);
    $checkPointsQuery->execute();
    $pointsResult = $checkPointsQuery->get_result();
    $userPoints = $pointsResult->fetch_assoc()['total_points'];

    // If we get here, we can safely insert the new registration
    date_default_timezone_set('Asia/Manila');
    $datejoined = date("Y-m-d H:i:s");

    // Insert new submission
    $insertQuery = $conn->prepare("INSERT INTO tblsubmission (uid, file_desc, file_details, event_id, dateregistered, course, yr, isDiscipline) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $insertQuery->bind_param("issssssi", $uid, $desc_name, $file_details, $eventid, $datejoined, $course, $yr, $eventData['isDiscipline']);
    $insertQuery->execute();

    // Check CES Points of the user
    // Only update participant count if user has less than 60 points
    if ($userPoints < 60) {
        $updateQuery = $conn->prepare("UPDATE tblevent SET current_participant_count = current_participant_count + 1 WHERE event_id = ?");
        $updateQuery->bind_param("i", $eventid);
        $updateQuery->execute();
    } else {
        // Update the waiting_list_count to + 1 if user has reached 60 points
        $updateWaitingListCountQuery = $conn->prepare("UPDATE tblevent SET waiting_list_count = waiting_list_count + 1 WHERE event_id = ?");
        $updateWaitingListCountQuery->bind_param("i", $eventid);
        $updateWaitingListCountQuery->execute();

        // Update the submission table to set isWaitingList to 1
        $updateSubmissionQuery = $conn->prepare("UPDATE tblsubmission SET isWaitingList = 1 WHERE event_id = ? AND uid = ?");
        $updateSubmissionQuery->bind_param("ii", $eventid, $uid);
        $updateSubmissionQuery->execute();
    }

    // Commit the transaction
    $conn->commit();
    header('location: homepage.php?pageid=Home');
    exit;

} catch (Exception $e) {
    // Rollback the transaction if any error occurs
    $conn->rollback();
    header('location: homepage.php?pageid=Home&error=' . urlencode($e->getMessage()));
    exit;
} finally {
    // Close all statements
    if (isset($selectCheckQuery)) $selectCheckQuery->close();
    if (isset($checkLimitQuery)) $checkLimitQuery->close();
    if (isset($checkPointsQuery)) $checkPointsQuery->close();
    if (isset($insertQuery)) $insertQuery->close();
    if (isset($updateQuery)) $updateQuery->close();
    $conn->close();
}
?>