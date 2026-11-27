<?php

include("db_connection.php");
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Check if the required session variables are set
if (!isset($_SESSION['user_id'])) {
    // Redirect the user to the login page or display an error message
    header('location: login.php?pageid=Login');
    exit;
}

$userid = $_SESSION['user_id'];

// Fetch user data from the database using a prepared statement
$stmt = $conn->prepare("SELECT * FROM tblusers WHERE user_id = ?");
$stmt->bind_param("i", $userid);
$stmt->execute();
$result = $stmt->get_result();

// Check if query executed successfully
if ($result) {
    // Fetch the first (and only) row
    if ($row = $result->fetch_assoc()) {
        // Extract user information
        $firstName = $row['firstName'];
        $lastName = $row['lastName'];
        $user_name = $row['user_name'];
        $user_id = htmlspecialchars(json_encode($row['user_id']), ENT_QUOTES, 'UTF-8');
        $emailAdd = $row['emailAdd'];
        $userType = $row['userType'];
        $idnum = $row['idnum'];
        $course = $row['course'];
        $pass1 = md5($row['pass1']);
        $year = $row['yr'];
    } else {
        // No user data found
        $error[] = "No user data found.";
    }
} else {
    // Handle error
    $error[] = "Failed to fetch user data.";
}

// Close the prepared statement
$stmt->close();

// Check for error message from change_password.php
$error_message = isset($_GET['error']) ? $_GET['error'] : null;
// Check for success message from change_password.php
$success_message = isset($_GET['success']) ? $_GET['success'] : null;

$page = basename($_SERVER['PHP_SELF']);

?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $row['firstName'] . ' ' . $row['lastName']; ?></title>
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
                <div class="profile-wrapper" style="box-shadow: none">
                <?php if (isset($error_message)) : ?>
                    <div class="error-msg"><?php echo $error_message; ?></div>
                <?php elseif (isset($success_message)) : ?>
                    <div class="success-msg"><?php echo $success_message; ?></div>
                <?php endif; ?>
                <?php if (isset($error)) : ?>
                    <?php include('error_message.php'); ?>
                    <?php else : ?>
                        <h1 class="content-title-no-background" style="color: black"><i class="fa fa-user" style="padding-right: 5px"></i><?php echo $firstName; ?>'s Profile</h1>
                        <div class="input-flex-profile">
                            <div class="left-side-input-profile">
                                <p class="profile-field"><?php echo $firstName; ?></p>
                                <p class="profile-title">First Name</p>
                            </div>
                            <div class="right-side-input">
                                <p class="profile-field"><?php echo $lastName; ?></p>
                                <p class="profile-title">Last Name</p>
                            </div>
                        </div>
                        <br>
                        <div class="input-flex-profile">
                            <div class="left-side-input-profile">
                 
                            <?php
                                echo '<p class="profile-field">' . htmlspecialchars($user_name, ENT_QUOTES, 'UTF-8') . '<button class="change-button" onclick="openModal(\'updateUserName\', ' . htmlspecialchars(json_encode($user_name), ENT_QUOTES, 'UTF-8') . ', ' . htmlspecialchars(json_encode($user_id), ENT_QUOTES, 'UTF-8') . ')" style="border: none">Change</button></p>';
                            ?>
                                
                                <p class="profile-title">Username</p>
                            </div>
                            <div class="right-side-input">
                                <p class="profile-field"><?php echo $emailAdd; ?></p>
                                <p class="profile-title">USC Email</p>
                            </div>
                        </div>
                        <br>
                        <div class="input-flex-profile">
                            <div class="left-side-input-profile">
                                <p class="profile-field"><?php echo $userType; ?></p>
                                <p class="profile-title">Type</p>
                            </div>
                            <div class="right-side-input">
                                <p class="profile-field"><?php echo $idnum; ?></p>
                                <p class="profile-title">ID Number</p>
                            </div>
                        </div>
                        <br>
                        <div class="input-flex-profile">
                            <div class="left-side-input-profile">
                                <p class="profile-field"><?php echo $course; ?></p>
                                <p class="profile-title">Course</p>
                            </div>
                            <div class="right-side-input">
                                <p class="profile-field"><?php echo $year; ?></p>
                                <p class="profile-title">Year</p>
                            </div>
                        </div>
                        <br>
                        <br>
                    <?php endif; ?>
                    <button class="red-button" onclick="openModal('logout')" style="border: none"><i class="fa fa-sign-out" aria-hidden="true" style="margin-right: 6px"></i> Logout</button>
                    <?php
                        echo '<button class="green-button" onclick="openModal(\'changePassword\', ' . htmlspecialchars(json_encode($user_name), ENT_QUOTES, 'UTF-8') . ', ' . htmlspecialchars(json_encode($user_id), ENT_QUOTES, 'UTF-8') . ')" style="border: none; margin-left: 5px"><i class="fa fa-pencil-square" aria-hidden="true" style="margin-right: 6px"></i>Change Password</button>';
                    ?>
                </div>
            </div>
        </div>
    </div>
    <!-- Update User Name Modal -->
    <div id="updateUserNameModal" class="modal">
        <div class="modal-content" style="padding: 15px">
            <p>Change Username</p>
            <form action="change_username.php" method="POST" enctype="multipart/form-data" id="updateUserNameForm">
                <div class="floating-label-container">
                    <input type="text" name="user_name" required placeholder=" " class="floating-label-input" value="<?php echo $user_name; ?>" required>
                    <label for="user_name" class="floating-label">Username</label>
                </div>
                <div style="display: none; height: 0">
                    <input type="hidden" name="user_id" readonly>
                </div>
                <br>
            </form>
            <div style="align-items: right; text-align: right; right: 0">
                <button class="cancel-button" type="button" onclick="closeModal('updateUserName')">Cancel</button>
                <button style="margin: 0" class="join-event" onclick="changeUserNameSubmit()">Change</button>
            </div>
        </div>
    </div>
    
    <!-- Password Modal -->
    <div id="changePasswordModal" class="modal">
        <div class="modal-content" style="padding: 15px">
            <p>Change Password</p>
            <form action="change_password.php" method="POST" enctype="multipart/form-data" id="changePasswordForm">
                <div class="floating-label-container">
                    <input type="password" name="pass1" required placeholder=" " class="floating-label-input" required>
                    <label for="pass1" class="floating-label">New Password</label>
                    <i id="togglePassword" style="font-size: 14px">Show</i>
                </div>
                <div class="floating-label-container">
                    <input type="password" name="pass2" required placeholder=" " class="floating-label-input" required>
                    <label for="pass2" class="floating-label">Confirm New Password</label>
                    <i id="toggleConfirmPassword" style="font-size: 14px">Show</i>
                </div>
                <div style="display: none; height: 0">
                    <input type="hidden" name="user_id" readonly>
                    <input type="hidden" name="user_name" readonly>
                </div>
                <br>
            </form>
            <div style="align-items: right; text-align: right; right: 0">
                <button class="cancel-button" type="button" onclick="closeModal('changePassword')">Cancel</button>
                <button style="margin: 0" class="join-event" onclick="changePasswordSubmit()">Change</button>
            </div>
        </div>
    </div>

    <!-- Logout Modal -->
    <div id="logoutModal" class="modal">
        <div class="modal-content" style="padding: 15px">
            <div class="red-bar-vertical">
                <p>Proceed to logout?</p>
                <br>
                <div style="align-items: right; text-align: right; right: 0">
                    <button class="cancel-button" onclick="closeModal('logout')">No</button>
                    <button class="red-button" style="margin: 0" onclick="logout()">Yes, I want to logout</button>
                </div>
            </div>
        </div>
    </div>
</body>
<script>
    function confirmLogout() {
        return confirm("Proceed to logout?");
    }

    function logout() {
        window.location.href = "logout.php";
    }

    function openModal(modalId, userName, userId) {
        var modal = document.getElementById(modalId + 'Modal');
        if (modalId === 'updateUserName') { 
            var userNameInput = document.querySelector('#' + modalId + 'Modal [name="user_name"]');
            userNameInput.value = userName;
        } else if (modalId === 'changePassword') {
            var userIdInput = document.querySelector('#' + modalId + 'Modal [name="user_id"]');
            userIdInput.value = userId;
        }

        modal.style.display = 'flex';
    }

    function closeModal(modalId) {
        var modal = document.getElementById(modalId + 'Modal');
        modal.style.display = 'none';

        // Clear password fields
        var passwordFields = modal.querySelectorAll("[type='password']");
        passwordFields.forEach(function(field) {
            field.value = '';
        });
    }

    function changeUserNameSubmit() {
        document.getElementById('updateUserNameForm').submit();
    }

    function changePasswordSubmit() {
        document.getElementById('changePasswordForm').submit();
    }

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


</script>
</html>