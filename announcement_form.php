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

$stmtA = $conn->prepare("SELECT * FROM tblusers WHERE user_id = ?");
$stmtA->bind_param("i", $user_id);
$stmtA->execute();
$resultA = $stmtA->get_result();

if(!$resultA){
    die(mysqli_error($conn));
}

while ($rowA = $resultA->fetch_assoc()) {
    $userid = $rowA['user_id'];
    $Fname = $rowA['firstName'];
    $Lname = $rowA['lastName'];
}

if (isset($_POST['submit'])) {
    // Taking all values from the form data(input)
    $ann_name = $_REQUEST['ann_name'];
    $ann_details = $_REQUEST['details'];
    $uid = $_REQUEST['user_id'];
    date_default_timezone_set('Asia/Manila');
    $dateposted = date("Y-m-d H:i:s");
    $c = $_REQUEST['course'];
    $yr = $_REQUEST['yr'];

    // Performing insert 
    // here our table name is tblannouncement
    if ($ann_name == "") {
        $error[] = "Please complete all fields";
    } else {
        $stmt = $conn->prepare("INSERT INTO tblannouncement (uid, ann_name, ann_details, dateposted, course, yr) 
                VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isssss", $uid, $ann_name, $ann_details, $dateposted, $c, $yr);
                
        if ($stmt->execute()) {
            // Determine the email query based on course and year selection
            if ($yr == "All Year Levels") {
                if ($c == "All Engineering Programs") {
                    $user_email_result = $conn->query("SELECT emailAdd FROM tblusers");
                } else {
                    $stmt = $conn->prepare("SELECT emailAdd FROM tblusers WHERE course = ?");
                    $stmt->bind_param("s", $c);
                    $stmt->execute();
                    $user_email_result = $stmt->get_result();
                }
            } else {
                if ($c == "All Engineering Programs") {
                    $stmt = $conn->prepare("SELECT emailAdd FROM tblusers WHERE yr = ?");
                    $stmt->bind_param("s", $yr);
                    $stmt->execute();
                    $user_email_result = $stmt->get_result();
                } else {
                    $stmt = $conn->prepare("SELECT emailAdd FROM tblusers WHERE course = ? AND yr = ?");
                    $stmt->bind_param("ss", $c, $yr);
                    $stmt->execute();
                    $user_email_result = $stmt->get_result();
                }
            }
            
            $emailAddresses = array();
            if ($user_email_result->num_rows > 0) {
                while ($row = $user_email_result->fetch_assoc()) {
                    $emailAddresses[] = $row["emailAdd"];
                }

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
                    }

                    //Content
                    $mail->isHTML(true);
                    $mail->Subject = $ann_name;
                    $mail->Body = '<pre style="white-space: pre-wrap; font-family: Arial, sans-serif;">'. $ann_details.'</pre>
                                   ';

                    $mail->send();
                    echo 'Announcement posted and emails sent successfully';

                    // Redirect after sending the email
                    header('location: homepage.php?pageid=Home');
                    exit;
                } catch (Exception $e) {
                    // Your error handling code...
                    $error[] = "Message could not be sent. Mailer Error: {$mail->ErrorInfo} for $c";
                }
            } else {
                $error[] = "No users found for the selected course";
            }
            header('location: homepage.php?pageid=Home');
            $conn->close();
            exit;
        } else {
            // If insertion fails, display an error message or handle it accordingly
            $error[] = "Error: " . $stmt->error;
        }
    }
} else {
    $ann_name = "";
    $ann_details = "";
}

$page = basename($_SERVER['PHP_SELF']);

?>


<!DOCTYPE html>
<html lang="en">
<head>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Announcement Form</title>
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
                <div class="form-wrapper-announcement">
                    <h1 class="content-title-no-background" style="color: black"><i class="fa fa-bullhorn" style="padding-right: 5px"></i>Announcements</h1>
                    <button class="delete-button" style="text-align: left; cursor: pointer; width: auto; margin-bottom: 10px" onclick="location.href='homepage.php?pageid=Home'"><i class="fa fa-arrow-left" style="padding-right: 5px"></i>Back</button>
                    <form action="announcement_form.php" method="POST" enctype="multipart/form-data">
                        <?php include('error_message.php'); ?>
                        <div class="floating-label-container">
                            <textarea id='ann_name' rows="2" name="ann_name" required placeholder=" " class="floating-label-input" style="overflow: auto; padding-right: 20px; resize: none; font-size: 23px; font-weight: bolder; padding-bottom: 10px" oninput="updatePreview('announcement-title', this.value)" required value="<?php echo $ann_name; ?>"></textarea>
                            <label for="ann_name" class="floating-label" style="background: white">Announcement Title</label>
                        </div>
                        <div class="floating-label-container">
                            <textarea id="details" rows="8" name="details" required placeholder=" " class="floating-label-input" style="overflow: auto; padding-right: 20px; resize: none; padding-bottom: 10px" oninput="updatePreview('announcement-details', this.value)" required value="<?php echo $ann_details; ?>"></textarea>
                            <label for="details" class="floating-label" style="background: white">Announcement Details</label>
                        </div>
                        <input type="hidden" class="id" name="user_id" value="<?php echo"$user_id";  ?>" readonly> 
                        <div class="input-flex">
                            <div class="left-side-input">
                                <div class="floating-label-container">
                                    <select name="course" class="floating-label-input" oninput="updatePreview('department', this.value)" required>
                                        <option value="">~</option>
                                        <option value="BS Civil Engineering">BS Civil Engineering</option>
                                        <option value="BS Chemical Engineering">BS Chemical Engineering</option>
                                        <option value="BS Computer Engineering">BS Computer Engineering</option>
                                        <option value="BS Electrical Engineering">BS Electrical Engineering</option>
                                        <option value="BS Electronics Engineering">BS Electronics Engineering</option>
                                        <option value="BS Mechanical Engineering">BS Mechanical Engineering</option>
                                        <option value="BS Industrial Engineering">BS Industrial Engineering</option>
                                        <option value="All Engineering Programs">All Engineering Programs</option>
                                    </select>
                                    <label for="course" class="floating-label">Course</label>
                                </div>
                            </div>
                            <div class="right-side-input">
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
                            </div>
                        </div>
                        <div class="input-flex">
                            <div class="left-side-input">
                                <div class="floating-label-container">
                                </div>
                            </div>
                            <div class="right-side-input">
                                <button class="post-announcement-button" type="submit" name="submit"><i class="fa fa-paper-plane" style="margin-right: 6px" aria-hidden="true"></i>Post Announcement</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php include('create_pdfviewer.php'); ?>
    </div>
    
</body>
<script>
    function updatePreview(elementId, value) {
        if (elementId.includes('date')) {
            value = formatDate(value);
        } else if (elementId.includes('time')) {
            value = formatTime(value);
        }
        document.querySelector('.' + elementId).textContent = value;
    }

    function adjustTextareaHeight(textarea) {
        textarea.style.height = 'auto';
        textarea.style.height = textarea.scrollHeight + 'px';
    }
    
    function closeModal(modalId) {
        var modal = document.getElementById(modalId + 'Modal');
        modal.style.display = 'none';
    }
</script>
</html>