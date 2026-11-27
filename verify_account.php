<?php
session_start();
@include 'db_connection.php';

if (!isset($_SESSION['mail'])) {
    $error[] = "No email found in the session";
    header('location: create_account.php');
    exit;
}

$email = $_SESSION['mail'];

if (empty($email)) {
    // Redirect the user to the login page
    header('location: login.php?pageid=Login');
    exit;
}

if (isset($_POST["submit"])) {
    $otp = $_SESSION['otp'];
    $otp_code = $_POST['otp_code'];

    if ($otp != $otp_code) {
        $error[] = "Invalid code. Try again.";
    } else {
        // Retrieve user details from session set in register-form.php
        $userDetails = $_SESSION['registration_details']; // Fetch the stored registration details

        $email = $userDetails['emailAdd'];
        $fname = $userDetails['firstName'];
        $lname = $userDetails['lastName'];
        $user_name = $userDetails['user_name'];
        $pass1 = $userDetails['pass1'];
        $idnum = $userDetails['idnum'];
        $course = $userDetails['course'];
        $userType = $userDetails['userType'];
        
        if ($userType == "Faculty") {
            $yr = "N/A";
        } else {
            $yr = $userDetails['yr'];
        }

        $isActive = '1';

        // Insert user data into the database using a prepared statement
        $insertQuery = $conn->prepare("INSERT INTO tblusers (emailAdd, firstName, lastName, user_name, pass1, idnum, course, yr, isActive, userType) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $insertQuery->bind_param("ssssssssss", $email, $fname, $lname, $user_name, $pass1, $idnum, $course, $yr, $isActive, $userType);

        if ($insertQuery->execute()) {
            // Account verification successful
            // Create a folder for the user
            $userFolder = "uploads/" . $idnum;
            if (!file_exists($userFolder)) {
                mkdir($userFolder, 0777, true);
            }
            $successMessage = "Verify account done. <br>You may sign in now.";
            echo "<script>
                    document.addEventListener('DOMContentLoaded', function () {
                        var modal = document.getElementById('myModal');
                        var proceedBtn = document.getElementById('proceedBtn');
                        var cancelBtn = document.getElementById('cancelBtn');
                        
                        modal.style.display = 'flex';
                        
                        proceedBtn.onclick = function() {
                            window.location.replace('login.php');
                            session_unset();
                            session_destroy();
                        }
                        
                        cancelBtn.onclick = function() {
                            modal.style.display = 'none';
                        }
                        
                        window.onclick = function(event) {
                            if (event.target == modal) {
                                modal.style.display = 'none';
                            }
                        }
                    });
                  </script>";
            session_unset();
            session_destroy();
        } else {
            $error[] = "Error processing data. Try again later.";
        }

        // Close the prepared statement
        $insertQuery->close();
    }
}

// Close connection
$conn->close();
?>


<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Account</title>
    <link rel="icon" href="images/CES Logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto+Flex:opsz,wght@8..144,100..1000&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="style.css">
    <link href='https://fonts.googleapis.com/css?family=Libre Baskerville' rel='stylesheet'>
    <link href="https://fonts.googleapis.com/css2?family=Questrial&display=swap" rel="stylesheet">
</head>
<body class="main-body">
    <div class="container-body">
        <form action="verify_account.php" method="post">
            <p class="page-title">Verify Email</p>
            <?php include('error_message.php'); ?>
            <p style="text-align: center; user-select: none; margin-bottom: 10px">Please enter the 6-digit code we sent via your USC email:</p>
            <div style="text-align: center; border-radius: 5px; margin-bottom: 5px">
                <p class="display-email"><?php echo $email; ?></p>
            </div>
            
            <div class="floating-label-container">
                <input type="text" name="otp_code" required placeholder=" " class="floating-label-input" maxlength="6" required >
                <label for="otp_code" class="floating-label">6-digit Verification Code</label>
            </div>
            <br>
            <div class="button-flex">
                <div class="left-side-button">
                    <a href="logout.php" class="back-button">Cancel</a>
                </div>
                <div class="right-side-button">
                    <input type="submit" name="submit" value="Submit Code" class="create-account-button">
                </div>
            </div>
        </form>
        
    </div>
    
    <div id="myModal" class="modal">
        <div class="modal-content">
            <div class="green-bar-vertical">
                <h1 style="color: #334b35; font-size: 50px"><i class="fa fa-check-circle" aria-hidden="true"></i></h1>
                <p><?php echo $successMessage; ?></p>
                <br>
                <div style="align-items: right; text-align: right; right: 0">
                    <button id="proceedBtn" class="join-event" style="margin: 0">Okay</button>
                </div>
            </div>
        </div>
    </div>
    <script>
        floatingInput.addEventListener("input", function () {
            // Trigger the focus event when the input value is not empty
            if (this.value.trim() !== "") {
                this.focus();
            }
        });
    </script>
</body>
</html>