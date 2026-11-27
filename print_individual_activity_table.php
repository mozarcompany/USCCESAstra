<?php
// Content
session_start();

// Check if the required session variables are set
if (!isset($_SESSION['userType']) || !isset($_SESSION['course']) || !isset($_SESSION['idnum'])) {
    // Redirect the user to the login page or display an error message
    header('location: login.php?pageid=Login');
    exit;
}

// Check connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

$userType = $_SESSION['userType'];
$course = $_SESSION['course'];
$user_id = $_SESSION['user_id'];
$isDonation = $_GET['isDonation'];
$selectQuery1 = "SELECT EV.*, U.firstName, U.lastName, SU.file_attached, SU.file_attachedA, SU.file_attachedB, SU.dateregistered, SU.date_posted, SU.file_attachedC, SU.Points
                FROM tblsubmission SU 
                RIGHT JOIN tblevent EV 
                ON SU.event_id = EV.event_id 
                LEFT JOIN tblusers U 
                ON U.user_id = EV.user_id 
                WHERE EV.event_id = ".$_GET['event_id']."";
$result1 = mysqli_query($conn, $selectQuery1);

$selectQueryCountParticipants = "SELECT COUNT(*) as participant_count FROM tblsubmission WHERE event_id=" . $_GET['event_id'];
$resultCountParticipants = mysqli_query($conn, $selectQueryCountParticipants);

$participant_count = 0;

if ($resultCountParticipants) {
    $row = mysqli_fetch_assoc($resultCountParticipants);
    $participant_count = $row['participant_count'];
}

$eventname = '';
$eventvenue = '';
$event_author = '';
$event_course = '';
$studentYear = '';

$count = 0;

while ($row1 = mysqli_fetch_assoc($result1)) {
    $count += 1;
    $pnts = $row1['Points'];
    $event_id = $row1['event_id'];
    $event_author = $row1['firstName'] . ' ' . $row1['lastName'];
    $event_course = $row1['course'];
    $studentYear = $row1['yr']; 
    $startDate = $row1['date_start'];
    $startTime = $row1['timestart'];
    $endDate = $row1['date_end'];
    $endTime = $row1['timeend'];
    $participant_limit = $row1['participant_limit'];
    $current_participant_count = $row1['current_participant_count'];
    
    if ($row1['event_name'] != '') {
        $eventname = $row1['event_name'];
        $eventvenue = $row1['event_details'];
        $eventdetails = $row1['event_info'];
        $isDiscipline = $row1['isDiscipline'];
        $isDonation = $row1['isDonation'];
    }
}

// Include the user's first name in the HTML content
ob_start();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Individual Activity Report</title>
    <link rel="icon" href="images/CES Logo.png">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto+Flex:opsz,wght@8..144,100..1000&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="style.css">
    <link href='https://fonts.googleapis.com/css?family=Libre Baskerville' rel='stylesheet'>
    <link href="https://fonts.googleapis.com/css2?family=Questrial&display=swap" rel="stylesheet">
    <style>
    .cust {
        width: 100%;
        border-collapse: collapse;
    }

    .cust th,
    .cust td {
        border: 1px solid #ddd;
        padding: 8px;
        text-align: left;
    }

    .cust th {
        background-color: #f2f2f2;
        /* Header background color */
        color: #333;
        /* Header text color */
    }
    </style>
</head>

<body style="margin: 0">
    <br><br><br>
    <h1 style="text-align: center;">University of San Carlos</h1>
    <h2 style="text-align: center; font-size: 12pt; font-weight: normal;">School of Engineering</h2>
    <h2 style="text-align: center; font-size: 12pt; font-weight: normal;">Community Extension Services</h2>
    <p> </p>
    <table border="0" cellpadding="5" style="width: 100%;">
        <tr>
            <td style="width: 20%; font-weight: bold;">Name of Activity:</td>
            <td style="width: 80%;"><?php echo $eventname; ?></td>
        </tr>
        <tr>
            <td style="width: 20%; font-weight: bold;">Event Type:</td>
            <?php   
            $eventType = '';
            if ($isDonation == 1 && $isDiscipline == 0) {
                $eventType = 'Non-Discipline';
            } else if ($isDiscipline == 1 && ($isDonation == 0 || $isDonation == NULL || $isDonation == '')) {
                $eventType = 'Discipline';
            } else if (($isDonation == 0 || $isDonation == NULL || $isDonation == '') && ($isDiscipline == 0 || $isDiscipline == NULL || $isDiscipline == '')) {
                $eventType = 'Non-Discipline';
            }
            ?>
            <td style="width: 80%;"><?php echo $eventType; ?></td>
        </tr>
        <tr>
            <td style="font-weight: bold;">Description:</td>
            <td><?php echo $eventdetails; ?></td>
        </tr>
        <tr>
            <td style="font-weight: bold;">Start Date & Time:</td>
            <td><?php echo date('F d, Y h:i A', strtotime($startDate . ' ' . $startTime)); ?></td>
        </tr>
        <tr>
            <td style="font-weight: bold;">End Date & Time:</td>
            <td><?php echo date('F d, Y h:i A', strtotime($endDate . ' ' . $endTime)); ?></td>
        </tr>
        <tr>
            <td style="font-weight: bold;">Venue:</td>
            <td><?php echo $eventvenue; ?></td>
        </tr>
        <tr>
            <td style="font-weight: bold;">Organizer:</td>
            <td><?php echo $event_author; ?></td>
        </tr>
        <tr>
        <?php 
        if ($isDonation == 1) {
            echo '<td style="font-weight: bold;">Donation Amount and Equivalent CES Points:</td>';
            // Fetch donation amounts and points from tblevent_donation_points
            echo '<td>';
            $queryDonationPoints = "SELECT * FROM tblevent_donation_points WHERE event_id = " . $event_id . " ORDER BY amount ASC";
            $resultDonationPoints = $conn->query($queryDonationPoints);
            while ($rowDonationPoints = mysqli_fetch_assoc($resultDonationPoints)) {
                echo 'Php' . $rowDonationPoints['amount'] . ' - ' . $rowDonationPoints['points'] . ' Points<br>';
            }
            echo '</td>';
        } else {
            echo '<td style="font-weight: bold;">Roles and Equivalent CES Points:</td>';
            echo '<td>';
            
            // Fetch formula from tblformula
            $queryFormula = "SELECT formula_text FROM tblformula WHERE formula_id = 1";
            $resultFormula = $conn->query($queryFormula);
            $formulaText = $resultFormula->fetch_assoc()['formula_text'];
            
            // Replace percentage with decimal
            $formulaText = preg_replace_callback('/(\d+)%/', function($matches) {
                return $matches[1] / 100;
            }, $formulaText);
            
            // Fetch and display each role with its calculated points
            $rolePointsQuery = "SELECT * FROM tblroles";
            $rolePointsResult = $conn->query($rolePointsQuery);
            while ($role = mysqli_fetch_assoc($rolePointsResult)) {
                $rolePoints = $role['points'];
                
                // Replace placeholders with actual values
                $roleFormula = str_replace('SELECT Role FROM tblevent WHERE event_id = $event_id', $rolePoints, $formulaText);
                $placeholders = [
                    'SELECT beneficiary FROM tblevent WHERE event_id = $event_id' => "(SELECT beneficiary FROM tblevent WHERE event_id = {$event_id})",
                    'SELECT approach FROM tblevent WHERE event_id = $event_id' => "(SELECT approach FROM tblevent WHERE event_id = {$event_id})",
                    'SELECT scope FROM tblevent WHERE event_id = $event_id' => "(SELECT scope FROM tblevent WHERE event_id = {$event_id})",
                    'SELECT nature_of_event FROM tblevent WHERE event_id = $event_id' => "(SELECT nature_of_event FROM tblevent WHERE event_id = {$event_id})",
                    'SELECT no_of_hrs FROM tblevent WHERE event_id = $event_id' => "(SELECT no_of_hrs FROM tblevent WHERE event_id = {$event_id})"
                ];
                
                foreach ($placeholders as $key => $value) {
                    $roleFormula = str_replace($key, $value, $roleFormula);
                }
                
                $points_query = "SELECT FORMAT(({$roleFormula}), 2) as points";
                $points_result = $conn->query($points_query);
                $calculated_points = $points_result->fetch_assoc()['points'];
                
                // Display role name and calculated points
                echo $role['role'] . ' - ' . $calculated_points . ' Points<br>';
            }
            echo '</td>';
        }
        ?>
        </tr>
        <tr>
            <td style="font-weight: bold;">Number of Participants:</td>
            <td><?php echo $current_participant_count; ?> / <?php echo $participant_limit; ?></td>
        </tr>
        <tr>
            <td style="font-weight: bold;">Year Level of Participants:</td>
            <td><?php echo $studentYear; ?></td>
        </tr>
        <tr>
            <td style="font-weight: bold;">Course of Participants:</td>
            <td><?php echo $event_course; ?></td>
        </tr>

    </table>
    <h2 style="text-align: center; color: black;">INDIVIDUAL ACTIVITY REPORT</h2>
    <?php 
        if ($isDonation == 1) { 
            echo '<div class="table-container">';
                echo '<table border="1" cellpadding="5" style="width: 100%; border-collapse: collapse;">';
                echo '<thead>';
                    echo '<tr style="background-color: #f3fff5; font-weight: bold; text-align: center;">';
                        echo '<th style="text-align: center;"></th>';
                        echo '<th style="text-align: center">ID Number</th>';
                        echo '<th>Name of Participant</th>';
                        echo '<th style="text-align: center">Year Level</th>';
                        echo '<th style="text-align: center">Course</th>';
                        echo '<th style="text-align: center">Equivalent CES Points</th>';
                    echo '</tr>';
                echo '</thead>';
                    $selectQuery = "SELECT EV.event_id,EV.event_name,EV.event_details,EV.date_start,
                                    EV.timestart,EV.date_end,EV.timeend,EV.event_points,U.firstName,U.lastName,SU.file_donation_receipt, SU.dateregistered, SU.date_posted,SU.uid,
                                    SU.attendance,SU.Points,SU.isApproved,U.idnum,SU.course,SU.yr
                                    FROM tblsubmission SU LEFT JOIN tblevent EV ON SU.event_id=EV.event_id 
                                    LEFT JOIN tblusers U ON U.user_id=SU.uid
                                    WHERE EV.event_id=".$_GET['event_id']."
                                    AND SU.isWaitingList = 0"; 
                    $result = mysqli_query($conn,$selectQuery);

                    $dir="uploads/";
                    $count=0;
                    if (mysqli_num_rows($result) > 0) {
                        $rowNumber = 1;
                        while($row = mysqli_fetch_assoc($result)) {
                            $count+=1;
                            $eventid=$row['event_id'];
                            $uid=$row['uid'];
                            $firstName=$row['firstName'];
                            $lastName=$row['lastName'];
                            $idnum=$row['idnum'];
                            $course=$row['course'];
                            $yr=$row['yr'];
                            $attendance=$row['attendance'];
                            $dateregistered = $row['dateregistered'];
                            $dateposted = $row['date_posted'];
                            $points=$row['Points'];
                            $ev_points = $row['event_points'];
                            $isapproved = $row['isApproved'];
                            echo '<tbody><tr>';
                            echo '<td style="text-align: center;">'.$rowNumber.'</td>';
                            echo '<td>'.$idnum.'</td>';
                            echo '<td>'.$row['lastName'].", ".$row['firstName'].'</td>';
                            echo '<td>'.$yr.'</td>';
                            echo '<td>'.$course.'</td>';
                            echo '<td style="text-align: center">'.$points.'</td>';
                            echo '</tr></tbody>'; 
                            
                            $rowNumber++;
                        }
                    } else {
                        echo '<tr><td colspan="6">No Submissions Found</td></tr>';
                    }
                echo '</table>';
            echo '</div>';
        } elseif ($isDonation == 0 || $isDonation == NULL || $isDonation == '') {
            echo '<div class="table-container">';
                echo '<table border="1" cellpadding="5" style="width: 100%; border-collapse: collapse;">';
                echo '<thead>';
                    echo '<tr style="background-color: #f3fff5; font-weight: bold; text-align: center;">';
                        echo '<th style="text-align: center;"></th>';
                        echo '<th style="text-align: center">ID Number</th>';
                        echo '<th>Name of Participant</th>';
                        echo '<th style="text-align: center">Year Level</th>';
                        echo '<th>Course</th>';
                        echo '<th>Role</th>';
                        echo '<th style="text-align: center">Equivalent CES Points</th>';
                    echo '</tr>';
                echo '</thead>';
                    $selectQuery = "SELECT EV.event_id,EV.event_name,EV.event_details,EV.date_start,
                                    EV.timestart,EV.date_end,EV.timeend,EV.event_points,EV.no_of_hrs,U.firstName,U.lastName,SU.file_attached, SU.dateregistered, SU.date_posted, SU.file_attachedA, SU.file_attachedB, SU.file_attachedC,SU.uid,
                                    SU.attendance,R.points,SU.Points,SU.isApproved,U.idnum,SU.course,SU.yr,SU.Roles,R.role_id as role_id,R.role,SU.numHrs
                                    FROM tblsubmission SU LEFT JOIN tblevent EV ON SU.event_id=EV.event_id 
                                    LEFT JOIN tblusers U ON U.user_id=SU.uid LEFT JOIN tblroles R ON SU.Roles=R.role_id
                                    WHERE EV.event_id=".$_GET['event_id']."
                                    AND SU.isWaitingList = 0"; 
                    $result = mysqli_query($conn,$selectQuery);

                    $dir="uploads/";
                    $count=0;
                    if (mysqli_num_rows($result) > 0) {
                        $rowNumber = 1;
                        while($row = mysqli_fetch_assoc($result)) {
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
                            echo '<tbody><tr>';
                            echo '<td style="text-align: center;">'.$rowNumber.'</td>';
                            echo '<td>'.$idnum.'</td>';
                            echo '<td>'.$row['lastName'].", ".$row['firstName'].'</td>';
                            echo '<td>'.$yr.'</td>';
                            echo '<td>'.$course.'</td>';
                            if ($row['Roles'] == 0) {
                                echo '<td  style="color: red">Unassigned</td>';
                            } else {
                                // Fetch role name based on role_id
                                $roleId = $row['role_id'];
                                $selectRoleQuery = "SELECT * FROM tblroles WHERE role_id = $roleId";
                                $resultRole = mysqli_query($conn, $selectRoleQuery);
                                if ($resultRole && mysqli_num_rows($resultRole) > 0) {
                                    $roleRow = mysqli_fetch_assoc($resultRole);
                                    $roleName = $roleRow['role'];
                                    echo '<td>'.$roleName.'</td>';
                                } else {
                                    echo '<tr><td colspan="7">No Records Found</td></tr>';
                                }
                            }
                            echo '<td style="text-align: center">'.$points.'</td>';
                            echo '</tr></tbody>'; 
                            $rowNumber++;
                        }
                    } else {
                        echo '<tr><td colspan="7">No Submissions Found</td></tr>';
                    }
                echo '</table>';
            echo '</div>';
        }
    ?>
    
    <br><br>
</body>

</html>