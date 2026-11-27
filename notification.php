<?php
session_start();
@include 'db_connection.php';

if (isset($_SESSION['reset_email'])) {
    $email = $_SESSION['reset_email'];
} else {
    header('location: login.php?pageid=Login'); // Redirect to the login page
    exit;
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
        <p class="page-title">Reset Link sent to: </p>
            <?php if ($email) { ?>
            <p class="display-email"><?php echo $email; ?></p>
            <h1 style="font-size: 50px; color: #334b35; text-align: center"><i class="fa fa-envelope" aria-hidden="true"></i></h1>
            <p style="text-align: center">Please check your inbox and click the reset link</p>
            <br>
            <a href="login.php?pageid=Login" class="back-button">Back to Login Page</a>
        <?php } else { ?>
                <h1>No email found!</h1>
                <a href="login.php?pageid=Login" class="cancel-button">Back</a>
        <?php } ?>
    </div>
</body>
</html>