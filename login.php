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

if (isset($_POST['submit'])) {
    $email = $_POST['emailAdd'];
    $pass = $_POST['pass1'];
    $passw = md5($pass);

    // Prepared statement for checking email and password
    $stmt = $conn->prepare("SELECT * FROM tblusers WHERE emailAdd = ? AND (pass1 = ? OR tempPass = ?)");
    $stmt->bind_param("sss", $email, $passw, $pass);
    $stmt->execute();
    $result = $stmt->get_result();

    // Prepared statement for checking if email is registered
    $stmt1 = $conn->prepare("SELECT * FROM tblusers WHERE emailAdd = ?");
    $stmt1->bind_param("s", $email);
    $stmt1->execute();
    $result1 = $stmt1->get_result();

    // Prepared statement for checking if email is activated
    $stmt1A = $conn->prepare("SELECT * FROM tblusers WHERE isActive = 1 AND emailAdd = ?");
    $stmt1A->bind_param("s", $email);
    $stmt1A->execute();
    $result1A = $stmt1A->get_result();

    if (!strpos($email, '@usc.edu.ph')) {
        $error[] = "Please use a USC email address ending with @usc.edu.ph.";
    } elseif ($result1->num_rows < 1) {
        $error[] = "USC Email is not registered";
    } elseif ($result1A->num_rows < 1) {
        $error[] = "USC Email is not activated. Please contact your CES Representative and try again";
    } else {
        if ($result->num_rows === 1) {
            $row = $result->fetch_assoc();

            if ($row['emailAdd'] === $email && ($row['pass1'] === $passw || $row['tempPass'] === $pass)) {
                // Log in the user
                $_SESSION['emailAdd'] = $row['emailAdd'];
                $_SESSION['user_name'] = $row['user_name'];
                $_SESSION['name'] = $row['firstName'];
                $_SESSION['user_id'] = $row['user_id'];
                $_SESSION['userType'] = $row['userType'];
                $_SESSION['course'] = $row['course'];
                $_SESSION['firstName'] = $row['firstName'];
                $_SESSION['lastName'] = $row['lastName'];
                $_SESSION['pass1'] = $row['pass1'];
                $_SESSION['idnum'] = $row['idnum'];
                $_SESSION['yr'] = $row['yr'];

                header('location: homepage.php?pageid=Home');
                exit;
            }
        } else {
            $error[] = "These credentials do not match our records!";
        }
    }

    // Close the prepared statements
    $stmt->close();
    $stmt1->close();
    $stmt1A->close();
} else {
    // If email is already been typed and there's an error during 'submit', this will not clear the email field
    $email = "";
}

// Close the database connection
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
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
        <form action="login.php" method="post">
            <div style="display: flex; justify-content: center; align-items: center; ">
                <a href="index.php" class="create-account-link">
                    <img src="images/USC Logo.png" class="logo">
                    <img src="images/SOE Department Logo.png" class="logo">
                    <img src="images/CES Logo.png" class="logo">
                </a>
            </div>
            <p class="page-title" style="padding-bottom: 0">USC CES Activity</p>
            <p class="page-title">Scheduler & Tracker</p>
            <p class="page-title-sub">an online platform intended for Community Extension Services</p>
            <?php include('error_message.php'); ?>
            <div class="floating-label-container">
                <input type="email" name="emailAdd" required placeholder=" " class="floating-label-input" value="<?php echo $email; ?>">
                <label for="emailAdd" class="floating-label">USC Email</label>
            </div>
            <div class="floating-label-container">
                <input type="password" name="pass1" required placeholder=" " class="floating-label-input" ?>
                <label for="pass1" class="floating-label">Password</label>
                <i id="togglePassword">Show</i>
            </div>
            <p style="text-align: right; margin-top: 5px;">
                <a href="forgot_password.php?pageid=ForgotPassword" class="forgot-password">Forgot password?</a>
            </p>
            <br>
            <input type="submit" name="submit" value="Login" class=login-button2>
            <div class="line-separator"></div>
            <p style="margin-top: 10px; text-align: center; user-select: none">Not a member? <a href="create_account.php?pageid=CreateAccount" class="create-account-link">Create Account</a></p>
        </form>
    </div>
    <script>
        // JavaScript to toggle password visibility and show/hide labels
        const togglePassword = document.querySelector("#togglePassword");
        const password = document.querySelector("[name='pass1']");
        const floatingInput = document.querySelector(".floating-label-input");

        togglePassword.addEventListener("click", function () {
            // Toggle the type attribute
            const type = password.getAttribute("type") === "password" ? "text" : "password";
            password.setAttribute("type", type);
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