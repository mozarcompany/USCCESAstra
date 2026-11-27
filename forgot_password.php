<?php
session_start();
include("db_connection.php");

// Check if the user has logged out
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

require 'phpmailer/vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;

if (isset($_POST["submit"])) {
    $email = $_POST["emailAdd"];

    // Prepare the SQL statement to check if the email exists in the database
    $stmt = $conn->prepare("SELECT * FROM tblusers WHERE emailAdd = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    $count = $result->num_rows;

    if ($count <= 0) {
        $error[] = "Email not found in our records.";
    } else if($count > 0) {
        // The email exists in the database
        $token = bin2hex(random_bytes(16)); // Generate a unique token
        $_SESSION['reset_token'] = $token;
        $_SESSION['reset_email'] = $email;

        $passwordResetLink = "https://uscces.online/forgot_password_input.php?token=$token";

        // Send an email to the user with the password reset link
        $mail = new PHPMailer();

        // Configure the PHPMailer instance here (set From, Subject, Body, etc.)
        $mail->isSMTP();
        $mail->Host='smtp.gmail.com';
        $mail->Port=587;
        $mail->SMTPAuth=true;
        $mail->SMTPSecure='tls';

        // h-hotel account
        $mail->Username='usc.ces.ceb@gmail.com';
        $mail->Password='yqph bmcj lztu djuf'; // yqph bmcj lztu djuf

        // send by h-hotel email
        $mail->setFrom('usc.ces.ceb@gmail.com', 'Password Reset');
        // get email from input
        $mail->addAddress($_POST["emailAdd"]);
        //$mail->addReplyTo('mozarcompany@gmail.com');

        // HTML body
        $mail->isHTML(true);
        $mail->addAddress($email); // Add the user's email here
        $mail->Subject = 'Password Reset';
        $mail->Body = "To reset your password, click this link: $passwordResetLink";
        if ($mail->send()) {
            header("Location: notification.php");
            exit;
        } else {
            $error[] = "Failed to send the password reset link. Please try again.";
        }
    } else {
        $error[] = "Email not found in our records.";
    }

} else {
    // Initialize variables to store the form values
    $email = "";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password</title>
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
        <form action="forgot_password.php" method="post">
            <p class="page-title">Forgot Password</p>
            <?php include('error_message.php'); ?>
            <div class="floating-label-container">
                <input type="email" name="emailAdd" required placeholder=" " class="floating-label-input" value="<?php echo $email; ?>">
                <label for="emailAdd" class="floating-label">USC Email</label>
            </div>
            <br>
            <div class="button-flex">
                <div class="left-side-button">
                    <a href="login.php?pageid=Login" class="back-button">Back</a>
                </div>
                <div class="right-side-button">
                    <input type="submit" name="submit" value="Search USC Email" class="create-account-button">
                </div>
            </div>
        </form>
    </div>
</body>
</html>