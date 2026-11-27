<?php
//session_start();
include("db_connection.php");
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
?>

<?php

// Check if the required session variables are set
if (!isset($_SESSION['user_name']) || !isset($_SESSION['user_id']) || !isset($_SESSION['userType']) || !isset($_SESSION['course']) || !isset($_SESSION['firstName']) || !isset($_SESSION['lastName'])) {
    // Redirect the user to the login page or display an error message
    header('location: login.php?pageid=Login');
    exit;
}

$user_name = $_SESSION['user_name'];
$user_id = $_SESSION['user_id'];
$userType = $_SESSION['userType'];
$course = $_SESSION['course'];
$first_name = $_SESSION['firstName'];
$last_name = $_SESSION['lastName'];

date_default_timezone_set('Asia/Manila');
$date=date("F j, Y, g:i a");
$points=0;
$resultB = mysqli_query($conn,"SELECT uid,SUM(Points) AS pnts FROM tblsubmission WHERE uid=$user_id Group by uid");

if(!$resultB){
    die(mysqli_error($conn));
}

while ($rowB= mysqli_fetch_array($resultB)){
    $points= $rowB['pnts']; 
}
?>

<div class="header">
    <nav class="header-bar">
        <div style="padding-left: 20px; padding-top: 10px">
            <img src="images/USC Logo Full.png" class="ces-logo-header" id="logo">
            <!-- <img src="images/SOE Department Logo.png" class="ces-logo-header" id="logo">
            <img src="images/CES Logo.png" class="ces-logo-header" id="logo"> -->
        </div>
        
        <?php if ($_SESSION['userType'] == "Student"): ?>
            <div class="links">
                <a href="homepage.php?pageid=Home" <?php echo $page === 'homepage.php' ? 'class="active-header-content" style="color:black"' : ''; ?>>Home</a>
                <a href="view_ces_points.php?pageid=ViewCESPoints" <?php echo $page === 'view_ces_points.php' ? 'class="active-header-content" style="color:black"' : ''; ?>>My CES Points</a>
                <a href="view_calendar.php?pageid=ViewCalendar" <?php echo $page === 'view_calendar.php' ? 'class="active-header-content" style="color:black"' : ''; ?>>Calendar</a>
                <a href="archives.php?pageid=Archives" <?php echo $page === 'archives.php' ? 'class="active-header-content" style="color:black"' : ''; ?>>Archives</a>
                <div class="dropdown">
                    <button class="dropbtn" onclick="toggleDropdown()"><?php echo $first_name . " " . $last_name ?><i class="fa fa-caret-down" style="padding-left: 8px"></i></button>
                    <div class="dropdown-content" id="myDropdown">
                        <!-- <a href="my_profile.php?pageid=MyProfile" style="color: black; margin-top: 0">Edit Profile</a> -->
                        <!-- <a href="logout.php" style="color: black; margin-top: 0">Logout</a> -->
                        <button class="dropdown-button" onclick="window.location.href='my_profile.php?pageid=MyProfile'">My Profile</button>
                        <button class="dropdown-button" onclick="window.location.href='logout.php'">Logout</button>
                    </div>
                </div>
            </div>
        <?php elseif ($_SESSION['userType'] == "Faculty"): ?>
            <div class="links">
                <a href="homepage.php?pageid=Home" <?php echo $page === 'homepage.php' ? 'class="active-header-content" style="color:black"' : ''; ?>>Home</a>
                <a href="view_calendar.php?pageid=ViewCalendar" <?php echo $page === 'view_calendar.php' ? 'class="active-header-content" style="color:black"' : ''; ?>>Calendar</a>
                <a href="view_summary.php?pageid=ViewSummary" <?php echo ($page === 'view_summary.php' || $page === 'view_submission_details.php') ? 'class="active-header-content" style="color:black"' : ''; ?>>Summary</a>
                <a href="view_points_system.php?pageid=ViewPointsSystem" <?php echo ($page === 'view_points_system.php' || $page === 'change_formula_form.php') ? 'class="active-header-content" style="color:black"' : ''; ?>>CES Points System</a>
                <a href="manage_users.php?pageid=ManageUsers" <?php echo $page === 'manage_users.php' ? 'class="active-header-content" style="color:black"' : ''; ?>>Manage Users</a>
                <a href="archives.php?pageid=Archives" <?php echo $page === 'archives.php' ? 'class="active-header-content" style="color:black"' : ''; ?>>Archives</a>
                <div class="dropdown">
                    <button class="dropbtn" onclick="toggleDropdown()"><?php echo $first_name . " " . $last_name ?><i class="fa fa-caret-down" style="padding-left: 8px"></i></button>
                    <div class="dropdown-content" id="myDropdown">
                        <!-- <a href="my_profile.php?pageid=MyProfile" style="color: black; margin-top: 0">Edit Profile</a> -->
                        <!-- <a href="logout.php" style="color: black; margin-top: 0">Logout</a> -->
                        <button class="dropdown-button" onclick="window.location.href='my_profile.php?pageid=MyProfile'">My Profile</button>
                        <button class="dropdown-button" onclick="window.location.href='logout.php'">Logout</button>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="links">
                <a href="homepage.php?pageid=Home" <?php echo ($page === 'homepage.php' || $page === 'view_submission.php' || $page === 'event_form.php' || $page === 'announcement_form.php') ? 'class="active-header-content" style="color:black"' : ''; ?>>Home</a>
                <!--<a href="event_form.php?pageid=Events" <?php echo $page === 'event_form.php' ? 'class="active-header-content" style="color:black"' : ''; ?>>Events</a>-->
                <!--<a href="announcement_form.php?pageid=Announcements" <?php echo $page === 'announcement_form.php' ? 'class="active-header-content" style="color:black"' : ''; ?>>Announcements</a>-->
                <a href="view_calendar.php?pageid=ViewCalendar" <?php echo $page === 'view_calendar.php' ? 'class="active-header-content" style="color:black"' : ''; ?>>Calendar</a>
                <a href="view_summary.php?pageid=ViewSummary" <?php echo ($page === 'view_summary.php' || $page === 'view_submission_details.php') ? 'class="active-header-content" style="color:black"' : ''; ?>>Summary</a>
                <a href="view_points_system.php?pageid=ViewPointsSystem" <?php echo $page === 'view_points_system.php' ? 'class="active-header-content" style="color:black"' : ''; ?>>CES Points System</a>
                <a href="manage_users.php?pageid=ManageUsers" <?php echo $page === 'manage_users.php' ? 'class="active-header-content" style="color:black"' : ''; ?>>Manage Users</a>
                <a href="archives.php?pageid=Archives" <?php echo ($page === 'archives.php' || $page === 'view_submission_archives.php') ? 'class="active-header-content" style="color:black"' : ''; ?>>Archives</a>
                <!-- Print All Reports Select Options -->
                <?php if ($userType != "Student" && $userType != "Faculty"): ?>
                    <div class="reports-dropdown">
                        <button class="reports-dropbtn">Reports <i class="fa fa-caret-down" style="padding-left: 8px"></i></button>
                        <div class="reports-dropdown-content">
                            <!-- Activity Summary Report Menu -->
                            <div class="reports-submenu-wrapper">
                                <button class="reports-submenu-btn">Activity Summary Report <i class="fa fa-caret-right" style="float: right; padding-top: 3px"></i></button>
                                <div class="reports-submenu">
                                    <?php
                                        if ($userType == "CES Representative") {
                                            echo "<button class='reports-submenu-item' onclick=\"viewPDF('print_events.php?pageid=PrintEvents&course=" . $course . "')\">" . $course . "</button>";
                                        } else if ($userType == "CES Coordinator") {
                                            echo "<button class='reports-submenu-item' onclick=\"viewPDF('print_events.php?pageid=PrintEvents&course=BS%20Computer%20Engineering')\">Computer Engineering</button>";
                                            echo "<button class='reports-submenu-item' onclick=\"viewPDF('print_events.php?pageid=PrintEvents&course=BS%20Chemical%20Engineering')\">Chemical Engineering</button>";
                                            echo "<button class='reports-submenu-item' onclick=\"viewPDF('print_events.php?pageid=PrintEvents&course=BS%20Civil%20Engineering')\">Civil Engineering</button>";
                                            echo "<button class='reports-submenu-item' onclick=\"viewPDF('print_events.php?pageid=PrintEvents&course=BS%20Electrical%20Engineering')\">Electrical Engineering</button>";
                                            echo "<button class='reports-submenu-item' onclick=\"viewPDF('print_events.php?pageid=PrintEvents&course=BS%20Electronics%20Engineering')\">Electronics Engineering</button>";
                                            echo "<button class='reports-submenu-item' onclick=\"viewPDF('print_events.php?pageid=PrintEvents&course=BS%20Industrial%20Engineering')\">Industrial Engineering</button>";
                                            echo "<button class='reports-submenu-item' onclick=\"viewPDF('print_events.php?pageid=PrintEvents&course=BS%20Mechanical%20Engineering')\">Mechanical Engineering</button>";
                                            echo "<button class='reports-submenu-item' onclick=\"viewPDF('print_events.php?pageid=PrintEvents&course=AllEngineeringPrograms')\">All Engineering Programs</button>";
                                        }
                                    ?>
                                </div>
                            </div>
                            
                            <!-- Student Status Report Menu -->
                            <div class="reports-submenu-wrapper">
                                <button class="reports-submenu-btn">Student Status Report <i class="fa fa-caret-right" style="float: right; padding-top: 3px"></i></button>
                                <div class="reports-submenu">
                                    <?php
                                        if ($userType == "CES Representative") {
                                            echo "<button class='reports-submenu-item' onclick=\"viewPDF('print_summary.php?pageid=PrintSummary&course=" . $course . "')\">" . $course . "</button>";
                                        } else if ($userType == "CES Coordinator") {
                                            echo "<button class='reports-submenu-item' onclick=\"viewPDF('print_summary.php?pageid=PrintSummary&course=BS%20Computer%20Engineering')\">Computer Engineering</button>";
                                            echo "<button class='reports-submenu-item' onclick=\"viewPDF('print_summary.php?pageid=PrintSummary&course=BS%20Chemical%20Engineering')\">Chemical Engineering</button>";
                                            echo "<button class='reports-submenu-item' onclick=\"viewPDF('print_summary.php?pageid=PrintSummary&course=BS%20Civil%20Engineering')\">Civil Engineering</button>";
                                            echo "<button class='reports-submenu-item' onclick=\"viewPDF('print_summary.php?pageid=PrintSummary&course=BS%20Electrical%20Engineering')\">Electrical Engineering</button>";
                                            echo "<button class='reports-submenu-item' onclick=\"viewPDF('print_summary.php?pageid=PrintSummary&course=BS%20Electronics%20Engineering')\">Electronics Engineering</button>";
                                            echo "<button class='reports-submenu-item' onclick=\"viewPDF('print_summary.php?pageid=PrintSummary&course=BS%20Industrial%20Engineering')\">Industrial Engineering</button>";
                                            echo "<button class='reports-submenu-item' onclick=\"viewPDF('print_summary.php?pageid=PrintSummary&course=BS%20Mechanical%20Engineering')\">Mechanical Engineering</button>";
                                            echo "<button class='reports-submenu-item' onclick=\"viewPDF('print_summary.php?pageid=PrintSummary&course=AllEngineeringPrograms')\">All Engineering Programs</button>";
                                        }
                                    ?>
                                </div>
                            </div>

                            <!--Activity Attendance Report Menu -->
                            <div class="reports-submenu-wrapper">
                                <button class="reports-submenu-btn">Activity Attendance Report <i class="fa fa-caret-right" style="float: right; padding-top: 3px"></i></button>
                                <div class="reports-submenu">
                                    <?php
                                        if ($userType == "CES Representative") {
                                            echo "<div class='reports-submenu-wrapper'>";
                                                echo "<button class='reports-submenu-btn'>" . $course . " <i class='fa fa-caret-right' style='float: right; padding-top: 3px'></i></button>";
                                                echo "<div class='reports-submenu' style='overflow-y: auto; max-height: 200px;'>";
                                                    // Query to get all events
                                                    $query = "SELECT * FROM tblevent WHERE course='" . $course . "' OR course='All Engineering Programs' ORDER BY event_name ASC";
                                                    $result = mysqli_query($conn, $query);
                                                    while($row = mysqli_fetch_array($result)) {
                                                        echo "<button class='reports-submenu-item' onclick=\"viewPDF('print_event_participants.php?pageid=PrintEventParticipants&event_id=" . $row['event_id'] . "&isDonation=" . $row['isDonation'] . "')\">" . $row['event_name'] . "</button>";
                                                    }
                                                echo "</div>";
                                            echo "</div>";
                                        } else {
                                            echo "<div class='reports-submenu-wrapper'>";
                                                echo "<button class='reports-submenu-btn'>Computer Engineering <i class='fa fa-caret-right' style='float: right; padding-top: 3px'></i></button>";
                                                echo "<div class='reports-submenu' style='overflow-y: auto; max-height: 200px;'>";
                                                    // Query to get all events
                                                    $query = "SELECT * FROM tblevent WHERE course='BS Computer Engineering' OR course='All Engineering Programs' ORDER BY event_name ASC";
                                                    $result = mysqli_query($conn, $query);
                                                    while($row = mysqli_fetch_array($result)) {
                                                        echo "<button class='reports-submenu-item' onclick=\"viewPDF('print_event_participants.php?pageid=PrintEventParticipants&event_id=" . $row['event_id'] . "&isDonation=" . $row['isDonation'] . "')\">" . $row['event_name'] . "</button>";
                                                    }
                                                echo "</div>";
                                            echo "</div>";
                                            echo "<div class='reports-submenu-wrapper'>";
                                                echo "<button class='reports-submenu-btn'>Chemical Engineering <i class='fa fa-caret-right' style='float: right; padding-top: 3px'></i></button>";
                                                echo "<div class='reports-submenu' style='overflow-y: auto; max-height: 200px;'>";
                                                    // Query to get all events
                                                    $query = "SELECT * FROM tblevent WHERE course='BS Chemical Engineering' OR course='All Engineering Programs' ORDER BY event_name ASC";
                                                    $result = mysqli_query($conn, $query);
                                                    while($row = mysqli_fetch_array($result)) {
                                                        echo "<button class='reports-submenu-item' onclick=\"viewPDF('print_event_participants.php?pageid=PrintEventParticipants&event_id=" . $row['event_id'] . "&isDonation=" . $row['isDonation'] . "')\">" . $row['event_name'] . "</button>";
                                                    }
                                                echo "</div>";
                                            echo "</div>";
                                            echo "<div class='reports-submenu-wrapper'>";
                                                echo "<button class='reports-submenu-btn'>Civil Engineering <i class='fa fa-caret-right' style='float: right; padding-top: 3px'></i></button>";
                                                echo "<div class='reports-submenu' style='overflow-y: auto; max-height: 200px;'>";
                                                    // Query to get all events
                                                    $query = "SELECT * FROM tblevent WHERE course='BS Civil Engineering' OR course='All Engineering Programs' ORDER BY event_name ASC";
                                                    $result = mysqli_query($conn, $query);
                                                    while($row = mysqli_fetch_array($result)) {
                                                        echo "<button class='reports-submenu-item' onclick=\"viewPDF('print_event_participants.php?pageid=PrintEventParticipants&event_id=" . $row['event_id'] . "&isDonation=" . $row['isDonation'] . "')\">" . $row['event_name'] . "</button>";
                                                    }
                                                echo "</div>";
                                            echo "</div>";
                                            echo "<div class='reports-submenu-wrapper'>";
                                                echo "<button class='reports-submenu-btn'>Electrical Engineering <i class='fa fa-caret-right' style='float: right; padding-top: 3px'></i></button>";
                                                echo "<div class='reports-submenu' style='overflow-y: auto; max-height: 200px;'>";
                                                    // Query to get all events
                                                    $query = "SELECT * FROM tblevent WHERE course='BS Electrical Engineering' OR course='All Engineering Programs' ORDER BY event_name ASC";
                                                    $result = mysqli_query($conn, $query);
                                                    while($row = mysqli_fetch_array($result)) {
                                                        echo "<button class='reports-submenu-item' onclick=\"viewPDF('print_event_participants.php?pageid=PrintEventParticipants&event_id=" . $row['event_id'] . "&isDonation=" . $row['isDonation'] . "')\">" . $row['event_name'] . "</button>";
                                                    }
                                                echo "</div>";
                                            echo "</div>";
                                            echo "<div class='reports-submenu-wrapper'>";
                                                echo "<button class='reports-submenu-btn'>Electronics Engineering <i class='fa fa-caret-right' style='float: right; padding-top: 3px'></i></button>";
                                                echo "<div class='reports-submenu' style='overflow-y: auto; max-height: 200px;'>";
                                                    // Query to get all events
                                                    $query = "SELECT * FROM tblevent WHERE course='BS Electronics Engineering' OR course='All Engineering Programs' ORDER BY event_name ASC";
                                                    $result = mysqli_query($conn, $query);
                                                    while($row = mysqli_fetch_array($result)) {
                                                        echo "<button class='reports-submenu-item' onclick=\"viewPDF('print_event_participants.php?pageid=PrintEventParticipants&event_id=" . $row['event_id'] . "&isDonation=" . $row['isDonation'] . "')\">" . $row['event_name'] . "</button>";
                                                    }
                                                echo "</div>";
                                            echo "</div>";
                                            echo "<div class='reports-submenu-wrapper'>";
                                                echo "<button class='reports-submenu-btn'>Industrial Engineering <i class='fa fa-caret-right' style='float: right; padding-top: 3px'></i></button>";
                                                echo "<div class='reports-submenu' style='overflow-y: auto; max-height: 200px;'>";
                                                    // Query to get all events
                                                    $query = "SELECT * FROM tblevent WHERE course='BS Industrial Engineering' OR course='All Engineering Programs' ORDER BY event_name ASC";
                                                    $result = mysqli_query($conn, $query);
                                                    while($row = mysqli_fetch_array($result)) {
                                                        echo "<button class='reports-submenu-item' onclick=\"viewPDF('print_event_participants.php?pageid=PrintEventParticipants&event_id=" . $row['event_id'] . "&isDonation=" . $row['isDonation'] . "')\">" . $row['event_name'] . "</button>";
                                                    }
                                                echo "</div>";
                                            echo "</div>";
                                            echo "<div class='reports-submenu-wrapper'>";
                                                echo "<button class='reports-submenu-btn'>Mechanical Engineering <i class='fa fa-caret-right' style='float: right; padding-top: 3px'></i></button>";
                                                echo "<div class='reports-submenu' style='overflow-y: auto; max-height: 200px;'>";
                                                    // Query to get all events
                                                    $query = "SELECT * FROM tblevent WHERE course='BS Mechanical Engineering' OR course='All Engineering Programs' ORDER BY event_name ASC";
                                                    $result = mysqli_query($conn, $query);
                                                    while($row = mysqli_fetch_array($result)) {
                                                        echo "<button class='reports-submenu-item' onclick=\"viewPDF('print_event_participants.php?pageid=PrintEventParticipants&event_id=" . $row['event_id'] . "&isDonation=" . $row['isDonation'] . "')\">" . $row['event_name'] . "</button>";
                                                    }
                                                echo "</div>";
                                            echo "</div>";
                                        }
                                    ?>
                                </div>
                            </div>

                            <!--Individual Activity Report Menu -->
                            <div class="reports-submenu-wrapper">
                                <button class="reports-submenu-btn">Individual Activity Report <i class="fa fa-caret-right" style="float: right; padding-top: 3px"></i></button>
                                <div class="reports-submenu">
                                    <?php
                                        if ($userType == "CES Representative") {
                                            echo "<div class='reports-submenu-wrapper'>";
                                                echo "<button class='reports-submenu-btn'>" . $course . " <i class='fa fa-caret-right' style='float: right; padding-top: 3px'></i></button>";
                                                echo "<div class='reports-submenu' style='overflow-y: auto; max-height: 200px;'>";
                                                    // Query to get all events
                                                    $query = "SELECT * FROM tblevent WHERE course='" . $course . "' OR course='All Engineering Programs' ORDER BY event_name ASC";
                                                    $result = mysqli_query($conn, $query);
                                                    while($row = mysqli_fetch_array($result)) {
                                                        echo "<button class='reports-submenu-item' onclick=\"viewPDF('print_individual_activity.php?pageid=PrintIndividualActivity&event_id=" . $row['event_id'] . "&isDonation=" . $row['isDonation'] . "')\">" . $row['event_name'] . "</button>";
                                                    }
                                                echo "</div>";
                                            echo "</div>";
                                        } else {
                                            echo "<div class='reports-submenu-wrapper'>";
                                                echo "<button class='reports-submenu-btn'>Computer Engineering <i class='fa fa-caret-right' style='float: right; padding-top: 3px'></i></button>";
                                                echo "<div class='reports-submenu' style='overflow-y: auto; max-height: 200px;'>";
                                                    // Query to get all events
                                                    $query = "SELECT * FROM tblevent WHERE course='BS Computer Engineering' OR course='All Engineering Programs' ORDER BY event_name ASC";
                                                    $result = mysqli_query($conn, $query);
                                                    while($row = mysqli_fetch_array($result)) {
                                                        echo "<button class='reports-submenu-item' onclick=\"viewPDF('print_individual_activity.php?pageid=PrintEventParticipants&event_id=" . $row['event_id'] . "&isDonation=" . $row['isDonation'] . "')\">" . $row['event_name'] . "</button>";
                                                    }
                                                echo "</div>";
                                            echo "</div>";
                                            echo "<div class='reports-submenu-wrapper'>";
                                                echo "<button class='reports-submenu-btn'>Chemical Engineering <i class='fa fa-caret-right' style='float: right; padding-top: 3px'></i></button>";
                                                echo "<div class='reports-submenu' style='overflow-y: auto; max-height: 200px;'>";
                                                    // Query to get all events
                                                    $query = "SELECT * FROM tblevent WHERE course='BS Chemical Engineering' OR course='All Engineering Programs' ORDER BY event_name ASC";
                                                    $result = mysqli_query($conn, $query);
                                                    while($row = mysqli_fetch_array($result)) {
                                                        echo "<button class='reports-submenu-item' onclick=\"viewPDF('print_individual_activity.php?pageid=PrintEventParticipants&event_id=" . $row['event_id'] . "&isDonation=" . $row['isDonation'] . "')\">" . $row['event_name'] . "</button>";
                                                    }
                                                echo "</div>";
                                            echo "</div>";
                                            echo "<div class='reports-submenu-wrapper'>";
                                                echo "<button class='reports-submenu-btn'>Civil Engineering <i class='fa fa-caret-right' style='float: right; padding-top: 3px'></i></button>";
                                                echo "<div class='reports-submenu' style='overflow-y: auto; max-height: 200px;'>";
                                                    // Query to get all events
                                                    $query = "SELECT * FROM tblevent WHERE course='BS Civil Engineering' OR course='All Engineering Programs' ORDER BY event_name ASC";
                                                    $result = mysqli_query($conn, $query);
                                                    while($row = mysqli_fetch_array($result)) {
                                                        echo "<button class='reports-submenu-item' onclick=\"viewPDF('print_individual_activity.php?pageid=PrintEventParticipants&event_id=" . $row['event_id'] . "&isDonation=" . $row['isDonation'] . "')\">" . $row['event_name'] . "</button>";
                                                    }
                                                echo "</div>";
                                            echo "</div>";
                                            echo "<div class='reports-submenu-wrapper'>";
                                                echo "<button class='reports-submenu-btn'>Electrical Engineering <i class='fa fa-caret-right' style='float: right; padding-top: 3px'></i></button>";
                                                echo "<div class='reports-submenu' style='overflow-y: auto; max-height: 200px;'>";
                                                    // Query to get all events
                                                    $query = "SELECT * FROM tblevent WHERE course='BS Electrical Engineering' OR course='All Engineering Programs' ORDER BY event_name ASC";
                                                    $result = mysqli_query($conn, $query);
                                                    while($row = mysqli_fetch_array($result)) {
                                                        echo "<button class='reports-submenu-item' onclick=\"viewPDF('print_individual_activity.php?pageid=PrintEventParticipants&event_id=" . $row['event_id'] . "&isDonation=" . $row['isDonation'] . "')\">" . $row['event_name'] . "</button>";
                                                    }
                                                echo "</div>";
                                            echo "</div>";
                                            echo "<div class='reports-submenu-wrapper'>";
                                                echo "<button class='reports-submenu-btn'>Electronics Engineering <i class='fa fa-caret-right' style='float: right; padding-top: 3px'></i></button>";
                                                echo "<div class='reports-submenu' style='overflow-y: auto; max-height: 200px;'>";
                                                    // Query to get all events
                                                    $query = "SELECT * FROM tblevent WHERE course='BS Electronics Engineering' OR course='All Engineering Programs' ORDER BY event_name ASC";
                                                    $result = mysqli_query($conn, $query);
                                                    while($row = mysqli_fetch_array($result)) {
                                                        echo "<button class='reports-submenu-item' onclick=\"viewPDF('print_individual_activity.php?pageid=PrintEventParticipants&event_id=" . $row['event_id'] . "&isDonation=" . $row['isDonation'] . "')\">" . $row['event_name'] . "</button>";
                                                    }
                                                echo "</div>";
                                            echo "</div>";
                                            echo "<div class='reports-submenu-wrapper'>";
                                                echo "<button class='reports-submenu-btn'>Industrial Engineering <i class='fa fa-caret-right' style='float: right; padding-top: 3px'></i></button>";
                                                echo "<div class='reports-submenu' style='overflow-y: auto; max-height: 200px;'>";
                                                    // Query to get all events
                                                    $query = "SELECT * FROM tblevent WHERE course='BS Industrial Engineering' OR course='All Engineering Programs' ORDER BY event_name ASC";
                                                    $result = mysqli_query($conn, $query);
                                                    while($row = mysqli_fetch_array($result)) {
                                                        echo "<button class='reports-submenu-item' onclick=\"viewPDF('print_individual_activity.php?pageid=PrintEventParticipants&event_id=" . $row['event_id'] . "&isDonation=" . $row['isDonation'] . "')\">" . $row['event_name'] . "</button>";
                                                    }
                                                echo "</div>";
                                            echo "</div>";
                                            echo "<div class='reports-submenu-wrapper'>";
                                                echo "<button class='reports-submenu-btn'>Mechanical Engineering <i class='fa fa-caret-right' style='float: right; padding-top: 3px'></i></button>";
                                                echo "<div class='reports-submenu' style='overflow-y: auto; max-height: 200px;'>";
                                                    // Query to get all events
                                                    $query = "SELECT * FROM tblevent WHERE course='BS Mechanical Engineering' OR course='All Engineering Programs' ORDER BY event_name ASC";
                                                    $result = mysqli_query($conn, $query);
                                                    while($row = mysqli_fetch_array($result)) {
                                                        echo "<button class='reports-submenu-item' onclick=\"viewPDF('print_individual_activity.php?pageid=PrintEventParticipants&event_id=" . $row['event_id'] . "&isDonation=" . $row['isDonation'] . "')\">" . $row['event_name'] . "</button>";
                                                    }
                                                echo "</div>";
                                            echo "</div>";
                                        }
                                    ?>
                                </div>
                            </div>

                            <!--Users Report Menu -->
                            <div class="reports-submenu-wrapper">
                                <button class="reports-submenu-btn">Users Report <i class="fa fa-caret-right" style="float: right; padding-top: 3px"></i></button>
                                <div class="reports-submenu">
                                    <?php
                                        if ($userType == "CES Representative") {
                                            echo "<button class='reports-submenu-item' onclick=\"viewPDF('print_users.php?pageid=PrintUsers&course=" . $course . "')\">" . $course . "</button>";
                                        } else if ($userType == "CES Coordinator") {
                                            echo "<button class='reports-submenu-item' onclick=\"viewPDF('print_users.php?pageid=PrintUsers&course=BS%20Computer%20Engineering')\">Computer Engineering</button>";
                                            echo "<button class='reports-submenu-item' onclick=\"viewPDF('print_users.php?pageid=PrintUsers&course=BS%20Chemical%20Engineering')\">Chemical Engineering</button>";
                                            echo "<button class='reports-submenu-item' onclick=\"viewPDF('print_users.php?pageid=PrintUsers&course=BS%20Civil%20Engineering')\">Civil Engineering</button>";
                                            echo "<button class='reports-submenu-item' onclick=\"viewPDF('print_users.php?pageid=PrintUsers&course=BS%20Electrical%20Engineering')\">Electrical Engineering</button>";
                                            echo "<button class='reports-submenu-item' onclick=\"viewPDF('print_users.php?pageid=PrintUsers&course=BS%20Electronics%20Engineering')\">Electronics Engineering</button>";
                                            echo "<button class='reports-submenu-item' onclick=\"viewPDF('print_users.php?pageid=PrintUsers&course=BS%20Industrial%20Engineering')\">Industrial Engineering</button>";
                                            echo "<button class='reports-submenu-item' onclick=\"viewPDF('print_users.php?pageid=PrintUsers&course=BS%20Mechanical%20Engineering')\">Mechanical Engineering</button>";
                                            echo "<button class='reports-submenu-item' onclick=\"viewPDF('print_users.php?pageid=PrintUsers&course=All%20Engineering%20Programs')\">All Engineering Programs</button>";
                                        }
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                <div class="dropdown">
                    <button class="dropbtn" onclick="toggleDropdown()"><?php echo $first_name . " " . $last_name ?><i class="fa fa-caret-down" style="padding-left: 8px"></i></button>
                    <div class="dropdown-content" id="myDropdown">
                        <!-- <a href="my_profile.php?pageid=MyProfile" style="color: black; margin-top: 0">Edit Profile</a> -->
                        <!-- <a href="logout.php" style="color: black; margin-top: 0">Logout</a> -->
                        <button class="dropdown-button" onclick="window.location.href='my_profile.php?pageid=MyProfile'">My Profile</button>
                        <button class="dropdown-button" onclick="window.location.href='logout.php'">Logout</button>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        
    </nav>
    <div class="toggle">
        <div class="hamburger">
            <span></span>
        </div>
    </div>
</div>
<script>
    function toggleDropdown() {
        var dropdownContent = document.getElementById("myDropdown");
        dropdownContent.classList.toggle("show");
    }

    // Close the dropdown if the user clicks outside of it
    window.onclick = function(event) {
        if (!event.target.matches('.dropbtn')) {
            var dropdowns = document.getElementsByClassName("dropdown-content");
            for (var i = 0; i < dropdowns.length; i++) {
                var openDropdown = dropdowns[i];
                if (openDropdown.classList.contains('show')) {
                    openDropdown.classList.remove('show');
                }
            }
        }
    }
</script>


