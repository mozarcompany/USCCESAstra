<?php
session_start();

// Include your database connection configuration
@include 'db_connection.php';

require 'phpmailer/vendor/autoload.php';

if(empty($_SESSION['reset_email'])){
    header('location: login.php?pageid=Login'); // Redirect to the login page
    exit;
}

if(!isset($_SESSION['reset_email']) || !isset($_SESSION['reset_token'])){
    header('location: login.php?pageid=Login'); // Redirect to the login page
    exit;
}

if (isset($_POST["submit"])) {
    $psw = $_POST["new_password"];
    $confirm_psw = $_POST["confirm_new_password"];

    // Check if the password length is at least 6 characters
    if (strlen($psw) < 6 || strlen($confirm_psw) < 6) {
        $error[] = "Passwords should be at least 6 characters long";
    }

    else{
        $hash = md5($psw);

        if ($psw !== $confirm_psw) {
            $error[] = "Passwords do not match";
        } else {
            if (isset($_SESSION['reset_email']) && !empty($_SESSION['reset_email'])) {
                $Email = $_SESSION['reset_email'];

                $stmt = $conn->prepare("UPDATE tblusers SET pass1=? WHERE emailAdd=?");
                $stmt->bind_param("ss", $hash, $Email);

                if ($stmt->execute()) {
                    $stmt->close();
                    $successMessage = "Password has been reset successfully! <br><strong>";
                    echo "<script>
                            document.addEventListener('DOMContentLoaded', function () {
                                var modal = document.getElementById('myModal');
                                var proceedBtn = document.getElementById('proceedBtn');
                                var cancelBtn = document.getElementById('cancelBtn');
                                
                                modal.style.display = 'flex';
                                
                                proceedBtn.onclick = function() {
                                    // Redirect to the desired location after password reset
                                    window.location.href = 'login.php?pageid=Login';
                                    exit;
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

                    unset($_SESSION['reset_email']);
                    unset($_SESSION['reset_token']);
                    
                } else {
                    $error = array("Password update failed");
                }
            } else {
                $error = array("Email not found in session");
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password</title>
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
        <form action="forgot_password_input.php" method="post">
            <p class="page-title">Reset Password</p>
            <?php include('error_message.php'); ?>
            <div class="floating-label-container">
                <input type="password" name="new_password" placeholder=" " class="floating-label-input" required>
                <label for="new_password" class="floating-label">New Password</label>
                <i id="togglePassword">Show</i>
            </div>
            <div class="floating-label-container">
                <input type="password" name="confirm_new_password" placeholder=" " class="floating-label-input" required>
                <label for="confirm_new_password" class="floating-label">Confirm New Password</label>
                <i id="toggleConfirmPassword">Show</i>
            </div>
            <br>
            <div class="button-flex">
                <div class="left-side-button">
                    <a href="logout.php" class="back-button">Cancel</a>
                </div>
                <div class="right-side-button">
                    <input type="submit" name="submit" value="Reset Password" class="create-account-button">
                </div>
            </div>
        </form>
    </div>
    <!-- Reset Password Successful Modal -->
    <div id="myModal" class="modal">
        <div class="modal-content">
            <div class="green-bar-vertical">
                <h1 style="color: #334b35; font-size: 50px"><i class="fa fa-check-circle" aria-hidden="true"></i></h1>
                <p><?php echo $successMessage; ?></p>
                <br>
                <div style="align-items: right; text-align: right; right: 0">
                    <button id="proceedBtn" class="join-event" style="margin: 0">Back to Login Page</button>
                </div>
            </div>
        </div>
    </div>
    <script>
        // JavaScript to toggle password visibility and show/hide labels
        const togglePassword = document.querySelector("#togglePassword");
        const toggleConfirmPassword = document.querySelector("#toggleConfirmPassword");
        const password1 = document.querySelector("[name='new_password']");
        const password2 = document.querySelector("[name='confirm_new_password']");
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

    </script>
</body>
</html>