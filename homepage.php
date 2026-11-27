<?php
session_start();
include("db_connection.php");
include("automatic_cancel_events.php");

require 'phpmailer/vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;

// Check if the required session variables are set
if (!isset($_SESSION['userType']) || !isset($_SESSION['course']) || !isset($_SESSION['user_id']) || !isset($_SESSION['emailAdd']) || !isset($_SESSION['idnum'])) {
    // Redirect the user to the login page or display an error message
    header('location: login.php?pageid=Login');
    exit;
}

$id_num = $_SESSION['idnum'];
$emailAdd = $_SESSION['emailAdd'];
$userType = $_SESSION['userType'];
$course = $_SESSION['course'];
$yr = $_SESSION['yr'];
$Fname = $_SESSION['firstName'];
$Lname = $_SESSION['lastName'];

if (mysqli_connect_errno()) {
    echo mysqli_connect_error();
    exit();
} else {
    $user_id = $_SESSION['user_id'];
    if ($_SESSION['userType'] == "Student") {
        $selectQueryEve = $conn->prepare("
            SELECT EV.event_id, EV.dateposted, EV.event_name, EV.event_info, EV.event_details, EV.date_start, EV.yr, U.yr, EV.timestart, EV.date_end, EV.timeend, U.firstName, U.lastName, EV.user_id, EV.no_of_hrs, EV.course AS event_course, U.course, EV.event_points, S.file_attached, S.file_attachedA, S.file_attachedB, S.file_attachedC, COUNT(S.event_id) AS participant_count, EV.participant_limit, EV.current_participant_count, EV.isDonation, S.file_donation_receipt, TA.app as approach_name, TS.scope as scope_name
            FROM tblevent EV
            LEFT JOIN tblusers U ON EV.course = U.course
            LEFT JOIN tblsubmission S ON EV.event_id = S.event_id
            LEFT JOIN tblevent_app TA ON EV.approach = TA.app_points
            LEFT JOIN tblevent_scope TS ON EV.scope = TS.scope_points
            WHERE IsCancelled = False AND (
                (EV.course = ? AND EV.yr = ?) OR 
                (EV.course = ? AND EV.yr = 'All Year Levels') OR 
                (EV.course = 'All Engineering Programs' AND EV.yr = ?) OR
                (EV.course = 'All Engineering Programs' AND EV.yr = 'All Year Levels')
            )
            GROUP BY EV.event_id
            ORDER BY EV.dateposted DESC
        ");
        $selectQueryEve->bind_param("sisi", $course, $yr, $course, $yr);

        $selectQueryAnn = $conn->prepare("
            SELECT AN.ann_id, AN.ann_name, AN.ann_details, DATE_FORMAT(AN.dateposted, '%W, %M %d, %Y | %h:%i %p') AS dateposted, U.firstName, U.lastName, AN.status, U.userType, AN.course, U.course, AN.yr, U.yr
            FROM tblannouncement AN
            LEFT JOIN tblusers U ON AN.course = U.course
            WHERE AN.status = True AND (
                (AN.course = ? AND AN.yr = ?) OR 
                (AN.course = ? AND AN.yr = 'All Year Levels') OR 
                (AN.course = 'All Engineering Programs' AND AN.yr = ?) OR
                (AN.course = 'All Engineering Programs' AND AN.yr = 'All Year Levels')
            )
            GROUP BY AN.ann_id
            ORDER BY AN.dateposted DESC
        ");
        $selectQueryAnn->bind_param("sisi", $course, $yr, $course, $yr);
    } elseif ($_SESSION['userType'] == "CES Representative" || $_SESSION['userType'] == "Faculty") {
        $selectQueryEve = $conn->prepare("
            SELECT EV.event_id, EV.dateposted, EV.event_name, EV.event_info, EV.event_details, EV.date_start, EV.timestart, EV.date_end, EV.timeend, U.firstName, U.lastName, EV.user_id, EV.no_of_hrs, EV.course AS event_course, EV.event_points, S.file_attached, S.file_attachedA, S.file_attachedB, S.file_attachedC, COUNT(S.event_id) AS participant_count, EV.participant_limit, EV.current_participant_count, S.file_donation_receipt, TA.app as approach_name, TS.scope as scope_name
            FROM tblevent EV
            LEFT JOIN tblusers U ON EV.course = U.course
            LEFT JOIN tblsubmission S ON EV.event_id = S.event_id
            LEFT JOIN tblevent_app TA ON EV.approach = TA.app_points
            LEFT JOIN tblevent_scope TS ON EV.scope = TS.scope_points
            WHERE IsCancelled = False AND (EV.course = 'All Engineering Programs' OR EV.course IN (SELECT course FROM tblusers WHERE user_id = ?))
            GROUP BY EV.event_id
            ORDER BY EV.date_start DESC, EV.timestart DESC
        ");
        $selectQueryEve->bind_param("i", $user_id);

        $selectQueryAnn = $conn->prepare("
            SELECT AN.ann_id, AN.ann_name, AN.uid, AN.course, AN.ann_details, DATE_FORMAT(AN.dateposted, '%W, %M %d, %Y | %h:%i %p') AS dateposted, U.firstName, U.lastName, AN.status, U.userType
            FROM tblannouncement AN
            LEFT JOIN tblusers U ON AN.uid = U.user_id
            WHERE AN.status = True AND (AN.course = 'All Engineering Programs' OR AN.course IN (SELECT course FROM tblusers WHERE user_id = ?))
            GROUP BY AN.ann_id
            ORDER BY AN.dateposted DESC
        ");
        $selectQueryAnn->bind_param("i", $user_id);
    } elseif ($_SESSION['userType'] == "CES Coordinator") {
        $selectQueryEve = $conn->prepare("
            SELECT EV.event_id, EV.dateposted, EV.event_name, EV.event_info, EV.event_details, EV.date_start, EV.yr, U.yr, EV.timestart, EV.date_end, EV.timeend, U.firstName, U.lastName, EV.user_id, EV.no_of_hrs, EV.course AS event_course, EV.event_points, S.file_attached, S.file_attachedA, S.file_attachedB, S.file_attachedC, COUNT(S.event_id) AS participant_count, EV.participant_limit, EV.current_participant_count, S.file_donation_receipt, TA.app as approach_name, TS.scope as scope_name
            FROM tblevent EV
            LEFT JOIN tblusers U ON EV.course = U.course
            LEFT JOIN tblsubmission S ON EV.event_id = S.event_id
            LEFT JOIN tblevent_app TA ON EV.approach = TA.app_points
            LEFT JOIN tblevent_scope TS ON EV.scope = TS.scope_points
            WHERE IsCancelled = False
            GROUP BY EV.event_id
            ORDER BY EV.date_start ASC, EV.timestart ASC
        ");

        $selectQueryAnn = $conn->prepare("
            SELECT AN.ann_id, AN.ann_name, AN.uid, AN.course, AN.ann_details, DATE_FORMAT(AN.dateposted, '%W, %M %d, %Y | %h:%i %p') AS dateposted, U.firstName, U.lastName, AN.status, U.userType
            FROM tblannouncement AN
            LEFT JOIN tblusers U ON AN.uid = U.user_id
            WHERE AN.status = True
            ORDER BY AN.dateposted DESC
        ");
    }

    $selectQueryEve->execute();
    $resultEve = $selectQueryEve->get_result();

    $selectQueryAnn->execute();
    $resultAnn = $selectQueryAnn->get_result();

    if (!$resultEve || !$resultAnn) {
        die(mysqli_error($conn));
    }
}

$page = basename($_SERVER['PHP_SELF']);
markEventsCancelled($conn);

function processWaitingList($conn) {
    // Get events that are within 2 days of starting and have waiting list participants
    $query = "SELECT EV.event_id, EV.event_name, EV.participant_limit, EV.current_participant_count, 
             EV.waiting_list_count, EV.date_start, EV.timestart, EV.event_details
             FROM tblevent EV
             WHERE date_start <= DATE_ADD(NOW(), INTERVAL 2 DAY)
             AND waiting_list_count > 0
             AND isProcessed = 0
             AND IsCancelled = 0";
             
    $result = $conn->query($query);
    
    // Setup PHPMailer
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;
    $mail->Username = 'usc.ces.ceb@gmail.com';
    $mail->Password = 'yqph bmcj lztu djuf';
    $mail->SMTPSecure = 'tls';
    $mail->Port = 587;
    $mail->isHTML(true);
    
    while ($event = $result->fetch_assoc()) {
        $available_slots = $event['participant_limit'] - $event['current_participant_count'];
        
        if ($available_slots > 0) {
            // Get waiting list participants ordered by registration date
            $waitingListQuery = "SELECT S.uid, S.event_id, U.emailAdd, U.firstName, U.lastName 
                               FROM tblsubmission S
                               JOIN tblusers U ON S.uid = U.user_id 
                               WHERE S.event_id = ? 
                               AND S.isWaitingList = 1 
                               ORDER BY S.dateregistered ASC 
                               LIMIT ?";
                               
            $stmt = $conn->prepare($waitingListQuery);
            $stmt->bind_param("ii", $event['event_id'], $available_slots);
            $stmt->execute();
            $waitingResult = $stmt->get_result();
            
            // Process accepted participants
            while ($participant = $waitingResult->fetch_assoc()) {
                // Move participant from waiting list to regular participants
                $updateSubmission = $conn->prepare("UPDATE tblsubmission 
                                                  SET isWaitingList = 0 
                                                  WHERE event_id = ? AND uid = ?");
                $updateSubmission->bind_param("ii", $participant['event_id'], $participant['uid']);
                $updateSubmission->execute();
                
                // Update event counts
                $updateEvent = $conn->prepare("UPDATE tblevent 
                                            SET current_participant_count = current_participant_count + 1,
                                                waiting_list_count = waiting_list_count - 1
                                            WHERE event_id = ?");
                $updateEvent->bind_param("i", $participant['event_id']);
                $updateEvent->execute();

                // Send acceptance email
                try {
                    $mail->clearAddresses();
                    $mail->addAddress($participant['emailAdd']);
                    $mail->Subject = 'Event Registration Accepted - ' . $event['event_name'];
                    $mail->Body = "
                        <p>Dear {$participant['firstName']} {$participant['lastName']},</p>
                        <p>Good news! You have been moved from the waiting list and are now registered for the event:</p>
                        <p><strong>{$event['event_name']}</strong></p>
                        <p>Event Details:</p>
                        <ul>
                            <li>Date: " . date('F d, Y', strtotime($event['date_start'])) . "</li>
                            <li>Time: " . date('h:i A', strtotime($event['timestart'])) . "</li>
                            <li>Venue: {$event['event_details']}</li>
                        </ul>
                        <p>We look forward to your participation!</p>";
                    
                    $mail->send();
                } catch (Exception $e) {
                    // Log email sending errors
                    error_log("Email sending failed for user {$participant['emailAdd']}: {$mail->ErrorInfo}");
                }
            }
        }
        
        // Get remaining waiting list participants to notify them
        $remainingQuery = "SELECT U.emailAdd, U.firstName, U.lastName 
                          FROM tblsubmission S
                          JOIN tblusers U ON S.uid = U.user_id 
                          WHERE S.event_id = ? AND S.isWaitingList = 1";
        $stmt = $conn->prepare($remainingQuery);
        $stmt->bind_param("i", $event['event_id']);
        $stmt->execute();
        $remainingResult = $stmt->get_result();
        
        // Send rejection emails to those who remained in the waiting list
        while ($participant = $remainingResult->fetch_assoc()) {
            try {
                $mail->clearAddresses();
                $mail->addAddress($participant['emailAdd']);
                $mail->Subject = 'Event Registration Update - ' . $event['event_name'];
                $mail->Body = "
                    <p>Dear {$participant['firstName']} {$participant['lastName']},</p>
                    <p>We regret to inform you that you could not be accommodated for the event:</p>
                    <p><strong>{$event['event_name']}</strong></p>
                    <p>This is due to the event reaching its participant limit. We encourage you to register for future events.</p>
                    <p>Thank you for your understanding.</p>";
                
                $mail->send();
            } catch (Exception $e) {
                // Log email sending errors
                error_log("Email sending failed for user {$participant['emailAdd']}: {$mail->ErrorInfo}");
            }
        }
        
        // Delete remaining waiting list entries
        // $deleteWaiting = $conn->prepare("DELETE FROM tblsubmission 
        //                               WHERE event_id = ? AND isWaitingList = 1");
        // $deleteWaiting->bind_param("i", $event['event_id']);
        // $deleteWaiting->execute();
        
        // Mark event as processed
        $markProcessed = $conn->prepare("UPDATE tblevent SET isProcessed = 1 WHERE event_id = ?");
        $markProcessed->bind_param("i", $event['event_id']);
        $markProcessed->execute();

        // $updateWaitingList = $conn->prepare("UPDATE tblsubmission SET isWaitingList = 0 WHERE event_id = ?");
        // $updateWaitingList->bind_param("i", $event['event_id']);
        // $updateWaitingList->execute();
        
        // Update the waiting_list_count
        // $updateWaitingListCount = $conn->prepare("UPDATE tblevent SET waiting_list_count = 0 WHERE event_id = ?");
        // $updateWaitingListCount->bind_param("i", $event['event_id']);
        // $updateWaitingListCount->execute();
    }
}
processWaitingList($conn);

include('validate_ces_points.php');

?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home</title>
    <link rel="icon" href="images/CES Logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto+Flex:opsz,wght@8..144,100..1000&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="style.css">
    <link href='https://fonts.googleapis.com/css?family=Libre Baskerville' rel='stylesheet'>
    <link href="https://fonts.googleapis.com/css2?family=Questrial&display=swap" rel="stylesheet">
    <style>
        th, td {
            font-size: 15px;
            border: 1px solid #6E6E6E;
            padding: 5px;
            border-collapse: collapse;
        }

        .cust td, .cust th {
            font-size: 15px;
            border: 1px solid #6E6E6E;
            padding: 5px;
            border-collapse: collapse;
            color: black;
        }

        table {
            border-collapse: collapse;
        }
    </style>
</head>
<body>
    <div class="main-section" id="all-content" style="height: 100vh">
        <?php include('top_header.php'); ?>
        <?php include('sidebar.php'); ?>

        <div class="main-container">
            <div class="column2" style="margin-left: 10px; margin-right: 10px; margin-bottom: 10px;">
                <div class="content-containers-wrapper" style="margin-top: 0">
                    <div id="eventList" class="content-container-eve">
                        <div class="container-content-title">
                            <h1 class="content-title-no-background" style="color: black; padding-top: 15px; padding-left: 15px">
                                <div class="input-flex">
                                    <div class="left-side-input">
                                        <div style="display: flex;">
                                            <i class="fa fa-calendar-check-o" style="padding-right: 5px"></i> Events 
                                            <?php 
                                                if ($userType == "CES Coordinator"){
                                                    $selectQueryCountEvents = $conn->prepare("SELECT COUNT(*) AS event_count FROM tblevent WHERE IsCancelled = False");
                                                } else if ($userType == "CES Representative" || $userType == "Faculty"){
                                                    // CES Representative and Faculty can see events of their own course regardless of year level
                                                    $selectQueryCountEvents = $conn->prepare("SELECT COUNT(*) AS event_count FROM tblevent WHERE IsCancelled = False AND (course = 'All Engineering Programs' OR course IN (SELECT course FROM tblusers WHERE user_id = ?))");
                                                    $selectQueryCountEvents->bind_param("i", $user_id);
                                                } else if ($userType == "Student"){
                                                    // Student can only see events of their own course and year level
                                                    $selectQueryCountEvents = $conn->prepare("SELECT COUNT(*) AS event_count FROM tblevent WHERE IsCancelled = False AND ((course = 'All Engineering Programs' OR course = ?) AND (yr = ? OR yr = 'All Year Levels'))");
                                                    $selectQueryCountEvents->bind_param("ss", $course, $yr);
                                                } 
                                                $selectQueryCountEvents->execute();
                                                $resultCountEvents = $selectQueryCountEvents->get_result();
                                                $rowCountEvents = $resultCountEvents->fetch_assoc();
                                            ?>
                                            <p id="event-count" style="margin-left: 5px; margin-right: 5px; color: #6E6E6E">(<?php echo $rowCountEvents['event_count']; ?>)</p>
                                        </div>
                                    </div>
                                    <?php 
                                        if ($userType != "Student" && $userType != "Faculty"){
                                            echo '<div class="right-side-input-2">';
                                            echo '<button class="green-button" onclick="window.location.href=\'event_form.php?pageid=Events\'"><i class="fa fa-plus-square" aria-hidden="true" style="padding-right: 5px"></i> New Event</button>';
                                            echo '</div>';
                                        }
                                    ?>
                                </div>
                            </h1>
                            <div class="split-con">
                                <div class="search-column" style="margin-left: 15px;" >
                                    <label for="search-bar" style="margin-right: 3px; color: black">Search:</label>
                                    <input type="text" name="search-bar" placeholder="Event Title or Venue" class="search-bar" onkeyup="searchEventTitle()">
                                </div>
                                <div class="sort-column" style="margin-right: 20px">
                                    <label for="sort-column" style="margin-right: 3px; color: black">Sort By:</label>
                                    <select id="sort-column" name="sort-column" onchange="sortTableEvent()">
                                        <option value="">~</option>
                                        <option value="0_asc">Event Title (A-Z)</option>
                                        <option value="0_desc">Event Title (Z-A)</option>
                                        <option value="1_asc">Event Details (A-Z)</option>
                                        <option value="1_desc">Event Details (Z-A)</option>
                                        <option value="2_asc">Event Venue (A-Z)</option>
                                        <option value="2_desc">Event Venue (Z-A)</option>
                                        <option value="3_asc">Start Date (Oldest First)</option>
                                        <option value="3_desc">Start Date (Newest First)</option>
                                        <option value="4_asc">End Date (Oldest First)</option>
                                        <option value="4_desc">End Date (Newest First)</option>
                                        <option value="5_desc">Year Level (Oldest First)</option>
                                        <option value="5_asc">Year Level (Newest First)</option>
                                        <option value="6_nondisc">Event Type (Non Discipline-based First)</option>
                                        <option value="6_disc">Event Type (Discipline-based First)</option>
                                        <option value="7_asc">Participants (Lowest First)</option>
                                        <option value="7_desc">Participants (Highest First)</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="scroll-div">
                                <?php
                                    if (isset($_GET['error'])) {
                                        echo '<script>
                                            alert("' . htmlspecialchars($_GET['error']) . '");
                                            window.location.href = "homepage.php?pageid=Home";
                                        </script>';
                                    }
                                ?>
                                <?php include('error_message.php'); ?>
                                <div id="eventContainer">
                                    <?php $counter = 0; ?>
                                    <?php while ($row = mysqli_fetch_assoc($resultEve)): ?>
                                        <?php
                                            $counter++;
                                            $eventid = $row['event_id'];
                                            $event_name = $row['event_name'];
                                            $event_details = $row['event_details'];
                                            $selectQueryB = "SELECT EV.event_id,EV.event_name,EV.event_info,EV.isDiscipline,EV.isDonation,EV.event_details,EV.yr,EV.date_start,EV.timestart,EV.date_end,EV.timeend,U.firstName,U.lastName, EV.user_id, EV.course,U.course, EV.waiting_list_count FROM tblevent EV LEFT JOIN tblusers U ON EV.user_id=U.user_id WHERE event_id='$eventid'";
                                            $resultPostedby = mysqli_query($conn, $selectQueryB);
                                            $rowPosted = mysqli_fetch_array($resultPostedby);
                                            $datestart = $row['date_start'];
                                            $dateend = $row['date_end'];
                                            $hours = $row['no_of_hrs'];
                                            $eve_points = $row['event_points'];
                                            $file_attached = $row['file_attached'];
                                            $volunteerCESPoints = (0.50 * (3 + $eve_points)) + (0.50 * $hours);
                                            $resourceSpeakerCESPoints = (0.50 * (5 + $eve_points)) + (0.50 * $hours);
                                            $teamLeaderCESPoints = (0.50 * (7 + $eve_points)) + (0.50 * $hours);
                                        ?>
                                        <div class="content-box" data-index="<?php echo $counter; ?>">
                                            <span class="tip tip-left"></span>
                                            <div class="green-bar-vertical" style="margin-bottom: 10px">
                                                <pre class="event-message" style="white-space: pre-wrap; word-break: break-word; color: black; overflow: auto"><?php echo htmlspecialchars($row['event_name'], ENT_QUOTES, 'UTF-8'); ?></pre>
                                            </div>
                                            <pre class="event-details" style="white-space: pre-wrap; word-break: break-word; color: black; overflow: auto"><?php echo htmlspecialchars($row['event_info'], ENT_QUOTES, 'UTF-8'); ?></pre>
                                            <div style="display: flex; flex-direction: row; flex: 1;">
                                                <i class="fa fa-map-marker" aria-hidden="true" style="margin-right: 9px; margin-left: 3px; color: #6e7072; align-content: center"></i>
                                                <div style="flex: 1;">
                                                    <p class="field-title">Venue</p>
                                                    <pre class="event-venue" style="white-space: pre-wrap; word-break: break-word; overflow: auto"><?php echo htmlspecialchars($row['event_details'], ENT_QUOTES, 'UTF-8'); ?></pre>
                                                </div>
                                            </div>
                                            <div class="input-flex">
                                                <div style="display: flex; flex-direction: row; flex: 1;">
                                                    <i class="fa fa-hourglass-start" aria-hidden="true" style="margin-right: 5px; color: #6e7072; align-content: center"></i>
                                                    <div class="left-side-input">
                                                        <p class="field-title">Start Date & Time</p>
                                                        <div class="event-start"><?php echo date('l, F d, Y | h:i A', strtotime($row['date_start'] . ' ' . $row['timestart'])) ?></div>
                                                    </div>
                                                </div>
                                                <div style="display: flex; flex-direction: row; flex: 1;">
                                                    <i class="fa fa-hourglass-end" aria-hidden="true" style="margin-right: 5px; color: #6e7072; align-content: center"></i>
                                                    <div class="right-side-input">
                                                        <p class="field-title">End Date & Time</p>
                                                        <div class="event-end"><?php echo date('l, F d, Y | h:i A', strtotime($row['date_end'] . ' ' . $row['timeend'])) ?></div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="input-flex">
                                                <div style="display: flex; flex-direction: row; flex: 1;">
                                                    <i class="fa fa-user-o" aria-hidden="true" style="margin-right: 5px; color: #6e7072; align-content: center"></i>
                                                    <div class="left-side-input">
                                                        <p class="field-title">Posted By</p>
                                                        <div class="posted-by"><?php echo $rowPosted['firstName'] . " " . $rowPosted['lastName'] ?></div>
                                                    </div>
                                                </div>
                                                <div style="display: flex; flex-direction: row; flex: 1;">
                                                    <i class="fa fa-building" aria-hidden="true" style="margin-right: 5px; color: #6e7072; align-content: center"></i>
                                                    <div class="right-side-input">
                                                        <p class="field-title">Target Department</p>
                                                        <div class="posted-by"><?php echo $row['event_course'] ?></div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="input-flex">
                                                <div style="display: flex; flex-direction: row; flex: 1;">
                                                    <i class="fa fa-id-badge" aria-hidden="true" style="margin-right: 5px; color: #6e7072; align-content: center"></i>
                                                    <div class="left-side-input">
                                                        <p class="field-title">Year Level of Target Participants</p>
                                                        <div class="year-level"><?php echo htmlspecialchars($rowPosted['yr'], ENT_QUOTES, 'UTF-8'); ?></div>
                                                    </div>
                                                </div>
                                                <?php
                                                    if ($rowPosted['isDiscipline'] == 1) {
                                                        echo '
                                                        <div style="display: flex; flex-direction: row; flex: 1;">
                                                            <i class="fa fa-university" aria-hidden="true" style="margin-right: 5px; color: #6e7072; align-content: center"></i>
                                                            <div class="right-side-input">
                                                                <p class="field-title">Event Type</p>
                                                                <div class="event-type">Discipline-based</div>
                                                            </div>
                                                        </div>';
                                                    } else {
                                                        echo '
                                                        <div style="display: flex; flex-direction: row; flex: 1;">
                                                            <i class="fa fa-lightbulb-o" aria-hidden="true" style="margin-right: 5px; color: #6e7072; align-content: center"></i>
                                                            <div class="right-side-input">
                                                                <p class="field-title">Event Type</p>
                                                                <div class="event-type">Non Discipline-based</div>
                                                            </div>
                                                        </div>';
                                                    }
                                                ?>
                                            </div>
                                            <div class="input-flex">
                                                <div style="display: flex; flex-direction: row; flex: 1;">
                                                    <i class="fa fa-users" aria-hidden="true" style="margin-right: 5px; color: #6e7072; align-content: center"></i>
                                                    <div class="left-side-input" style="align-content: center;">
                                                        <?php
                                                        $selectchecktype = "SELECT * FROM tblusers WHERE user_id=$user_id AND userType='Student'";
                                                        $resultchecktype = mysqli_query($conn, $selectchecktype);
                                                        $selectcheck = "SELECT * FROM tblsubmission WHERE event_id=" . $row['event_id'] . " AND uid=$user_id";
                                                        $resultcheck = mysqli_query($conn, $selectcheck);
                                                        $checkSubmitted = "SELECT * FROM tblsubmission WHERE event_id=" . $row['event_id'] . " AND uid=$user_id AND file_attached<>''";
                                                        $checkFile = mysqli_query($conn, $checkSubmitted);
                                                        $checkDonationFileSubmitted = "SELECT * FROM tblsubmission WHERE event_id=" . $row['event_id'] . " AND uid=$user_id AND file_donation_receipt<>''";
                                                        $checkDonationFile = mysqli_query($conn, $checkDonationFileSubmitted);
                                                        
                                                        $countQuery = "SELECT COUNT(*) AS participant_count FROM tblsubmission WHERE event_id = " . $row['event_id'] . "";
                                                        $resultCount = mysqli_query($conn, $countQuery);
                                                        $rowParticipants = mysqli_fetch_assoc($resultCount);
                                                        $participant_count = $rowParticipants['participant_count'];
                                                        $current_participant_count = $row['current_participant_count'];
                                                        $waiting_list_count = $rowPosted['waiting_list_count'];
                                                        if ($resultCount) {
                                                            echo '<p class="field-title">Participants</p>';
                                                            echo '<p class="participants">' . $current_participant_count . ' / ' . $row['participant_limit'];
                                                            if ($waiting_list_count > 0) {
                                                                echo ' (' . $waiting_list_count . ' waiting list)';
                                                            }
                                                            echo '</p>';
                                                        } else {
                                                            // Error handling
                                                            echo "Error: " . mysqli_error($conn);
                                                        }
                                                        ?>
                                                    </div>
                                                </div>
                                                <div style="display: flex; flex-direction: row; flex: 1;">
                                                    <?php
                                                        if ($rowPosted['isDonation'] == 0 && ($rowPosted['isDiscipline'] == 0 || $rowPosted['isDiscipline'] == 1)) {
                                                            echo '
                                                            <i class="fa fa-road" aria-hidden="true" style="margin-right: 5px; color: #6e7072; align-content: center"></i>
                                                            <div class="right-side-input" style="align-content: center;">
                                                                <p class="field-title">Approach</p>
                                                                <div class="event-approach">' . htmlspecialchars($row['approach_name'], ENT_QUOTES, 'UTF-8') . '</div>
                                                            </div>';
                                                        }
                                                    ?>
                                                </div>
                                            </div>
                                            <?php
                                                if ($rowPosted['isDonation'] == 0 && ($rowPosted['isDiscipline'] == 0 || $rowPosted['isDiscipline'] == 1)) {
                                                    echo '
                                                    <div style="display: flex; flex-direction: row; flex: 1;">
                                                        <i class="fa fa-globe" aria-hidden="true" style="margin-right: 5px; color: #6e7072; align-content: center"></i>
                                                        <div class="left-side-input">
                                                            <p class="field-title">Scope</p>
                                                            <div class="event-scope">' . htmlspecialchars($row['scope_name'], ENT_QUOTES, 'UTF-8') . '</div>
                                                        </div>
                                                    </div>';
                                                }
                                            ?>
                                            <?php 
                                                if ($rowPosted['isDonation'] == 0) {
                                                    echo '<div class="table-container" style="margin-bottom: 10px; padding: 15px; border-radius: 15px">';
                                                        echo '<table id="CESPointsTableDisplay" class="cust" style="background: #c1f7ca; margin-bottom: 8px; color: black">';
                                                            echo '<tr style="background: transparent;">';
                                                                echo '<th colspan="2" style="padding-bottom: 5px; font-size: 15px; background: transparent; font-weight: bold; text-align: center">';
                                                                    echo '<p>Event CES Points Matrix</p>';
                                                                echo '</th>';
                                                            echo '</tr>';
                                                            echo '<tr style="background: transparent">';
                                                                echo '<th style="padding-bottom: 5px; font-size: 15px; background: transparent; font-weight: bold">';
                                                                    echo '<p>Role</p>';
                                                                echo '</th>';
                                                                echo '<th style="padding-bottom: 5px; font-size: 15px; text-align: center; background: transparent; font-weight: bold">';
                                                                    echo '<p>Equivalent CES Points</p>';
                                                                echo '</th>';
                                                            echo '</tr>';
                                                            // Fetch formula from tblformula
                                                            $queryFormula = "SELECT formula_text FROM tblformula WHERE formula_id = 1";
                                                            $resultFormula = $conn->query($queryFormula);
                                                            $formulaText = $resultFormula->fetch_assoc()['formula_text'];
                                                                // Replace percentage with decimal
                                                            $formulaText = preg_replace_callback('/(\d+)%/', function($matches) {
                                                                return $matches[1] / 100;
                                                            }, $formulaText);
                                                                // Get all roles
                                                            $roles_query = "SELECT * FROM tblroles ORDER BY points ASC";
                                                            $roles_result = $conn->query($roles_query);
                                                                while ($role = mysqli_fetch_assoc($roles_result)) {
                                                                // Create a copy of formula text for this role
                                                                $roleFormula = $formulaText;
                                                                
                                                                // Replace placeholders with actual values for this event
                                                                $placeholders = [
                                                                    'SELECT Role FROM tblevent WHERE event_id = $event_id' => $role['points'],
                                                                    'SELECT beneficiary FROM tblevent WHERE event_id = $event_id' => "(SELECT beneficiary FROM tblevent WHERE event_id = {$row['event_id']})",
                                                                    'SELECT approach FROM tblevent WHERE event_id = $event_id' => "(SELECT approach FROM tblevent WHERE event_id = {$row['event_id']})",
                                                                    'SELECT scope FROM tblevent WHERE event_id = $event_id' => "(SELECT scope FROM tblevent WHERE event_id = {$row['event_id']})",
                                                                    'SELECT nature_of_event FROM tblevent WHERE event_id = $event_id' => "(SELECT nature_of_event FROM tblevent WHERE event_id = {$row['event_id']})",
                                                                    'SELECT no_of_hrs FROM tblevent WHERE event_id = $event_id' => "(SELECT no_of_hrs FROM tblevent WHERE event_id = {$row['event_id']})"
                                                                ];
                                                                    foreach ($placeholders as $key => $value) {
                                                                    $roleFormula = str_replace($key, $value, $roleFormula);
                                                                }
                                                                    // Calculate points using the formula
                                                                $points_query = "SELECT FORMAT(({$roleFormula}), 2) as points";
                                                                $points_result = $conn->query($points_query);
                                                                $points = $points_result->fetch_assoc()['points'];
                                                                echo '<tr style="background: transparent">';
                                                                    echo '<td style="padding-bottom: 5px; font-size: 15px; ">';
                                                                        echo htmlspecialchars($role['role']);
                                                                    echo '</td>';
                                                                    echo '<td style="padding-bottom: 5px; font-size: 15px; text-align: center">';
                                                                        echo $points;
                                                                    echo '</td>';
                                                                echo '</tr>';
                                                            }
                                                        echo '</table>';
                                                    echo '</div>';
                                                } else if ($rowPosted['isDonation'] == 1) {
                                                    echo '<div class="table-container" style="margin-bottom: 10px; padding: 15px; border-radius: 15px">';
                                                        echo '<table id="CESPointsTableDisplay" class="cust" style="background: #c1f7ca; margin-bottom: 0; color: black">';
                                                            echo '<tr style="background: transparent">';
                                                                echo '<th colspan="2" style="padding-bottom: 5px; font-size: 15px; background: transparent; font-weight: bold; text-align: center">';
                                                                    echo '<p>CES Points</p>';
                                                                echo '</th>';
                                                            echo '</tr>';
                                                            echo '<tr style="background: transparent">';
                                                                echo '<th style="padding-bottom: 5px; font-size: 15px; background: transparent; font-weight: bold">';
                                                                    echo '<p>Donation Amount (₱)</p>';
                                                                echo '</th>';
                                                                echo '<th style="padding-bottom: 5px; font-size: 15px; background: transparent; font-weight: bold; text-align: center">';
                                                                    echo '<p>Equivalent CES Points</p>';
                                                                echo '</th>';
                                                            echo '</tr>';
                                                        // Fetch donation amounts and points from tblevent_donation_points
                                                        $queryDonationPoints = "SELECT * FROM tblevent_donation_points WHERE event_id = " . $row['event_id'] . " ORDER BY amount ASC";
                                                        $resultDonationPoints = $conn->query($queryDonationPoints);
                                                        while ($rowDonationPoints = mysqli_fetch_assoc($resultDonationPoints)) {
                                                            echo '<tr style="background: transparent">';
                                                                echo '<td style="padding-bottom: 5px; font-size: 15px; ">';
                                                                    echo '₱' . $rowDonationPoints['amount'];
                                                                echo '</td>';
                                                                echo '<td style="padding-bottom: 5px; font-size: 15px; text-align: center">';
                                                                    echo $rowDonationPoints['points'];
                                                                echo '</td>';
                                                            echo '</tr>';
                                                        }
                                                        echo '</table>';
                                                    echo '</div>';
                                                }
                                            ?>
                                            
                                            <?php
                                            if (mysqli_num_rows($resultchecktype) > 0) {
                                                if (mysqli_num_rows($resultcheck) > 0) {
                                                    // Check if user is in waiting list for this specific event
                                                    $checkWaitingList = $conn->prepare("
                                                        SELECT isWaitingList 
                                                        FROM tblsubmission 
                                                        WHERE event_id = ? AND uid = ?
                                                    ");
                                                    $checkWaitingList->bind_param("ii", $row['event_id'], $user_id);
                                                    $checkWaitingList->execute();
                                                    $waitingListResult = $checkWaitingList->get_result();
                                                    $waitingListRow = $waitingListResult->fetch_assoc();

                                                    if ($waitingListRow && $waitingListRow['isWaitingList'] == 1) {
                                                        echo '<p class="already-registered"><i class="fa fa-check-circle" aria-hidden="true" style="margin-right: 3px"></i>You are in the waiting list</p>';
                                                    } else {
                                                        echo '<p class="already-registered"><i class="fa fa-check-circle" aria-hidden="true" style="margin-right: 3px"></i>You already registered to this event</p>';
                                                    }
                                                    
                                                    if (mysqli_num_rows($checkFile) > 0 || mysqli_num_rows($checkDonationFile) > 0) {
                                                        echo '<p class="already-registered"><i class="fa fa-check-circle" aria-hidden="true" style="margin-right: 3px"></i>File Submitted</p>';
                                                        echo '<div style="display: flex; flex-direction: row">';
                                                        if ($rowPosted['isDonation'] == 0) {
                                                            echo '<button class="join-event" onclick="openResubmitModal(\'reSubmitFile\', ' . htmlspecialchars(json_encode($row['event_name']), ENT_QUOTES, 'UTF-8') . ', ' . htmlspecialchars(json_encode($row['event_details']), ENT_QUOTES, 'UTF-8') . ', ' . htmlspecialchars(json_encode($row['event_id']), ENT_QUOTES, 'UTF-8') . ', \'' . $row['file_attached'] . '\', \'' . $row['file_attachedA'] . '\', \'' . $row['file_attachedB'] . '\', \'' . $row['file_attachedC'] . '\', \'' . $rowPosted['isDonation'] . '\')" style="border: none"><i class="fa fa-pencil-square" aria-hidden="true" style="margin-right: 6px"></i>Resubmit Files</button>';
                                                        } else {
                                                            echo '<button class="join-event" onclick="openResubmitDonationModal(\'reSubmitFile\', ' . htmlspecialchars(json_encode($row['event_name']), ENT_QUOTES, 'UTF-8') . ', ' . htmlspecialchars(json_encode($row['event_details']), ENT_QUOTES, 'UTF-8') . ', ' . htmlspecialchars(json_encode($row['event_id']), ENT_QUOTES, 'UTF-8') . ', \'' . $row['file_donation_receipt'] . '\', \'' . $rowPosted['isDonation'] . '\')" style="border: none"><i class="fa fa-pencil-square" aria-hidden="true" style="margin-right: 6px"></i>Resubmit Files</button>';
                                                        }
                                                        echo '</div>';
                                                    } else if ($waitingListRow && $waitingListRow['isWaitingList'] == 1) {
                                                        echo '<div style="display: flex; flex-direction: row">';
                                                        echo '<button class="grey-button" style="color: #6E6E6E; border: none"><i class="fa fa-file" aria-hidden="true" style="margin-right: 6px"></i>Submit File</button>';
                                                        echo '<button class="grey-button" onclick="cancelRegisterModal(\'cancelRegister\', \'' . $row['event_id'] . '\')"><i class="fa fa-times" aria-hidden="true" style="margin-right: 6px"></i>Cancel Registration</button>';
                                                        echo '</div>';
                                                    } else {
                                                        echo '<div style="display: flex; flex-direction: row">';
                                                        echo '<button class="join-event" onclick="openSubmitModal(\'submitFile\', ' . 
                                                            htmlspecialchars(json_encode($row['event_name']), ENT_QUOTES, 'UTF-8') . ', ' . 
                                                            htmlspecialchars(json_encode($row['event_details']), ENT_QUOTES, 'UTF-8') . ', ' . 
                                                            htmlspecialchars(json_encode($row['event_id']), ENT_QUOTES, 'UTF-8') . ', ' .
                                                            htmlspecialchars(json_encode($row['isDonation']), ENT_QUOTES, 'UTF-8') . ')" style="border: none"><i class="fa fa-file" aria-hidden="true" style="margin-right: 6px"></i>Submit File</button>';
                                                        echo '<button class="grey-button" onclick="cancelRegisterModal(\'cancelRegister\', \'' . $row['event_id'] . '\')"><i class="fa fa-times" aria-hidden="true" style="margin-right: 6px"></i>Cancel Registration</button>';
                                                        echo '</div>';
                                                    }
                                                } else {
                                                    // Get total non-discipline points for current user
                                                    $checkNonDisciplinePoints = $conn->prepare("
                                                        SELECT IFNULL(SUM(S.Points), 0) as total_non_discipline_points
                                                        FROM tblsubmission S 
                                                        JOIN tblevent E ON S.event_id = E.event_id
                                                        WHERE S.uid = ? AND E.isDiscipline = 0
                                                    ");
                                                    $checkNonDisciplinePoints->bind_param("i", $user_id);
                                                    $checkNonDisciplinePoints->execute();
                                                    $pointsResult = $checkNonDisciplinePoints->get_result();
                                                    $pointsData = $pointsResult->fetch_assoc();
                                                    $non_discipline_points = $pointsData['total_non_discipline_points'];
                                                    
                                                    // Check if the event has already started
                                                    $current_datetime = date('Y-m-d H:i:s');
                                                    $event_datetime = $row['date_start'] . ' ' . $row['timestart'];
                                                    
                                                    // Close the registration after 2 days before the event
                                                    if (strtotime($current_datetime) >= strtotime($event_datetime) - 2*24*60*60) {
                                                        echo '<p class="already-registered" style="color: crimson;"><i class="fa fa-exclamation-triangle" aria-hidden="true"></i> Cannot Join Event. Registration has already closed</p>';
                                                    } 

                                                    else if (strtotime($current_datetime) >= strtotime($event_datetime)) {
                                                        echo '<p class="already-registered" style="color: crimson;"><i class="fa fa-exclamation-triangle" aria-hidden="true"></i> Cannot Join Event. Event already started</p>';
                                                    } 
                                                    
                                                    // Check if event is full
                                                    elseif ($current_participant_count >= $row['participant_limit']) {
                                                        echo '<p class="already-registered" style="color: crimson;"><i class="fa fa-exclamation-triangle" aria-hidden="true"></i> Cannot Join Event. Event is already full</p>';
                                                    }
                                                    // Check if user has reached 60 points
                                                    elseif ($total_ces_points >= 60 && $current_participant_count < $row['participant_limit'] && $non_discipline_points < 18 && $rowPosted['isDiscipline'] == 1) {
                                                        // echo '<p class="already-registered" style="color: crimson;"><i class="fa fa-exclamation-triangle" aria-hidden="true"></i> Cannot Join Event. You have already reached the required CES Points (60)</p>';
                                                        echo '<p class="already-registered" style="color: crimson;"><i class="fa fa-exclamation-triangle" aria-hidden="true"></i> You have reached the required CES Points (60)</p>';
                                                        echo '<button class="join-event" onclick="openJoinEventMaxPointsModal(\'joinEventMaxPoints\', ' . 
                                                            htmlspecialchars(json_encode($row['event_name']), ENT_QUOTES, 'UTF-8') . ', ' . 
                                                            htmlspecialchars(json_encode($row['event_details']), ENT_QUOTES, 'UTF-8') . ', ' . 
                                                            htmlspecialchars(json_encode($row['event_id']), ENT_QUOTES, 'UTF-8') . ')" style="border: none"><i class="fa fa-sign-out" aria-hidden="true" style="margin-right: 6px"></i>Join Event Anyway</button>';
                                                    }
                                                    elseif ($total_ces_points >= 60 && $current_participant_count < $row['participant_limit'] && $non_discipline_points >= 18 && $rowPosted['isDiscipline'] == 1) {
                                                        // echo '<p class="already-registered" style="color: crimson;"><i class="fa fa-exclamation-triangle" aria-hidden="true"></i> Cannot Join Event. You have already reached the required CES Points (60)</p>';
                                                        echo '<p class="already-registered" style="color: crimson;"><i class="fa fa-exclamation-triangle" aria-hidden="true"></i> You have reached the required CES Points (60).</p>';
                                                        echo '<button class="join-event" onclick="openJoinEventMaxPointsModal(\'joinEventMaxPoints\', ' . 
                                                            htmlspecialchars(json_encode($row['event_name']), ENT_QUOTES, 'UTF-8') . ', ' . 
                                                            htmlspecialchars(json_encode($row['event_details']), ENT_QUOTES, 'UTF-8') . ', ' . 
                                                            htmlspecialchars(json_encode($row['event_id']), ENT_QUOTES, 'UTF-8') . ')" style="border: none"><i class="fa fa-sign-out" aria-hidden="true" style="margin-right: 6px"></i>Join Event Anyway</button>';
                                                    }
                                                    // Check non-disciplined event points limit
                                                    elseif ($rowPosted['isDiscipline'] == 0 && $non_discipline_points >= 18) {
                                                        echo '<p class="already-registered" style="color: crimson;"><i class="fa fa-exclamation-triangle" aria-hidden="true"></i> Cannot Join Event. You\'ve reached the maximum points (18) for Non-Disciplined Events</p>';
                                                    }
                                                    else {
                                                        echo '<button class="join-event" onclick="openSubmitModal(\'joinEvent\', ' . 
                                                            htmlspecialchars(json_encode($row['event_name']), ENT_QUOTES, 'UTF-8') . ', ' . 
                                                            htmlspecialchars(json_encode($row['event_details']), ENT_QUOTES, 'UTF-8') . ', ' . 
                                                            htmlspecialchars(json_encode($row['event_id']), ENT_QUOTES, 'UTF-8') . ')" style="border: none"><i class="fa fa-sign-out" aria-hidden="true" style="margin-right: 6px"></i>Join Event</button>';
                                                    }
                                                }
                                            } else {
                                                if($userType == "Faculty"){
                                                    echo '<button class="green-button" onclick="window.location.href=\'view_submission.php?pageid=ViewSubmissionsAndParticipants&&event_id=' . $eventid . '\'"><i class="fa fa-users" aria-hidden="true" style="margin-right: 6px"></i>View Participants</button>';
                                                } elseif ($userType == "CES Representative"){
                                                    echo '<button class="green-button" onclick="window.location.href=\'view_submission.php?pageid=ViewSubmissionsAndParticipants&&event_id=' . $eventid . '\'"><i class="fa fa-users" aria-hidden="true" style="margin-right: 6px"></i>View Participants</button>';
                                                    if ($user_id == $row['user_id']) {
                                                        echo '<button class="grey-button" onclick="openModal(\'cancelEvent\', ' . htmlspecialchars(json_encode($row['event_name']), ENT_QUOTES, 'UTF-8') . ', ' . htmlspecialchars(json_encode($row['event_details']), ENT_QUOTES, 'UTF-8') . ', ' . htmlspecialchars(json_encode($row['event_id']), ENT_QUOTES, 'UTF-8') . ')"><i class="fa fa-times" aria-hidden="true" style="margin-right: 6px"></i>Cancel Event</button>';
                                                    }
                                                } elseif ($userType == "CES Coordinator"){
                                                    echo '<button class="green-button" onclick="window.location.href=\'view_submission.php?pageid=ViewSubmissionsAndParticipants&&event_id=' . $eventid . '\'"><i class="fa fa-users" aria-hidden="true" style="margin-right: 6px"></i>View Participants</button>';
                                                    echo '<button class="grey-button" onclick="openModal(\'cancelEvent\', ' . htmlspecialchars(json_encode($row['event_name']), ENT_QUOTES, 'UTF-8') . ', ' . htmlspecialchars(json_encode($row['event_details']), ENT_QUOTES, 'UTF-8') . ', ' . htmlspecialchars(json_encode($row['event_id']), ENT_QUOTES, 'UTF-8') . ')"><i class="fa fa-times" aria-hidden="true" style="margin-right: 6px"></i>Cancel Event</button>';
                                                }
                                            }
                                            ?>
                                        </div>
                                    <?php endwhile; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div id="announcementList" class="content-container-ann">
                        <div class="container-content-title">
                            <h1 class="content-title-no-background" style="color: black; padding-top: 15px; padding-left: 15px">
                                <div class="input-flex">
                                    <div class="left-side-input">
                                        <div style="display: flex; flex-direction: row;">
                                            <i class="fa fa-bullhorn" style="padding-right: 5px"></i>Announcements
                                            <?php 
                                                if ($userType == "CES Coordinator"){
                                                    $selectQueryCountAnnouncements = $conn->prepare("SELECT COUNT(*) AS announcement_count FROM tblannouncement WHERE status = True");
                                                } else if ($userType == "CES Representative" || $userType == "Faculty"){
                                                    // CES Representative can see events of their own course regardless of year level
                                                    $selectQueryCountAnnouncements = $conn->prepare("SELECT COUNT(*) AS announcement_count FROM tblannouncement WHERE status = True AND (course = 'All Engineering Programs' OR course IN (SELECT course FROM tblusers WHERE user_id = ?))");
                                                    $selectQueryCountAnnouncements->bind_param("i", $user_id);
                                                } else if ($userType == "Student"){
                                                    // Student can only see events of their own course and year level
                                                    $selectQueryCountAnnouncements = $conn->prepare("SELECT COUNT(*) AS announcement_count FROM tblannouncement WHERE status = True AND ((course = 'All Engineering Programs' OR course = ?) AND (yr = ? OR yr = 'All Year Levels'))");
                                                    $selectQueryCountAnnouncements->bind_param("ss", $course, $yr);
                                                }
                                                $selectQueryCountAnnouncements->execute();
                                                $resultCountAnnouncements = $selectQueryCountAnnouncements->get_result();
                                                $rowCountAnnouncements = $resultCountAnnouncements->fetch_assoc();
                                            ?>
                                            <p id="announcement-count" style="margin-left: 5px; margin-right: 5px; color: #6E6E6E">(<?php echo $rowCountAnnouncements['announcement_count']; ?>)</p>
                                        </div>
                                    </div>
                                    <?php 
                                        if ($userType != "Student" && $userType != "Faculty"){
                                            echo '<div class="right-side-input-2">';
                                            echo '<button class="green-button" onclick="window.location.href=\'announcement_form.php?pageid=Announcements\'"><i class="fa fa-plus-square" aria-hidden="true" style="padding-right: 5px"></i> New Announcement</button>';
                                            echo '</div>';
                                        }
                                    ?>
                                    
                                </div>
                            </h1>
                            <div class="split-con">
                                <div class="search-column" style="margin-left: 15px;" >
                                    <label for="search-bar1" style="margin-right: 3px; color: black">Search:</label>
                                    <input type="text" name="search-bar1" id="search-bar1" placeholder="Announcement Title or Details" class="search-bar1" onkeyup="searchAnnouncement()">
                                </div>
                                <div class="sort-column" style="margin-right: 20px">
                                    <label for="sort-announcement" style="margin-right: 3px; color: black">Sort By:</label>
                                    <select id="sort-announcement" name="sort-announcement" onchange="sortTableAnnouncement()">
                                        <option value="">~</option>
                                        <option value="0_asc">Announcement Title (A-Z)</option>
                                        <option value="0_desc">Announcement Title (Z-A)</option>
                                        <option value="1_asc">Announcement Details (A-Z)</option>
                                        <option value="1_desc">Announcement Details (Z-A)</option>
                                        <option value="2_asc">Date Posted (Oldest First)</option>
                                        <option value="2_desc">Date Posted (Newest First)</option>
                                    </select>
                                </div>
                            </div>
                            <div class="scroll-div">
                                <div id="announcementContainer">
                                    <?php $counter = 0; ?>
                                    <?php while ($row = mysqli_fetch_assoc($resultAnn)): ?>
                                        <?php
                                            $counter++;
                                            $annid = $row['ann_id'];
                                            $ann_name = $row['ann_name'];
                                            $ann_details = $row['ann_details'];
                                            $dateposted = $row['dateposted'];
                                            $course = $row['course'];
                                            
                                            // Prepared statement for fetching announcement details
                                            $selectQueryC = "SELECT AN.ann_id, AN.ann_name, AN.ann_details, AN.course, AN.dateposted AS dateposted, U.firstName, U.lastName, AN.status, U.userType, AN.yr
                                                            FROM tblannouncement AN 
                                                            LEFT JOIN tblusers U ON AN.uid = U.user_id 
                                                            WHERE AN.ann_id = ?";
                                            $stmt = $conn->prepare($selectQueryC);
                                            $stmt->bind_param("i", $annid); // Bind the parameter as an integer
                                            $stmt->execute();
                                            $resultPostedbyA = $stmt->get_result();
                                            $rowPostedA = $resultPostedbyA->fetch_assoc();

                                            $encoded_ann_details = json_encode($ann_details);
                                        ?>
                                        <div class="content-box" data-index="<?php echo $counter; ?>">
                                            <span class="tip tip-left"></span>
                                            <div class="green-bar-vertical" style="margin-bottom: 10px">
                                                <pre class="announcement-title" style="word-break: break-word; white-space: pre-wrap;"><?php echo htmlspecialchars($ann_name, ENT_QUOTES, 'UTF-8'); ?></pre>
                                            </div>
                                            <pre class="announcement-details" style="word-break: break-word; white-space: pre-wrap;"><?php echo htmlspecialchars($ann_details, ENT_QUOTES, 'UTF-8'); ?></pre>
                                            <div class="input-flex">
                                                <div style="display: flex; flex-direction: row; flex: 1;">
                                                    <i class="fa fa-building" aria-hidden="true" style="margin-right: 5px; color: #6e7072; align-content: center"></i>
                                                    <div class="left-side-input">
                                                        <p class="field-title">Department</p>
                                                        <div class="posted-by"><?php echo htmlspecialchars($rowPostedA['course'], ENT_QUOTES, 'UTF-8'); ?></div>
                                                    </div>
                                                </div>
                                                <div style="display: flex; flex-direction: row; flex: 1;">
                                                    <i class="fa fa-calendar-o" aria-hidden="true" style="margin-right: 5px; color: #6e7072; align-content: center"></i>
                                                    <div class="right-side-input">
                                                        <p class="field-title">Posted On</p>
                                                        <div class="posted-on"><?php echo htmlspecialchars($dateposted, ENT_QUOTES, 'UTF-8'); ?></div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="input-flex">
                                                <div style="display: flex; flex-direction: row; flex: 1;">
                                                    <i class="fa fa-user-o" aria-hidden="true" style="margin-right: 5px; color: #6e7072; align-content: center"></i>
                                                    <div class="left-side-input">
                                                        <p class="field-title">Posted By</p>
                                                        <div class="posted-on"><?php echo htmlspecialchars($rowPostedA['firstName'] . " " . $rowPostedA['lastName'], ENT_QUOTES, 'UTF-8'); ?></div>
                                                    </div>
                                                </div>
                                                <div style="display: flex; flex-direction: row; flex: 1;">
                                                    <i class="fa fa-id-badge" aria-hidden="true" style="margin-right: 5px; color: #6e7072; align-content: center"></i>
                                                    <div class="left-side-input">
                                                        <p class="field-title">Year</p>
                                                        <div class="posted-on"><?php echo htmlspecialchars($rowPostedA['yr'], ENT_QUOTES, 'UTF-8'); ?></div>
                                                    </div>
                                                </div>
                                            </div>
                                            <?php
                                            if($userType == "CES Representative" && $user_id == $row['uid']){
                                                echo '<button class="green-button" onclick="openModalEditAnn(\'editAnnouncement\', ' . htmlspecialchars(json_encode($ann_name), ENT_QUOTES, 'UTF-8') . ', ' . htmlspecialchars(json_encode($ann_details), ENT_QUOTES, 'UTF-8') . ', ' . htmlspecialchars(json_encode($annid), ENT_QUOTES, 'UTF-8') . ', ' . htmlspecialchars(json_encode($course), ENT_QUOTES, 'UTF-8') . ', ' . htmlspecialchars(json_encode($rowPostedA['yr']), ENT_QUOTES, 'UTF-8') . ')" style="margin-right: 10px"><i class="fa fa-pencil-square" aria-hidden="true" style="margin-right: 6px"></i>Edit</button>';
                                                echo '<button class="grey-button" onclick="openModalAnn(\'deleteAnnouncement\', ' . htmlspecialchars(json_encode($ann_name), ENT_QUOTES, 'UTF-8') . ', ' . htmlspecialchars(json_encode($ann_details), ENT_QUOTES, 'UTF-8') . ', ' . htmlspecialchars(json_encode($annid), ENT_QUOTES, 'UTF-8') . ', ' . htmlspecialchars(json_encode($course), ENT_QUOTES, 'UTF-8') . ')"><i class="fa fa-trash" aria-hidden="true" style="margin-right: 6px"></i>Delete Announcement</button>';
                                            } elseif ($userType == "CES Coordinator") {
                                                echo '<button class="green-button" onclick="openModalEditAnn(\'editAnnouncement\', ' . htmlspecialchars(json_encode($ann_name), ENT_QUOTES, 'UTF-8') . ', ' . htmlspecialchars(json_encode($ann_details), ENT_QUOTES, 'UTF-8') . ', ' . htmlspecialchars(json_encode($annid), ENT_QUOTES, 'UTF-8') . ', ' . htmlspecialchars(json_encode($course), ENT_QUOTES, 'UTF-8') . ', ' . htmlspecialchars(json_encode($rowPostedA['yr']), ENT_QUOTES, 'UTF-8') . ')" style="margin-right: 10px"><i class="fa fa-pencil-square" aria-hidden="true" style="margin-right: 6px"></i>Edit</button>';
                                                echo '<button class="grey-button" onclick="openModalAnn(\'deleteAnnouncement\', ' . htmlspecialchars(json_encode($ann_name), ENT_QUOTES, 'UTF-8') . ', ' . htmlspecialchars(json_encode($ann_details), ENT_QUOTES, 'UTF-8') . ', ' . htmlspecialchars(json_encode($annid), ENT_QUOTES, 'UTF-8') . ', ' . htmlspecialchars(json_encode($course), ENT_QUOTES, 'UTF-8') . ')"><i class="fa fa-trash" aria-hidden="true" style="margin-right: 6px"></i>Delete Announcement</button>';
                                            }
                                            ?>
                                        </div>
                                    <?php endwhile; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Join Event Modal -->
    <div id="joinEventModal" class="modal">
        <div class="modal-content" style="max-width: 500px; padding: 15px;">
            <h1 style="color: #334b35; font-size: 50px"><i class="fa fa-sign-out" aria-hidden="true"></i></h1>
            <p>Proceed to join this event?</p>
            <form action="join_event.php" method="POST" enctype="multipart/form-data" id="joinEventForm">
                <div class="floating-label-container">
                    <textarea id='desc_name' rows="2" name="desc_name" style="padding-right: 10px; resize: none; font-size: 23px; font-weight: bolder; box-shadow: none" required placeholder=" " class="floating-label-input" readonly></textarea>
                    <label for="desc_name" class="floating-label">Event Title</label>
                </div>
                <div class="floating-label-container">
                    <textarea id='details' rows="2" name="details" style="padding-right: 10px; resize: none; font-size: 23px; font-weight: bolder; box-shadow: none" required placeholder=" " class="floating-label-input" readonly></textarea>
                    <label for="details" class="floating-label">Event Venue</label>
                </div>
                <div style="display: none; height: 0">
                    <input type="hidden" class="eventid" name="event_id" value="<?php echo $event_id;  ?>" style="display: none;" readonly> 
                    <input type="hidden" class="id" name="user_id" value="<?php echo "$user_id";  ?>" style="display: none;" readonly> <br>
                    <input type="hidden" class="user" name="Empname" value="<?php echo $Fname." ".$Lname;  ?>" style="display: none;" readonly><br>
                    <input type="hidden" class="course" id='course' name="course" value="<?php echo $course  ?>" style="display: none;" readonly><br>
                    <input type="hidden" class="yr" id='yr' name="yr" value="<?php echo $yr  ?>" style="display: none;" readonly><br>
                </div>
            </form>
            <br>
            <div style="align-items: right; text-align: right; right: 0">
                <button class="cancel-button" type="button" onclick="closeModal('joinEvent')">No</button>
                <button class="join-event" type="submit" style="margin: 0" onclick="joinEventSubmit()">Yes, I want to join</button>
            </div>
        </div>
    </div>
    
    <!-- Join Event with 60+ Max Points Modal -->
    <div id="joinEventMaxPointsModal" class="modal">
        <div class="modal-content" style="padding: 15px;">
            <div class="red-bar-vertical">
                <h1 style="color: rgb(126, 11, 34); font-size: 50px"><i class="fa fa-exclamation-triangle" aria-hidden="true"></i></h1>
                <p>You have already reached the required CES Points (60). Proceed to join event anyway?</p>
                <br>
                <p style="font-size: 14px; color: #6E6E6E;">You will be placed at the Waiting List</p>
                <form action="join_event.php" method="POST" enctype="multipart/form-data" id="joinEventMaxPointsForm">
                    <div style="display: none; height: 0">
                        <input id='desc_name' name="desc_name" style="display: none;" readonly>
                        <input id='details' name="details" style="display: none;" readonly>
                        <input type="hidden" class="eventid" name="event_id" value="<?php echo $event_id;  ?>" style="display: none;" readonly> 
                        <input type="hidden" class="id" name="user_id" value="<?php echo "$user_id";  ?>" style="display: none;" readonly> <br>
                        <input type="hidden" class="user" name="Empname" value="<?php echo $Fname." ".$Lname;  ?>" style="display: none;" readonly><br>
                        <input type="hidden" class="course" id='course' name="course" value="<?php echo $course  ?>" style="display: none;" readonly><br>
                        <input type="hidden" class="yr" id='yr' name="yr" value="<?php echo $yr  ?>" style="display: none;" readonly><br>
                    </div>
                </form>
                <br>
                <div style="align-items: right; text-align: right; right: 0">
                    <button class="cancel-button" type="button" onclick="closeModal('joinEventMaxPoints')">No</button>
                    <button class="red-button" type="submit" style="margin: 0" onclick="joinEventMaxPointsSubmit()">Yes, join anyway</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Submit File Modal -->
    <div id="submitFileModal" class="modal">
        <div class="modal-content" style="padding: 15px;">
            <p>Submit File</p>
            <?php include('error_message.php'); ?>
            <form action="submit_form.php" method="POST" enctype="multipart/form-data" id="submitFileForm">
                <div class="floating-label-container">
                    <textarea id='desc_name' rows="2" name="desc_name" style="padding-right: 10px; resize: none; font-size: 23px; font-weight: bolder; box-shadow: none" required placeholder=" " class="floating-label-input" readonly></textarea>
                    <label for="desc_name" class="floating-label">Event Title</label>
                </div>
                <div class="floating-label-container">
                    <textarea id='details' rows="2" name="details" style="padding-right: 10px; resize: none; font-size: 23px; font-weight: bolder; box-shadow: none" required placeholder=" " class="floating-label-input" readonly></textarea>
                    <label for="details" class="floating-label">Event Venue</label>
                </div>
                
                <input type="hidden" name="isDonation" value="">
                
                <div id="fileInputsContainer">
                    <!-- File inputs will be dynamically added here -->
                </div>
                
                <div style="display: none; height: 0">
                    <input type="hidden" name="event_id" value="" readonly>
                    <input type="hidden" name="user_id" value="<?php echo "$user_id"; ?>" readonly>
                    <input type="hidden" name="idnum" value="<?php echo "$id_num"; ?>" readonly>
                    <input type="hidden" name="Empname" value="<?php echo $Fname." ".$Lname; ?>" readonly>
                </div>
                
                <br>
                <div style="align-items: right; text-align: right; right: 0">
                    <button class="cancel-button" type="button" onclick="closeModal('submitFile')">Cancel</button>
                    <button class="join-event" type="submit" name="submit" style="margin: 0">Submit Files</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Cancel Registration Modal -->
    <div id="cancelRegisterModal" class="modal">
        <div class="modal-content" style="padding: 15px;">
            <div class="red-bar-vertical">
                <h1 style="color: rgb(126, 11, 34); font-size: 50px"><i class="fa fa-times" aria-hidden="true"></i></h1>
                <p>Proceed to cancel your registration?</p>
                <p style="font-size: 14px; color: #6E6E6E;">This will also delete the files you submitted</p>
                <form action="cancel_register.php" method="POST" enctype="multipart/form-data" style="display: none" id="cancelRegisterForm">
                    <input type="hidden" name="event_id" value="<?php echo $event_id;  ?>" readonly> 
                    <input type="hidden" name="user_id" value="<?php echo "$user_id";  ?>" readonly> <br>
                    <input type="hidden" name="Empname" value="<?php echo $Fname." ".$Lname;  ?>" readonly><br>
				    <input type="hidden" id='course' name="course" value="<?php echo $course  ?>" readonly><br>
                    <input type="hidden" id='yr' name="yr" value="<?php echo $yr  ?>" readonly><br>
                    <input type="hidden" id='idnum' name="idnum" value="<?php echo $id_num  ?>" readonly><br>
                </form>
                <br>
                <div style="align-items: right; text-align: right; right: 0">
                    <button class="cancel-button" onclick="closeModal('cancelRegister')">No</button>
                    <button class="red-button" type="submit" style="margin: 0" onclick="cancelRegisterSubmit()">Yes, I want to cancel</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Cancel Event Modal -->
    <div id="cancelEventModal" class="modal">
        <div class="modal-content" style="padding: 15px;">
            <div class="red-bar-vertical">
                <h1 style="color: rgb(126, 11, 34); font-size: 50px"><i class="fa fa-times" aria-hidden="true"></i></h1>
                <p>Proceed to cancel this event?</p>
                <p style="font-size: 14px; color: #6E6E6E;">You can still access cancelled events in the Archives</p>
                <form action="cancel_event.php" method="POST" enctype="multipart/form-data" style="display: none" id="cancelEve">
                    <input type="text" name="event_name" value="<?php echo $event_name;  ?>" readonly>
                    <input type="text" name="event_details" value="<?php echo $event_details;  ?>" readonly> 
                    <input type="text" name="event_id" value="<?php echo $event_id;  ?>" readonly>                    
                </form>
                <br>
                <div style="align-items: right; text-align: right; right: 0">
                    <button class="cancel-button" onclick="closeModal('cancelEvent')">No</button>
                    <button class="red-button" style="margin: 0" onclick="cancelEventSubmit()">Yes, I want to cancel</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Resubmit File Modal -->
    <div id="reSubmitFileModal" class="modal">
        <div class="modal-content" style="padding: 15px;">
            <p>Resubmit Files</p>
            <?php include('error_message.php'); ?>
            <form action="re_submit_form.php" method="POST" enctype="multipart/form-data" id="submitFileForm">
                <input type="hidden" name="isDonation" value="">
                <div id="resubmitFileInputsContainer">
                    <!-- File inputs will be dynamically added here -->
                </div>

                <br>
                <div style="display: none; height: 0">
                    <input type="hidden" name="event_id" value="<?php echo"$eventid";  ?>" style="display: none" readonly><br> 
                    <input type="hidden" name="user_id" value="<?php echo "$user_id"; ?>" style="display: none" readonly> <br>
                    <input type="hidden" name="idnum" value="<?php echo "$id_num"; ?>" style="display: none" readonly> <br>
                    <input type="hidden" name="Empname" value="<?php echo $Fname." ".$Lname; ?>" style="display: none" readonly><br>
                    <div class="floating-label-container">
                        <textarea id='desc_name' rows="2" name="desc_name" style="padding-right: 10px; resize: none; font-size: 23px; font-weight: bolder; box-shadow: none" required placeholder=" " class="floating-label-input" readonly></textarea>
                        <label for="desc_name" class="floating-label">Event Title</label>
                    </div>
                    <div class="floating-label-container">
                        <textarea id='details' rows="2" name="details" style="padding-right: 10px; resize: none; font-size: 23px; font-weight: bolder; box-shadow: none" required placeholder=" " class="floating-label-input" readonly></textarea>
                        <label for="details" class="floating-label">Event Venue</label>
                    </div>
                </div>
                <div style="align-items: right; text-align: right; right: 0">
                    <button class="cancel-button" type="button" onclick="closeModal('reSubmitFile')">Cancel</button>
                    <button class="join-event" type="submit" name="submit" style="margin: 0">Submit Files</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Announcement Modal -->
    <div id="editAnnouncementModal" class="modal">
        <div class="modal-content" style="max-width: 100%; padding: 15px;">
            <p>Edit Announcement</p>
            <?php include('error_message.php'); ?>
            <form action="edit_announcement.php" method="POST" enctype="multipart/form-data" id="submitFileForm">
                <div class="floating-label-container">
                    <textarea id='ann_name' rows="3" name="ann_name" style="padding-right: 10px; resize: none; font-size: 23px; font-weight: bolder;" required placeholder=" " class="floating-label-input"></textarea>
                    <label for="ann_name" class="floating-label">Announcement Title</label>
                </div>
                <div class="floating-label-container">
                    <textarea name="ann_details" rows="5" id="ann_details" style="padding-right: 10px; resize: none; font-size: 16px" required placeholder=" " class="floating-label-input"></textarea>
                    <label for="ann_details" class="floating-label">Announcement Details</label>
                </div>
                <div class="floating-label-container">
                    <select name="course" class="floating-label-input" oninput="updatePreview('department', this.value)" required>
                        <option value="">~</option>
                        <option value="BS Civil Engineering">BS Civil Engineering</option>
                        <option value="BS Chemical Engineering">BS Chemical Engineering</option>
                        <option value="BS Computer Engineering">BS Computer Engineering</option>
                        <option value="BS Electrical Engineering">BS Electrical and Electronics Engineering</option>
                        <option value="BS Mechanical Engineering">BS Mechanical Engineering</option>
                        <option value="BS Industrial Engineering">BS Industrial Engineering</option>
                    </select>
                    <label for="course" class="floating-label">Course</label>
                </div>
                <div class="floating-label-container">
                    <select name="yr" class="floating-label-input" required>
                        <option value="">~</option>
                        <option value="1st Year">1st Year</option>
                        <option value="2nd Year">2nd Year</option>
                        <option value="3rd Year">3rd Year</option>
                        <option value="4th Year">4th Year</option>
                        <option value="All Year Levels">All Year Levels</option>
                    </select>
                    <label for="yr" class="floating-label">Year</label>
                </div>
                <br>
                <div style="display: none; height: 0">
                    <input type="hidden" name="ann_id" style="display: none" readonly><br> 
                </div>
                <div style="align-items: right; text-align: right; right: 0">
                    <button class="cancel-button" type="button" onclick="closeModal('editAnnouncement')">Cancel</button>
                    <button class="join-event" type="submit" name="submit" style="margin: 0">Submit</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Announcement Modal (move in Archives) -->
    <div id="deleteAnnouncementModal" class="modal">
        <div class="modal-content" style="padding: 15px;">
            <div class="red-bar-vertical">
                <h1 style="color: rgb(126, 11, 34); font-size: 50px"><i class="fa fa-trash" aria-hidden="true"></i></h1>
                <p>Proceed to delete this announcement?</p>
                <p style="font-size: 14px; color: #6E6E6E;">You can still access deleted announcements in the Archives</p>
                <?php include('error_message.php'); ?>
                <form action="delete_announcement.php" method="POST" enctype="multipart/form-data" id="submitFileForm">
                    <div style="display: none; height: 0">
                        <input type="hidden" name="ann_name" id="ann_name" style="display: none" readonly><br> 
                        <input type="hidden" name="ann_details"id="ann_details" style="display: none" readonly><br> 
                        <input type="hidden" name="ann_id" id="ann_id" style="display: none" readonly><br> 
                        <input type="hidden" name="course" id="course" style="display: none" readonly><br> 
                    </div>
                    <br>
                    <div style="align-items: right; text-align: right; right: 0">
                        <button class="cancel-button" type="button" onclick="closeModal('deleteAnnouncement')">No</button>
                        <button class="red-button" type="submit" name="submit" style="margin: 0">Yes, I want to delete</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div id="errorModal" class="modal">
        <div class="modal-content" style="max-width: 500px; padding: 15px;">
            <div class="red-bar-vertical">
                <h1 style="color: rgb(126, 11, 34); font-size: 50px"><i class="fa fa-exclamation-triangle" aria-hidden="true"></i></h1>
                <p id="errorMessage" style="font-weight: bold; font-size: 18px">Error</p>
                <p id="errorDetails" style="font-size: 14px; color: #6E6E6E;"></p>
                <br>
                <div style="align-items: right; text-align: right; right: 0">
                    <button class="red-button" onclick="closeErrorModal()" style="margin: 0">Close</button>
                </div>
            </div>
        </div>
    </div>
    
    <?php include('create_pdfviewer.php'); ?>

</body>
<script>
    function openModal(modalId, eventName, eventDetails, eventId) {
        var modal = document.getElementById(modalId + 'Modal');
        var eventNameInput = document.querySelector('#' + modalId + 'Modal [name="event_name"]');
        var eventDetailsInput = document.querySelector('#' + modalId + 'Modal [name="event_details"]');
        var eventIdInput = document.querySelector('#' + modalId + 'Modal [name="event_id"]');

        eventNameInput.value = eventName;
        eventDetailsInput.value = eventDetails;
        eventIdInput.value = eventId;
        modal.style.display = 'flex';
    }

    function openSubmitModal(modalId, eventName, eventDetails, eventId, isDonation) {
        var modal = document.getElementById(modalId + 'Modal');
        var eventNameInput = document.querySelector('#' + modalId + 'Modal [name="desc_name"]');
        var eventDetailsInput = document.querySelector('#' + modalId + 'Modal [name="details"]');
        var eventIdInput = document.querySelector('#' + modalId + 'Modal [name="event_id"]');
            // Update common form fields
        eventNameInput.value = eventName;
        eventDetailsInput.value = eventDetails;
        eventIdInput.value = eventId;
            // Only handle isDonation for submitFile modal
        if (modalId === 'submitFile') {
            var isDonationInput = document.querySelector('#' + modalId + 'Modal [name="isDonation"]');
            var fileInputsContainer = document.querySelector('#fileInputsContainer');
            
            if (isDonationInput) {
                isDonationInput.value = isDonation;
                fileInputsContainer.innerHTML = ''; // Clear existing inputs
                
                if (isDonation == 1) {
                    // Add only donation receipt input
                    fileInputsContainer.innerHTML = `
                        <div class="floating-label-container">
                            <input type="file" id="fileDonation" name="fileDonation" accept=".pdf" required placeholder=" " class="floating-label-input">
                            <label for="fileDonation" class="floating-label">Donation Receipt [PDF]</label>
                        </div>
                    `;
                } else {
                    // Add regular event file inputs
                    fileInputsContainer.innerHTML = `
                        <div class="floating-label-container">
                            <input type="file" id="file" name="file" accept=".pdf" required placeholder=" " class="floating-label-input">
                            <label for="file" class="floating-label">Reflection [PDF]</label>
                        </div>
                        <div class="floating-label-container">
                            <input type="file" id="fileA" name="fileA" accept=".pdf" required placeholder=" " class="floating-label-input">
                            <label for="fileA" class="floating-label">Photo Pre-event [PDF]</label>
                        </div>
                        <div class="floating-label-container">
                            <input type="file" id="fileB" name="fileB" accept=".pdf" required placeholder=" " class="floating-label-input">
                            <label for="fileB" class="floating-label">Photo Mid-event [PDF]</label>
                        </div>
                        <div class="floating-label-container">
                            <input type="file" id="fileC" name="fileC" accept=".pdf" required placeholder=" " class="floating-label-input">
                            <label for="fileC" class="floating-label">Photo Post-event [PDF]</label>
                        </div>
                    `;
                }
            }
        }
        
        modal.style.display = 'flex';
    }
    
    function openJoinEventMaxPointsModal(modalId, eventName, eventDetails, eventId) {
        var modal = document.getElementById(modalId + 'Modal');
        var eventNameInput = document.querySelector('#' + modalId + 'Modal [name="desc_name"]');
        var eventDetailsInput = document.querySelector('#' + modalId + 'Modal [name="details"]');
        var eventIdInput = document.querySelector('#' + modalId + 'Modal [name="event_id"]');

        eventNameInput.value = eventName;
        eventDetailsInput.value = eventDetails;
        eventIdInput.value = eventId;

        modal.style.display = 'flex';
    }
    
    function openResubmitModal(modalId, eventName, eventDetails, eventId, fileAttached, fileAttachedA, fileAttachedB, fileAttachedC, isDonation) {
        var modal = document.getElementById(modalId + 'Modal');
        var eventNameInput = document.querySelector('#' + modalId + 'Modal [name="desc_name"]');
        var eventDetailsInput = document.querySelector('#' + modalId + 'Modal [name="details"]');
        var eventIdInput = document.querySelector('#' + modalId + 'Modal [name="event_id"]');

        var resubmitFileInputsContainer = document.getElementById('resubmitFileInputsContainer');

        resubmitFileInputsContainer.innerHTML = ''; // Clear existing inputs

        if (isDonation == 0) {
            var isDonationInput = document.querySelector('#' + modalId + 'Modal [name="isDonation"]');
            isDonationInput.value = isDonation;
            resubmitFileInputsContainer.innerHTML = `
                <div style="text-align: right; margin-top: 5px"><span id="fileLabel" style="font-size: 15px; "></span></div>
                <div class="floating-label-container" style="margin-top: 0">
                    <input type="file" id="file" name="file" accept=".pdf" required placeholder=" " class="floating-label-input" required>
                    <label for="file" class="floating-label">Reflection [PDF]</label>
                </div>
                <div style="text-align: right; margin-top: 5px"><span id="fileLabelA" style="font-size: 15px; "></span></div>
                <div class="floating-label-container" style="margin-top: 0">
                    <input type="file" id="fileA" name="fileA" accept=".pdf" required placeholder=" " class="floating-label-input" required>
                    <label for="fileA" class="floating-label">Photo Pre-event [PDF]</label>
                </div>
                <div style="text-align: right; margin-top: 5px"><span id="fileLabelB" style="font-size: 15px; "></span></div>
                <div class="floating-label-container" style="margin-top: 0">
                    <input type="file" id="fileB" name="fileB" accept=".pdf" required placeholder=" " class="floating-label-input" required>
                    <label for="fileB" class="floating-label">Photo Mid-event [PDF]</label>
                </div>
                <div style="text-align: right; margin-top: 5px"><span id="fileLabelC" style="font-size: 15px; "></span></div>
                <div class="floating-label-container" style="margin-top: 0">
                    <input type="file" id="fileC" name="fileC" accept=".pdf" required placeholder=" " class="floating-label-input" required>
                    <label for="fileC" class="floating-label">Photo Post-event [PDF]</label>
                </div>
            `;

            var fileLabel = document.getElementById('fileLabel');
            var fileLabelA = document.getElementById('fileLabelA');
            var fileLabelB = document.getElementById('fileLabelB');
            var fileLabelC = document.getElementById('fileLabelC');

            fileLabel.textContent = fileAttached;
            fileLabelA.textContent = fileAttachedA;
            fileLabelB.textContent = fileAttachedB;
            fileLabelC.textContent = fileAttachedC;
        }
        eventNameInput.value = eventName;
        eventDetailsInput.value = eventDetails;
        eventIdInput.value = eventId;

        modal.style.display = 'flex';
    }

    function openResubmitDonationModal(modalId, eventName, eventDetails, eventId, fileAttached, isDonation) {
        var modal = document.getElementById(modalId + 'Modal');
        var eventNameInput = document.querySelector('#' + modalId + 'Modal [name="desc_name"]');
        var eventDetailsInput = document.querySelector('#' + modalId + 'Modal [name="details"]');
        var eventIdInput = document.querySelector('#' + modalId + 'Modal [name="event_id"]');

        var resubmitFileInputsContainer = document.getElementById('resubmitFileInputsContainer');

        resubmitFileInputsContainer.innerHTML = ''; // Clear existing inputs

        if (isDonation == 1) {
            var isDonationInput = document.querySelector('#' + modalId + 'Modal [name="isDonation"]');
            isDonationInput.value = isDonation;
            // Add only donation receipt input
            resubmitFileInputsContainer.innerHTML = `
                <div style="text-align: right; margin-top: 5px"><span id="fileLabel" style="font-size: 15px; "></span></div>
                <div class="floating-label-container" style="margin-top: 0">
                    <input type="file" id="file" name="file" accept=".pdf" required placeholder=" " class="floating-label-input" required>
                    <label for="file" class="floating-label">Donation Receipt [PDF]</label>
                </div>
            `;
            var fileLabel = document.getElementById('fileLabel');

            fileLabel.textContent = fileAttached;
        }
        eventNameInput.value = eventName;
        eventDetailsInput.value = eventDetails;
        eventIdInput.value = eventId;

        modal.style.display = 'flex';
    }

    function cancelRegisterModal(modalId, eventId) {
        var modal = document.getElementById(modalId + 'Modal');
        var eventIdInput = document.querySelector('#' + modalId + 'Modal [name="event_id"]');

        eventIdInput.value = eventId;
        modal.style.display = 'flex';
    }

    function openModalAnn(modalId, annName, annDetails, annId, annCourse) {
        var modal = document.getElementById(modalId + 'Modal');
        var annNameInput = document.querySelector('#' + modalId + 'Modal [name="ann_name"]');
        var annDetailsInput = document.querySelector('#' + modalId + 'Modal [name="ann_details"]');
        var annIdInput = document.querySelector('#' + modalId + 'Modal [name="ann_id"]');
        var annCourseInput = document.querySelector('#' + modalId + 'Modal [name="course"]');

        annNameInput.value = annName;
        annDetailsInput.value = annDetails;
        annIdInput.value = annId;
        annCourseInput.value = annCourse;
        modal.style.display = 'flex';
    }

    function openModalEditAnn(modalId, annName, annDetails, annId, annCourse, annYear) {
        var modal = document.getElementById(modalId + 'Modal');
        var annNameInput = document.querySelector('#' + modalId + 'Modal [name="ann_name"]');
        var annDetailsInput = document.querySelector('#' + modalId + 'Modal [name="ann_details"]');
        var annIdInput = document.querySelector('#' + modalId + 'Modal [name="ann_id"]');
        var annCourseInput = document.querySelector('#' + modalId + 'Modal [name="course"]');
        var annYearInput = document.querySelector('#' + modalId + 'Modal [name="yr"]');

        annNameInput.value = annName;
        annDetailsInput.value = annDetails;
        annIdInput.value = annId;
        annCourseInput.value = annCourse;
        annYearInput.value = annYear;
        modal.style.display = 'flex';
    }

    function closeModal(modalId) {
        var modal = document.getElementById(modalId + 'Modal');
        modal.style.display = 'none';
    }

    function joinEventSubmit() {
        document.getElementById('joinEventForm').submit();
    }
    
    function joinEventMaxPointsSubmit() {
        document.getElementById('joinEventMaxPointsForm').submit();
    }

    function submitFileSubmit() {
        document.getElementById('submitFileForm').submit();
    }

    function cancelRegisterSubmit() {
        document.getElementById('cancelRegisterForm').submit();
    }

    function cancelEventSubmit() {
        document.getElementById('cancelEve').submit();
    }

    function sortTableEvent() {
        var sortValue = document.getElementById("sort-column").value;
        var [sortColumn, sortDirection] = sortValue.split('_');
        var container = document.getElementById("eventContainer");
        var items = Array.from(container.querySelectorAll(".content-box"));

        // Custom event type order mapping
        const eventTypeOrder = {
            'nondisc': {
                'Non Discipline-based': 1,
                'Discipline-based': 2
            },
            'disc': {
                'Discipline-based': 1,
                'Non Discipline-based': 2
            }
        };

        items.sort((a, b) => {
            let comparison = 0;
            
            switch (sortColumn) {
                case "0": // Event Title
                    comparison = a.querySelector(".event-message").textContent.localeCompare(b.querySelector(".event-message").textContent);
                    break;
                case "1": // Event Details
                    comparison = a.querySelector(".event-details").textContent.localeCompare(b.querySelector(".event-details").textContent);
                    break;
                case "2": // Event Venue
                    comparison = a.querySelector(".event-venue").textContent.localeCompare(b.querySelector(".event-venue").textContent);
                    break;
                case "3": // Start Date
                    let dateTimeA = new Date(a.querySelector(".event-start").textContent.split("|")[0].trim());
                    let dateTimeB = new Date(b.querySelector(".event-start").textContent.split("|")[0].trim());
                    let timeA = a.querySelector(".event-start").textContent.split("|")[1].trim();
                    let timeB = b.querySelector(".event-start").textContent.split("|")[1].trim();
                    comparison = dateTimeA - dateTimeB || timeA.localeCompare(timeB);
                    break;
                case "4": // End Date
                    let endDateTimeA = new Date(a.querySelector(".event-end").textContent.split("|")[0].trim());
                    let endDateTimeB = new Date(b.querySelector(".event-end").textContent.split("|")[0].trim());
                    let endTimeA = a.querySelector(".event-end").textContent.split("|")[1].trim();
                    let endTimeB = b.querySelector(".event-end").textContent.split("|")[1].trim();
                    comparison = endDateTimeA - endDateTimeB || endTimeA.localeCompare(endTimeB);
                    break;
                case "5": // Year Level
                    comparison = a.querySelector(".year-level").textContent.localeCompare(b.querySelector(".year-level").textContent);
                    break;

                case "6": // Event Type
                    let typeA = a.querySelector(".event-type").textContent.trim();
                    let typeB = b.querySelector(".event-type").textContent.trim();
                    comparison = eventTypeOrder[sortDirection][typeA] - eventTypeOrder[sortDirection][typeB];
                    break;

                case "7": // Participants
                    let participantA = parseInt(a.querySelector(".participants").textContent.match(/\d+/)[0]);
                    let participantB = parseInt(b.querySelector(".participants").textContent.match(/\d+/)[0]);
                    comparison = participantA - participantB;
                    break;
                default:
                    return 0;
            }

            return sortDirection === 'desc' ? -comparison : comparison;
        });

        // Re-append sorted items
        items.forEach(item => container.appendChild(item));
    }

    function sortTableAnnouncement() {
        var sortValue = document.getElementById("sort-announcement").value;
        var [sortColumn, sortDirection] = sortValue.split('_');
        var container = document.getElementById("announcementContainer");
        var items = Array.from(container.querySelectorAll(".content-box"));

        items.sort((a, b) => {
            let comparison = 0;
            
            switch (sortColumn) {
                case "0": // Announcement Title
                    comparison = a.querySelector(".announcement-title").textContent
                        .localeCompare(b.querySelector(".announcement-title").textContent);
                    break;
                case "1": // Announcement Details
                    comparison = a.querySelector(".announcement-details").textContent
                        .localeCompare(b.querySelector(".announcement-details").textContent);
                    break;
                case "2": // Date Posted
                    // Parse the date string format: "Wednesday, March 20, 2024 | 02:30 PM"
                    let dateStringA = a.querySelector(".posted-on").textContent;
                    let dateStringB = b.querySelector(".posted-on").textContent;
                    
                    // Split the date and time parts
                    let [datePartA, timePartA] = dateStringA.split('|').map(part => part.trim());
                    let [datePartB, timePartB] = dateStringB.split('|').map(part => part.trim());
                    
                    // Create Date objects
                    let dateA = new Date(datePartA + ' ' + timePartA);
                    let dateB = new Date(datePartB + ' ' + timePartB);
                    
                    comparison = dateA - dateB;
                    break;
                default:
                    return 0;
            }

            return sortDirection === 'desc' ? -comparison : comparison;
        });

        // Re-append sorted items
        items.forEach(item => container.appendChild(item));
    }

    function searchEventTitle() {
        var searchInput = document.querySelector(".search-bar");
        var searchQuery = searchInput.value.toLowerCase();
        var container = document.getElementById("eventContainer");
        var items = container.querySelectorAll(".content-box");

        // Convert NodeList to Array for filtering
        items = Array.prototype.slice.call(items);

        items.forEach(item => {
            var eventTitle = item.querySelector(".event-message").textContent.toLowerCase();
            var eventDetails = item.querySelector(".event-details").textContent.toLowerCase();
            var eventVenue= item.querySelector(".event-venue").textContent.toLowerCase();
            if (eventTitle.includes(searchQuery) || eventDetails.includes(searchQuery) || eventVenue.includes(searchQuery)) {
                item.style.display = "block"; // Show the event item if it matches the search query
            } else {
                item.style.display = "none"; // Hide the event item if it does not match the search query
            }
        });
    }

    function searchAnnouncement() {
        var searchInput = document.querySelector(".search-bar1");
        var searchQuery = searchInput.value.toLowerCase();
        var container = document.getElementById("announcementContainer");
        var items = container.querySelectorAll(".content-box");

        // Convert NodeList to Array for filtering
        items = Array.prototype.slice.call(items);

        items.forEach(item => {
            var annTitle = item.querySelector(".announcement-title").textContent.toLowerCase();
            var annDetails= item.querySelector(".announcement-details").textContent.toLowerCase();
            if (annTitle.includes(searchQuery) || annDetails.includes(searchQuery)) {
                item.style.display = "block"; // Show the event item if it matches the search query
            } else {
                item.style.display = "none"; // Hide the event item if it does not match the search query
            }
        });
    }

    function adjustTextareaHeight(textarea) {
        textarea.style.height = 'auto';
        textarea.style.height = textarea.scrollHeight + 'px';
    }

    function adjustTextareaHeight1(textarea) {
        textarea.style.height = 'auto';
        textarea.style.height = textarea.scrollHeight + 'px';
    }
    

</script>


</html>