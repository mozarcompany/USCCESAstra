<?php
//session_start();
include("db_connection.php");
if (session_status() !== PHP_SESSION_ACTIVE) {
  session_start();
}
?>

<?php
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

<style>
    .blur-background {
        filter: blur(5px);
    }
    .overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.5); 
        display: none;
        z-index: 1; 
    }

    .overlay.active-overlay {
        display: block;
    }
</style>
<div class="sidebar">
    <nav class="navbar2">
        <!-- <div style="display: flex; justify-content: center; align-items: center; margin-top: 10px">
            <img src="images/USC Logo.png" style="width: 50px">
            <img src="images/SOE Department Logo.png" style="width: 50px">
            <img src="images/CES Logo.png" style="width: 50px">
        </div> -->
        <!-- <div class="index-title-sidebar">USC-CES ACTIVITY SCHEDULER & TRACKER</div> -->

        <?php if ($_SESSION['userType'] == "Student"): ?>
            <a href="homepage.php?pageid=Home" <?php echo $page === 'homepage.php' ? 'class="active-sidebar-content"' : ''; ?>><i class="fa fa-home" style="padding-right: 8px"></i>Home</a>
            <a href="view_ces_points.php?pageid=ViewCESPoints" <?php echo $page === 'view_ces_points.php' ? 'class="active-sidebar-content"' : ''; ?>><i class="fa fa-product-hunt" style="padding-right: 8px"></i>My CES Points</a>
            <a href="view_calendar.php?pageid=ViewCalendar" <?php echo $page === 'view_calendar.php' ? 'class="active-sidebar-content"' : ''; ?>><i class="fa fa-calendar" style="padding-right: 8px"></i>Calendar</a>
            <a href="archives.php?pageid=ManagePosts" <?php echo $page === 'archives.php' ? 'class="active-sidebar-content"' : ''; ?>><i class="fa fa-archive" style="padding-right: 8px"></i>Archives</a>
            <a href="my_profile.php?pageid=ViewProfile" <?php echo $page === 'my_profile.php' ? 'class="active-sidebar-content"' : ''; ?>><i class="fa fa-user" aria-hidden="true" style="padding-right: 8px"></i><?php echo $first_name . " " . $last_name ?></a>
            <a href="logout.php"><i class="fa fa-sign-out" style="padding-right: 8px"></i>Logout</a>
        <?php elseif ($_SESSION['userType'] == "Faculty"): ?>
            <a href="homepage.php?pageid=Home" <?php echo $page === 'homepage.php' ? 'class="active-sidebar-content"' : ''; ?>><i class="fa fa-home" style="padding-right: 8px"></i>Home</a>
            <a href="view_calendar.php?pageid=ViewCalendar" <?php echo $page === 'view_calendar.php' ? 'class="active-sidebar-content"' : ''; ?>><i class="fa fa-calendar" style="padding-right: 8px"></i>Calendar</a>
            <a href="view_summary.php?pageid=ViewSummary" <?php echo ($page === 'view_summary.php' || $page === 'view_submission_details.php') ? 'class="active-sidebar-content"' : ''; ?>><i class="fa fa-sticky-note" style="padding-right: 8px"></i>Summary</a>
            <a href="view_points_system.php?pageid=ViewPointsSystem" <?php echo $page === 'view_points_system.php' ? 'class="active-sidebar-content"' : ''; ?>><i class="fa fa-clipboard" style="padding-right: 8px"></i>CES Points System</a>
            <a href="manage_users.php?pageid=ManageUsers" <?php echo $page === 'manage_users.php' ? 'class="active-sidebar-content"' : ''; ?>><i class="fa fa-users" style="padding-right: 8px"></i>Manage Users</a>
            <a href="archives.php?pageid=ManagePosts" <?php echo ($page === 'archives.php' || $page === 'view_submission_archives.php') ? 'class="active-sidebar-content"' : ''; ?>><i class="fa fa-archive" style="padding-right: 8px"></i>Archives</a>
            <a href="my_profile.php?pageid=ViewProfile" <?php echo $page === 'my_profile.php' ? 'class="active-sidebar-content"' : ''; ?>><i class="fa fa-user" aria-hidden="true" style="padding-right: 8px"></i><?php echo $first_name . " " . $last_name ?></a>
            <a href="logout.php"><i class="fa fa-sign-out" style="padding-right: 8px"></i>Logout</a>
        <?php else: ?>
            <a href="homepage.php?pageid=Home" <?php echo ($page === 'homepage.php' || $page === 'view_submission.php' || $page === 'event_form.php' || $page === 'announcement_form.php') ? 'class="active-sidebar-content"' : ''; ?>><i class="fa fa-home" style="padding-right: 8px"></i>Home</a>
            <!--<a href="event_form.php?pageid=EventsForm" <?php echo $page === 'event_form.php' ? 'class="active-sidebar-content"' : ''; ?>><i class="fa fa-calendar-check-o" style="padding-right: 8px"></i>Events</a>-->
            <!--<a href="announcement_form.php?pageid=AnnouncementsForm" <?php echo $page === 'announcement_form.php' ? 'class="active-sidebar-content"' : ''; ?>><i class="fa fa-bullhorn" style="padding-right: 8px"></i>Announcements</a>-->
            <a href="view_calendar.php?pageid=ViewCalendar" <?php echo $page === 'view_calendar.php' ? 'class="active-sidebar-content"' : ''; ?>><i class="fa fa-calendar" style="padding-right: 8px"></i>Calendar</a>
            <a href="view_summary.php?pageid=ViewSummary" <?php echo ($page === 'view_summary.php' || $page === 'view_submission_details.php') ? 'class="active-sidebar-content"' : ''; ?>><i class="fa fa-sticky-note" style="padding-right: 8px"></i>Summary</a>
            <a href="view_points_system.php?pageid=ViewPointsSystem" <?php echo ($page === 'view_points_system.php' || $page === 'change_formula_form.php') ? 'class="active-sidebar-content"' : ''; ?>><i class="fa fa-clipboard" style="padding-right: 8px"></i>Points System</a>
            <a href="manage_users.php?pageid=ManageUsers" <?php echo $page === 'manage_users.php' ? 'class="active-sidebar-content"' : ''; ?>><i class="fa fa-users" style="padding-right: 8px"></i>Manage Users</a>
            <a href="archives.php?pageid=ManagePosts" <?php echo ($page === 'archives.php' || $page === 'view_submission_archives.php') ? 'class="active-sidebar-content"' : ''; ?>><i class="fa fa-archive" style="padding-right: 8px"></i>Archives</a>
            <?php if ($userType != "Student" && $userType != "Faculty"): ?>
                <div class="sidebar-dropdown">
                    <button class="sidebar-dropbtn"><i class="fa fa-file-text" style="padding-right: 8px"></i>Reports <i class="fa fa-caret-down" style="float: right; padding-top: 3px"></i></button>
                    <div class="sidebar-dropdown-content">
                        <!-- Activity Summary Report Menu -->
                        <div class="sidebar-submenu-wrapper">
                            <button class="sidebar-submenu-btn">Activity Summary Report <i class="fa fa-caret-right" style="float: right; padding-top: 3px"></i></button>
                            <div class="sidebar-submenu">
                                <?php
                                if ($userType == "CES Representative") {
                                    echo "<button onclick=\"viewPDF('print_events.php?pageid=PrintEvents&course=" . urlencode($course) . "')\">$course</button>";
                                } else {
                                    echo "<button onclick=\"viewPDF('print_events.php?pageid=PrintEvents&course=BS%20Computer%20Engineering')\">Computer Engineering</button>";
                                    echo "<button onclick=\"viewPDF('print_events.php?pageid=PrintEvents&course=BS%20Chemical%20Engineering')\">Chemical Engineering</button>";
                                    echo "<button onclick=\"viewPDF('print_events.php?pageid=PrintEvents&course=BS%20Civil%20Engineering')\">Civil Engineering</button>";
                                    echo "<button onclick=\"viewPDF('print_events.php?pageid=PrintEvents&course=BS%20Electrical%20Engineering')\">Electrical Engineering</button>";
                                    echo "<button onclick=\"viewPDF('print_events.php?pageid=PrintEvents&course=BS%20Electronics%20Engineering')\">Electronics Engineering</button>";
                                    echo "<button onclick=\"viewPDF('print_events.php?pageid=PrintEvents&course=BS%20Industrial%20Engineering')\">Industrial Engineering</button>";
                                    echo "<button onclick=\"viewPDF('print_events.php?pageid=PrintEvents&course=BS%20Mechanical%20Engineering')\">Mechanical Engineering</button>";
                                    echo "<button onclick=\"viewPDF('print_events.php?pageid=PrintEvents&course=AllEngineeringPrograms')\">All Engineering Programs</button>";
                                }
                                ?>
                            </div>
                        </div>
                        <!-- Student Status Report Menu -->
                        <div class="sidebar-submenu-wrapper">
                            <button class="sidebar-submenu-btn">Student Status Report <i class="fa fa-caret-right" style="float: right; padding-top: 3px"></i></button>
                            <div class="sidebar-submenu">
                                <?php
                                    if ($userType == "CES Representative") {
                                        echo "<button onclick=\"viewPDF('print_summary.php?pageid=PrintSummary&course=" . urlencode($course) . "')\">$course</button>";
                                    } else {
                                        echo "<button onclick=\"viewPDF('print_summary.php?pageid=PrintSummary&course=BS%20Computer%20Engineering')\">Computer Engineering</button>";
                                        echo "<button onclick=\"viewPDF('print_summary.php?pageid=PrintSummary&course=BS%20Chemical%20Engineering')\">Chemical Engineering</button>";
                                        echo "<button onclick=\"viewPDF('print_summary.php?pageid=PrintSummary&course=BS%20Civil%20Engineering')\">Civil Engineering</button>";
                                        echo "<button onclick=\"viewPDF('print_summary.php?pageid=PrintSummary&course=BS%20Electrical%20Engineering')\">Electrical Engineering</button>";
                                        echo "<button onclick=\"viewPDF('print_summary.php?pageid=PrintSummary&course=BS%20Electronics%20Engineering')\">Electronics Engineering</button>";
                                        echo "<button onclick=\"viewPDF('print_summary.php?pageid=PrintSummary&course=BS%20Industrial%20Engineering')\">Industrial Engineering</button>";
                                        echo "<button onclick=\"viewPDF('print_summary.php?pageid=PrintSummary&course=BS%20Mechanical%20Engineering')\">Mechanical Engineering</button>";
                                        echo "<button onclick=\"viewPDF('print_summary.php?pageid=PrintSummary&course=AllEngineeringPrograms')\">All Engineering Programs</button>";
                                    }
                                ?>
                            </div>
                        </div>
                        <!-- Activity Attendance Report Menu -->
                        <div class="sidebar-submenu-wrapper">
                            <button class="sidebar-submenu-btn">Activity Attendance Report <i class="fa fa-caret-right" style="float: right; padding-top: 3px"></i></button>
                            <div class="sidebar-submenu">
                                <?php
                                    if ($userType == "CES Representative") {
                                        // Single course submenu for CES Representative
                                        echo "<div class='sidebar-submenu-wrapper'>";
                                            echo "<button class='sidebar-submenu-btn program-btn'>" . $course . " <i class='fa fa-caret-right' style='float: right; padding-top: 3px'></i></button>";
                                            echo "<div class='sidebar-submenu events-submenu' style='display: none;'>"; // Add style='display: none'
                                                $query = "SELECT * FROM tblevent WHERE course='" . $course . "' OR course='All Engineering Programs' ORDER BY event_name ASC";
                                                $result = mysqli_query($conn, $query);
                                                while($row = mysqli_fetch_array($result)) {
                                                    echo "<button onclick=\"viewPDF('print_event_participants.php?pageid=PrintEventParticipants&event_id=" . $row['event_id'] . "&isDonation=" . $row['isDonation'] . "')\">" . $row['event_name'] . "</button>";
                                                }
                                            echo "</div>";
                                        echo "</div>";
                                    } else {
                                        // Multiple programs for other users
                                        $programs = array(
                                            "Computer Engineering" => "BS Computer Engineering",
                                            "Chemical Engineering" => "BS Chemical Engineering",
                                            "Civil Engineering" => "BS Civil Engineering",
                                            "Electrical Engineering" => "BS Electrical Engineering",
                                            "Electronics Engineering" => "BS Electronics Engineering",
                                            "Industrial Engineering" => "BS Industrial Engineering",
                                            "Mechanical Engineering" => "BS Mechanical Engineering"
                                        );

                                        foreach ($programs as $display => $dbValue) {
                                            echo "<div class='sidebar-submenu-wrapper program-wrapper'>";  
                                                echo "<button class='sidebar-submenu-btn program-btn'>" . $display . " <i class='fa fa-caret-right' style='float: right; padding-top: 3px'></i></button>";
                                                echo "<div class='sidebar-submenu events-submenu' style='display: none;'>"; // Add style='display: none'
                                                    $query = "SELECT * FROM tblevent WHERE course='" . $dbValue . "' OR course='All Engineering Programs' ORDER BY event_name ASC";
                                                    $result = mysqli_query($conn, $query);
                                                    while($row = mysqli_fetch_array($result)) {
                                                        echo "<button onclick=\"viewPDF('print_event_participants.php?pageid=PrintEventParticipants&event_id=" . $row['event_id'] . "&isDonation=" . $row['isDonation'] . "')\">" . $row['event_name'] . "</button>";
                                                    }
                                                echo "</div>";
                                            echo "</div>";
                                        }
                                    }
                                ?>
                            </div>
                        </div>
                        <!-- Individual Activity Report Menu -->
                        <div class="sidebar-submenu-wrapper">
                            <button class="sidebar-submenu-btn">Individual Activity Report <i class="fa fa-caret-right" style="float: right; padding-top: 3px"></i></button>
                            <div class="sidebar-submenu">
                                <?php
                                    if ($userType == "CES Representative") {
                                        // Single course submenu for CES Representative
                                        echo "<div class='sidebar-submenu-wrapper'>";
                                            echo "<button class='sidebar-submenu-btn program-btn'>" . $course . " <i class='fa fa-caret-right' style='float: right; padding-top: 3px'></i></button>";
                                            echo "<div class='sidebar-submenu events-submenu' style='display: none;'>"; // Add style='display: none'
                                                $query = "SELECT * FROM tblevent WHERE course='" . $course . "' OR course='All Engineering Programs' ORDER BY event_name ASC";
                                                $result = mysqli_query($conn, $query);
                                                while($row = mysqli_fetch_array($result)) {
                                                    echo "<button onclick=\"viewPDF('print_individual_activity.php?pageid=PrintEventParticipants&event_id=" . $row['event_id'] . "&isDonation=" . $row['isDonation'] . "')\">" . $row['event_name'] . "</button>";
                                                }
                                            echo "</div>";
                                        echo "</div>";
                                    } else {
                                        // Multiple programs for other users
                                        $programs = array(
                                            "Computer Engineering" => "BS Computer Engineering",
                                            "Chemical Engineering" => "BS Chemical Engineering",
                                            "Civil Engineering" => "BS Civil Engineering",
                                            "Electrical Engineering" => "BS Electrical Engineering",
                                            "Electronics Engineering" => "BS Electronics Engineering",
                                            "Industrial Engineering" => "BS Industrial Engineering",
                                            "Mechanical Engineering" => "BS Mechanical Engineering"
                                        );

                                        foreach ($programs as $display => $dbValue) {
                                            echo "<div class='sidebar-submenu-wrapper program-wrapper'>";  
                                                echo "<button class='sidebar-submenu-btn program-btn'>" . $display . " <i class='fa fa-caret-right' style='float: right; padding-top: 3px'></i></button>";
                                                echo "<div class='sidebar-submenu events-submenu' style='display: none;'>"; // Add style='display: none'
                                                    $query = "SELECT * FROM tblevent WHERE course='" . $dbValue . "' OR course='All Engineering Programs' ORDER BY event_name ASC";
                                                    $result = mysqli_query($conn, $query);
                                                    while($row = mysqli_fetch_array($result)) {
                                                        echo "<button onclick=\"viewPDF('print_individual_activity.php?pageid=PrintEventParticipants&event_id=" . $row['event_id'] . "&isDonation=" . $row['isDonation'] . "')\">" . $row['event_name'] . "</button>";
                                                    }
                                                echo "</div>";
                                            echo "</div>";
                                        }
                                    }
                                ?>
                            </div>
                        </div>
                        <!-- Users Report Menu -->
                        <div class="sidebar-submenu-wrapper">
                            <button class="sidebar-submenu-btn">Users Report <i class="fa fa-caret-right" style="float: right; padding-top: 3px"></i></button>
                            <div class="sidebar-submenu">
                                <?php
                                    if ($userType == "CES Representative") {
                                        echo "<button onclick=\"viewPDF('print_users.php?pageid=PrintUsers&course=" . urlencode($course) . "')\">$course</button>";
                                    } else {
                                        echo "<button onclick=\"viewPDF('print_users.php?pageid=PrintUsers&course=BS%20Computer%20Engineering')\">Computer Engineering</button>";
                                        echo "<button onclick=\"viewPDF('print_users.php?pageid=PrintUsers&course=BS%20Chemical%20Engineering')\">Chemical Engineering</button>";
                                        echo "<button onclick=\"viewPDF('print_users.php?pageid=PrintUsers&course=BS%20Civil%20Engineering')\">Civil Engineering</button>";
                                        echo "<button onclick=\"viewPDF('print_users.php?pageid=PrintUsers&course=BS%20Electrical%20Engineering')\">Electrical Engineering</button>";
                                        echo "<button onclick=\"viewPDF('print_users.php?pageid=PrintUsers&course=BS%20Electronics%20Engineering')\">Electronics Engineering</button>";
                                        echo "<button onclick=\"viewPDF('print_users.php?pageid=PrintUsers&course=BS%20Industrial%20Engineering')\">Industrial Engineering</button>";
                                        echo "<button onclick=\"viewPDF('print_users.php?pageid=PrintUsers&course=BS%20Mechanical%20Engineering')\">Mechanical Engineering</button>";
                                        echo "<button onclick=\"viewPDF('print_users.php?pageid=PrintUsers&course=AllEngineeringPrograms')\">All Engineering Programs</button>";
                                    }
                                ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
            <a href="my_profile.php?pageid=ViewProfile" <?php echo $page === 'my_profile.php' ? 'class="active-sidebar-content"' : ''; ?>><i class="fa fa-user" aria-hidden="true" style="padding-right: 8px"></i><?php echo $first_name . " " . $last_name ?></a>
            <a href="logout.php"><i class="fa fa-sign-out" style="padding-right: 8px"></i>Logout</a>
        <?php endif; ?>
    </nav>
</div>

<div class="overlay" id="overlay"></div>

<script type="text/javascript">
    document.addEventListener("DOMContentLoaded", function () {
        const toggleButton = document.querySelector('.toggle');
        const sidebar = document.querySelector('.sidebar');
        const logo = document.getElementById('logo');
        const mainContent = document.querySelector('.main-container');
        const overlay = document.getElementById('overlay');
        const dropdownBtns = document.querySelectorAll('.sidebar-dropbtn');
        const submenuBtns = document.querySelectorAll('.sidebar-submenu-btn');
        const programBtns = document.querySelectorAll('.program-btn');

        toggleButton.addEventListener('click', function () {
            toggleButton.classList.toggle('active');
            sidebar.classList.toggle('active');
            mainContent.classList.toggle('blur-background');
            overlay.classList.toggle('active-overlay'); 

            if (logo.classList.contains('hide-logo')) {
                logo.classList.remove('hide-logo');
            } else {
                logo.classList.add('hide-logo');
            }
        });

        overlay.addEventListener('click', function (event) {
            if (sidebar.classList.contains('active') && !sidebar.contains(event.target) && !toggleButton.contains(event.target)) {
                sidebar.classList.remove('active');
                toggleButton.classList.remove('active');
                mainContent.classList.remove('blur-background');
                overlay.classList.remove('active-overlay');
                logo.classList.remove('hide-logo');
            }
        });
        
        dropdownBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                const dropdown = this.parentElement;
                dropdown.classList.toggle('active');
            });
        });

        // Handle submenu buttons
        submenuBtns.forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.stopPropagation();
                const wrapper = this.parentElement;
                
                // Close all other submenus at the same level
                const siblings = wrapper.parentElement.querySelectorAll('.sidebar-submenu-wrapper');
                siblings.forEach(sibling => {
                    if (sibling !== wrapper) {
                        sibling.classList.remove('active');
                    }
                });
                
                wrapper.classList.toggle('active');
            });
        });

        // Program button click handlers
        programBtns.forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.stopPropagation();
                const wrapper = this.closest('.program-wrapper');
                const submenu = wrapper.querySelector('.events-submenu');
                
                // Close all other program submenus
                const siblings = wrapper.parentElement.querySelectorAll('.program-wrapper');
                siblings.forEach(sibling => {
                    if (sibling !== wrapper) {
                        sibling.classList.remove('active');
                        const otherSubmenu = sibling.querySelector('.events-submenu');
                        if (otherSubmenu) {
                            otherSubmenu.style.display = 'none';
                        }
                    }
                });
                
                // Toggle current submenu
                wrapper.classList.toggle('active');
                if (submenu) {
                    submenu.style.display = submenu.style.display === 'none' ? 'block' : 'none';
                }
            });
        });
    });
    
</script>
