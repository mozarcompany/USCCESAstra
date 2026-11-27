<?php
// Content
// Fetch user's first name from tblsubmission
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

$id_num = $_SESSION['idnum'];
$userType = $_SESSION['userType'];
$course = $_SESSION['course'];
$user_id = $_SESSION['user_id'];

$studentQuery = "SELECT S.file_id,S.file_desc,S.file_details,S.file_attached,S.file_attachedA,S.file_attachedB,S.file_attachedC,S.date_posted,S.dateregistered,U.firstName,U.lastName,U.course, U.yr, U.emailAdd, U.idnum, S.Points,S.rateby_id,S.isApproved  
                FROM tblsubmission S 
                LEFT JOIN tblusers U ON S.uid=U.user_id 
                WHERE U.user_id = '$user_id'
                ORDER BY S.date_posted DESC";
$studentResult = mysqli_query($conn, $studentQuery);
$studentFirstName = '';
$studentLastName = '';
$studentCourse = '';
$studentYear = '';
$studentEmail = '';
$studentIdNum = '';
if ($studentRow = mysqli_fetch_assoc($studentResult)) {
    $studentFirstName = $studentRow['firstName'];
    $studentLastName = $studentRow['lastName'];
    $studentCourse = $studentRow['course'];
    $studentYear = $studentRow['yr'];
    $studentEmail = $studentRow['emailAdd'];
    $studentIdNum = $studentRow['idnum'];
}

$selectQuerySelf = "SELECT IFNULL(SUM(S.Points), 0) AS total_ces_points, S.file_id,S.file_desc,S.file_details,S.file_attached,S.file_attachedA,S.file_attachedB,S.file_attachedC,S.date_posted,S.dateregistered,U.firstName,U.lastName,S.Points,S.rateby_id,S.isApproved  
                    FROM tblsubmission S 
                    LEFT JOIN tblusers U ON S.uid=U.user_id 
                    WHERE U.user_id = '$user_id'
                    ORDER BY S.date_posted DESC";
$resultSelf = mysqli_query($conn, $selectQuerySelf);

if ($resultSelf) {
    $row = mysqli_fetch_assoc($resultSelf);
    $total_ces_points = $row['total_ces_points']; // Retrieve the total CES points for the user
} else {
    // Handle the case where the query fails
    $total_ces_points = 0; // Set total CES points to 0 or display an error message
}

// Query for disciplined points
$disciplined_query = "SELECT IFNULL(SUM(S.Points), 0) as disciplined_points
                     FROM tblsubmission S 
                     JOIN tblevent E ON S.event_id = E.event_id
                     JOIN tblusers U ON S.uid = U.user_id
                     WHERE U.idnum = '$id_num' AND E.isDiscipline = 1";
$disciplined_result = mysqli_query($conn, $disciplined_query);
$disciplined_row = mysqli_fetch_assoc($disciplined_result);
$disciplined_points = $disciplined_row['disciplined_points'];

// Query for non-disciplined points
$non_disciplined_query = "SELECT IFNULL(SUM(S.Points), 0) as non_disciplined_points
                         FROM tblsubmission S 
                         JOIN tblevent E ON S.event_id = E.event_id
                         JOIN tblusers U ON S.uid = U.user_id
                         WHERE U.idnum = '$id_num' AND (E.isDiscipline = 0 OR E.isDiscipline IS NULL)";
$non_disciplined_result = mysqli_query($conn, $non_disciplined_query);
$non_disciplined_row = mysqli_fetch_assoc($non_disciplined_result);
$non_disciplined_points = $non_disciplined_row['non_disciplined_points'];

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
    <link href="https://fonts.googleapis.com/css2?family=Roboto+Flex:opsz,wght@8..144,100..1000&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="style.css">
    <link href='https://fonts.googleapis.com/css?family=Libre Baskerville' rel='stylesheet'>
    <link href="https://fonts.googleapis.com/css2?family=Questrial&display=swap" rel="stylesheet">
    <style>      
        .cust {
            width: 100%;
            border-collapse: collapse;
        }

        .cust th, .cust td {
            border: 1px solid #ddd; 
            padding: 8px;
            text-align: left;
        }

        .cust th {
            background-color: #f3fff5; /* Header background color */
            color: #333; /* Header text color */
        }
    </style>
</head>
<body style="margin: 0">
    <h1 style="text-align: center;">University of San Carlos</h1>
    <h2 style="text-align: center; font-size: 12pt; font-weight: normal;">School of Engineering</h2>
    <h2 style="text-align: center; font-size: 12pt; font-weight: normal;">Community Extension Services</h2>
    <p> </p>
    <table border="0" cellpadding="5" style="width: 100%;">
        <tr>
            <td style="width: 20%; font-weight: bold;">Student Name:</td>
            <td style="width: 80%;"><?php echo $studentFirstName; ?> <?php echo $studentLastName; ?></td>
        </tr>
        <tr>
            <td style="font-weight: bold;">ID Number:</td>
            <td><?php echo $studentIdNum; ?></td>
        </tr>
        <tr>
            <td style="font-weight: bold;">Course:</td>
            <td><?php echo $studentCourse; ?></td>
        </tr>
        <tr>
            <td style="font-weight: bold;">Year:</td>
            <td><?php echo $studentYear; ?></td>
        </tr>
        <tr>
            <td style="font-weight: bold;">USC Email:</td>
            <td><?php echo $studentEmail; ?></td>
        </tr>
        <tr>
            <td style="font-weight: bold;">Status:</td>
            <?php 
                if ($total_ces_points >= 60) {
                    echo '<td style="color: green">Cleared</td>';
                } else {
                    echo '<td style="color: crimson">Not Cleared</td>';
                }
            ?>
        </tr>
        <tr>
            <td style="font-weight: bold;">Total CES Points:</td>
            <td><?php echo $total_ces_points; ?> / 60</td>
        </tr>
    </table>
    <ul>
        <li>Disciplined Points: <?php echo $disciplined_points; ?></li>
        <li>Non Disciplined Points: <?php echo $non_disciplined_points; ?> / 18.00</li>
    </ul>
    <p> </p>
    <div class="table-container">
        <?php include('error_message.php'); ?>
        <table border="1" cellpadding="5" style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr style="background-color: #f3fff5; font-weight: bold; text-align: center;">
                    <th style="text-align: center; background-color: #f3fff5; font-weight: bolder"></th>
                    <th style="text-align: center; background-color: #f3fff5; font-weight: bolder">Event Name</th>
                    <th style="text-align: center; background-color: #f3fff5; font-weight: bolder">Event Venue</th>
                    <th style="text-align: center; background-color: #f3fff5; font-weight: bolder">Reflection</th>
                    <th style="text-align: center; background-color: #f3fff5; font-weight: bolder">Pre-Event Photo</th>
                    <th style="text-align: center; background-color: #f3fff5; font-weight: bolder">Mid-Event Photo</th>
                    <th style="text-align: center; background-color: #f3fff5; font-weight: bolder">Post-Event Photo</th>
                    <th style="text-align: center; background-color: #f3fff5; font-weight: bolder">Donation Receipt</th>
                    <th style="text-align: center; background-color: #f3fff5; font-weight: bolder">Date Submitted</th>
                    <th style="text-align: center; background-color: #f3fff5; font-weight: bolder">Date Registered</th>
                    <th style="text-align: center; background-color: #f3fff5; font-weight: bolder">Event Type</th>
                    <th style="text-align: center; background-color: #f3fff5; font-weight: bolder">Points</th>
                    <th style="text-align: center; background-color: #f3fff5; font-weight: bolder">Status</th>
                    <!-- <th>Rated by</th> -->
                </tr>
            </thead>
            <?php
            $selectQuery = "SELECT S.file_id, S.file_desc, S.file_details, S.file_attached, S.file_attachedA, 
                S.file_attachedB, S.file_attachedC, S.file_donation_receipt, S.date_posted, 
                S.dateregistered, U.firstName, U.lastName, S.Points, S.rateby_id, 
                S.isApproved, S.isDiscipline, E.isDonation
                FROM tblsubmission S 
                LEFT JOIN tblusers U ON S.uid = U.user_id
                LEFT JOIN tblevent E ON S.event_id = E.event_id
                WHERE U.user_id = $user_id 
                ORDER BY S.date_posted DESC";
            $result = mysqli_query($conn, $selectQuery);
            if(!$result) {
                die(mysqli_error($conn));
            }

            if(mysqli_num_rows($result) > 0) {
                $dir = "uploads/";
                $rowNumber = 1;
                while($row = mysqli_fetch_assoc($result)) {
                    echo '<tbody>';
                    echo '<tr>';
                    echo '<td style="text-align: center">' .$rowNumber. '</td>';
                    echo '<td>'.$row['file_desc'].'</td>';
                    echo '<td>'.$row['file_details'].'</td>';
                    if ($row['isDonation'] == 1) {
                        // If isDonation is 1, only display file_donation_receipt
                        echo '<td>---</td>';
                        echo '<td>---</td>';
                        echo '<td>---</td>';
                        echo '<td>---</td>';
                        if($row['file_donation_receipt'] === "" || $row['file_donation_receipt'] === null) {
                            echo '<td style="color: crimson">Not submitted</td>';
                        } else {
                            echo '<td><a href='.$dir.$row['file_donation_receipt'].' style="color: black">'.$row['file_donation_receipt'].'</a></td>';
                        }
                    } else {
                        // If isDonation is 0, display other files as is
                        if($row['file_attached'] === "") {
                            echo '<td style="color: crimson">Not submitted</td>';
                        } else {
                            echo '<td><a href='.$dir.$row['file_attached'].' style="color: black">'.$row['file_attached'].'</a></td>';
                        }
                        if($row['file_attachedA'] === "") {
                            echo '<td style="color: crimson">Not submitted</td>';
                        } else {
                            echo '<td><a href='.$dir.$row['file_attachedA'].' style="color: black">'.$row['file_attachedA'].'</a></td>';
                        }
                        if($row['file_attachedB'] === "") {
                            echo '<td style="color: crimson">Not submitted</td>';
                        } else {
                            echo '<td><a href='.$dir.$row['file_attachedB'].' style="color: black">'.$row['file_attachedB'].'</a></td>';
                        }
                        if($row['file_attachedC'] === "") {
                            echo '<td style="color: crimson">Not submitted</td>';
                        } else {
                            echo '<td><a href='.$dir.$row['file_attachedC'].' style="color: black">'.$row['file_attachedC'].'</a></td>';
                        }
                        echo '<td>---</td>'; // file_donation_receipt not needed
                    }
                    echo '<td style="color: '.($row['date_posted'] !== '0000-00-00 00:00:00' ? 'black' : 'crimson').'">';
                    echo ($row['date_posted'] !== '0000-00-00 00:00:00' ? date("F j, Y-h:i A", strtotime($row['date_posted'])) : 'Not submitted');
                    echo '</td>';
                    echo '<td>' . date("F j, Y-h:i A", strtotime($row['dateregistered'])) . '</td>';
                    if ($row['isDiscipline'] == 1 && ($row['isDonation'] == 0 || $row['isDonation'] == null)) {
                        echo '<td>Disciplined-based</td>';
                    } else if (($row['isDiscipline'] == 0 || $row['isDiscipline'] == null) && ($row['isDonation'] == 0 || $row['isDonation'] == null)) {
                        echo '<td>Non-Disciplined based</td>';
                    } else if (($row['isDiscipline'] == 0 || $row['isDiscipline'] == null) && ($row['isDonation'] == 1)) {
                        echo '<td>Non-Disciplined based</td>';
                    }
                    if ($row['Points'] == 0) {
                        echo '<td style="color: crimson; text-align: center;">0.00</td>';
                    } else {
                        echo '<td style="text-align: center; font-weight: bold;">'.$row['Points'].'</td>';
                    }
                    echo '<td>'.$row['isApproved'].'</td>';     
                    echo '</tr>';
                    echo '</tbody>';
                    $rowNumber++;
                }
            } else {
                $error[] = "No Record found";
            }
            ?>
        </table>
    </div>
    <br><br>
</body>
</html>
