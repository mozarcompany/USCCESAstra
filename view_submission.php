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

// Redirect user if userType is Student 
// Student has no access to this page
if ($userType == 'Student') {
    header('location: homepage.php?pageid=Home');
    exit;
}

$selectQuery1 = "SELECT EV.event_id,EV.event_name,EV.event_info,EV.isDonation,EV.isDiscipline,EV.participant_limit,EV.course,EV.current_participant_count,EV.event_details,EV.date_start,EV.timestart,EV.date_end,EV.timeend, EV.event_points, U.firstName,U.lastName,SU.file_attached,SU.file_attachedA, SU.file_attachedB, SU.dateregistered, SU.date_posted, SU.file_attachedC,SU.Points, TA.app as approach_name, TS.scope as scope_name
                FROM tblsubmission SU 
                RIGHT JOIN tblevent EV ON SU.event_id=EV.event_id 
                LEFT JOIN tblusers U ON U.user_id=SU.uid 
                LEFT JOIN tblevent_app TA ON EV.approach = TA.app_points
                LEFT JOIN tblevent_scope TS ON EV.scope = TS.scope_points
                WHERE EV.IsCancelled=0 
                AND EV.event_id=".$_GET['event_id']."";
$result1 = mysqli_query($conn, $selectQuery1);

$selectQueryCountParticipants = "SELECT COUNT(*) as participant_count FROM tblsubmission WHERE event_id=" . $_GET['event_id'];
$resultCountParticipants = mysqli_query($conn, $selectQueryCountParticipants);

$participant_count = 0;

if ($resultCountParticipants) {
    $row = mysqli_fetch_assoc($resultCountParticipants);
    $participant_count = $row['participant_count'];
}

$eventname = '';
$eventdetails = '';
$eventvenue = '';

$count=0;

while ($row1 = mysqli_fetch_assoc($result1)) {
    $count+=1;
    $pnts=$row1['Points'];
    $event_id=$row1['event_id'];
    if ($row1['event_name'] != '') {
        $eventname = $row1['event_name'];
        $eventdetails = $row1['event_info'];
        $eventvenue = $row1['event_details'];
        $current_participant_count = $row1['current_participant_count'];
        $participant_limit = $row1['participant_limit'];
        $isDonation = $row1['isDonation'];
        $isDiscipline = $row1['isDiscipline'];
        $date_start = $row1['date_start'];
        $timestart = $row1['timestart'];
        $date_end = $row1['date_end'];
        $timeend = $row1['timeend'];
        $event_course = $row1['course'];
        $approach_name = $row1['approach_name'];
        $scope_name = $row1['scope_name'];
    }
}

$page = basename($_SERVER['PHP_SELF']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Participants</title>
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
            font-size: 12px;
        }

        th {
            position: relative;
            cursor: pointer;
            user-select: none;
        }

        th:hover {
            background-color: #e6e6e6;
        }

        th.asc::after {
            content: ' ▲';
            position: absolute;
            right: 5px;
        }

        th.desc::after {
            content: ' ▼';
            position: absolute;
            right: 5px;
        }

        .table-container {
            position: relative;
            overflow: auto;
            border-radius: 5px;
        }

        #customers {
            width: 100%;
            border-collapse: collapse;
        }

        #customers thead {
            position: sticky;
            top: 0;
            z-index: 1;
        }

        #customers th {
            background-color: #f2f2f2; /* or whatever color you want for the header */
            border: 1px solid #ddd;
        }

        /* Ensure proper border rendering for fixed header */
        #customers thead th {
            border-bottom: 2px solid #ddd;
        }

        .disabled-button {
            opacity: 0.5;
            pointer-events: none;
        }

        #CESPointsTableDisplay th, #CESPointsTableDisplay td {
            font-size: 15px;
            border: 1px solid #6E6E6E;
            padding: 5px;
            border-collapse: collapse;
        }

        #CESPointsTableDisplay {
            border-collapse: collapse;
        }
    </style>
</head>
<body>
    <div class="main-section" id="all-content">
        <?php include('top_header.php'); ?>
        <?php include('sidebar.php'); ?>
        <div class="main-container">
            <div class="column1">
                <div class="form-wrapper">
                    <h1 class="content-title-no-background" style="color: black"><i class="fa fa-users" style="padding-right: 5px"></i>Participants</h1>
                    <button class="delete-button" style="text-align: left; cursor: pointer; width: auto" onclick="location.href='homepage.php?pageid=Home'"><i class="fa fa-arrow-left" style="padding-right: 5px"></i>Back</button>
                    <br><br>
                    <?php include('error_message.php'); ?>
                    <?php
                        $selectQueryB = "SELECT EV.event_id,EV.event_name,EV.event_info,EV.isDiscipline,EV.isDonation,EV.event_details,EV.yr,EV.date_start,EV.timestart,EV.date_end,EV.timeend,U.firstName,U.lastName, EV.user_id, EV.course,U.course, EV.waiting_list_count FROM tblevent EV LEFT JOIN tblusers U ON EV.user_id=U.user_id WHERE event_id='$event_id'";
                        $resultPostedby = mysqli_query($conn, $selectQueryB);
                        $rowPosted = mysqli_fetch_array($resultPostedby);
                    ?>
                    <div class="content-box">
                        <span class="tip tip-left"></span>
                        <div class="green-bar-vertical" style="margin-bottom: 10px">
                            <pre class="event-message" style="white-space: pre-wrap; word-break: break-word; color: black; overflow: auto"><?php echo htmlspecialchars($eventname, ENT_QUOTES, 'UTF-8'); ?></pre>
                        </div>
                        <pre class="event-details" style="white-space: pre-wrap; word-break: break-word; color: black; overflow: auto"><?php echo htmlspecialchars($eventdetails, ENT_QUOTES, 'UTF-8'); ?></pre>
                        <div style="display: flex; flex-direction: row; flex: 1;">
                            <i class="fa fa-map-marker" aria-hidden="true" style="margin-right: 9px; margin-left: 3px; color: #6e7072; align-content: center"></i>
                            <div style="flex: 1;">
                                <p class="field-title">Venue</p>
                                <pre class="event-venue" style="white-space: pre-wrap; word-break: break-word; overflow: auto"><?php echo htmlspecialchars($eventvenue, ENT_QUOTES, 'UTF-8'); ?></pre>
                            </div>
                        </div>
                        <div class="input-flex">
                            <div style="display: flex; flex-direction: row; flex: 1;">
                                <i class="fa fa-hourglass-start" aria-hidden="true" style="margin-right: 5px; color: #6e7072; align-content: center"></i>
                                <div class="left-side-input">
                                    <p class="field-title">Start Date & Time</p>
                                    <div class="event-start"><?php echo date('l, F d, Y | h:i A', strtotime($date_start . ' ' . $timestart)) ?></div>
                                </div>
                            </div>
                            <div style="display: flex; flex-direction: row; flex: 1;">
                                <i class="fa fa-hourglass-end" aria-hidden="true" style="margin-right: 5px; color: #6e7072; align-content: center"></i>
                                <div class="right-side-input">
                                    <p class="field-title">End Date & Time</p>
                                    <div class="event-end"><?php echo date('l, F d, Y | h:i A', strtotime($date_end . ' ' . $timeend)) ?></div>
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
                                    <p class="field-title">Department</p>
                                    <div class="posted-by"><?php echo $event_course ?></div>
                                </div>
                            </div>
                        </div>
                        <div class="input-flex">
                            <div style="display: flex; flex-direction: row; flex: 1;">
                                <i class="fa fa-id-badge" aria-hidden="true" style="margin-right: 5px; color: #6e7072; align-content: center"></i>
                                <div class="left-side-input">
                                    <p class="field-title">Year</p>
                                    <div class="posted-on"><?php echo htmlspecialchars($rowPosted['yr'], ENT_QUOTES, 'UTF-8'); ?></div>
                                </div>
                            </div>
                            <?php
                                if ($rowPosted['isDiscipline'] == 1) {
                                    echo '
                                    <div style="display: flex; flex-direction: row; flex: 1;">
                                        <i class="fa fa-university" aria-hidden="true" style="margin-right: 5px; color: #6e7072; align-content: center"></i>
                                        <div class="right-side-input">
                                            <p class="field-title">Event Type</p>
                                            <div class="posted-on">Discipline-based</div>
                                        </div>
                                    </div>';
                                } else {
                                    echo '
                                    <div style="display: flex; flex-direction: row; flex: 1;">
                                        <i class="fa fa-lightbulb-o" aria-hidden="true" style="margin-right: 5px; color: #6e7072; align-content: center"></i>
                                        <div class="right-side-input">
                                            <p class="field-title">Event Type</p>
                                            <div class="posted-on">Non Discipline-based</div>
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
                                    $selectcheck = "SELECT * FROM tblsubmission WHERE event_id=" . $event_id . " AND uid=$user_id";
                                    $resultcheck = mysqli_query($conn, $selectcheck);
                                    $checkSubmitted = "SELECT * FROM tblsubmission WHERE event_id=" . $event_id . " AND uid=$user_id AND file_attached<>''";
                                    $checkFile = mysqli_query($conn, $checkSubmitted);
                                    $checkDonationFileSubmitted = "SELECT * FROM tblsubmission WHERE event_id=" . $event_id . " AND uid=$user_id AND file_donation_receipt<>''";
                                    $checkDonationFile = mysqli_query($conn, $checkDonationFileSubmitted);
                                    
                                    $countQuery = "SELECT COUNT(*) AS participant_count FROM tblsubmission WHERE event_id = " . $event_id . "";
                                    $resultCount = mysqli_query($conn, $countQuery);
                                    $rowParticipants = mysqli_fetch_assoc($resultCount);
                                    $participant_count = $rowParticipants['participant_count'];
                                    $waiting_list_count = $rowPosted['waiting_list_count'];
                                    if ($resultCount) {
                                        echo '<p class="field-title">Participants</p>';
                                        echo '<p class="participants">' . $current_participant_count . ' / ' . $participant_limit;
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
                                            <div class="event-approach">' . htmlspecialchars($approach_name, ENT_QUOTES, 'UTF-8') . '</div>
                                        </div>';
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
                                        <p class="field-title">Scope</p>
                                        <div class="event-scope">' . htmlspecialchars($scope_name, ENT_QUOTES, 'UTF-8') . '</div>
                                    </div>';
                                }
                            ?>
                        </div>
                        <?php 
                            if ($rowPosted['isDonation'] == 0) {
                                echo '<div class="table-container" style="margin-bottom: 10px; background: none; padding: 15px; border-radius: 15px;">';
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
                                            'SELECT beneficiary FROM tblevent WHERE event_id = $event_id' => "(SELECT beneficiary FROM tblevent WHERE event_id = {$event_id})",
                                            'SELECT approach FROM tblevent WHERE event_id = $event_id' => "(SELECT approach FROM tblevent WHERE event_id = {$event_id})",
                                            'SELECT scope FROM tblevent WHERE event_id = $event_id' => "(SELECT scope FROM tblevent WHERE event_id = {$event_id})",
                                            'SELECT nature_of_event FROM tblevent WHERE event_id = $event_id' => "(SELECT nature_of_event FROM tblevent WHERE event_id = {$event_id})",
                                            'SELECT no_of_hrs FROM tblevent WHERE event_id = $event_id' => "(SELECT no_of_hrs FROM tblevent WHERE event_id = {$event_id})"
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
                                    $queryDonationPoints = "SELECT * FROM tblevent_donation_points WHERE event_id = " . $event_id . " ORDER BY amount ASC";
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
                    </div>
                    <br>
                    <div class="split-con">
                        <div class="search-column" style="margin-left: 0;" >
                            <label for="search-bar" style="margin-right: 3px; color: black">Search:</label>
                            <input type="text" name="search-bar" id="search-bar" placeholder="Search table" class="search-bar" onkeyup="searchTable()">
                        </div>
                    </div>
                    <?php 
                        if ($isDonation == 1) {
                            echo '<p class="info-message"><i class="fa fa-info-circle" aria-hidden="true" style="margin-right: 3px"></i>Note: To evaluate a participant, he or she must provide the Donation Receipt in PDF.</p>';
                            echo '<button class="green-button" style="margin-top: 5px; margin-bottom: 10px" onclick="viewPDF(\'print_event_participants.php?pageid=PrintEventParticipants&&event_id='.$event_id.'&&isDonation='.$isDonation.'\')"><i class="fa fa-print" aria-hidden="true"></i> Export as PDF</button>';
                            echo '<br>';
                            $countParticipants = 0;
                            $countWaiting = 0;
                            echo '<div class="tab">';
                                echo '<button type="button" class="tablinks active" onclick="openTab(event, \'EventParticipantsList\')">Event Participants List (<span id="participantsCount">0</span>)</button>';
                                echo '<button type="button" class="tablinks" onclick="openTab(event, \'WaitingParticipantsList\')">Waiting List (<span id="waitingCount">0</span>)</button>';
                            echo '</div>';
                            echo '<div id="EventParticipantsList" class="tabcontent" style="display: block;">';
                                echo '<div class="table-container" style="max-height: 400px">';
                                    echo '
                                    <table id="eventParticipantsTable" class="cust">
                                        <thead>
                                            <tr>
                                                <th style="text-align: center" onclick="sortTable(\'eventParticipantsTable\, 0)">ID Number</th>
                                                <th onclick="sortTable(\'eventParticipantsTable\', 1)">Name</th>
                                                <th onclick="sortTable(\'eventParticipantsTable\', 2)">Course</th>
                                                <th onclick="sortTable(\'eventParticipantsTable\', 3)" style="text-align: center">Year</th>
                                                <th onclick="sortTable(\'eventParticipantsTable\', 4)">Attendance</th>
                                                <th>Donation Receipt [PDF]</th>
                                                <th onclick="sortTable(\'eventParticipantsTable\', 6)" style="text-align: center">Student Overall Points</th>
                                                <th onclick="sortTable(\'eventParticipantsTable\', 7)" style="text-align: center">Donated Amount (₱)</th>
                                                <th onclick="sortTable(\'eventParticipantsTable\', 8)" style="text-align: center">Participation Points</th>
                                                <th onclick="sortTable(\'eventParticipantsTable\', 9)">Date Submitted</th>
                                                <th onclick="sortTable(\'eventParticipantsTable\', 10)">Date Registered</th>
                                                <th onclick="sortTable(\'eventParticipantsTable\', 11)">Status</th>
                                                <th style="text-align: center">Actions</th>
                                            </tr>
                                        </thead>
                                    ';
                                    // $selectQuery = "SELECT EV.event_id,EV.event_name,EV.event_details,EV.date_start,
                                    //                 EV.timestart,EV.date_end,EV.timeend,EV.event_points,EV.no_of_hrs,U.firstName,U.lastName, SU.dateregistered, SU.date_posted, SU.file_donation_receipt,SU.uid,
                                    //                 SU.attendance,R.points,SU.Points,SU.isApproved,U.idnum,SU.course,SU.yr,SU.Roles,R.role_id as role_id,R.role,SU.numHrs
                                    //                 FROM tblsubmission SU LEFT JOIN tblevent EV ON SU.event_id=EV.event_id 
                                    //                 LEFT JOIN tblusers U ON U.user_id=SU.uid LEFT JOIN tblroles R ON SU.Roles=R.role_id
                                    //                 WHERE IsCancelled=False AND EV.event_id=".$_GET['event_id'].""; 

                                    // $selectQuery = "SELECT EV.event_id,EV.event_name,EV.event_details,EV.date_start,
                                    //                 EV.timestart,EV.date_end,EV.timeend,EV.event_points,EV.no_of_hrs,U.firstName,U.lastName, SU.dateregistered, SU.date_posted, SU.file_donation_receipt,SU.uid,
                                    //                 SU.attendance,R.points,SU.Points,SU.isApproved,U.idnum,SU.course,SU.yr,SU.Roles,R.role_id as role_id,R.role,SU.numHrs,
                                    //                 (SELECT IFNULL(SUM(S2.Points), 0) 
                                    //                 FROM tblsubmission S2 
                                    //                 WHERE S2.uid = U.user_id) as total_points
                                    //                 FROM tblsubmission SU 
                                    //                 RIGHT JOIN tblevent EV ON SU.event_id = EV.event_id 
                                    //                 LEFT JOIN tblusers U ON U.user_id = SU.uid 
                                    //                 LEFT JOIN tblroles R ON SU.Roles = R.role_id
                                    //                 WHERE EV.IsCancelled = 0 
                                    //                 AND EV.event_id = ".$_GET['event_id']."
                                    //                 ORDER BY total_points ASC";
                                    
                                    $selectQueryParticipantsList = "SELECT EV.event_id,EV.event_name,EV.event_details,EV.date_start,SU.isWaitingList, 
                                                    EV.timestart,EV.date_end,EV.timeend,EV.event_points,EV.no_of_hrs,U.firstName,U.lastName, SU.dateregistered, SU.date_posted, SU.file_donation_receipt,SU.uid,
                                                    SU.attendance,R.points,SU.Points,SU.isApproved,U.idnum,SU.course,SU.yr,SU.Roles,R.role_id as role_id,R.role,SU.numHrs, SU.donated_amount,
                                                    (SELECT IFNULL(SUM(S2.Points), 0) 
                                                    FROM tblsubmission S2 
                                                    WHERE S2.uid = U.user_id) as total_points
                                                    FROM tblsubmission SU 
                                                    RIGHT JOIN tblevent EV ON SU.event_id = EV.event_id 
                                                    LEFT JOIN tblusers U ON U.user_id = SU.uid 
                                                    LEFT JOIN tblroles R ON SU.Roles = R.role_id
                                                    WHERE EV.IsCancelled = 0 
                                                    AND SU.isWaitingList = 0
                                                    AND EV.event_id = ".$_GET['event_id']."
                                                    ORDER BY total_points ASC";
                                    $result = mysqli_query($conn,$selectQueryParticipantsList);

                                    $count=0;
                                    if (mysqli_num_rows($result) > 0) {
                                        while($row = mysqli_fetch_assoc($result)) {
                                            $countParticipants++;
                                            $eventid=$row['event_id'];
                                            $uid=$row['uid'];
                                            $firstName=$row['firstName'];
                                            $lastName=$row['lastName'];
                                            $idnum=$row['idnum'];
                                            $course=$row['course'];
                                            $yr=$row['yr'];
                                            $role_points=$row['points'];
                                            $attendance=$row['attendance'];
                                            $dateregistered = $row['dateregistered'];
                                            $dateposted = $row['date_posted'];
                                            $role=$row['role'];
                                            $numhrs=$row['numHrs'];
                                            $points=$row['Points'];
                                            $ev_points = $row['event_points'];
                                            $no_of_hours = $row['no_of_hrs'];
                                            $isapproved = $row['isApproved'];
                                            $dir="uploads/".$idnum."/";

                                            echo '<tbody><tr>';
                                            echo '<td>'.$idnum.'</td>';
                                            echo '<td>'.$row['lastName'].", ".$row['firstName'].'</td>';
                                            echo '<td>'.$course.'</td>';
                                            echo '<td>'.$yr.'</td>';
                                            if ($row['attendance'] == 0) {
                                                echo '<td style="color: red; text-align: center">Unassigned</td>';
                                            } elseif ($row['attendance'] == 1) {
                                                echo '<td style="text-align: center">Present</td>';
                                            } elseif ($row['attendance'] == 2) {
                                                echo '<td style="text-align: center">Absent</td>';
                                            } else {
                                                echo '<td>Unassigned</td>';
                                            }
                                            
                                            if (!empty($row['file_donation_receipt'])) {
                                                echo '<td><button class="no-style-button" onclick="viewPDF(\''.$dir.$row['file_donation_receipt'].'\')" style="color: black">View File</button></td>';
                                            } else {
                                                echo '<td style="color: red">No file attached</td>';
                                            }
                                            if ($row['total_points'] >= 60) {
                                                echo '<td style="text-align: center; color: crimson; font-weight: bold">'.$row['total_points'].' (Max)</td>';
                                            } else {
                                                echo '<td style="text-align: center">'.$row['total_points'].'</td>';
                                            }
                                            if ($row['donated_amount'] == 0 || $row['donated_amount'] == NULL) {
                                                echo '<td style="text-align: center">No Donation</td>';
                                            } else {
                                                echo '<td style="text-align: center">₱'.$row['donated_amount'].'</td>';
                                            }
                                            echo '<td style="text-align: center">'.$points.'</td>';
                                            echo '<td style="color: '.($dateposted !== '0000-00-00 00:00:00' ? 'black' : 'red').'">';
                                            echo ($dateposted !== '0000-00-00 00:00:00' ? date("F j, Y-h:i A", strtotime($dateposted)) : 'Not submitted');
                                            echo '</td>';
                                            echo '<td>' . date("F j, Y-h:i A", strtotime($dateregistered)) . '</td>';
                                            $textColor = ($isapproved == 'For Approval') ? 'crimson' : 'black';
                                            echo '<td style="color: ' . $textColor . ';">' . $isapproved . '</td>';
                                            // Check if any files are attached, if not, disable the button
                                            $buttonClass = (!empty($row['file_donation_receipt'])) ? '' : 'disabled-button';
                                            $isEvaluated = null;
                                            if ($userType == "CES Representative") {
                                                $stmt = $conn->prepare("SELECT isApproved FROM tblsubmission WHERE event_id = ? AND uid = ?");
                                                $stmt->bind_param("ii", $eventid, $uid);
                                                $stmt->execute();
                                                $stmt->bind_result($isEvaluated);
                                                $stmt->fetch();
                                                $stmt->close();
                                            }
                                            
                                            if($userType == "Faculty"){
                                                echo '<td style="text-align: center">Faculty members cannot evaluate</td>';
                                                echo '</tr></tbody>'; 
                                            } elseif($userType == "CES Representative"){
                                                echo '<td style="text-align: center"><button class="green-button ' . $buttonClass . '" onclick="openModal(\'evaluateParticipant\', \'' . $eventid . '\', \'' . $uid . '\', \'' . $firstName . '\', \'' . $lastName . '\', \'' . $isDonation . '\')">Evaluate</button></td>';
                                                echo '</tr></tbody>';
                                            }
                                            elseif($userType == "CES Coordinator") {
                                                echo '<td style="text-align: center"><button class="green-button ' . $buttonClass . '" onclick="openModal(\'evaluateParticipant\', \'' . $eventid . '\', \'' . $uid . '\', \'' . $firstName . '\', \'' . $lastName . '\', \'' . $isDonation . '\')">Evaluate</button></td>';
                                                echo '</tr></tbody>'; 
                                            }
                                        }
                                    } else {
                                        echo '<tr><td colspan="16">No Submissions Found</td></tr>';
                                    }
                                    echo '</table>';
                                    echo '</div>';
                                echo '</div>';
                                echo '<div id="WaitingParticipantsList" class="tabcontent">';
                                    echo '<div class="table-container" style="max-height: 400px">';
                                        echo '
                                        <table id="waitingParticipantsTable" class="cust">
                                            <thead>
                                                <tr>
                                                    <th style="text-align: center" onclick="sortTable(\'waitingParticipantsTable\', 0)">ID Number</th>
                                                    <th onclick="sortTable(\'waitingParticipantsTable\', 1)">Name</th>
                                                    <th onclick="sortTable(\'waitingParticipantsTable\', 2)">Course</th>
                                                    <th style="text-align: center" onclick="sortTable(\'waitingParticipantsTable\', 3)">Year</th>
                                                    <th onclick="sortTable(\'waitingParticipantsTable\', 4)">Attendance</th>
                                                    <th>Donation Receipt [PDF]</th>
                                                    <th style="text-align: center" onclick="sortTable(\'waitingParticipantsTable\', 6)">Student Overall Points</th>
                                                    <th style="text-align: center" onclick="sortTable(\'waitingParticipantsTable\', 7)">Donated Amount (₱)</th>
                                                    <th style="text-align: center" onclick="sortTable(\'waitingParticipantsTable\', 8)">Participation Points</th>
                                                    <th onclick="sortTable(\'waitingParticipantsTable\', 9)">Date Submitted</th>
                                                    <th onclick="sortTable(\'waitingParticipantsTable\', 10)">Date Registered</th>
                                                    <th onclick="sortTable(\'waitingParticipantsTable\', 11)">Status</th>
                                                    <th style="text-align: center">Actions</th>
                                                </tr>
                                            </thead>    
                                        ';
                                        // $selectQuery = "SELECT EV.event_id,EV.event_name,EV.event_details,EV.date_start,
                                        //                 EV.timestart,EV.date_end,EV.timeend,EV.event_points,EV.no_of_hrs,
                                        //                 U.firstName,U.lastName,SU.file_attached, SU.dateregistered, SU.date_posted, 
                                        //                 SU.file_attachedA, SU.file_attachedB, SU.file_attachedC,SU.uid,
                                        //                 SU.attendance,R.points,SU.Points,SU.isApproved,U.idnum,SU.course,SU.yr,SU.Roles,
                                        //                 R.role_id as role_id,R.role,SU.numHrs
                                        //                 FROM tblsubmission SU 
                                        //                 LEFT JOIN tblevent EV 
                                        //                 ON SU.event_id=EV.event_id 
                                        //                 LEFT JOIN tblusers U 
                                        //                 ON U.user_id=SU.uid 
                                        //                 LEFT JOIN tblroles R 
                                        //                 ON SU.Roles=R.role_id
                                        //                 WHERE IsCancelled=False AND EV.event_id=".$_GET['event_id'].""; 

                                        // $selectQuery = "SELECT EV.event_id,EV.event_name,EV.event_details,EV.date_start,
                                        //                 EV.timestart,EV.date_end,EV.timeend,EV.event_points,EV.no_of_hrs,
                                        //                 U.firstName,U.lastName,SU.file_attached, SU.dateregistered, SU.date_posted, 
                                        //                 SU.file_attachedA, SU.file_attachedB, SU.file_attachedC,SU.uid,
                                        //                 SU.attendance,R.points,SU.Points,SU.isApproved,U.idnum,SU.course,SU.yr,SU.Roles,
                                        //                 R.role_id as role_id,R.role,SU.numHrs,
                                        //                 (SELECT IFNULL(SUM(S2.Points), 0) 
                                        //                 FROM tblsubmission S2 
                                        //                 WHERE S2.uid = U.user_id) as total_points
                                        //                 FROM tblsubmission SU 
                                        //                 RIGHT JOIN tblevent EV ON SU.event_id = EV.event_id 
                                        //                 LEFT JOIN tblusers U ON U.user_id = SU.uid 
                                        //                 LEFT JOIN tblroles R ON SU.Roles = R.role_id
                                        //                 WHERE EV.IsCancelled = 0 
                                        //                 AND EV.event_id = ".$_GET['event_id']."
                                        //                 ORDER BY total_points ASC";
                                        $selectQueryWaiting = "SELECT EV.event_id,EV.event_name,EV.event_details,EV.date_start,SU.isWaitingList,
                                                                EV.timestart,EV.date_end,EV.timeend,EV.event_points,EV.no_of_hrs,
                                                                U.firstName,U.lastName,SU.file_donation_receipt, SU.dateregistered, SU.date_posted, 
                                                                SU.uid,SU.attendance,R.points,SU.Points,SU.isApproved,U.idnum,SU.course,SU.yr,SU.Roles,
                                                                R.role_id as role_id,R.role,SU.numHrs, SU.donated_amount,
                                                                (SELECT IFNULL(SUM(S2.Points), 0) 
                                                                FROM tblsubmission S2 
                                                                WHERE S2.uid = U.user_id) as total_points
                                                                FROM tblsubmission SU 
                                                                RIGHT JOIN tblevent EV ON SU.event_id = EV.event_id 
                                                                LEFT JOIN tblusers U ON U.user_id = SU.uid 
                                                                LEFT JOIN tblroles R ON SU.Roles = R.role_id
                                                                WHERE EV.IsCancelled = 0 
                                                                AND SU.isWaitingList = 1
                                                                AND EV.event_id = ".$_GET['event_id']."
                                                                ORDER BY SU.isApproved DESC, -- Approved attendees first
                                                                SU.dateregistered ASC;";
                                        $result = mysqli_query($conn,$selectQueryWaiting);

                                        $count=0;
                                        if (mysqli_num_rows($result) > 0) {
                                            while($row = mysqli_fetch_assoc($result)) {
                                                $countWaiting++;
                                                $count+=1;
                                                $eventid=$row['event_id'];
                                                $uid=$row['uid'];
                                                $firstName=$row['firstName'];
                                                $lastName=$row['lastName'];
                                                $idnum=$row['idnum'];
                                                $course=$row['course'];
                                                $yr=$row['yr'];
                                                $role_points=$row['points'];
                                                $attendance=$row['attendance'];
                                                $dateregistered = $row['dateregistered'];
                                                $dateposted = $row['date_posted'];
                                                $role=$row['role'];
                                                $numhrs=$row['numHrs'];
                                                $points=$row['Points'];
                                                $ev_points = $row['event_points'];
                                                $no_of_hours = $row['no_of_hrs'];
                                                $isapproved = $row['isApproved'];
                                                $dir="uploads/".$idnum."/";

                                                echo '<tbody><tr>';
                                                echo '<td>'.$idnum.'</td>';
                                                echo '<td>'.$row['lastName'].", ".$row['firstName'].'</td>';
                                                echo '<td>'.$course.'</td>';
                                                echo '<td>'.$yr.'</td>';
                                                if ($row['attendance'] == 0) {
                                                    echo '<td style="color: red; text-align: center">Unassigned</td>';
                                                } elseif ($row['attendance'] == 1) {
                                                    echo '<td style="text-align: center">Present</td>';
                                                } elseif ($row['attendance'] == 2) {
                                                    echo '<td style="text-align: center">Absent</td>';
                                                } else {
                                                    echo '<td>Unassigned</td>';
                                                }
                                                
                                                if (!empty($row['file_donation_receipt'])) {
                                                    echo '<td><button class="no-style-button" onclick="viewPDF(\''.$dir.$row['file_donation_receipt'].'\')" style="color: black">View File</button></td>';
                                                } else {
                                                    echo '<td style="color: red">No file attached</td>';
                                                }
                                
                                                if ($row['total_points'] >= 60) {
                                                    echo '<td style="text-align: center; color: crimson; font-weight: bold">'.$row['total_points'].' (Max)</td>';
                                                } else {
                                                    echo '<td style="text-align: center">'.$row['total_points'].'</td>';
                                                }

                                                if ($row['donated_amount'] == 0 || $row['donated_amount'] == NULL) {
                                                    echo '<td style="text-align: center">No Donation</td>';
                                                } else {
                                                    echo '<td style="text-align: center">₱'.$row['donated_amount'].'</td>';
                                                }
                                                echo '<td style="text-align: center">'.$points.'</td>';
                                                echo '<td style="color: '.($dateposted !== '0000-00-00 00:00:00' ? 'black' : 'red').'">';
                                                echo ($dateposted !== '0000-00-00 00:00:00' ? date("F j, Y-h:i A", strtotime($dateposted)) : 'Not submitted');
                                                echo '</td>';
                                                echo '<td>' . date("F j, Y-h:i A", strtotime($dateregistered)) . '</td>';
                                                $textColor = ($isapproved == 'For Approval') ? 'crimson' : 'black';
                                                echo '<td style="color: ' . $textColor . ';">' . $isapproved . '</td>';
                                                // Check if any files are attached, if not, disable the button
                                                $buttonClass = (!empty($row['file_donation_receipt'])) ? '' : 'disabled-button';
                                                $isEvaluated = null;
                                                if ($userType == "CES Representative") {
                                                    $stmt = $conn->prepare("SELECT isApproved FROM tblsubmission WHERE event_id = ? AND uid = ?");
                                                    $stmt->bind_param("ii", $eventid, $uid);
                                                    $stmt->execute();
                                                    $stmt->bind_result($isEvaluated);
                                                    $stmt->fetch();
                                                    $stmt->close();
                                                }
                                                
                                                if($userType == "Faculty"){
                                                    echo '<td style="text-align: center">Faculty members cannot evaluate</td>';
                                                    echo '</tr></tbody>'; 
                                                } elseif($userType == "CES Representative"){
                                                    echo '<td style="text-align: center"><button class="green-button ' . $buttonClass . '" onclick="openModal(\'evaluateParticipant\', \'' . $eventid . '\', \'' . $uid . '\', \'' . $firstName . '\', \'' . $lastName . '\', \'' . $isDonation . '\')">Evaluate</button></td>';
                                                    echo '</tr></tbody>';
                                                }
                                                elseif($userType == "CES Coordinator") {
                                                    echo '<td style="text-align: center"><button class="green-button ' . $buttonClass . '" onclick="openModal(\'evaluateParticipant\', \'' . $eventid . '\', \'' . $uid . '\', \'' . $firstName . '\', \'' . $lastName . '\', \'' . $isDonation . '\')">Evaluate</button></td>';
                                                    echo '</tr></tbody>'; 
                                                }
                                            }
                                        } else {
                                            echo '<tr><td colspan="16">No Submissions Found</td></tr>';
                                        }
                                        echo '</table>';
                                        echo '</div>';
                                    echo '</div>';
                                echo '</div>';
                        }

                        elseif ($isDonation == 0 || $isDonation == NULL || $isDonation == '') {
                            echo '<p class="info-message"><i class="fa fa-info-circle" aria-hidden="true" style="margin-right: 3px"></i>Note: To evaluate a participant, he or she must provide the Reflection, Pre-Event Photo, Mid-Event Photo, and Post-Event Photo in PDF.</p>';
                            echo '<button class="green-button" style="margin-top: 5px; margin-bottom: 10px" onclick="viewPDF(\'print_event_participants.php?pageid=PrintEventParticipants&&event_id='.$event_id.'&&isDonation='.$isDonation.'\')"><i class="fa fa-print" aria-hidden="true"></i> Export as PDF</button>';
                            echo '<br>';
                            $countParticipants = 0;
                            $countWaiting = 0;
                            echo '<div class="tab">';
                                echo '<button type="button" class="tablinks active" onclick="openTab(event, \'EventParticipantsList\')">Event Participants List (<span id="participantsCount">0</span>)</button>';
                                echo '<button type="button" class="tablinks" onclick="openTab(event, \'WaitingParticipantsList\')">Waiting List (<span id="waitingCount">0</span>)</button>';
                            echo '</div>';
                            echo '<div id="EventParticipantsList" class="tabcontent" style="display: block;">';
                                echo '<div class="table-container" style="max-height: 400px">';
                                    echo '
                                    <table id="eventParticipantsTable" class="cust">
                                        <thead>
                                            <tr>
                                                <th style="text-align: center" onclick="sortTable(\'eventParticipantsTable\', 0)">ID Number</th>
                                                <th onclick="sortTable(\'eventParticipantsTable\', 1)">Name</th>
                                                <th onclick="sortTable(\'eventParticipantsTable\', 2)">Course</th>
                                                <th style="text-align: center" onclick="sortTable(\'eventParticipantsTable\', 3)">Year</th>
                                                <th onclick="sortTable(\'eventParticipantsTable\', 4)">Attendance</th>
                                                <th>Reflection [PDF]</th>
                                                <th>Pre-Event Photo [PDF]</th>
                                                <th>Mid-Event Photo [PDF]</th>
                                                <th>Post-Event Photo [PDF]</th>
                                                <th style="text-align: center" onclick="sortTable(\'eventParticipantsTable\', 9)">Student Overall Points</th>
                                                <th style="text-align: center" onclick="sortTable(\'eventParticipantsTable\', 10)">Participation Points</th>
                                                <th style="text-align: center" onclick="sortTable(\'eventParticipantsTable\', 11)">No. of Hours</th>
                                                <th onclick="sortTable(\'eventParticipantsTable\', 12)">Date Submitted</th>
                                                <th onclick="sortTable(\'eventParticipantsTable\', 13)">Date Registered</th>
                                                <th onclick="sortTable(\'eventParticipantsTable\', 14)">Status</th>
                                                <th onclick="sortTable(\'eventParticipantsTable\', 15)">Role</th>
                                                <th style="text-align: center">Actions</th>
                                            </tr>
                                        </thead>    
                                    ';
                                    // $selectQuery = "SELECT EV.event_id,EV.event_name,EV.event_details,EV.date_start,
                                    //                 EV.timestart,EV.date_end,EV.timeend,EV.event_points,EV.no_of_hrs,
                                    //                 U.firstName,U.lastName,SU.file_attached, SU.dateregistered, SU.date_posted, 
                                    //                 SU.file_attachedA, SU.file_attachedB, SU.file_attachedC,SU.uid,
                                    //                 SU.attendance,R.points,SU.Points,SU.isApproved,U.idnum,SU.course,SU.yr,SU.Roles,
                                    //                 R.role_id as role_id,R.role,SU.numHrs
                                    //                 FROM tblsubmission SU 
                                    //                 LEFT JOIN tblevent EV 
                                    //                 ON SU.event_id=EV.event_id 
                                    //                 LEFT JOIN tblusers U 
                                    //                 ON U.user_id=SU.uid 
                                    //                 LEFT JOIN tblroles R 
                                    //                 ON SU.Roles=R.role_id
                                    //                 WHERE IsCancelled=False AND EV.event_id=".$_GET['event_id'].""; 

                                    // $selectQuery = "SELECT EV.event_id,EV.event_name,EV.event_details,EV.date_start,
                                    //                 EV.timestart,EV.date_end,EV.timeend,EV.event_points,EV.no_of_hrs,
                                    //                 U.firstName,U.lastName,SU.file_attached, SU.dateregistered, SU.date_posted, 
                                    //                 SU.file_attachedA, SU.file_attachedB, SU.file_attachedC,SU.uid,
                                    //                 SU.attendance,R.points,SU.Points,SU.isApproved,U.idnum,SU.course,SU.yr,SU.Roles,
                                    //                 R.role_id as role_id,R.role,SU.numHrs,
                                    //                 (SELECT IFNULL(SUM(S2.Points), 0) 
                                    //                 FROM tblsubmission S2 
                                    //                 WHERE S2.uid = U.user_id) as total_points
                                    //                 FROM tblsubmission SU 
                                    //                 RIGHT JOIN tblevent EV ON SU.event_id = EV.event_id 
                                    //                 LEFT JOIN tblusers U ON U.user_id = SU.uid 
                                    //                 LEFT JOIN tblroles R ON SU.Roles = R.role_id
                                    //                 WHERE EV.IsCancelled = 0 
                                    //                 AND EV.event_id = ".$_GET['event_id']."
                                    //                 ORDER BY total_points ASC";
                                    $selectQueryParticipantsList = "SELECT EV.event_id,EV.event_name,EV.event_details,EV.date_start,SU.isWaitingList,
                                                    EV.timestart,EV.date_end,EV.timeend,EV.event_points,EV.no_of_hrs,
                                                    U.firstName,U.lastName,SU.file_attached, SU.dateregistered, SU.date_posted, 
                                                    SU.file_attachedA, SU.file_attachedB, SU.file_attachedC,SU.uid,
                                                    SU.attendance,R.points,SU.Points,SU.isApproved,U.idnum,SU.course,SU.yr,SU.Roles,
                                                    R.role_id as role_id,R.role,SU.numHrs, SU.donated_amount,
                                                    (SELECT IFNULL(SUM(S2.Points), 0) 
                                                    FROM tblsubmission S2 
                                                    WHERE S2.uid = U.user_id) as total_points
                                                    FROM tblsubmission SU 
                                                    RIGHT JOIN tblevent EV ON SU.event_id = EV.event_id 
                                                    LEFT JOIN tblusers U ON U.user_id = SU.uid 
                                                    LEFT JOIN tblroles R ON SU.Roles = R.role_id
                                                    WHERE EV.IsCancelled = 0 
                                                    AND SU.isWaitingList = 0
                                                    AND EV.event_id = ".$_GET['event_id']."
                                                    ORDER BY total_points ASC";
                                    $result = mysqli_query($conn,$selectQueryParticipantsList);

                                    $count=0;
                                    if (mysqli_num_rows($result) > 0) {
                                        while($row = mysqli_fetch_assoc($result)) {
                                            $countParticipants++;
                                            $count+=1;
                                            $eventid=$row['event_id'];
                                            $uid=$row['uid'];
                                            $firstName=$row['firstName'];
                                            $lastName=$row['lastName'];
                                            $idnum=$row['idnum'];
                                            $course=$row['course'];
                                            $yr=$row['yr'];
                                            $role_points=$row['points'];
                                            $attendance=$row['attendance'];
                                            $dateregistered = $row['dateregistered'];
                                            $dateposted = $row['date_posted'];
                                            $role=$row['role'];
                                            $numhrs=$row['numHrs'];
                                            $points=$row['Points'];
                                            $ev_points = $row['event_points'];
                                            $no_of_hours = $row['no_of_hrs'];
                                            $isapproved = $row['isApproved'];
                                            $dir="uploads/".$idnum."/";

                                            echo '<tbody><tr>';
                                            echo '<td>'.$idnum.'</td>';
                                            echo '<td>'.$row['lastName'].", ".$row['firstName'].'</td>';
                                            echo '<td>'.$course.'</td>';
                                            echo '<td>'.$yr.'</td>';
                                            if ($row['attendance'] == 0) {
                                                echo '<td style="color: red; text-align: center">Unassigned</td>';
                                            } elseif ($row['attendance'] == 1) {
                                                echo '<td style="text-align: center">Present</td>';
                                            } elseif ($row['attendance'] == 2) {
                                                echo '<td style="text-align: center">Absent</td>';
                                            } else {
                                                echo '<td>Unassigned</td>';
                                            }
                                            
                                            if (!empty($row['file_attached'])) {
                                                echo '<td><button class="no-style-button" onclick="viewPDF(\''.$dir.$row['file_attached'].'\')" style="color: black">View File</button></td>';
                                            } else {
                                                echo '<td style="color: red">No file attached</td>';
                                            }
                                            if (!empty($row['file_attachedA'])) {
                                                echo '<td><button class="no-style-button" onclick="viewPDF(\''.$dir.$row['file_attachedA'].'\')" style="color: black">View File</button></td>';
                                            } else {
                                                echo '<td style="color: red">No file attached</td>';
                                            }
                                            
                                            if (!empty($row['file_attachedB'])) {
                                                echo '<td><button class="no-style-button" onclick="viewPDF(\''.$dir.$row['file_attachedB'].'\')" style="color: black">View File</button></td>';
                                            } else {
                                                echo '<td style="color: red">No file attached</td>';
                                            }
                                            
                                            if (!empty($row['file_attachedC'])) {
                                                echo '<td><button class="no-style-button" onclick="viewPDF(\''.$dir.$row['file_attachedC'].'\')" style="color: black">View File</button></td>';
                                            } else {
                                                echo '<td style="color: red">No file attached</td>';
                                            }
                                            if ($row['total_points'] >= 60) {
                                                echo '<td style="text-align: center; color: crimson; font-weight: bold">'.$row['total_points'].' (Max)</td>';
                                            } else {
                                                echo '<td style="text-align: center">'.$row['total_points'].'</td>';
                                            }
                                            echo '<td style="text-align: center">'.$points.'</td>';
                                            echo '<td style="text-align: center">'.$no_of_hours.'</td>';
                                            echo '<td style="color: '.($dateposted !== '0000-00-00 00:00:00' ? 'black' : 'red').'">';
                                            echo ($dateposted !== '0000-00-00 00:00:00' ? date("F j, Y-h:i A", strtotime($dateposted)) : 'Not submitted');
                                            echo '</td>';
                                            echo '<td>' . date("F j, Y-h:i A", strtotime($dateregistered)) . '</td>';
                                            $textColor = ($isapproved == 'For Approval') ? 'crimson' : 'black';
                                            echo '<td style="color: ' . $textColor . ';">' . $isapproved . '</td>';
                                            // echo '<td>'.$isapproved.'</td>';
                                            if ($row['Roles'] == 0) {
                                                echo '<td style="color: red">Unassigned</td>';
                                            } else {
                                                // Fetch role name based on role_id
                                                $roleId = $row['role_id'];
                                                if (!empty($roleId) && is_numeric($roleId)) {
                                                    $selectRoleQuery = "SELECT * FROM tblroles WHERE role_id = $roleId";
                                                    $resultRole = mysqli_query($conn, $selectRoleQuery);
                                                    if ($resultRole && mysqli_num_rows($resultRole) > 0) {
                                                        $roleRow = mysqli_fetch_assoc($resultRole);
                                                        $roleName = $roleRow['role'];
                                                        echo '<td>'.$roleName.'</td>';
                                                    } else {
                                                        // Update the Roles column to 0 if role_id is invalid
                                                        $updateQuery = "UPDATE tblsubmission SET Roles = 0 WHERE uid = $uid AND event_id = $eventid";
                                                        mysqli_query($conn, $updateQuery);
                                                        echo '<td style="color: red">Not Assigned</td>';
                                                    }
                                                } else {
                                                    // Update the Roles column to 0 if role_id is empty or not numeric
                                                    $updateQuery = "UPDATE tblsubmission SET Roles = 0 WHERE uid = $uid AND event_id = $eventid";
                                                    mysqli_query($conn, $updateQuery);
                                                    echo '<td style="color: red">Unassigned</td>';
                                                }
                                            }
                                            // Check if any files are attached, if not, disable the button
                                            $buttonClass = (!empty($row['file_attached']) || !empty($row['file_attachedA']) || !empty($row['file_attachedB']) || !empty($row['file_attachedC'])) ? '' : 'disabled-button';
                                            $isEvaluated = null;
                                            if ($userType == "CES Representative") {
                                                $stmt = $conn->prepare("SELECT isApproved FROM tblsubmission WHERE event_id = ? AND uid = ?");
                                                $stmt->bind_param("ii", $eventid, $uid);
                                                $stmt->execute();
                                                $stmt->bind_result($isEvaluated);
                                                $stmt->fetch();
                                                $stmt->close();
                                            }
                                            
                                            if($userType == "Faculty"){
                                                echo '<td style="text-align: center">Faculty members cannot evaluate</td>';
                                                echo '</tr></tbody>'; 
                                            } elseif($userType == "CES Representative"){
                                                echo '<td style="text-align: center"><button class="green-button ' . $buttonClass . '" onclick="openModal(\'evaluateParticipant\', \'' . $eventid . '\', \'' . $uid . '\', \'' . $firstName . '\', \'' . $lastName . '\', \'' . $isDonation . '\')">Evaluate</button></td>';
                                                echo '</tr></tbody>';
                                            }
                                            elseif($userType == "CES Coordinator") {
                                                echo '<td style="text-align: center"><button class="green-button ' . $buttonClass . '" onclick="openModal(\'evaluateParticipant\', \'' . $eventid . '\', \'' . $uid . '\', \'' . $firstName . '\', \'' . $lastName . '\', \'' . $isDonation . '\')">Evaluate</button></td>';
                                                echo '</tr></tbody>'; 
                                            }
                                        }
                                    } else {
                                        echo '<tr><td colspan="17">No Submissions Found</td></tr>';
                                    }
                                    echo '</table>';
                                    echo '</div>';
                                echo '</div>';
                                echo '<div id="WaitingParticipantsList" class="tabcontent">';
                                    echo '<div class="table-container" style="max-height: 400px">';
                                        echo '
                                        <table id="waitingParticipantsTable" class="cust">
                                            <thead>
                                                <tr>
                                                    <th style="text-align: center" onclick="sortTable(\'waitingParticipantsTable\', 0)">ID Number</th>
                                                    <th onclick="sortTable(\'waitingParticipantsTable\', 1)">Name</th>
                                                    <th onclick="sortTable(\'waitingParticipantsTable\', 2)">Course</th>
                                                    <th style="text-align: center" onclick="sortTable(\'waitingParticipantsTable\', 3)">Year</th>
                                                    <th onclick="sortTable(\'waitingParticipantsTable\', 4)">Attendance</th>
                                                    <th>Reflection [PDF]</th>
                                                    <th>Pre-Event Photo [PDF]</th>
                                                    <th>Mid-Event Photo [PDF]</th>
                                                    <th>Post-Event Photo [PDF]</th>
                                                    <th style="text-align: center" onclick="sortTable(\'waitingParticipantsTable\', 9)">Student Overall Points</th>
                                                    <th style="text-align: center" onclick="sortTable(\'waitingParticipantsTable\', 10)">Participation Points</th>
                                                    <th style="text-align: center" onclick="sortTable(\'waitingParticipantsTable\', 11)">No. of Hours</th>
                                                    <th onclick="sortTable(\'waitingParticipantsTable\', 12)">Date Submitted</th>
                                                    <th onclick="sortTable(\'waitingParticipantsTable\', 13)">Date Registered</th>
                                                    <th onclick="sortTable(\'waitingParticipantsTable\', 14)">Status</th>
                                                    <th onclick="sortTable(\'waitingParticipantsTable\', 15)">Role</th>
                                                    <th style="text-align: center">Actions</th>
                                                </tr>
                                            </thead>    
                                        ';
                                        // $selectQuery = "SELECT EV.event_id,EV.event_name,EV.event_details,EV.date_start,
                                        //                 EV.timestart,EV.date_end,EV.timeend,EV.event_points,EV.no_of_hrs,
                                        //                 U.firstName,U.lastName,SU.file_attached, SU.dateregistered, SU.date_posted, 
                                        //                 SU.file_attachedA, SU.file_attachedB, SU.file_attachedC,SU.uid,
                                        //                 SU.attendance,R.points,SU.Points,SU.isApproved,U.idnum,SU.course,SU.yr,SU.Roles,
                                        //                 R.role_id as role_id,R.role,SU.numHrs
                                        //                 FROM tblsubmission SU 
                                        //                 LEFT JOIN tblevent EV 
                                        //                 ON SU.event_id=EV.event_id 
                                        //                 LEFT JOIN tblusers U 
                                        //                 ON U.user_id=SU.uid 
                                        //                 LEFT JOIN tblroles R 
                                        //                 ON SU.Roles=R.role_id
                                        //                 WHERE IsCancelled=False AND EV.event_id=".$_GET['event_id'].""; 

                                        // $selectQuery = "SELECT EV.event_id,EV.event_name,EV.event_details,EV.date_start,
                                        //                 EV.timestart,EV.date_end,EV.timeend,EV.event_points,EV.no_of_hrs,
                                        //                 U.firstName,U.lastName,SU.file_attached, SU.dateregistered, SU.date_posted, 
                                        //                 SU.file_attachedA, SU.file_attachedB, SU.file_attachedC,SU.uid,
                                        //                 SU.attendance,R.points,SU.Points,SU.isApproved,U.idnum,SU.course,SU.yr,SU.Roles,
                                        //                 R.role_id as role_id,R.role,SU.numHrs,
                                        //                 (SELECT IFNULL(SUM(S2.Points), 0) 
                                        //                 FROM tblsubmission S2 
                                        //                 WHERE S2.uid = U.user_id) as total_points
                                        //                 FROM tblsubmission SU 
                                        //                 RIGHT JOIN tblevent EV ON SU.event_id = EV.event_id 
                                        //                 LEFT JOIN tblusers U ON U.user_id = SU.uid 
                                        //                 LEFT JOIN tblroles R ON SU.Roles = R.role_id
                                        //                 WHERE EV.IsCancelled = 0 
                                        //                 AND EV.event_id = ".$_GET['event_id']."
                                        //                 ORDER BY total_points ASC";
                                        $selectQueryWaiting = "SELECT EV.event_id,EV.event_name,EV.event_details,EV.date_start,SU.isWaitingList,
                                                                EV.timestart,EV.date_end,EV.timeend,EV.event_points,EV.no_of_hrs,
                                                                U.firstName,U.lastName,SU.file_attached, SU.dateregistered, SU.date_posted, 
                                                                SU.file_attachedA, SU.file_attachedB, SU.file_attachedC,SU.uid,
                                                                SU.attendance,R.points,SU.Points,SU.isApproved,U.idnum,SU.course,SU.yr,SU.Roles,
                                                                R.role_id as role_id,R.role,SU.numHrs, SU.donated_amount,
                                                                (SELECT IFNULL(SUM(S2.Points), 0) 
                                                                FROM tblsubmission S2 
                                                                WHERE S2.uid = U.user_id) as total_points
                                                                FROM tblsubmission SU 
                                                                RIGHT JOIN tblevent EV ON SU.event_id = EV.event_id 
                                                                LEFT JOIN tblusers U ON U.user_id = SU.uid 
                                                                LEFT JOIN tblroles R ON SU.Roles = R.role_id
                                                                WHERE EV.IsCancelled = 0 
                                                                AND SU.isWaitingList = 1
                                                                AND EV.event_id = ".$_GET['event_id']."
                                                                ORDER BY SU.dateregistered ASC";
                                        $result = mysqli_query($conn,$selectQueryWaiting);

                                        $count=0;
                                        if (mysqli_num_rows($result) > 0) {
                                            while($row = mysqli_fetch_assoc($result)) {
                                                $countWaiting++;
                                                $count+=1;
                                                $eventid=$row['event_id'];
                                                $uid=$row['uid'];
                                                $firstName=$row['firstName'];
                                                $lastName=$row['lastName'];
                                                $idnum=$row['idnum'];
                                                $course=$row['course'];
                                                $yr=$row['yr'];
                                                $role_points=$row['points'];
                                                $attendance=$row['attendance'];
                                                $dateregistered = $row['dateregistered'];
                                                $dateposted = $row['date_posted'];
                                                $role=$row['role'];
                                                $numhrs=$row['numHrs'];
                                                $points=$row['Points'];
                                                $ev_points = $row['event_points'];
                                                $no_of_hours = $row['no_of_hrs'];
                                                $isapproved = $row['isApproved'];
                                                $dir="uploads/".$idnum."/";

                                                echo '<tbody><tr>';
                                                echo '<td>'.$idnum.'</td>';
                                                echo '<td>'.$row['lastName'].", ".$row['firstName'].'</td>';
                                                echo '<td>'.$course.'</td>';
                                                echo '<td>'.$yr.'</td>';
                                                if ($row['attendance'] == 0) {
                                                    echo '<td style="color: red; text-align: center">Unassigned</td>';
                                                } elseif ($row['attendance'] == 1) {
                                                    echo '<td style="text-align: center">Present</td>';
                                                } elseif ($row['attendance'] == 2) {
                                                    echo '<td style="text-align: center">Absent</td>';
                                                } else {
                                                    echo '<td>Unassigned</td>';
                                                }
                                                
                                                if (!empty($row['file_attached'])) {
                                                    echo '<td><button class="no-style-button" onclick="viewPDF(\''.$dir.$row['file_attached'].'\')" style="color: black">View File</button></td>';
                                                } else {
                                                    echo '<td style="color: red">No file attached</td>';
                                                }
                                                if (!empty($row['file_attachedA'])) {
                                                    echo '<td><button class="no-style-button" onclick="viewPDF(\''.$dir.$row['file_attachedA'].'\')" style="color: black">View File</button></td>';
                                                } else {
                                                    echo '<td style="color: red">No file attached</td>';
                                                }
                                                
                                                if (!empty($row['file_attachedB'])) {
                                                    echo '<td><button class="no-style-button" onclick="viewPDF(\''.$dir.$row['file_attachedB'].'\')" style="color: black">View File</button></td>';
                                                } else {
                                                    echo '<td style="color: red">No file attached</td>';
                                                }
                                                
                                                if (!empty($row['file_attachedC'])) {
                                                    echo '<td><button class="no-style-button" onclick="viewPDF(\''.$dir.$row['file_attachedC'].'\')" style="color: black">View File</button></td>';
                                                } else {
                                                    echo '<td style="color: red">No file attached</td>';
                                                }
                                                if ($row['total_points'] >= 60) {
                                                    echo '<td style="text-align: center; color: crimson; font-weight: bold">'.$row['total_points'].' (Max)</td>';
                                                } else {
                                                    echo '<td style="text-align: center">'.$row['total_points'].'</td>';
                                                }
                                                echo '<td style="text-align: center">'.$points.'</td>';
                                                echo '<td style="text-align: center">'.$no_of_hours.'</td>';
                                                echo '<td style="color: '.($dateposted !== '0000-00-00 00:00:00' ? 'black' : 'red').'">';
                                                echo ($dateposted !== '0000-00-00 00:00:00' ? date("F j, Y-h:i A", strtotime($dateposted)) : 'Not submitted');
                                                echo '</td>';
                                                echo '<td>' . date("F j, Y-h:i A", strtotime($dateregistered)) . '</td>';
                                                $textColor = ($isapproved == 'For Approval') ? 'crimson' : 'black';
                                                echo '<td style="color: ' . $textColor . ';">' . $isapproved . '</td>';
                                                // echo '<td>'.$isapproved.'</td>';
                                                if ($row['Roles'] == 0) {
                                                    echo '<td style="color: red">Unassigned</td>';
                                                } else {
                                                    // Fetch role name based on role_id
                                                    $roleId = $row['role_id'];
                                                    if (!empty($roleId) && is_numeric($roleId)) {
                                                        $selectRoleQuery = "SELECT * FROM tblroles WHERE role_id = $roleId";
                                                        $resultRole = mysqli_query($conn, $selectRoleQuery);
                                                        if ($resultRole && mysqli_num_rows($resultRole) > 0) {
                                                            $roleRow = mysqli_fetch_assoc($resultRole);
                                                            $roleName = $roleRow['role'];
                                                            echo '<td>'.$roleName.'</td>';
                                                        } else {
                                                            // Update the Roles column to 0 if role_id is invalid
                                                            $updateQuery = "UPDATE tblsubmission SET Roles = 0 WHERE uid = $uid AND event_id = $eventid";
                                                            mysqli_query($conn, $updateQuery);
                                                            echo '<td style="color: red">Not Assigned</td>';
                                                        }
                                                    } else {
                                                        // Update the Roles column to 0 if role_id is empty or not numeric
                                                        $updateQuery = "UPDATE tblsubmission SET Roles = 0 WHERE uid = $uid AND event_id = $eventid";
                                                        mysqli_query($conn, $updateQuery);
                                                        echo '<td style="color: red">Unassigned</td>';
                                                    }
                                                }
                                                // Check if any files are attached, if not, disable the button
                                                $buttonClass = (!empty($row['file_attached']) || !empty($row['file_attachedA']) || !empty($row['file_attachedB']) || !empty($row['file_attachedC'])) ? '' : 'disabled-button';
                                                $isEvaluated = null;
                                                if ($userType == "CES Representative") {
                                                    $stmt = $conn->prepare("SELECT isApproved FROM tblsubmission WHERE event_id = ? AND uid = ?");
                                                    $stmt->bind_param("ii", $eventid, $uid);
                                                    $stmt->execute();
                                                    $stmt->bind_result($isEvaluated);
                                                    $stmt->fetch();
                                                    $stmt->close();
                                                }
                                                
                                                if($userType == "Faculty"){
                                                    echo '<td style="text-align: center">Faculty members cannot evaluate</td>';
                                                    echo '</tr></tbody>'; 
                                                } elseif($userType == "CES Representative"){
                                                    echo '<td style="text-align: center"><button class="green-button ' . $buttonClass . '" onclick="openModal(\'evaluateParticipant\', \'' . $eventid . '\', \'' . $uid . '\', \'' . $firstName . '\', \'' . $lastName . '\', \'' . $isDonation . '\')">Evaluate</button></td>';
                                                    echo '</tr></tbody>';
                                                }
                                                elseif($userType == "CES Coordinator") {
                                                    echo '<td style="text-align: center"><button class="green-button ' . $buttonClass . '" onclick="openModal(\'evaluateParticipant\', \'' . $eventid . '\', \'' . $uid . '\', \'' . $firstName . '\', \'' . $lastName . '\', \'' . $isDonation . '\')">Evaluate</button></td>';
                                                    echo '</tr></tbody>'; 
                                                }
                                            }
                                        } else {
                                            echo '<tr><td colspan="17">No Submissions Found</td></tr>';
                                        }
                                        echo '</table>';
                                        echo '</div>';
                                    echo '</div>';
                                echo '</div>';
                        }
                        echo '<script>
                            document.getElementById("participantsCount").textContent = "'.$countParticipants.'";
                            document.getElementById("waitingCount").textContent = "'.$countWaiting.'";
                        </script>';
                    ?>
                    
                </div>
            </div>
        </div>
    </div>
    <?php include('create_pdfviewer.php'); ?>
    <!-- evaluateParticipant Modal -->
    <div id="evaluateParticipantModal" class="modal">
        <div class="modal-content" style="padding: 15px">
            <p>Evaluate a Participant</p>
            <form action="evaluate_participant.php?pageid=EvaluateParticipant&&event_id=<?php echo $event_id; ?>" method="POST" enctype="multipart/form-data" id="evaluateParticipantForm">
                <input type="hidden" name="isDonation" value="">
                <div class="floating-label-container">
                    <input type="text" name="first_name" value="<?php echo $firstName; ?>" class="floating-label-input" readonly>
                    <label for="first_name" class="floating-label">First Name</label>
                </div>
                <div class="floating-label-container">
                    <input type="text" name="last_name" value="<?php echo $lastName; ?>" class="floating-label-input" readonly>
                    <label for="last_name" class="floating-label">Last Name</label>
                <div>
                <div class="line-separator"></div>
                <div id="inputsContainer">
                    <!-- Donation or non-donation inputs -->
                </div>
                <br>
                <div style="display: none; height: 0">
                    <input type="hidden" name="event_id" value="<?php echo $event_id; ?>" readonly> 
                    <input type="hidden" name="user_id" value="<?php echo $user_id; ?>" readonly> <br>
                    <input type="hidden" name="attendance" id="attendance" value="1" checked readonly>
                </div>
                <br>
            </form>
            <div style="align-items: right; text-align: right; right: 0">
                <button class="cancel-button" type="button" onclick="closeModal('evaluateParticipant')">Cancel</button>
                <button class="join-event" type="submit" style="margin: 0">Evaluate Participant</button>
            </div>
        </div>
    </div>
</body>
<script>
    function sortTable(tableId, n) {
        var table, rows, switching, i, x, y, shouldSwitch, dir, switchcount = 0;
        table = document.getElementById(tableId);
        switching = true;
        // Set the sorting direction to ascending
        dir = "asc";
        
        // Remove sorting indicators from all headers
        var headers = table.getElementsByTagName("th");
        for (i = 0; i < headers.length; i++) {
            headers[i].classList.remove("asc", "desc");
        }
        
        while (switching) {
            switching = false;
            rows = table.getElementsByTagName("tr");
            
            for (i = 1; i < (rows.length - 1); i++) {
                shouldSwitch = false;
                x = rows[i].getElementsByTagName("td")[n];
                y = rows[i + 1].getElementsByTagName("td")[n];
                
                // Check if the two rows should switch
                if (dir == "asc") {
                    if (x.innerHTML.toLowerCase() > y.innerHTML.toLowerCase()) {
                        shouldSwitch = true;
                        break;
                    }
                } else if (dir == "desc") {
                    if (x.innerHTML.toLowerCase() < y.innerHTML.toLowerCase()) {
                        shouldSwitch = true;
                        break;
                    }
                }
            }
            
            if (shouldSwitch) {
                rows[i].parentNode.insertBefore(rows[i + 1], rows[i]);
                switching = true;
                switchcount++;
            } else {
                if (switchcount == 0 && dir == "asc") {
                    dir = "desc";
                    switching = true;
                }
            }
        }
        
        // Add sorting indicator to the clicked header
        headers[n].classList.add(dir);
    }

    const openTab = (evt, tabName) => {
        const tabcontent = document.getElementsByClassName("tabcontent");
        for (let i = 0; i < tabcontent.length; i++) {
            tabcontent[i].style.display = "none";
        }

        const tablinks = document.getElementsByClassName("tablinks");
        for (let i = 0; i < tablinks.length; i++) {
            tablinks[i].className = tablinks[i].className.replace(" active", "");
        }

        document.getElementById(tabName).style.display = "block";
        evt.currentTarget.className += " active";

        // Save the active tab to localStorage
        localStorage.setItem('activeTab', tabName);
    };

    function setInitialActiveTab() {
        const activeTab = localStorage.getItem('activeTab') || 'EventParticipantsList';
        const tabElement = document.querySelector(`.tablinks[onclick="openTab(event, '${activeTab}')"]`);
        if (tabElement) {
            tabElement.click();
        }
    }

    function openModal(modalId, eventId, userId, firstName, lastName, isDonation) {
        var modal = document.getElementById(modalId + 'Modal');
        var eventIdInput = document.querySelector('#' + modalId + 'Modal [name="event_id"]');
        var userIdInput = document.querySelector('#' + modalId + 'Modal [name="user_id"]');
        var userFirstNameInput = document.querySelector('#' + modalId + 'Modal [name="first_name"]');
        var userLastNameInput = document.querySelector('#' + modalId + 'Modal [name="last_name"]');
        var inputsContainer = document.getElementById('inputsContainer');
        var isDonationInput = document.querySelector('#' + modalId + 'Modal [name="isDonation"]');
        eventIdInput.value = eventId;
        userIdInput.value = userId;
        userFirstNameInput.value = firstName;
        userLastNameInput.value = lastName;
        isDonationInput.value = isDonation;

        if (isDonation == 1) {
            // Fetch donation points options using AJAX
            fetch(`get_donation_points.php?event_id=${eventId}`)
                .then(response => response.json())
                .then(data => {
                    let pointsOptions = '<option value="">Select donation amount and points</option>';
                    data.forEach(option => {
                        // Store both points and amount in the value, separated by a comma
                        pointsOptions += `<option value="${option.points},${option.amount}">
                            ₱${parseFloat(option.amount).toFixed(2)} - ${option.points} Points
                        </option>`;
                    });

                    inputsContainer.innerHTML = `
                        <div class="floating-label-container">
                            <select name="donation_info" id="donation_info" class="floating-label-input" required>
                                ${pointsOptions}
                            </select>
                            <label for="donation_info" class="floating-label">Donation Amount and Points</label>
                        </div>
                    `;
                });
        } else if (isDonation == 0) {
            inputsContainer.innerHTML = `
                <div class="floating-label-container">
                    <select name="role" id="role" class="floating-label-input">
                        <option value="0">Unassigned</option>
                        <?php
                        // Fetch roles from tblroles
                        $selectQuery = "SELECT * FROM tblroles";
                        $result = mysqli_query($conn, $selectQuery);
                        if ($result && mysqli_num_rows($result) > 0) {
                            while ($row = mysqli_fetch_assoc($result)) {
                                echo '<option value="' . $row['role_id'] . '">' . $row['role'] . '</option>';
                            }
                        }
                        ?>
                    </select>
                    <label for="role" class="floating-label">Role</label>
                </div>
            `;
        }
        modal.style.display = 'flex';
    }
    
    function closeModal(modalId) {
        var modal = document.getElementById(modalId + 'Modal');
        modal.style.display = 'none';
    }

    // Function to search the table based on user input
    function searchTable() {
        var input, filter, tables, tr, td, i, txtValue;
        input = document.getElementById("search-bar");
        filter = input.value.toUpperCase();
        tables = ["eventParticipantsTable", "waitingParticipantsTable"]; // Search both tables
        
        tables.forEach(function(tableId) {
            var table = document.getElementById(tableId);
            if (table) {
                tr = table.getElementsByTagName("tr");
                for (i = 1; i < tr.length; i++) {
                    var found = false;
                    for (var j = 0; j < tr[i].cells.length; j++) {
                        td = tr[i].getElementsByTagName("td")[j];
                        if (td) {
                            txtValue = td.textContent || td.innerText;
                            if (txtValue.toUpperCase().indexOf(filter) > -1) {
                                found = true;
                                break;
                            }
                        }
                    }
                    if (found) {
                        tr[i].style.display = "";
                    } else {
                        tr[i].style.display = "none";
                    }
                }
            }
        });
    }
</script>
</html>