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
$id_num = $_SESSION['idnum'];
$emailAdd = $_SESSION['emailAdd'];
$yr = $_SESSION['yr'];
$Fname = $_SESSION['firstName'];
$Lname = $_SESSION['lastName'];

if (mysqli_connect_errno()) {
    echo mysqli_connect_error();
    exit();
} else {
    if ($_SESSION['userType'] == "Student") {
        $selectQueryEve = "SELECT EV.event_id, EV.dateposted, EV.event_name, EV.event_info, EV.event_details, EV.date_start, EV.yr, U.yr, EV.timestart, EV.date_end, EV.timeend, U.firstName, U.lastName, EV.user_id, EV.no_of_hrs, EV.course as event_course, U.course, EV.event_points, S.file_attached, S.file_attachedA, S.file_attachedB, S.file_attachedC, COUNT(S.event_id) AS participant_count, EV.participant_limit, EV.current_participant_count, EV.isDonation, S.file_donation_receipt, TA.app as approach_name, TS.scope as scope_name
            FROM tblevent EV
            LEFT JOIN tblusers U ON EV.course = U.course
            LEFT JOIN tblsubmission S ON EV.event_id = S.event_id
            LEFT JOIN tblevent_app TA ON EV.approach=TA.app_points
            LEFT JOIN tblevent_scope TS ON EV.scope=TS.scope_points
            WHERE IsCancelled = True AND (
                (EV.course = ? AND EV.yr = ?) OR 
                (EV.course = ? AND EV.yr = 'All Year Levels') OR 
                (EV.course = 'All Engineering Programs' AND EV.yr = ?) OR
                (EV.course = 'All Engineering Programs' AND EV.yr = 'All Year Levels')
            )
            GROUP BY EV.event_id
            ORDER BY EV.date_start ASC, EV.timestart ASC";

        $stmtEve = $conn->prepare($selectQueryEve);
        $stmtEve->bind_param("ssss", $course, $yr, $course, $yr);
        
        $selectQueryAnn = "SELECT AN.ann_id, AN.uid, AN.ann_name, AN.ann_details, DATE_FORMAT(AN.dateposted, '%W, %M %d, %Y | %h:%i %p') AS dateposted, U.firstName, U.lastName, AN.status, U.userType, AN.course, U.course, AN.yr, U.yr 
            FROM tblannouncement AN 
            LEFT JOIN tblusers U ON AN.course = U.course 
            WHERE AN.status = False AND (
                (AN.course = ? AND AN.yr = ?) OR 
                (AN.course = ? AND AN.yr = 'All Year Levels') OR 
                (AN.course = 'All Engineering Programs' AND AN.yr = ?) OR
                (AN.course = 'All Engineering Programs' AND AN.yr = 'All Year Levels')
            )
            GROUP BY AN.ann_id
            ORDER BY AN.dateposted DESC";

        $stmtAnn = $conn->prepare($selectQueryAnn);
        $stmtAnn->bind_param("ssss", $course, $yr, $course, $yr);
    } elseif ($_SESSION['userType'] == "CES Representative" || $_SESSION['userType'] == "Faculty") {
        $selectQueryEve = "SELECT EV.event_id, EV.dateposted, EV.event_name, EV.event_info, EV.event_details, EV.date_start, EV.yr, U.yr, EV.timestart, EV.date_end, EV.timeend, U.firstName, U.lastName, EV.user_id, EV.no_of_hrs, EV.course as event_course, U.course, EV.event_points, S.file_attached, S.file_attachedA, S.file_attachedB, S.file_attachedC, COUNT(S.event_id) AS participant_count, EV.participant_limit, EV.current_participant_count, EV.isDonation, S.file_donation_receipt, TA.app as approach_name, TS.scope as scope_name
            FROM tblevent EV
            LEFT JOIN tblusers U ON EV.course = U.course
            LEFT JOIN tblsubmission S ON EV.event_id = S.event_id
            LEFT JOIN tblevent_app TA ON EV.approach=TA.app_points
            LEFT JOIN tblevent_scope TS ON EV.scope=TS.scope_points
            WHERE IsCancelled = True AND 
                (EV.course = 'All Engineering Programs' OR EV.course IN (SELECT course FROM tblusers WHERE user_id = ?))
            GROUP BY EV.event_id
            ORDER BY EV.date_start ASC, EV.timestart ASC";

        $stmtEve = $conn->prepare($selectQueryEve);
        $stmtEve->bind_param("i", $user_id);
        
        $selectQueryAnn = "SELECT AN.ann_id, AN.uid, AN.ann_name, AN.course, AN.ann_details, DATE_FORMAT(AN.dateposted, '%W, %M %d, %Y | %h:%i %p') AS dateposted, U.firstName, U.lastName, AN.status, U.userType 
            FROM tblannouncement AN 
            LEFT JOIN tblusers U ON AN.uid = U.user_id 
            WHERE AN.status = False AND (AN.course = 'All Engineering Programs' OR AN.course IN (SELECT course FROM tblusers WHERE user_id = ?))
            GROUP BY AN.ann_id
            ORDER BY AN.dateposted DESC";

        $stmtAnn = $conn->prepare($selectQueryAnn);
        $stmtAnn->bind_param("i", $user_id);
    } elseif ($_SESSION['userType'] == "CES Coordinator") {
        $selectQueryEve = "SELECT EV.event_id, EV.dateposted, EV.event_name, EV.event_info, EV.event_details, EV.date_start, EV.yr, U.yr, EV.timestart, EV.date_end, EV.timeend, U.firstName, U.lastName, EV.user_id, EV.no_of_hrs, EV.course as event_course, U.course, EV.event_points, S.file_attached, S.file_attachedA, S.file_attachedB, S.file_attachedC, COUNT(S.event_id) AS participant_count, EV.participant_limit, EV.current_participant_count, EV.isDonation, S.file_donation_receipt, TA.app as approach_name, TS.scope as scope_name
            FROM tblevent EV
            LEFT JOIN tblusers U ON EV.course = U.course
            LEFT JOIN tblsubmission S ON EV.event_id = S.event_id
            LEFT JOIN tblevent_app TA ON EV.approach=TA.app_points
            LEFT JOIN tblevent_scope TS ON EV.scope=TS.scope_points
            WHERE IsCancelled = True
            GROUP BY EV.event_id
            ORDER BY EV.date_start ASC, EV.timestart ASC";

        $stmtEve = $conn->prepare($selectQueryEve);
        
        $selectQueryAnn = "SELECT AN.ann_id, AN.uid, AN.ann_name, AN.course, AN.ann_details, DATE_FORMAT(AN.dateposted, '%W, %M %d, %Y | %h:%i %p') AS dateposted, U.firstName, U.lastName, AN.status, U.userType 
            FROM tblannouncement AN 
            LEFT JOIN tblusers U ON AN.uid = U.user_id 
            WHERE AN.status = False
            GROUP BY AN.ann_id
            ORDER BY AN.dateposted DESC";

        $stmtAnn = $conn->prepare($selectQueryAnn);
    }

    // Execute the prepared statements
    $stmtEve->execute();
    $resultEve = $stmtEve->get_result();

    $stmtAnn->execute();
    $resultAnn = $stmtAnn->get_result();

    $page = basename($_SERVER['PHP_SELF']);

    $error_message = isset($_GET['error']) ? $_GET['error'] : null;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Archives</title>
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
            <div class="column2" style="margin-left: 10px; margin-right: 10px; margin-bottom: 10px">
                <div class="content-containers-wrapper" style="margin-top: 0">
                    <div id="eventList" class="content-container-eve">
                        <div class="container-content-title">
                            <h1 class="content-title-no-background" style="color: black; padding-top: 15px; padding-left: 15px; margin-bottom: 0">
                                <div style="display: flex; flex-direction: row">
                                    <i class="fa fa-calendar-check-o" style="padding-right: 5px"></i>Archived Events
                                    <?php 
                                        if ($userType == "CES Coordinator"){
                                            $selectQueryCountEvents = $conn->prepare("SELECT COUNT(*) AS event_count FROM tblevent WHERE IsCancelled = True");
                                        } else if ($userType == "CES Representative" || $userType == "Faculty"){
                                            // CES Representative and Faculty can see events of their own course regardless of year level
                                            $selectQueryCountEvents = $conn->prepare("SELECT COUNT(*) AS event_count FROM tblevent WHERE IsCancelled = True AND (course = 'All Engineering Programs' OR course IN (SELECT course FROM tblusers WHERE user_id = ?))");
                                            $selectQueryCountEvents->bind_param("i", $user_id);
                                        } else if ($userType == "Student"){
                                            // Student can only see events of their own course and year level
                                            $selectQueryCountEvents = $conn->prepare("SELECT COUNT(*) AS event_count FROM tblevent WHERE IsCancelled = True AND ((course = 'All Engineering Programs' OR course = ?) AND (yr = ? OR yr = 'All Year Levels'))");
                                            $selectQueryCountEvents->bind_param("ss", $course, $yr);
                                        } 
                                        $selectQueryCountEvents->execute();
                                        $resultCountEvents = $selectQueryCountEvents->get_result();
                                        $rowCountEvents = $resultCountEvents->fetch_assoc();
                                    ?>
                                    <p id="event-count" style="margin-left: 5px; margin-right: 5px; color: #6E6E6E">(<?php echo $rowCountEvents['event_count']; ?>)</p>
                                </div>
                            </h1>
                        </div>
                        <?php if (isset($error_message)) : ?>
                            <div class="error-msg"><?php echo $error_message; ?></div>
                        <?php endif; ?>
                        <div class="split-con">
                            <div class="search-column" style="margin-left: 15px;" >
                                <label for="search-bar" style="margin-right: 3px; color: black">Search:</label>
                                <input type="text" name="search-bar" placeholder="Event Title or Venue" class="search-bar" onkeyup="searchEvent()">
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
                                    <option value="5_asc">Year Level (A-Z)</option>
                                    <option value="5_desc">Year Level (Z-A)</option>
                                    <option value="6_nondisc">Event Type (Non Discipline-based First)</option>
                                    <option value="6_disc">Event Type (Discipline-based First)</option>
                                    <option value="7_asc">Participants (Lowest First)</option>
                                    <option value="7_desc">Participants (Highest First)</option>
                                </select>
                            </div>
                        </div>
                        <!-- <label for="filter-department-event" style="margin-right: 3px; margin-left: 15px; color: black">Show Only:</label> -->
                        <!-- <select id="filter-department-event" name="filter-department-event" onchange="filterDepartment('event')">
                            <option value="all">All Departments</option>
                            <option value="All Engineering Programs">All Engineering Programs</option>
                            <option value="BS Chemical Engineering">BS Chemical Engineering</option>
                            <option value="BS Civil Engineering">BS Civil Engineering</option>
                            <option value="BS Computer Engineering">BS Computer Engineering</option>
                            <option value="BS Electrical Engineering">BS Electrical Engineering</option>
                            <option value="BS Electronics Engineering">BS Electronics Engineering</option>
                            <option value="BS Industrial Engineering">BS Industrial Engineering</option>
                            <option value="BS Mechanical Engineering">BS Mechanical Engineering</option>
                        </select> -->
                        <div class="scroll-div" style="height: calc(100vh - 244px)">
                            <div id="eventContainer">
                                <?php while ($row = mysqli_fetch_assoc($resultEve)): ?>
                                    <?php
                                        $event_id = $row['event_id'];
                                        $event_name = $row['event_name'];
                                        // $event_name = nl2br(htmlspecialchars($row['event_name'], ENT_QUOTES));
                                        $event_details = $row['event_details'];
                                        // $event_details = nl2br(htmlspecialchars($row['event_details'], ENT_QUOTES));
                                        $selectQueryB = "SELECT EV.event_id,EV.event_name,EV.event_info,EV.isDiscipline,EV.isDonation,EV.yr,EV.event_details,EV.date_start,EV.timestart,EV.date_end,EV.timeend,U.firstName,U.lastName, EV.user_id, EV.course,U.course FROM tblevent EV LEFT JOIN tblusers U ON EV.user_id=U.user_id WHERE event_id='$event_id'";
                                        $resultPostedby = mysqli_query($conn, $selectQueryB);
                                        $rowPosted = mysqli_fetch_array($resultPostedby);
                                        $datestart = $row['date_start'];
                                        $dateend = $row['date_end'];
                                        $hours = $row['no_of_hrs'];
                                        $eve_points = $row['event_points'];
                                        $file_attached = $row['file_attached'];
                                    ?>
                                    <div class="content-box">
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
                                                    <p class="field-title">Year Level of Participants</p>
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
                                                <div class="right-side-input" style="align-content: center;">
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
                                                    if ($resultCount) {
                                                        // Print the number of participants
                                                        // echo '<p class="field-title">Participants</p>';
                                                        echo '<p class="field-title">Participants</p>';
                                                        echo '<p class="participants">' . $current_participant_count . ' / ' . $row['participant_limit'] . '</p>';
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
                                                echo '<div class="table-container" style="margin-bottom: 10px; background: none; padding: 15px; border-radius: 15px">';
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
                                                            echo '<p>Equivalent Points</p>';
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
                                                echo '<div class="table-container" style="margin-bottom: 10px; background: none; padding: 15px; border-radius: 15px">';
                                                    echo '<table id="CESPointsTableDisplay" class="cust" style="background: #c1f7ca; margin-bottom: 0; color: black">';
                                                        echo '<tr style="background: transparent">';
                                                            echo '<th colspan="2" style="padding-bottom: 5px; font-size: 15px; background: transparent; font-weight: bold; text-align: center">';
                                                                echo '<p>Event CES Points Matrix</p>';
                                                            echo '</th>';
                                                        echo '</tr>';
                                                        echo '<tr style="background: transparent">';
                                                            echo '<th style="padding-bottom: 5px; font-size: 15px; background: transparent; font-weight: bold">';
                                                                echo '<p>Donation Amount (₱)</p>';
                                                            echo '</th>';
                                                            echo '<th style="padding-bottom: 5px; font-size: 15px; background: transparent; font-weight: bold; text-align: center">';
                                                                echo '<p>Equivalent Points</p>';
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
                                            if($userType == "Student"){
                                                $selectchecktype = "SELECT * FROM tblusers WHERE user_id=$user_id AND userType='Student'";
                                                $resultchecktype = mysqli_query($conn, $selectchecktype);
                                                $selectcheck = "SELECT * FROM tblsubmission WHERE event_id=" . $row['event_id'] . " AND uid=$user_id";
                                                $resultcheck = mysqli_query($conn, $selectcheck);
                                                $checkSubmitted = "SELECT * FROM tblsubmission WHERE event_id=" . $row['event_id'] . " AND uid=$user_id AND file_attached<>''";
                                                $checkFile = mysqli_query($conn, $checkSubmitted);
                                                if (mysqli_num_rows($resultchecktype) > 0) {
                                                    if (mysqli_num_rows($resultcheck) > 0) {
                                                        echo '<p class="already-registered"><i class="fa fa-check-circle" aria-hidden="true" style="margin-right: 3px"></i>You already registered to this event</p>';
                                                        // if (mysqli_num_rows($checkFile) > 0) {
                                                        //     echo '<p class="already-registered"><i class="fa fa-check-circle" aria-hidden="true" style="margin-right: 3px"></i>File Submitted</p>';
                                                        //     echo '<div style="display: flex; flex-direction: row">';
                                                        //     echo '<button class="join-event" onclick="openResubmitModal(\'reSubmitFile\', ' . htmlspecialchars(json_encode($row['event_name']), ENT_QUOTES, 'UTF-8') . ', ' . htmlspecialchars(json_encode($row['event_details']), ENT_QUOTES, 'UTF-8') . ', ' . htmlspecialchars(json_encode($row['event_id']), ENT_QUOTES, 'UTF-8') . ', \'' . $row['file_attached'] . '\', \'' . $row['file_attachedA'] . '\', \'' . $row['file_attachedB'] . '\', \'' . $row['file_attachedC'] . '\')" style="border: none"><i class="fa fa-pencil-square" aria-hidden="true" style="margin-right: 6px"></i>Resubmit Files</button>';
                                                        //     echo '</div>';
                                                        // } else {
                                                        //     echo '<div style="display: flex; flex-direction: row">';
                                                        //     echo '<button class="join-event" onclick="openSubmitModal(\'submitFile\', ' . htmlspecialchars(json_encode($row['event_name']), ENT_QUOTES, 'UTF-8') . ', ' . htmlspecialchars(json_encode($row['event_details']), ENT_QUOTES, 'UTF-8') . ', ' . htmlspecialchars(json_encode($row['event_id']), ENT_QUOTES, 'UTF-8') . ')" style="border: none"><i class="fa fa-file" aria-hidden="true" style="margin-right: 6px"></i>Submit Files</button>';
                                                        //     echo '</div>';
                                                        // }
                                                        if (mysqli_num_rows($checkFile) > 0 || mysqli_num_rows($checkDonationFile) > 0) {
                                                            echo '<p class="already-registered"><i class="fa fa-check-circle" aria-hidden="true" style="margin-right: 3px"></i>File Submitted</p>';
                                                            echo '<div style="display: flex; flex-direction: row">';
                                                            if ($rowPosted['isDonation'] == 0) {
                                                                echo '<button class="join-event" onclick="openResubmitModal(\'reSubmitFile\', ' . htmlspecialchars(json_encode($row['event_name']), ENT_QUOTES, 'UTF-8') . ', ' . htmlspecialchars(json_encode($row['event_details']), ENT_QUOTES, 'UTF-8') . ', ' . htmlspecialchars(json_encode($row['event_id']), ENT_QUOTES, 'UTF-8') . ', \'' . $row['file_attached'] . '\', \'' . $row['file_attachedA'] . '\', \'' . $row['file_attachedB'] . '\', \'' . $row['file_attachedC'] . '\', \'' . $rowPosted['isDonation'] . '\')" style="border: none"><i class="fa fa-pencil-square" aria-hidden="true" style="margin-right: 6px"></i>Resubmit Files</button>';
                                                            } else {
                                                                echo '<button class="join-event" onclick="openResubmitDonationModal(\'reSubmitFile\', ' . htmlspecialchars(json_encode($row['event_name']), ENT_QUOTES, 'UTF-8') . ', ' . htmlspecialchars(json_encode($row['event_details']), ENT_QUOTES, 'UTF-8') . ', ' . htmlspecialchars(json_encode($row['event_id']), ENT_QUOTES, 'UTF-8') . ', \'' . $row['file_donation_receipt'] . '\', \'' . $rowPosted['isDonation'] . '\')" style="border: none"><i class="fa fa-pencil-square" aria-hidden="true" style="margin-right: 6px"></i>Resubmit Files</button>';
                                                            }
                                                            echo '</div>';
                                                        } else {
                                                            echo '<div style="display: flex; flex-direction: row">';
                                                            echo '<button class="join-event" onclick="openSubmitModal(\'submitFile\', ' . 
                                                                htmlspecialchars(json_encode($row['event_name']), ENT_QUOTES, 'UTF-8') . ', ' . 
                                                                htmlspecialchars(json_encode($row['event_details']), ENT_QUOTES, 'UTF-8') . ', ' . 
                                                                htmlspecialchars(json_encode($row['event_id']), ENT_QUOTES, 'UTF-8') . ', ' .
                                                                htmlspecialchars(json_encode($row['isDonation']), ENT_QUOTES, 'UTF-8') . ')" style="border: none"><i class="fa fa-file" aria-hidden="true" style="margin-right: 6px"></i>Submit File</button>';
                                                            echo '</div>';
                                                        }
                                                    } else {
                                                        echo '<p class="already-registered" style="color: crimson;"><i class="fa fa-exclamation-triangle" aria-hidden="true"></i> Cannot Join Event.</p>';
                                                    }
                                                }
                                            } elseif ($userType == "Faculty"){
                                                echo '<button class="green-button" onclick="window.location.href=\'view_submission_archives.php?pageid=ViewSubmissionsAndParticipants&&event_id=' . $row['event_id'] . '\'"><i class="fa fa-users" aria-hidden="true" style="margin-right: 6px"></i>View Participants</button>';
                                            } elseif ($userType == "CES Representative"){
                                                if ($user_id == $row['user_id']){
                                                    echo '<button class="green-button" onclick="openModal(\'restoreEvent\', \'' . $row['event_id'] . '\')"><i class="fa fa-refresh" style="margin-right: 6px"></i>Restore Event</button>';
                                                    echo '<button class="green-button" onclick="window.location.href=\'view_submission_archives.php?pageid=ViewSubmissionsAndParticipants&&event_id=' . $row['event_id'] . '\'"><i class="fa fa-users" aria-hidden="true" style="margin-right: 6px"></i>View Participants</button>';
                                                    echo '<button class="grey-button" onclick="openModal(\'deleteEvent\', \'' . $row['event_id'] . '\')"><i class="fa fa-trash" style="margin-right: 6px"></i>Delete Forever</button>';
                                                } else {
                                                    echo '<button class="green-button" onclick="window.location.href=\'view_submission_archives.php?pageid=ViewSubmissionsAndParticipants&&event_id=' . $row['event_id'] . '\'"><i class="fa fa-users" aria-hidden="true" style="margin-right: 6px"></i>View Participants</button>';
                                                }
                                            } elseif ($userType == "CES Coordinator"){
                                                echo '<button class="green-button" onclick="openModal(\'restoreEvent\', \'' . $row['event_id'] . '\')"><i class="fa fa-refresh" style="margin-right: 6px"></i>Restore Event</button>';
                                                echo '<button class="green-button" onclick="window.location.href=\'view_submission_archives.php?pageid=ViewSubmissionsAndParticipants&&event_id=' . $row['event_id'] . '\'"><i class="fa fa-users" aria-hidden="true" style="margin-right: 6px"></i>View Participants</button>';
                                                echo '<button class="grey-button" onclick="openModal(\'deleteEvent\', \'' . $row['event_id'] . '\')"><i class="fa fa-trash" style="margin-right: 6px"></i>Delete Forever</button>';
                                            }
                                        ?>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        </div>
                    </div>
                    <div id="announcementList" class="content-container-ann">
                        <div class="container-content-title">
                            <h1 class="content-title-no-background" style="color: black; padding-top: 15px; padding-left: 15px; margin-bottom: 0">
                                <div style="display: flex; flex-direction: row;">
                                    <i class="fa fa-bullhorn" style="padding-right: 5px"></i>Archived Announcements
                                    <?php 
                                        if ($userType == "CES Coordinator"){
                                            $selectQueryCountAnnouncements = $conn->prepare("SELECT COUNT(*) AS announcement_count FROM tblannouncement WHERE status = False");
                                        } else if ($userType == "CES Representative" || $userType == "Faculty"){
                                            // CES Representative can see events of their own course regardless of year level
                                            $selectQueryCountAnnouncements = $conn->prepare("SELECT COUNT(*) AS announcement_count FROM tblannouncement WHERE status = False AND (course = 'All Engineering Programs' OR course IN (SELECT course FROM tblusers WHERE user_id = ?))");
                                            $selectQueryCountAnnouncements->bind_param("i", $user_id);
                                        } else if ($userType == "Student"){
                                            // Student can only see events of their own course and year level
                                            $selectQueryCountAnnouncements = $conn->prepare("SELECT COUNT(*) AS announcement_count FROM tblannouncement WHERE status = False AND ((course = 'All Engineering Programs' OR course = ?) AND (yr = ? OR yr = 'All Year Levels'))");
                                            $selectQueryCountAnnouncements->bind_param("ss", $course, $yr);
                                        }
                                        $selectQueryCountAnnouncements->execute();
                                        $resultCountAnnouncements = $selectQueryCountAnnouncements->get_result();
                                        $rowCountAnnouncements = $resultCountAnnouncements->fetch_assoc();
                                    ?>
                                    <p id="announcement-count" style="margin-left: 5px; margin-right: 5px; color: #6E6E6E">(<?php echo $rowCountAnnouncements['announcement_count']; ?>)</p>
                                </div>
                            </h1>
                        </div>
                        <div class="split-con">
                            <div class="search-column" style="margin-left: 15px;" >
                                <label for="search-bar" style="margin-right: 3px; color: black">Search:</label>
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
                        <div class="scroll-div" style="height: calc(100vh - 244px)">
                            <div id="announcementContainer">
                                <?php while ($row = mysqli_fetch_assoc($resultAnn)): ?>
                                    <?php
                                        $ann_id = $row['ann_id'];
                                        $ann_name = $row['ann_name'];
                                        $ann_details = $row['ann_details'];
                                        $dateposted = $row['dateposted'];
                                        $course = $row['course'];
                                        $selectQueryC = "SELECT AN.ann_id, AN.yr, AN.ann_name,AN.ann_details, AN.course, AN.dateposted AS dateposted,U.firstName,U.lastName,AN.status,U.userType FROM tblannouncement AN LEFT JOIN tblusers U ON AN.uid=U.user_id WHERE AN.ann_id='$ann_id'";
                                        $resultPostedbyA = mysqli_query($conn,$selectQueryC);
                                        $rowPostedA=mysqli_fetch_array($resultPostedbyA);
                                    ?>
                                    <div class="content-box">
                                        <span class="tip tip-left"></span>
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
                                                echo '<button class="green-button" onclick="openModalAnn(\'restoreAnnouncement\', ' .$row['ann_id'].')"><i class="fa fa-refresh" style="margin-right: 6px"></i>Restore Announcement</button>';
                                                echo '<button class="grey-button" onclick="openModalAnn(\'deleteAnnouncement\', ' .$row['ann_id'].')"><i class="fa fa-trash" style="margin-right: 6px"></i>Delete Forever</button>';
                                            } elseif ($userType == "CES Coordinator") {
                                                echo '<button class="green-button" onclick="openModalAnn(\'restoreAnnouncement\', ' .$row['ann_id'].')"><i class="fa fa-refresh" style="margin-right: 6px"></i>Restore Announcement</button>';
                                                echo '<button class="grey-button" onclick="openModalAnn(\'deleteAnnouncement\', ' .$row['ann_id'].')"><i class="fa fa-trash" style="margin-right: 6px"></i>Delete Forever</button>';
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

    <!-- Restore Event Modal -->
    <div id="restoreEventModal" class="modal">
        <div class="modal-content" style="padding: 15px;">
            <div class="green-bar-vertical">
                <h1 style="color: #334b35; font-size: 50px"><i class="fa fa-refresh" aria-hidden="true"></i></h1>
                <p>Proceed to restore this event?</p>
                <form action="restore_event.php" method="POST" enctype="multipart/form-data" id="restoreEventForm" style="display: none">
                    <input type="hidden" class="eventid" name="event_id" value="<?php echo $event_id;  ?>" readonly> 
                </form>
                <br>
                <div style="align-items: right; text-align: right; right: 0">
                    <button class="cancel-button" type="button" onclick="closeModal('restoreEvent')">No</button>
                    <button class="join-event" type="submit" style="margin: 0" onclick="restoreEventSubmit()">Yes, I want to restore</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Event Forever Modal -->
    <div id="deleteEventModal" class="modal">
        <div class="modal-content" style="padding: 15px;">
            <div class="red-bar-vertical">
                <h1 style="color: rgb(126, 11, 34); font-size: 50px"><i class="fa fa-trash" aria-hidden="true"></i></h1>
                <p>Proceed to delete this event forever?</p>
                <p style="font-size: 14px; color: #6E6E6E;">This will also delete all submissions from each participant.</p>
                <form action="delete_event.php" method="POST" enctype="multipart/form-data" id="deleteEventForm" style="display: none">
                    <input type="hidden" class="eventid" name="event_id" value="<?php echo $event_id;  ?>" readonly> 
                </form>
                <br>
                <div style="align-items: right; text-align: right; right: 0">
                    <button class="cancel-button" type="button" onclick="closeModal('deleteEvent')">No</button>
                    <button class="red-button" type="submit" style="margin: 0" onclick="deleteEventSubmit()">Yes, I want to delete</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Restore Announcement Modal -->
    <div id="restoreAnnouncementModal" class="modal">
        <div class="modal-content" style="padding: 15px;">
            <div class="green-bar-vertical">
                <h1 style="color: #334b35; font-size: 50px"><i class="fa fa-refresh" aria-hidden="true"></i></h1>
                <p>Proceed to restore this announcement?</p>
                <form action="restore_announcement.php" method="POST" enctype="multipart/form-data" id="restoreAnnouncementForm" style="display: none">
                    <input type="hidden" name="ann_id" value="<?php echo $ann_id;  ?>" readonly> 
                </form>
                <br>
                <div style="align-items: right; text-align: right; right: 0">
                    <button class="cancel-button" type="button" onclick="closeModal('restoreAnnouncement')">No</button>
                    <button class="join-event" type="submit" style="margin: 0" onclick="restoreAnnouncementSubmit()">Yes, I want to restore</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Announcement Forever Modal -->
    <div id="deleteAnnouncementModal" class="modal">
        <div class="modal-content" style="padding: 15px;">
            <div class="red-bar-vertical">
                <h1 style="color: rgb(126, 11, 34); font-size: 50px"><i class="fa fa-trash" aria-hidden="true"></i></h1>
                <p>Proceed to delete this announcement forever?</p>
                <form action="delete_announcement_forever.php" method="POST" enctype="multipart/form-data" id="deleteAnnouncementForm" style="display: none">
                    <input type="hidden" name="ann_id" value="<?php echo $ann_id;  ?>" readonly> 
                </form>
                <br>
                <div style="align-items: right; text-align: right; right: 0">
                    <button class="cancel-button" type="button" onclick="closeModal('deleteAnnouncement')">No</button>
                    <button class="red-button" type="submit" style="margin: 0" onclick="deleteAnnouncementSubmit()">Yes, I want to delete</button>
                </div>
            </div>
        </div>
    </div>
    <?php include('create_pdfviewer.php'); ?>
</body>
<script>
    function openModal(modalId, eventId) {
        var modal = document.getElementById(modalId + 'Modal');
        var eventIdInput = document.querySelector('#' + modalId + 'Modal [name="event_id"]');

        eventIdInput.value = eventId;
        modal.style.display = 'flex';
    }
    
    // function openRestoreEveModal(modalId, eventId, startDate, startTime, endDate, endTime) {
    //     var modal = document.getElementById(modalId + 'Modal');
    //     var eventIdInput = document.querySelector('#' + modalId + 'Modal [name="event_id"]');
    //     var startDateInput = document.querySelector('#' + modalId + 'Modal [name="datestart"]');
    //     var startTimeInput = document.querySelector('#' + modalId + 'Modal [name="timestart"]');
    //     var endDateInput = document.querySelector('#' + modalId + 'Modal [name="dateend"]');
    //     var endTimeInput = document.querySelector('#' + modalId + 'Modal [name="timeend"]');

    //     eventIdInput.value = eventId;
    //     startDateInput.value = startDate;
    //     startTimeInput.value = startTime;
    //     endDateInput.value = endDate;
    //     endTimeInput.value = endTime;
        
    //     modal.style.display = 'flex';
    // }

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

    function openModalAnn(modalId, annId) {
        var modal = document.getElementById(modalId + 'Modal');
        var annIdInput = document.querySelector('#' + modalId + 'Modal [name="ann_id"]');

        annIdInput.value = annId;
        modal.style.display = 'flex';
    }

    function joinEventSubmit() {
        document.getElementById('joinEventForm').submit();
    }

    function submitFileSubmit() {
        document.getElementById('submitFileForm').submit();
    }

    function cancelEventSubmit() {
        document.getElementById('cancelEve').submit();
    }

    function closeModal(modalId) {
        var modal = document.getElementById(modalId + 'Modal');
        modal.style.display = 'none';
    }

    function restoreEventSubmit() {
        document.getElementById('restoreEventForm').submit();
    }

    function deleteEventSubmit() {
        document.getElementById('deleteEventForm').submit();
    }

    function restoreAnnouncementSubmit() {
        document.getElementById('restoreAnnouncementForm').submit();
    }

    function deleteAnnouncementSubmit() {
        document.getElementById('deleteAnnouncementForm').submit();
    }

    // function filterDepartment(type) {
    //     const containerId = type === 'event' ? 'eventContainer' : 'announcementContainer';
    //     const selectId = type === 'event' ? 'filter-department-event' : 'filter-department-announcement';
    //     const container = document.getElementById(containerId);
    //     const items = container.querySelectorAll(".content-box");
    //     const selectedDepartment = document.getElementById(selectId).value;

    //     items.forEach(item => {
    //         if (selectedDepartment === 'all') {
    //             item.style.display = "block";
    //             return;
    //         }

    //         let departmentElement;
    //         if (type === 'event') {
    //             departmentElement = item.querySelector(".department"); // Assuming this contains the department
    //         } else if (type === 'announcement') {
    //             departmentElement = item.querySelector(".department"); // Adjust if the class is different for announcements
    //         }

    //         const departmentText = departmentElement.textContent.trim();
            
    //         if (departmentText === selectedDepartment) {
    //             item.style.display = "block";
    //         } else {
    //             item.style.display = "none";
    //         }
    //     });
    // }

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

    function searchEvent() {
        var searchInput = document.querySelector(".search-bar");
        var searchQuery = searchInput.value.toLowerCase();
        var container = document.getElementById("eventContainer");
        var items = container.querySelectorAll(".content-box");

        // Convert NodeList to Array for filtering
        items = Array.prototype.slice.call(items);

        items.forEach(item => {
            var eventTitle = item.querySelector(".event-message").textContent.toLowerCase();
            var eventVenue= item.querySelector(".event-venue").textContent.toLowerCase();
            if (eventTitle.includes(searchQuery) || eventVenue.includes(searchQuery)) {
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

</script>
</html>