<?php

include("db_connection.php");

require 'phpmailer/vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;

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

// Redirect user if userType is Student or Faculty
// Student and Faculty has no access to this page
if($userType == 'Student' || $userType == 'Faculty'){
    header('location: homepage.php?pageid=Home');
    exit;
}

$resultA = mysqli_query($conn,"SELECT * FROM tblusers U  WHERE user_id = $user_id");
if(!$resultA){
    die(mysqli_error($conn));
}

while (false !=($rowA= mysqli_fetch_array($resultA))) {
    $userid = $rowA['user_id'];
    $Fname = $rowA['firstName'];
    $Lname = $rowA['lastName'];
}

// Formula-Based Event Button
if (isset($_POST['formulaBasedEventSubmit'])) {
    $uid = $_REQUEST['user_id'];

    // Determine if it's a donation-based event
    $isDonation = isset($_REQUEST['eventType']) && $_REQUEST['eventType'] === 'donation' ? 1 : 0;

    $formulaBasedEventName = $_REQUEST['formulaBasedEventName'];
    $formulaBasedEventDetails = $_REQUEST['formulaBasedEventDetails'];
    $formulaBasedEventVenue = $_REQUEST['formulaBasedEventVenue'];
    $formulaBasedEventStartDate = $_REQUEST['formulaBasedEventStartDate'];
    $formulaBasedEventStartTime = $_REQUEST['formulaBasedEventStartTime'];
    $formulaBasedEventEndDate = $_REQUEST['formulaBasedEventEndDate'];
    $formulaBasedEventEndTime = $_REQUEST['formulaBasedEventEndTime'];
    $formulaBasedEventCourse = $_REQUEST['formulaBasedEventCourse'];
    $formulaBasedEventYear = $_REQUEST['formulaBasedEventYear'];
    $formulaBasedEventParticipantLimit = $_REQUEST['formulaBasedEventParticipantLimit'];
    $formulaBasedStartDateTime = strtotime("$formulaBasedEventStartDate $formulaBasedEventStartTime");
    $formulaBasedEndDateTime = strtotime("$formulaBasedEventEndDate $formulaBasedEventEndTime");


    // Check if start date and time are behind the present date and time
    $current_datetime = strtotime("now");
    
    if ($formulaBasedStartDateTime < $current_datetime) {
        $error[] = "Start date and time cannot be behind the present date and time";
    } else if ($formulaBasedEndDateTime < $current_datetime) {
        $error[] = "End date and time cannot be in the past";
    } else if ($formulaBasedEndDateTime <= $formulaBasedStartDateTime) {
        $error[] = "End date and time must be after the start date and time";
    } else if ($formulaBasedEventParticipantLimit < 1) {
        $error[] = "Participant limit must be at least 1";
    } else if (empty(trim($formulaBasedEventName))) {
        $error[] = "Event name cannot be empty";
    } else if (empty(trim($formulaBasedEventDetails))) {
        $error[] = "Event details cannot be empty";
    } else if (empty(trim($formulaBasedEventVenue))) {
        $error[] = "Event venue cannot be empty";
    } else {
        // Formula-based event specific logic
        $beneficiary_id = $_REQUEST['beneficiary'];
        $app_id = $_REQUEST['approach'];
        $scope_id = $_REQUEST['scope'];
        $nat_id = $_REQUEST['nature'];
        $time_id = $_REQUEST['number_of_hrs'];
        
        // Get the nature name from tblevent_nat to check if it's curriculum-related
        $nature_query = mysqli_prepare($conn, "SELECT nat FROM tblevent_nat WHERE nat_id = ?");
        mysqli_stmt_bind_param($nature_query, "i", $nat_id);
        mysqli_stmt_execute($nature_query);
        $nature_result = mysqli_stmt_get_result($nature_query);
        $nature_row = mysqli_fetch_assoc($nature_result);
        
        // Set isDiscipline based on the nature of event
        $isDiscipline = ($nature_row['nat'] === "Discipline-based") ? 1 : 0;

        // Retrieve points for each ID from respective tables
        $beneficiary_points_result = mysqli_query($conn, "SELECT ben_points FROM tblevent_ben WHERE ben_id = '$beneficiary_id'");
        $app_points_result = mysqli_query($conn, "SELECT app_points FROM tblevent_app WHERE app_id = '$app_id'");
        $scope_points_result = mysqli_query($conn, "SELECT scope_points FROM tblevent_scope WHERE scope_id = '$scope_id'");
        $nat_points_result = mysqli_query($conn, "SELECT nat_points FROM tblevent_nat WHERE nat_id = '$nat_id'");
        
        // Send email to users based on course
        // if ($course == "All Engineering Programs") {
        //     $user_email_result = mysqli_query($conn, "SELECT emailAdd FROM tblusers");
        // } else {
        //     $user_email_result = mysqli_query($conn, "SELECT emailAdd FROM tblusers WHERE course = ?");
        // }

        // Determine the email query based on course and year selection
        if ($formulaBasedEventYear == "All Year Levels") {
            if ($formulaBasedEventCourse == "All Engineering Programs") {
                $user_email_result = $conn->query("SELECT emailAdd FROM tblusers");
            } else {
                $stmt = $conn->prepare("SELECT emailAdd FROM tblusers WHERE course = ?");
                $stmt->bind_param("s", $formulaBasedEventCourse);
                $stmt->execute();
                $user_email_result = $stmt->get_result();
            }
        } else {
            if ($formulaBasedEventCourse == "All Engineering Programs") {
                $stmt = $conn->prepare("SELECT emailAdd FROM tblusers WHERE yr = ?");
                $stmt->bind_param("s", $formulaBasedEventYear);
                $stmt->execute();
                $user_email_result = $stmt->get_result();
            } else {
                $stmt = $conn->prepare("SELECT emailAdd FROM tblusers WHERE course = ? AND yr = ?");
                $stmt->bind_param("ss", $formulaBasedEventCourse, $formulaBasedEventYear);
                $stmt->execute();
                $user_email_result = $stmt->get_result();
            }
        }

        // Fetch points from the result sets
        $beneficiary_points = mysqli_fetch_assoc($beneficiary_points_result)['ben_points'];
        $app_points = mysqli_fetch_assoc($app_points_result)['app_points'];
        $scope_points = mysqli_fetch_assoc($scope_points_result)['scope_points'];
        $nat_points = mysqli_fetch_assoc($nat_points_result)['nat_points'];
        $emailAddresses = array();
        
        if ($user_email_result->num_rows > 0) {
            while ($row = $user_email_result->fetch_assoc()) {
                $emailAddresses[] = $row["emailAdd"];
            }
        }

        // Calculate total points
        $total_points = $beneficiary_points + $app_points + $scope_points + $nat_points;

        // Prepare the SQL statement
        $sql = "INSERT INTO tblevent(user_id,event_name,event_info,date_start,date_end,timestart,timeend,no_of_hrs,event_details,course,yr,beneficiary,approach,scope,nature_of_event,event_points,participant_limit, isDiscipline, isDonation) 
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
        $stmt = mysqli_prepare($conn, $sql);

        // Performing insert 
        // here our table name is tblusers
        if($stmt) {
            // Bind parameters to the prepared statement
            mysqli_stmt_bind_param($stmt, "issssssssssiiiiiiii", $uid, $formulaBasedEventName, $formulaBasedEventDetails, $formulaBasedEventStartDate, $formulaBasedEventEndDate, $formulaBasedEventStartTime, $formulaBasedEventEndTime, $time_id, $formulaBasedEventVenue, $formulaBasedEventCourse, $formulaBasedEventYear, $beneficiary_points, $app_points, $scope_points, $nat_points, $total_points, $formulaBasedEventParticipantLimit, $isDiscipline, $isDonation);
            
            // Execute the prepared statement
            if(mysqli_stmt_execute($stmt)) {
                // Send .ics to the user's email based on course
                // Generate .ics file content
                $ics_content = "BEGIN:VCALENDAR\r\n";
                $ics_content .= "VERSION:2.0\r\n";
                $ics_content .= "PRODID:-//USC CES//Your App//EN\r\n";
                $ics_content .= "BEGIN:VEVENT\r\n";
                $ics_content .= "UID: USC CES\r\n"; // Unique identifier for the event
                $ics_content .= "SUMMARY:" . $formulaBasedEventName . "\r\n";
                $ics_content .= "LOCATION:" . $formulaBasedEventVenue . "\r\n";
                $ics_content .= "DTSTART:" . date("Ymd\THis", strtotime("$formulaBasedEventStartDate $formulaBasedEventStartTime")) . "\r\n";
                $ics_content .= "DTEND:" . date("Ymd\THis", strtotime("$formulaBasedEventEndDate $formulaBasedEventEndTime")) . "\r\n";
                $ics_content .= "DESCRIPTION:" . $formulaBasedEventName . "\r\n";
                $ics_content .= "END:VEVENT\r\n";
                $ics_content .= "END:VCALENDAR\r\n";

                // PHPMailer setup
                $mail = new PHPMailer(true);

                try {
                    //Server settings
                    $mail->isSMTP();
                    $mail->Host = 'smtp.gmail.com'; // SMTP host
                    $mail->SMTPAuth = true;
                    $mail->Username = 'usc.ces.ceb@gmail.com'; // SMTP username (Gmail)
                    $mail->Password = 'yqph bmcj lztu djuf'; // SMTP password (Gmail) yqph bmcj lztu djuf
                    $mail->SMTPSecure = 'tls';
                    $mail->Port = 587;

                    //Recipients
                    foreach ($emailAddresses as $email) {
                        $mail->addAddress($email);
                        // echo "Added recipient: $email <br>";
                    }

                    //Attachments
                    $mail->addStringAttachment($ics_content, 'event.ics');

                    //Content
                    $mail->isHTML(true);
                    $mail->Subject = 'Event Invitation';
                    $mail->Body = '<p>The USC CES Office would like to invite you to participate to this event. </p>
                                   <p>Participants will earn CES points. For more information, please visit the USC CES Website: </p>
                                   <a href="uscces.online">uscces.online</a>';

                    $mail->send();
                    //echo 'Event invitation sent successfully';
                    $_SESSION['success_message']= "Event invitation sent successfully, created event will be posted in the Home Page";
                    header('location: homepage.php?pageid=Home');
                    mysqli_close($conn);
                    // Close connection
                    mysqli_close($conn);
                } catch (Exception $e) {
                    // Your error handling code...
                    // $error[] = "Message could not be sent. Mailer Error: {$mail->ErrorInfo} on $course";
                    // Redirect after sending the email
                    // header('location: archives.php?pageid=Archives');
                    // exit;
                    $_SESSION['success_message']= "Event invitation sent successfully, created event will be posted in the Home Page";
                    header('location: homepage.php?pageid=Home');
                    mysqli_close($conn);
                }
            } else {
                $error[] = "ERROR: Hush! Sorry $sql.". mysqli_error($conn);
            }
        }
    }
} else {
    // Initialize variables
    $formulaBasedEventName = "";
    $formulaBasedEventDetails = "";
    $formulaBasedEventVenue = "";
    $formulaBasedEventStartDate = "";
    $formulaBasedEventStartTime = "";
    $formulaBasedEventEndDate = "";
    $formulaBasedEventEndTime = "";
    $formulaBasedEventCourse = "";
    $formulaBasedEventYear = "";
    $formulaBasedEventParticipantLimit = "";
}

// Donation-Event Submit Button
if (isset($_POST['donationBasedEventSubmit'])) {
    // Donation-based event specific logic
    $uid = $_REQUEST['user_id'];

    $isDonation = isset($_REQUEST['eventType']) && $_REQUEST['eventType'] === 'donation' ? 1 : 0;

    $donationBasedEventName = $_REQUEST['donationBasedEventName'];
    $donationBasedEventDetails = $_REQUEST['donationBasedEventDetails'];
    $donationBasedEventVenue = $_REQUEST['donationBasedEventVenue'];
    $donationBasedEventStartDate = $_REQUEST['donationBasedEventStartDate'];
    $donationBasedEventStartTime = $_REQUEST['donationBasedEventStartTime'];
    $donationBasedEventEndDate = $_REQUEST['donationBasedEventEndDate'];
    $donationBasedEventEndTime = $_REQUEST['donationBasedEventEndTime'];
    $donationBasedEventCourse = $_REQUEST['donationBasedEventCourse'];
    $donationBasedEventYear = $_REQUEST['donationBasedEventYear'];
    $donationBasedEventParticipantLimit = $_REQUEST['donationBasedEventParticipantLimit'];
    $donationBasedStartDateTime = strtotime("$donationBasedEventStartDate $donationBasedEventStartTime");
    $donationBasedEndDateTime = strtotime("$donationBasedEventEndDate $donationBasedEventEndTime");

    $current_datetime = strtotime("now");
    
    if ($donationBasedStartDateTime < $current_datetime) {
        $error[] = "Start date and time cannot be behind the present date and time";
    } else if ($donationBasedEndDateTime < $current_datetime) {
        $error[] = "End date and time cannot be in the past";
    } else if ($donationBasedEndDateTime <= $donationBasedStartDateTime) {
        $error[] = "End date and time must be after the start date and time";
    } else if ($donationBasedEventParticipantLimit < 1) {
        $error[] = "Participant limit must be at least 1";
    } else if (empty(trim($donationBasedEventName))) {
        $error[] = "Event name cannot be empty";
    } else if (empty(trim($donationBasedEventDetails))) {
        $error[] = "Event details cannot be empty";
    } else if (empty(trim($donationBasedEventVenue))) {
        $error[] = "Event venue cannot be empty";
    } else {
        // Donation-based event specific logic
        $isDiscipline = 0; // Donation events are non-disciplined by default
        $total_points = 0;
        $current_participant_count = 0;

        // Determine the email query based on course and year selection
        if ($donationBasedEventYear == "All Year Levels") {
            if ($donationBasedEventCourse == "All Engineering Programs") {
                $user_email_result = $conn->query("SELECT emailAdd FROM tblusers");
            } else {
                $stmt = $conn->prepare("SELECT emailAdd FROM tblusers WHERE course = ?");
                $stmt->bind_param("s", $donationBasedEventCourse);
                $stmt->execute();
                $user_email_result = $stmt->get_result();
            }
        } else {
            if ($donationBasedEventCourse == "All Engineering Programs") {
                $stmt = $conn->prepare("SELECT emailAdd FROM tblusers WHERE yr = ?");
                $stmt->bind_param("s", $donationBasedEventYear);
                $stmt->execute();
                $user_email_result = $stmt->get_result();
            } else {
                $stmt = $conn->prepare("SELECT emailAdd FROM tblusers WHERE course = ? AND yr = ?");
                $stmt->bind_param("ss", $donationBasedEventCourse, $donationBasedEventYear);
                $stmt->execute();
                $user_email_result = $stmt->get_result();
            }
        }

        $emailAddresses = array();
        
        if ($user_email_result->num_rows > 0) {
            while ($row = $user_email_result->fetch_assoc()) {
                $emailAddresses[] = $row["emailAdd"];
            }
        }

        // SQL for donation-based event
        $sql = "INSERT INTO tblevent (user_id, event_name, event_info, date_start, date_end, timestart, timeend, 
        event_details, course, yr, participant_limit, isDonation, isDiscipline, event_points, 
        current_participant_count) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "isssssssssiiiii", 
            $uid, $donationBasedEventName, $donationBasedEventDetails, $donationBasedEventStartDate, $donationBasedEventEndDate, $donationBasedEventStartTime, $donationBasedEventEndTime, 
            $donationBasedEventVenue, $donationBasedEventCourse, $donationBasedEventYear, $donationBasedEventParticipantLimit, $isDonation, $isDiscipline, $total_points, $current_participant_count);

        if (mysqli_stmt_execute($stmt)){
            $event_donation_id = $conn->insert_id; // Get the ID of the newly created event
        
            // Save donation amounts and points
            $amounts = $_POST['donation_amount'];
            $points = $_POST['donation_points'];
            
            $insertPoints = $conn->prepare("INSERT INTO tblevent_donation_points (event_id, amount, points) VALUES (?, ?, ?)");
            
            for ($i = 0; $i < count($amounts); $i++) {
                $insertPoints->bind_param("idi", $event_donation_id, $amounts[$i], $points[$i]);
                $insertPoints->execute();
            }
            
            // Send .ics to the user's email based on course
            // Generate .ics file content
            $ics_content = "BEGIN:VCALENDAR\r\n";
            $ics_content .= "VERSION:2.0\r\n";
            $ics_content .= "PRODID:-//USC CES//Your App//EN\r\n";
            $ics_content .= "BEGIN:VEVENT\r\n";
            $ics_content .= "UID: USC CES\r\n"; // Unique identifier for the event
            $ics_content .= "SUMMARY:" . $donationBasedEventName . "\r\n";
            $ics_content .= "LOCATION:" . $donationBasedEventVenue . "\r\n";
            $ics_content .= "DTSTART:" . date("Ymd\THis", strtotime("$donationBasedEventStartDate $donationBasedEventStartTime")) . "\r\n";
            $ics_content .= "DTEND:" . date("Ymd\THis", strtotime("$donationBasedEventEndDate $donationBasedEventEndTime")) . "\r\n";
            $ics_content .= "DESCRIPTION:" . $donationBasedEventName . "\r\n";
            $ics_content .= "END:VEVENT\r\n";
            $ics_content .= "END:VCALENDAR\r\n";

            // PHPMailer setup
            $mail = new PHPMailer(true);

            try {
                //Server settings
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com'; // SMTP host
                $mail->SMTPAuth = true;
                $mail->Username = 'usc.ces.ceb@gmail.com'; // SMTP username (Gmail)
                $mail->Password = 'yqph bmcj lztu djuf'; // SMTP password (Gmail) yqph bmcj lztu djuf
                $mail->SMTPSecure = 'tls';
                $mail->Port = 587;

                //Recipients
                foreach ($emailAddresses as $email) {
                    $mail->addAddress($email);
                    // echo "Added recipient: $email <br>";
                }

                //Attachments
                $mail->addStringAttachment($ics_content, 'event.ics');

                //Content
                $mail->isHTML(true);
                $mail->Subject = 'Event Invitation';
                $mail->Body = '<p>The USC CES Office would like to invite you to participate to this event. </p>
                               <p>Participants will earn CES points. For more information, please visit the USC CES Website: </p>
                               <a href="uscces.online">uscces.online</a>';

                $mail->send();
                //echo 'Event invitation sent successfully';
                $_SESSION['success_message']= "Event invitation sent successfully, created event will be posted in the Home Page";
                header('location: homepage.php?pageid=Home');
                mysqli_close($conn);
                // Close connection
                mysqli_close($conn);
            } catch (Exception $e) {
                // Your error handling code...
                // $error[] = "Message could not be sent. Mailer Error: {$mail->ErrorInfo} on $course";
                // Redirect after sending the email
                // header('location: archives.php?pageid=Archives');
                // exit;
                $_SESSION['success_message']= "Event invitation sent successfully, created event will be posted in the Home Page";
                header('location: homepage.php?pageid=Home');
                mysqli_close($conn);
            }
        } else {
            $error[] = "ERROR: Hush! Sorry $sql.". mysqli_error($conn);
        }
    }

} else {
    $donationBasedEventName = "";
    $donationBasedEventDetails = "";
    $donationBasedEventVenue = "";
    $donationBasedEventStartDate = "";
    $donationBasedEventStartTime = "";
    $donationBasedEventEndDate = "";
    $donationBasedEventEndTime = "";
    $donationBasedEventCourse = "";
    $donationBasedEventYear = "";
    $donationBasedEventParticipantLimit = "";
}

$page = basename($_SERVER['PHP_SELF']);

?>


<!DOCTYPE html>
<html lang="en">
<head>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Event Form</title>
    <link rel="icon" href="images/CES Logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto+Flex:opsz,wght@8..144,100..1000&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="style.css">
    <link href='https://fonts.googleapis.com/css?family=Libre Baskerville' rel='stylesheet'>
    <link href="https://fonts.googleapis.com/css2?family=Questrial&display=swap" rel="stylesheet">
</head>
<body>
    <div class="main-section" id="all-content">
        <?php include('top_header.php'); ?>
        <?php include('sidebar.php'); ?>

        <div class="main-container">
            <div class="column1">
                <div class="form-wrapper-event">
                    <h1 class="content-title-no-background" style="color: black"><i class="fa fa-calendar-check-o" style="padding-right: 5px"></i>Events</h1>
                    <button class="delete-button" style="text-align: left; cursor: pointer; width: auto; margin-bottom: 10px" onclick="location.href='homepage.php?pageid=Home'"><i class="fa fa-arrow-left" style="padding-right: 5px"></i>Back</button>
                    <?php include('error_message.php'); ?>
                    <br>
                    <div class="tab">
                        <button type="button" class="tablinks active" onclick="openTab(event, 'FormulaBasedEvent')">Formula-Based Event</button>
                        <button type="button" class="tablinks" onclick="openTab(event, 'DonationBasedEvent')">Donation-Based Event</button>
                    </div>
                    <div id="FormulaBasedEvent" class="tabcontent" style="display: block;">
                        <form action="event_form.php" id="formulaBasedEventForm" method="POST" enctype="multipart/form-data">
                            <!-- Dynamically display the formula with the CES Points based on the formula -->
                            <?php
                                $selectFormulaTable = "SELECT * FROM tblformula";
                                $result = $conn->query($selectFormulaTable);

                                $result->num_rows;
                                $formula = $result->fetch_assoc(); // Fetching the first row for demonstration
                                $formula_id = $formula['formula_id']; // Storing the formula_id in a variable
                                $formula_text = $formula['formula_text'];

                                // Function to replace SQL queries with placeholders for display
                                function replaceSqlWithPlaceholders($formula_text) {
                                    // Define mappings for SQL queries and their corresponding placeholders
                                    $sqlToPlaceholder = [
                                        "SELECT Role FROM tblevent WHERE event_id = \$event_id" => 'Role ',
                                        "SELECT beneficiary FROM tblevent WHERE event_id = \$event_id" => 'Beneficiary ',
                                        "SELECT approach FROM tblevent WHERE event_id = \$event_id" => 'Approach ',
                                        "SELECT scope FROM tblevent WHERE event_id = \$event_id" => 'Scope ',
                                        "SELECT nature_of_event FROM tblevent WHERE event_id = \$event_id" => 'Nature_of_Event ',
                                        "SELECT no_of_hrs FROM tblevent WHERE event_id = \$event_id" => 'Number_of_Hours ',
                                    ];

                                    // Replace each SQL query with its placeholder
                                    foreach ($sqlToPlaceholder as $sql => $placeholder) {
                                        $formula_text = str_replace($sql, $placeholder, $formula_text);
                                    }

                                    return $formula_text;
                                }

                                $display_formula_text = replaceSqlWithPlaceholders($formula_text);
                            ?>
                            <?php
                                echo '<div style="text-align: left">';
                                    echo '<p class="info-message"><i class="fa fa-product-hunt" style="padding-right: 5px"></i>Student\'s CES Points = <span id="dynamicFormula">' . $display_formula_text . '</span></p>';
                                echo '</div>';
                                echo '<div id="rolesCalculation"></div>';
                            ?>
                            <input type="hidden" name="eventType" value="formula">
                            <div class="floating-label-container">
                                <textarea id="formulaBasedEventName" name="formulaBasedEventName" rows="2" required placeholder=" " class="floating-label-input" style="overflow: auto; padding-right: 20px; resize: none; font-size: 23px; font-weight: bolder" required><?php echo htmlspecialchars($formulaBasedEventName); ?></textarea>
                                <label for="formulaBasedEventName" class="floating-label" style="background: white">Event Name</label>
                            </div>
                            <div class="floating-label-container">
                                <textarea id="formulaBasedEventDetails" name="formulaBasedEventDetails" rows="2" required placeholder=" " class="floating-label-input" style="overflow: auto; padding-right: 20px; resize: none;" required><?php echo htmlspecialchars($formulaBasedEventDetails); ?></textarea>
                                <label for="formulaBasedEventDetails" class="floating-label" style="background: white">Event Details</label>
                            </div>
                            <div class="floating-label-container">
                                <textarea id="formulaBasedEventVenue" rows="2" name="formulaBasedEventVenue" required placeholder=" " class="floating-label-input" style="overflow: auto; padding-right: 20px; resize: none;" required><?php echo htmlspecialchars($formulaBasedEventVenue); ?></textarea>
                                <label for="formulaBasedEventVenue" class="floating-label" style="background: white">Event Venue</label>
                            </div>
                            <br>
                            <input type="text" class="id" name="user_id" value="<?php echo"$user_id";  ?>" readonly style="display: none"> 
                            <div class="rounded-container">
                                <div class="left">
                                    <div class="rounded-container-column">
                                        <p class="input-container-label">Start of Event</p>
                                        <div class="top">
                                            <input type="date" id="formulaBasedEventStartDate" name="formulaBasedEventStartDate" value="<?php echo htmlspecialchars($formulaBasedEventStartDate); ?>" class="input-date" required>
                                        </div>
                                        <div class="bottom">
                                            <input type="time" id="formulaBasedEventStartTime" name="formulaBasedEventStartTime" value="<?php echo htmlspecialchars($formulaBasedEventStartTime); ?>" class="input-time" required>
                                        </div>
                                    </div>
                                </div>
                                <div class="right">
                                    <div class="rounded-container-column">
                                        <p class="input-container-label">End of Event</p>
                                        <div class="top">
                                            <input type="date" id="formulaBasedEventEndDate" name="formulaBasedEventEndDate" value="<?php echo htmlspecialchars($formulaBasedEventEndDate); ?>" class="input-date" required>
                                        </div>
                                        <div class="bottom">
                                            <input type="time" id="formulaBasedEventEndTime" name="formulaBasedEventEndTime" value="<?php echo htmlspecialchars($formulaBasedEventEndTime); ?>" class="input-time" required>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <br>
                            <div class="input-flex">
                                <div class="left-side-input">
                                    <div class="floating-label-container">
                                        <select name="formulaBasedEventCourse" class="floating-label-input" required>
                                            <option value="">~</option>
                                            <option value="BS Civil Engineering" <?php echo ($formulaBasedEventCourse == 'BS Civil Engineering') ? 'selected' : ''; ?>>BS Civil Engineering</option>
                                            <option value="BS Chemical Engineering" <?php echo ($formulaBasedEventCourse == 'BS Chemical Engineering') ? 'selected' : ''; ?>>BS Chemical Engineering</option>
                                            <option value="BS Computer Engineering" <?php echo ($formulaBasedEventCourse == 'BS Computer Engineering') ? 'selected' : ''; ?>>BS Computer Engineering</option>
                                            <option value="BS Electrical Engineering" <?php echo ($formulaBasedEventCourse == 'BS Electrical and Electronics Engineering') ? 'selected' : ''; ?>>BS Electrical and Electronics Engineering</option>
                                            <option value="BS Mechanical Engineering" <?php echo ($formulaBasedEventCourse == 'BS Mechanical Engineering') ? 'selected' : ''; ?>>BS Mechanical Engineering</option>
                                            <option value="BS Industrial Engineering" <?php echo ($formulaBasedEventCourse == 'BS Industrial Engineering') ? 'selected' : ''; ?>>BS Industrial Engineering</option>
                                            <option value="All Engineering Programs" <?php echo ($formulaBasedEventCourse == 'All Engineering Programs') ? 'selected' : ''; ?>>All Engineering Programs</option>
                                        </select>
                                        <label for="formulaBasedEventCourse" class="floating-label">Course</label>
                                    </div>
                                </div>
                                <div class="right-side-input">
                                    <div class="floating-label-container">
                                        <select name="formulaBasedEventYear" class="floating-label-input" required>
                                            <option value="">~</option>
                                            <option value="1st Year" <?php echo ($formulaBasedEventYear == '1st Year') ? 'selected' : ''; ?>>1st Year</option>
                                            <option value="2nd Year" <?php echo ($formulaBasedEventYear == '2nd Year') ? 'selected' : ''; ?>>2nd Year</option>
                                            <option value="3rd Year" <?php echo ($formulaBasedEventYear == '3rd Year') ? 'selected' : ''; ?>>3rd Year</option>
                                            <option value="4th Year" <?php echo ($formulaBasedEventYear == '4th Year') ? 'selected' : ''; ?>>4th Year</option>
                                            <option value="All Year Levels" <?php echo ($formulaBasedEventYear == 'All Year Levels') ? 'selected' : ''; ?>>All Year Levels</option>
                                        </select>
                                        <label for="formulaBasedEventYear" class="floating-label">Year</label>
                                    </div>
                                </div>
                            </div>
                            <div class="input-flex">
                                <div class="left-side-input">
                                    <div class="floating-label-container">
                                        <select name="beneficiary" class="floating-label-input" style="padding-right: 0" required>
                                            <option value="">~</option>
                                            <?php 
                                            $sql = "SELECT ben_id, ben, ben_points FROM tblevent_ben";
                                            $result = $conn->query($sql);
                                            // If there are results, create select menu
                                            if ($result->num_rows > 0) {
                                                while($row = $result->fetch_assoc()) {
                                                    echo "<option value='" . $row["ben_id"] . "'>" . $row["ben"] . " (" . $row["ben_points"] . ")</option>";
                                                }
                                            } else {
                                                echo "No results found";
                                            }
                                            ?>
                                        </select>
                                        <label for="beneficiary" class="floating-label">Beneficiary</label>
                                    </div>
                                </div>
                                <div class="right-side-input">
                                    <div class="floating-label-container">
                                        <select name="approach" class="floating-label-input" style="padding-right: 0" required>
                                            <option value="">~</option>
                                            <?php 
                                            $sql1 = "SELECT app_id, app, app_points, app_points FROM tblevent_app";
                                            $result1 = $conn->query($sql1);
                                            // If there are results, create select menu
                                            if ($result1->num_rows > 0) {
                                                while($row1 = $result1->fetch_assoc()) {
                                                    echo "<option value='" . $row1["app_id"] . "'>" . $row1["app"] . " (" . $row1["app_points"] . ")</option>";
                                                }
                                            } else {
                                                echo "No results found";
                                            }
                                            ?>
                                        </select>
                                        <label for="approach" class="floating-label">Approach</label>
                                    </div>
                                </div>
                            </div>
                            <div class="input-flex">
                                <div class="left-side-input">
                                    <div class="floating-label-container">
                                        <select name="scope" class="floating-label-input" style="padding-right: 0" required>
                                            <option value="">~</option>
                                            <?php 
                                            $sql2 = "SELECT scope_id, scope, scope_points FROM tblevent_scope";
                                            $result2 = $conn->query($sql2);
                                            // If there are results, create select menu
                                            if ($result2->num_rows > 0) {
                                                while($row2 = $result2->fetch_assoc()) 
                                                {
                                                    echo "<option value='" . $row2["scope_id"] . "'>" . $row2["scope"] . " (" . $row2["scope_points"] . ")</option>";
                                                }
                                            } else {
                                                echo "No results found";
                                            }
                                            ?>
                                        </select>
                                        <label for="scope" class="floating-label">Scope</label>
                                    </div>
                                </div>
                                <div class="right-side-input">
                                    <div class="floating-label-container">
                                        <select name="nature" class="floating-label-input" style="padding-right: 0" required>
                                            <option value="">~</option>
                                            <?php 
                                            $sql3 = "SELECT nat_id, nat, nat_points FROM tblevent_nat";
                                            $result3 = $conn->query($sql3);
                                            // If there are results, create select menu
                                            if ($result3->num_rows > 0) {
                                                while($row3 = $result3->fetch_assoc()) 
                                                {
                                                    echo "<option value='" . $row3["nat_id"] . "'>" . $row3["nat"] . " (" . $row3["nat_points"] . ")</option>";
                                                }
                                            } else {
                                                echo "No results found";
                                            }
                                            ?>
                                        </select>
                                        <label for="nature" class="floating-label">Nature of the Event</label>
                                    </div>
                                </div>
                            </div>
                            <div class="input-flex">
                                <div class="left-side-input">
                                    <div class="floating-label-container">
                                        <select name="number_of_hrs" class="floating-label-input" required>
                                            <option value="">~</option>
                                            <?php 
                                            $sql4 = "SELECT time_id, time FROM tblevent_time";
                                            $result4 = $conn->query($sql4);
                                            // If there are results, create select menu
                                            if ($result4->num_rows > 0) {
                                                while($row4 = $result4->fetch_assoc()) 
                                                {
                                                    echo "<option value='" . $row4["time_id"] . "'>" . $row4["time"] . "</option>";
                                                }
                                            } else {
                                                echo "No results found";
                                            }
                                            ?>
                                        </select>
                                        <label for="number_of_hrs" class="floating-label">Number of Hours</label>
                                    </div>
                                </div>
                                <div class="right-side-input">
                                    <div class="floating-label-container">
                                        <input type="number" id="formulaBasedEventParticipantLimit" name="formulaBasedEventParticipantLimit" class="floating-label-input" value="<?php echo htmlspecialchars($formulaBasedEventParticipantLimit); ?>" required>
                                        <label for="formulaBasedEventParticipantLimit" class="floating-label">Participant Limit</label>
                                    </div>
                                </div>
                            </div>
                            <div style="display: flex; justify-content: flex-end;">
                                <button class="post-event-button" type="submit" name="formulaBasedEventSubmit"><i class="fa fa-paper-plane" style="margin-right: 6px" aria-hidden="true"></i>Post Event</button>
                            </div>
                        </form>
                    </div>
                    <div id="DonationBasedEvent" class="tabcontent">
                        <form action="event_form.php" id="donationBasedEventForm" method="POST" enctype="multipart/form-data">
                            <!-- Donation Amount-Points Table -->
                            <div class="table-container">
                                <table id="donationPointsTable" class="cust" style="margin-bottom: 0">
                                    <thead>
                                        <tr>
                                            <th style="font-size: 14px">Amount (₱)</th>
                                            <th style="font-size: 14px">Points</th>
                                            <th style="font-size: 14px">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td>
                                                <input type="number" step="0.01" name="donation_amount[]" class="floating-label-input" style="font-size: 14px; padding-right: 12px; padding-top: 12px" required>
                                            </td>
                                            <td>
                                                <input type="number" name="donation_points[]" class="floating-label-input" style="font-size: 14px; padding-right: 12px; padding-top: 12px" required>
                                            </td>
                                            <td style="text-align: center">
                                                <button type="button" class="red-button" onclick="removeRow(this)">
                                                    <i class="fa fa-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                                <div style="background: #f2f2f2; padding: 10px; margin-bottom: 10px; border: 1px solid #DDDDDD">
                                    <button type="button" class="green-button" onclick="addNewRow()">
                                        <i class="fa fa-plus"></i> Add New Amount and Point
                                    </button>
                                </div>
                            </div>
                            <input type="hidden" name="eventType" value="donation">
                            <div class="floating-label-container">
                                <textarea id="donationBasedEventName" name="donationBasedEventName" rows="2" required placeholder=" " class="floating-label-input" style="overflow: auto; padding-right: 20px; resize: none; font-size: 23px; font-weight: bolder" required><?php echo htmlspecialchars($donationBasedEventName); ?></textarea>
                                <label for="donationBasedEventName" class="floating-label" style="background: white">Event Name</label>
                            </div>
                            <div class="floating-label-container">
                                <textarea id="donationBasedEventDetails" name="donationBasedEventDetails" rows="2" required placeholder=" " class="floating-label-input" style="overflow: auto; padding-right: 20px; resize: none;" required><?php echo htmlspecialchars($donationBasedEventDetails); ?></textarea>
                                <label for="donationBasedEventDetails" class="floating-label" style="background: white">Event Details</label>
                            </div>
                            <div class="floating-label-container">
                                <textarea id="donationBasedEventVenue" rows="2" name="donationBasedEventVenue" required placeholder=" " class="floating-label-input" style="overflow: auto; padding-right: 20px; resize: none;" required><?php echo htmlspecialchars($donationBasedEventVenue); ?></textarea>
                                <label for="donationBasedEventVenue" class="floating-label" style="background: white">Event Venue</label>
                            </div>
                            <br>
                            <input type="text" class="id" name="user_id" value="<?php echo"$user_id";  ?>" readonly style="display: none"> 
                            <div class="rounded-container">
                                <div class="left">
                                    <div class="rounded-container-column">
                                        <p class="input-container-label">Start of Event</p>
                                        <div class="top">
                                            <input type="date" id="donationBasedEventStartDate" name="donationBasedEventStartDate" value="<?php echo htmlspecialchars($donationBasedEventStartDate); ?>" class="input-date" required>
                                        </div>
                                        <div class="bottom">
                                            <input type="time" id="donationBasedEventStartTime" name="donationBasedEventStartTime" value="<?php echo htmlspecialchars($donationBasedEventStartTime); ?>" class="input-time" required>
                                        </div>
                                    </div>
                                </div>
                                <div class="right">
                                    <div class="rounded-container-column">
                                        <p class="input-container-label">End of Event</p>
                                        <div class="top">
                                            <input type="date" id="donationBasedEventEndDate" name="donationBasedEventEndDate" value="<?php echo htmlspecialchars($donationBasedEventEndDate); ?>" class="input-date" required>
                                        </div>
                                        <div class="bottom">
                                            <input type="time" id="donationBasedEventEndTime" name="donationBasedEventEndTime" value="<?php echo htmlspecialchars($donationBasedEventEndTime); ?>" class="input-time" required>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <br>
                            <div class="input-flex">
                                <div class="left-side-input">
                                    <div class="floating-label-container">
                                        <select name="donationBasedEventCourse" class="floating-label-input" required>
                                            <option value="">~</option>
                                            <option value="BS Civil Engineering" <?php echo ($donationBasedEventCourse == 'BS Civil Engineering') ? 'selected' : ''; ?>>BS Civil Engineering</option>
                                            <option value="BS Chemical Engineering" <?php echo ($donationBasedEventCourse == 'BS Chemical Engineering') ? 'selected' : ''; ?>>BS Chemical Engineering</option>
                                            <option value="BS Computer Engineering" <?php echo ($donationBasedEventCourse == 'BS Computer Engineering') ? 'selected' : ''; ?>>BS Computer Engineering</option>
                                            <option value="BS Electrical Engineering" <?php echo ($donationBasedEventCourse == 'BS Electrical and Electronics Engineering') ? 'selected' : ''; ?>>BS Electrical and Electronics Engineering</option>
                                            <option value="BS Mechanical Engineering" <?php echo ($donationBasedEventCourse == 'BS Mechanical Engineering') ? 'selected' : ''; ?>>BS Mechanical Engineering</option>
                                            <option value="BS Industrial Engineering" <?php echo ($donationBasedEventCourse == 'BS Industrial Engineering') ? 'selected' : ''; ?>>BS Industrial Engineering</option>
                                            <option value="All Engineering Programs" <?php echo ($donationBasedEventCourse == 'All Engineering Programs') ? 'selected' : ''; ?>>All Engineering Programs</option>
                                        </select>
                                        <label for="donationBasedEventCourse" class="floating-label">Course</label>
                                    </div>
                                </div>
                                <div class="right-side-input">
                                    <div class="floating-label-container">
                                        <select name="donationBasedEventYear" class="floating-label-input" required>
                                            <option value="">~</option>
                                            <option value="1st Year" <?php echo ($donationBasedEventYear == '1st Year') ? 'selected' : ''; ?>>1st Year</option>
                                            <option value="2nd Year" <?php echo ($donationBasedEventYear == '2nd Year') ? 'selected' : ''; ?>>2nd Year</option>
                                            <option value="3rd Year" <?php echo ($donationBasedEventYear == '3rd Year') ? 'selected' : ''; ?>>3rd Year</option>
                                            <option value="4th Year" <?php echo ($donationBasedEventYear == '4th Year') ? 'selected' : ''; ?>>4th Year</option>
                                            <option value="All Year Levels" <?php echo ($donationBasedEventYear == 'All Year Levels') ? 'selected' : ''; ?>>All Year Levels</option>
                                        </select>
                                        <label for="donationBasedEventYear" class="floating-label">Year</label>
                                    </div>
                                </div>
                            </div>
                            <div class="right-side-input">
                                <div class="floating-label-container">
                                    <input type="number" id="donationBasedEventParticipantLimit" name="donationBasedEventParticipantLimit" class="floating-label-input" value="<?php echo htmlspecialchars($donationBasedEventParticipantLimit); ?>" required>
                                    <label for="donationBasedEventParticipantLimit" class="floating-label">Participant Limit</label>
                                </div>
                            </div>
                            <div style="display: flex; justify-content: flex-end;">
                                <button class="post-event-button" type="submit" name="donationBasedEventSubmit"><i class="fa fa-paper-plane" style="margin-right: 6px" aria-hidden="true"></i>Post Event</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <?php include('create_pdfviewer.php'); ?>
    </div>
    <script>
        function addNewRow() {
            const tbody = document.querySelector('#donationPointsTable tbody');
            const newRow = document.createElement('tr');
            newRow.innerHTML = `
                <td>
                    <input type="number" step="0.01" name="donation_amount[]" class="floating-label-input" style="font-size: 14px; padding-right: 12px; padding-top: 12px" required>
                </td>
                <td>
                    <input type="number" name="donation_points[]" class="floating-label-input" style="font-size: 14px; padding-right: 12px; padding-top: 12px" required>
                </td>
                <td style="text-align: center">
                    <button type="button" class="red-button" onclick="removeRow(this)">
                        <i class="fa fa-trash"></i>
                    </button>
                </td>
            `;
            tbody.appendChild(newRow);
        }

        function removeRow(button) {
            const row = button.closest('tr');
            if (document.querySelectorAll('#donationPointsTable tbody tr').length > 1) {
                row.remove();
            }
        }
        
        // Function to update formula display
        function updateFormula() {
            let beneficiary = document.querySelector('select[name="beneficiary"]');
            let approach = document.querySelector('select[name="approach"]');
            let scope = document.querySelector('select[name="scope"]');
            let nature = document.querySelector('select[name="nature"]');
            let hours = document.querySelector('select[name="number_of_hrs"]');
            
            // Get the base formula from PHP
            let formula = '<?php echo $display_formula_text; ?>';
            
            // Get points from selected options
            if (beneficiary.selectedIndex > 0) {
                let points = beneficiary.options[beneficiary.selectedIndex].text.match(/\((\d+)\)/)[1];
                formula = formula.replace('Beneficiary', 'Beneficiary(' + points + ')');
            }
            
            if (approach.selectedIndex > 0) {
                let points = approach.options[approach.selectedIndex].text.match(/\((\d+)\)/)[1];
                formula = formula.replace('Approach', 'Approach(' + points + ')');
            }
            
            if (scope.selectedIndex > 0) {
                let points = scope.options[scope.selectedIndex].text.match(/\((\d+)\)/)[1];
                formula = formula.replace('Scope', 'Scope(' + points + ')');
            }
            
            if (nature.selectedIndex > 0) {
                let points = nature.options[nature.selectedIndex].text.match(/\((\d+)\)/)[1];
                formula = formula.replace('Nature_of_Event', 'Nature of the Event(' + points + ')');
            }
            
            if (hours.selectedIndex > 0) {
                let hoursText = hours.options[hours.selectedIndex].text;
                formula = formula.replace('Number_of_Hours', 'Number of Hours(' + hoursText + ')');
            }

            // Update the formula display
            document.getElementById('dynamicFormula').textContent = formula;

            // If all fields are selected, calculate and display points for each role
            if (beneficiary.selectedIndex > 0 && approach.selectedIndex > 0 && 
                scope.selectedIndex > 0 && nature.selectedIndex > 0 && hours.selectedIndex > 0) {
                
                // AJAX call to get role calculations
                let formData = new FormData();
                formData.append('calculate_roles', true);
                formData.append('beneficiary', beneficiary.value);
                formData.append('approach', approach.value);
                formData.append('scope', scope.value);
                formData.append('nature', nature.value);
                formData.append('hours', hours.value);

                fetch('calculate_points.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    // Create and update roles table
                    let rolesTable = '<table class="roles-table">';
                    rolesTable += '<tr><th style="font-size: 14px">Role</th><th style="font-size: 14px">Role Points</th><th style="font-size: 14px">Total Calculated Points Using the Formula</th></tr>';
                    data.forEach(role => {
                        rolesTable += `<tr><td style="text-align: left; font-size: 14px">${role.role}</td><td style="text-align: center; font-size: 14px">${role.role_points}</td><td style="text-align: center; font-size: 14px">${role.points}</td></tr>`;
                    });
                    rolesTable += '</table>';
                    document.getElementById('rolesCalculation').innerHTML = rolesTable;
                });
            }
        }

        document.querySelectorAll('select[name="beneficiary"], select[name="approach"], select[name="scope"], select[name="nature"], select[name="number_of_hrs"]')
            .forEach(select => select.addEventListener('change', updateFormula));
            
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
            const activeTab = localStorage.getItem('activeTab') || 'FormulaBasedEvent';
            const tabElement = document.querySelector(`.tablinks[onclick="openTab(event, '${activeTab}')"]`);
            if (tabElement) {
                tabElement.click();
            }
        }

        function formatDate(dateString) {
            const options = { year: 'numeric', month: 'long', day: '2-digit' };
            const date = new Date(dateString);
            return date.toLocaleDateString('en-US', options);
        }

        function formatTime(timeString) {
            const options = { hour: '2-digit', minute: '2-digit', hour12: true };
            const time = new Date('1970-01-01T' + timeString);
            return time.toLocaleTimeString('en-US', options);
        }

        // function adjustTextareaHeight(textarea) {
        //     textarea.style.height = 'auto';
        //     textarea.style.height = textarea.scrollHeight + 'px';
        // }

        document.addEventListener('DOMContentLoaded', function() {
            setInitialActiveTab();
        });
        
        function closeModal(modalId) {
            var modal = document.getElementById(modalId + 'Modal');
            modal.style.display = 'none';
        }
    </script>
</body>

</html>