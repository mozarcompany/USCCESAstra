<?php
session_start();
@include 'db_connection.php';
require 'phpmailer/vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;

// Check if the user has logged out, redirect to login page
if (isset($_GET['logout']) && $_GET['logout'] === 'true') {
    unset($_SESSION['emailAdd']);
    header('location: login.php?pageid=Login'); // Redirect to the login page
    exit;
}

// Check if the user is already logged in, redirect to user-home.php
if (isset($_SESSION['emailAdd'])) {
    header('location: homepage.php?pageid=Home');
    exit;
}

if(isset($_SESSION['mail'])){
    header('location: verify_account.php');
    exit;
}

if (isset($_POST["submit"])) {
    $email = $_POST["emailAdd"];
    $fname = $_POST["firstName"];
    $lname = $_POST["lastName"];
    $user_name = $_POST["user_name"];
    $pass1 = $_POST["pass1"];
    $pass2 = $_POST["pass2"];
    $idnum = $_POST["idnum"];
    $course = $_POST["course"];
    $yr = $_POST["yr"];

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error[] = "Invalid email format.";
    } elseif (!preg_match('/@/', $email)) {
        $error[] = "Email must contain an @ symbol.";
    } else {
        // Check if the email contains only 8 numbers
        $emailParts = explode('@', $email);
        $usernamePart = $emailParts[0];
        $extractedIdnum = preg_replace('/\D/', '', $usernamePart); // Extract only digits
        if (empty($extractedIdnum)) {
            $userType = 'Faculty';
        } else if (!empty($extractedIdnum) && strlen($extractedIdnum) <= 8){
            $userType = 'Student';
        }

        // Prepare and execute the queries to check for existing email and username
        $check_email_stmt = $conn->prepare("SELECT * FROM tblusers WHERE emailAdd = ?");
        $check_email_stmt->bind_param('s', $email);
        $check_email_stmt->execute();
        $check_email_result = $check_email_stmt->get_result();
        $rowCountEmail = $check_email_result->num_rows;

        $check_username_stmt = $conn->prepare("SELECT * FROM tblusers WHERE user_name = ?");
        $check_username_stmt->bind_param('s', $user_name);
        $check_username_stmt->execute();
        $check_username_result = $check_username_stmt->get_result();
        $rowCountName = $check_username_result->num_rows;

        // Check if first name contains symbols and numbers
        $symbolCheckFirstName =  preg_match('/[~`!1@2#3\$4%5\^6&7\*8\(9\)0_\-+=:;"<>,.\/?\|]/', $fname);

        // Check if last name contains symbols and numbers
        $symbolCheckLastName =  preg_match('/[~`!1@2#3\$4%5\^6&7\*8\(9\)0_\-+=:;"<>,.\/?\|]/', $lname);

        if (!empty($email) && !empty($pass1) && $pass1 === $pass2) {
            if (!strpos($email, '@usc.edu.ph')) {
                $error[] = "Please use a USC email address ending with @usc.edu.ph.";
            } else {
                // Prepare and execute the query to check for existing first name and last name combination
                $check_name_stmt = $conn->prepare("SELECT * FROM tblusers WHERE firstName = ? AND lastName = ?");
                $check_name_stmt->bind_param('ss', $fname, $lname);
                $check_name_stmt->execute();
                $check_name_result = $check_name_stmt->get_result();
                $rowCountNameCombination = $check_name_result->num_rows;

                if ($rowCountNameCombination > 0) {
                    $error[] = "User with this name already exists!";
                } elseif ($rowCountEmail > 0) {
                    $error[] = "User with this USC email already exists!";
                } elseif ($rowCountName > 0) {
                    $error[] = "User with this username already exists!";
                } elseif ($symbolCheckFirstName) {
                    $error[] = "First name must not contain symbols and numbers";
                } elseif ($symbolCheckLastName) {
                    $error[] = "Last name must not contain symbols and numbers";
                } else {
                    if (strlen($pass1) < 6) {
                        $error[] = "Password should be at least 6 characters long.";
                    } elseif ($course === "") {
                        $error[] = "Please select your course.";
                    } elseif ($yr === "") {
                        $error[] = "Please select your year.";
                    } else {
                        $password_hash = md5($pass1);

                        // Store user details in the session instead of inserting into the database
                        $_SESSION['registration_details'] = [
                            'emailAdd' => $email,
                            'firstName' => $fname,
                            'lastName' => $lname,
                            'user_name' => $user_name,
                            'pass1' => $password_hash,
                            'idnum' => $idnum,
                            'course' => $course,
                            'yr' => $yr,
                            'userType' => $userType, // Set userType based on the condition
                            'isActive' => '1'
                        ];

                        // Generate OTP for testing purposes
                        $otp = rand(100000, 999999);
                        $_SESSION['otp'] = $otp;
                        $_SESSION['mail'] = $email;

                        // Initialize PHPMailer
                        $mail = new PHPMailer;
                        $mail->isSMTP();
                        $mail->Host = 'smtp.gmail.com';
                        $mail->Port = 587;
                        $mail->SMTPAuth = true;
                        $mail->SMTPSecure = 'tls';

                        $mail->Username = 'usc.ces.ceb@gmail.com';   // Email to be used for sending OTP Code
                        $mail->Password = 'yqph bmcj lztu djuf';        // Password of the email (app password) yqph bmcj lztu djuf

                        $mail->setFrom('usc.ces.ceb@gmail.com', 'USC CES CEBU');
                        $mail->addAddress($_POST["emailAdd"]);

                        $mail->isHTML(true);
                        $mail->Subject = "Your verification code";
                        $mail->Body = "<p>From USC CES,</p>
                        <p>Your verification OTP code is <b>$otp</b></p>
                        <br><br>
                        <p>Regards,<br>University of San Carlos</p>";

                        if (!$mail->send()) {
                            $error[] = "Registration Failed! Error sending email. Try again";
                        } else {
                            $successMessage = "OTP sent to: <br><strong>" .$email;
                            echo "<script>
                                    document.addEventListener('DOMContentLoaded', function () {
                                        var modal = document.getElementById('myModal');
                                        var proceedBtn = document.getElementById('proceedBtn');
                                        var cancelBtn = document.getElementById('cancelBtn');
                                        
                                        modal.style.display = 'flex';
                                        
                                        proceedBtn.onclick = function() {
                                            window.location.replace('verify_account.php');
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
                        }
                    }
                }
            }
        } else {
            $error[] = "Passwords do not match!";
        }
    }
} else {
    // Initialize variables to store the form values
    $fname = "";
    $lname = "";
    $user_name = "";
    $email = "";
    $idnum = "";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account</title>
    <link rel="icon" href="images/CES Logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto+Flex:opsz,wght@8..144,100..1000&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="style.css">
    <link href='https://fonts.googleapis.com/css?family=Libre Baskerville' rel='stylesheet'>
    <link href="https://fonts.googleapis.com/css2?family=Questrial&display=swap" rel="stylesheet">
</head>
<body class="main-body-create-acc">
    <div class="container-body">
        <form action="" method="post">
            <p class="page-title">Create Account</p>
            <?php include('error_message.php'); ?>
            <div class="input-flex">
                <div class="left-side-input">
                    <div class="floating-label-container">
                        <input type="text" name="idnum" required placeholder=" " style="padding-right: 15px" class="floating-label-input" value="<?php echo $idnum; ?>" required >
                        <label for="idnum" class="floating-label">ID Number</label>
                    </div>
                </div>
                <div class="right-side-input">
                    <div class="floating-label-container">
                        <input type="email" name="emailAdd" id="emailAdd" required placeholder=" " style="padding-right: 15px" class="floating-label-input" value="<?php echo $email; ?>" required>
                        <label for="emailAdd" class="floating-label">USC Email</label>
                    </div>
                </div>
            </div>
            <div class="line-separator"></div>
            <div class="input-flex">
                <div class="left-side-input">
                    <div class="floating-label-container">
                        <input type="text" name="firstName" required placeholder=" " class="floating-label-input" style="padding-right: 15px" value="<?php echo $fname; ?>" required>
                        <label for="firstName" class="floating-label">First Name</label>
                    </div>
                </div>
                <div class="right-side-input">
                    <div class="floating-label-container">
                        <input type="text" name="lastName" required placeholder=" " class="floating-label-input" style="padding-right: 15px" value="<?php echo $lname; ?>" required>
                        <label for="lastName" class="floating-label">Last Name</label>
                    </div>
                </div>
            </div>
            <div class="floating-label-container">
                <input type="text" name="user_name" required placeholder=" " class="floating-label-input" style="padding-right: 15px" value="<?php echo $user_name; ?>" required>
                <label for="user_name" class="floating-label">Username</label>
            </div>
            <div class="floating-label-container">
                <input type="password" name="pass1" required placeholder=" " class="floating-label-input" required>
                <label for="pass1" class="floating-label">Password</label>
                <i id="togglePassword">Show</i>
            </div>
            <div class="floating-label-container">
                <input type="password" name="pass2" required placeholder=" " class="floating-label-input" required>
                <label for="pass2" class="floating-label">Confirm Password</label>
                <i id="toggleConfirmPassword">Show</i>
            </div>
            <div class="input-flex">
                <div class="left-side-input">
                    <div class="floating-label-container">
                        <select name="course" class="floating-label-input" style="padding-right: 0" required>
                            <option value="">~</option>
                            <option value="BS Civil Engineering">BS Civil Engineering</option>
                            <option value="BS Chemical Engineering">BS Chemical Engineering</option>
                            <option value="BS Computer Engineering">BS Computer Engineering</option>
                            <option value="BS Electrical Engineering">BS Electrical Engineering</option>
                            <option value="BS Electronics Engineering">BS Electronics Engineering</option>
                            <option value="BS Mechanical Engineering">BS Mechanical Engineering</option>
                            <option value="BS Industrial Engineering">BS Industrial Engineering</option>
                        </select>
                        <label for="course" class="floating-label">Course</label>
                    </div>
                </div>
                <div class="right-side-input">
                    <div class="floating-label-container">
                        <select name="yr" class="floating-label-input" required>
                            <option value="">~</option>
                            <option value="N/A">N/A</option>
                            <option value="1st Year">1st Year</option>
                            <option value="2nd Year">2nd Year</option>
                            <option value="3rd Year">3rd Year</option>
                            <option value="4th Year">4th Year</option>
                        </select>
                        <label for="yr" class="floating-label">Year</label>
                    </div>
                </div>
            </div>
            <br>
            <div class="button-flex">
                <div class="left-side-button">
                    <a href="login.php?pageid=Login" class="back-button">Back</a>
                </div>
                <div class="right-side-button">
                    <input type="submit" name="submit" value="Create Account" class="create-account-button">
                </div>
            </div>
        </form>
    </div>
    <!-- OTP Sent Modal -->
    <div id="myModal" class="modal">
        <div class="modal-content">
            <div class="green-bar-vertical">
                <h1 style="color: #334b35; font-size: 50px"><i class="fa fa-check-circle" aria-hidden="true"></i></h1>
                <p><?php echo $successMessage; ?></p>
                <br>
                <div style="align-items: right; text-align: right; right: 0">
                    <button id="proceedBtn" class="join-event" style="margin: 0">Proceed</button>
                </div>
            </div>
        </div>
    </div>
    <script>
        // JavaScript to toggle password visibility and show/hide labels
        const togglePassword = document.querySelector("#togglePassword");
        const toggleConfirmPassword = document.querySelector("#toggleConfirmPassword");
        const password1 = document.querySelector("[name='pass1']");
        const password2 = document.querySelector("[name='pass2']");
        const floatingInput = document.querySelector(".floating-label-input");

        togglePassword.addEventListener("click", function () {
            // Toggle the type attribute
            const type = password1.getAttribute("type") === "password" ? "text" : "password";
            password1.setAttribute("type", type);
            // Toggle the text of the toggle button
            this.textContent = type === "password" ? "Show" : "Hide";
        });

        toggleConfirmPassword.addEventListener("click", function () {
            // Toggle the type attribute
            const type = password2.getAttribute("type") === "password" ? "text" : "password";
            password2.setAttribute("type", type);
            // Toggle the text of the toggle button
            this.textContent = type === "password" ? "Show" : "Hide";
        });

        floatingInput.addEventListener("input", function () {
            // Trigger the focus event when the input value is not empty
            if (this.value.trim() !== "") {
                this.focus();
            }
        });
    </script>
</body>
</html>