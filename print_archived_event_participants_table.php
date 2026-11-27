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

$selectQuery1 = "SELECT EV.event_id, EV.course AS event_course, EV.yr, EV.event_name, EV.event_details, EV.date_start, EV.timestart, EV.date_end, EV.timeend, EV.event_points, U.firstName, U.lastName, SU.file_attached, SU.file_attachedA, SU.file_attachedB, SU.dateregistered, SU.date_posted, SU.file_attachedC, SU.Points 
                FROM tblsubmission SU 
                RIGHT JOIN tblevent EV 
                ON SU.event_id = EV.event_id 
                LEFT JOIN tblusers U 
                ON U.user_id = EV.user_id 
                WHERE EV.IsCancelled = 1 
                AND EV.event_id = ".$_GET['event_id']."";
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
    $event_course = $row1['event_course'];
    $studentYear = $row1['yr']; 
    
    if ($row1['event_name'] != '') {
        $eventname = $row1['event_name'];
        $eventvenue = $row1['event_details'];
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
    <title>View CES Points</title>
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
    <p>Name of Event: <b><?php echo $eventname; ?></b></p>
    <p>Posted By: <b><?php echo $event_author; ?></b></p>
    <p>Course: <b><?php echo $event_course; ?></b></p>
    <p>Year: <b><?php echo $studentYear; ?></b></p>
    <div class="table-container">
        <table id="customers" class="cust">
            <tr>
                <th style="text-align: center">ID Number</th>
                <th>Name</th>
                <th>Course</th>
                <th style="text-align: center">Year</th>
                <th>Attendance</th>
                <th>Reflection [PDF]</th>
                <th>Pre-Event Photo [PDF]</th>
                <th>Mid-Event Photo [PDF]</th>
                <th>Post-Event Photo [PDF]</th>
                <th style="text-align: center">Points</th>
                <th>Date Submitted</th>
                <th>Date Registered</th>
                <th>Status</th>
                <th>Role</th>
            </tr>
            <?php
                $selectQuery = "SELECT EV.event_id,EV.event_name,EV.event_details,EV.date_start,
                                EV.timestart,EV.date_end,EV.timeend,EV.event_points,EV.no_of_hrs,U.firstName,U.lastName,SU.file_attached, SU.dateregistered, SU.date_posted, SU.file_attachedA, SU.file_attachedB, SU.file_attachedC,SU.uid,
                                SU.attendance,R.points,SU.Points,SU.isApproved,U.idnum,SU.course,SU.yr,SU.Roles,R.role_id as role_id,R.role,SU.numHrs
                                FROM tblsubmission SU LEFT JOIN tblevent EV ON SU.event_id=EV.event_id 
                                LEFT JOIN tblusers U ON U.user_id=SU.uid LEFT JOIN tblroles R ON SU.Roles=R.role_id
                                WHERE IsCancelled=True AND EV.event_id=".$_GET['event_id'].""; 
                $result = mysqli_query($conn,$selectQuery);

                $dir="uploads/";
                $count=0;
                if (mysqli_num_rows($result) > 0) {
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
                        echo '<td>'.$idnum.'</td>';
                        echo '<td>'.$row['firstName']." ".$row['lastName'].'</td>';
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
                            echo '<td style="color: green">Submitted</td>';
                        } else {
                            echo '<td style="color: red">No file attached</td>';
                        }
                        if (!empty($row['file_attachedA'])) {
                            echo '<td style="color: green">Submitted</td>';
                        } else {
                            echo '<td style="color: red">No file attached</td>';
                        }
                        
                        if (!empty($row['file_attachedB'])) {
                            echo '<td style="color: green">Submitted</td>';
                        } else {
                            echo '<td style="color: red">No file attached</td>';
                        }
                        
                        if (!empty($row['file_attachedC'])) {
                            echo '<td style="color: green">Submitted</td>';
                        } else {
                            echo '<td style="color: red">No file attached</td>';
                        }
                        $new_points = 0.50 * ($role_points + $ev_points) + 0.50 * ($no_of_hours);
                        echo '<td style="text-align: center">'.$points.'</td>';
                        echo '<td style="color: '.($dateposted !== '0000-00-00 00:00:00' ? 'black' : 'red').'">';
                        echo ($dateposted !== '0000-00-00 00:00:00' ? date("F j, Y-h:i A", strtotime($dateposted)) : 'Not submitted');
                        echo '</td>';
                        echo '<td>' . date("F j, Y-h:i A", strtotime($dateregistered)) . '</td>';
                        $textColor = ($isapproved == 'For Approval') ? 'crimson' : 'green';
                        echo '<td style="color: ' . $textColor . ';">' . $isapproved . '</td>';
                        // echo '<td>'.$isapproved.'</td>';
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
                                echo '<tr><td colspan="16">No Records Found</td></tr>';
                            }
                        }
                        // Check if any files are attached, if not, disable the button
                        $buttonClass = (!empty($row['file_attached']) && !empty($row['file_attachedA']) && !empty($row['file_attachedB']) && !empty($row['file_attachedC'])) ? '' : 'disabled-button';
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
                            if ($isEvaluated === 'Approved') {
                                echo '<td style="text-align: center; color: green"><b>You have already evaluated this participant</b></td>';
                            } else {
                                echo '<td style="text-align: center"><button class="green-button ' . $buttonClass . '" onclick="openModal(\'evaluateParticipant\', \'' . $eventid . '\', \'' . $uid . '\', \'' . $firstName . '\', \'' . $lastName . '\')">Evaluate</button></td>';
                            }
                            echo '</tr></tbody>';
                        }
                        elseif($userType == "CES Coordinator") {
                            echo '<td style="text-align: center"><button class="green-button ' . $buttonClass . '" onclick="openModal(\'evaluateParticipant\', \'' . $eventid . '\', \'' . $uid . '\', \'' . $firstName . '\', \'' . $lastName . '\')">Evaluate</button></td>';
                            echo '</tr></tbody>'; 
                        }
                    }
                } else {
                    echo '<tr><td colspan="16">No Submissions Found</td></tr>';
                }
            ?>
        </table>
    </div>
    <br><br>
</body>

</html>