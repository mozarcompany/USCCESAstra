<?php

include("db_connection.php");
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
$emailAdd = $_SESSION['emailAdd'];

// Redirect user if userType is Student 
// Student has no access to this page
if($userType == 'Student'){
    header('location: homepage.php?pageid=Home');
    exit;
}

$page = basename($_SERVER['PHP_SELF']);

?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users</title>
    <link rel="icon" href="images/CES Logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto+Flex:opsz,wght@8..144,100..1000&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="style.css">
    <link href='https://fonts.googleapis.com/css?family=Libre Baskerville' rel='stylesheet'>
    <link href="https://fonts.googleapis.com/css2?family=Questrial&display=swap" rel="stylesheet">
    <style>
        th, td {
            font-size: 15px;
        }

        th {
            position: relative;
            cursor: pointer;
            user-select: none;
        }

        th:hover {
            background-color: #e6e6e6;
        }

        th.asc::after {
            content: ' ▲';
            position: absolute;
            right: 5px;
        }

        th.desc::after {
            content: ' ▼';
            position: absolute;
            right: 5px;
        }

        .table-container {
            position: relative;
            overflow: auto;
            border-radius: 5px;
        }

        #customers {
            width: 100%;
            border-collapse: collapse;
        }

        #customers thead {
            position: sticky;
            top: 0;
            z-index: 1;
        }

        #customers th {
            background-color: #f2f2f2; /* or whatever color you want for the header */
            border: 1px solid #ddd;
        }

        /* Ensure proper border rendering for fixed header */
        #customers thead th {
            border-bottom: 2px solid #ddd;
        }

        .disabled-button {
            opacity: 0.5;
            pointer-events: none;
        }
    </style>
</head>
<body>
    <div class="main-section" id="all-content">
        <?php include('top_header.php'); ?>
        <?php include('sidebar.php'); ?>
        <div class="main-container">
            <div class="column1">
                <div class="form-wrapper">
                    <div style="display: flex;">
                        <h1 class="content-title-no-background" style="color: black"><i class="fa fa-users" style="padding-right: 5px"></i>Manage Users</h1>
                    </div>
                    <div class="split-con">
                        <div class="search-column">
                            <label for="search-input" style="margin-right: 3px">Search: </label>
                            <input type="text" id="search-input" name="search-input" class="search-input" placeholder="Search table" onkeyup="searchTable()">
                        </div>
                    </div>
                    <button class="green-button" style="margin-left: 10px;" onclick="openSummaryModal()">Summary of Users</button>
                    <div style="display: flex; flex-direction: row; width: auto">
                        <button class="green-button" style="margin-left: 10px;" onclick="toggleCheckboxes()" id="toggleMultipleCheckboxes">Select Multiple Rows</button>
                        <button class="red-button" style="display: none" id="deleteSelection" onclick="deleteMultipleUsers()">Delete Selected Row</button>
                    </div>
                    <?php include('error_message.php'); ?>
                    <br>
                    <div class="table-container">
                        <table id="usersTable" class="cust">
                            <tr>
                                <th style="display: none;" id="selectHeader">Select</th>
                                <th style="display: none;">User ID</th>
                                <th onclick="sortTable('usersTable', 2)">ID Number</th>
                                <th onclick="sortTable('usersTable', 3)">Name</th>
                                <th onclick="sortTable('usersTable', 4)">Course</th>
                                <th onclick="sortTable('usersTable', 5)">Year</th>
                                <th onclick="sortTable('usersTable', 6)">User Type</th>
                                <th onclick="sortTable('usersTable', 7)">Email Address</th>
                                <th style="text-align: center;" id="actionHeader">Actions</th>
                            </tr>
                            <?php
                            if ($userType == "CES Coordinator" || $userType == "CES Representative" || $userType == "Faculty") {
                                if (mysqli_connect_errno()) {
                                    echo mysqli_connect_error();
                                    exit();
                                } else {
                                    // Retrieving user_id from session
                                    $current_user_id = $_SESSION['user_id'];
                                    // Adjust query to filter users based on course for CES Representative
                                    $whereClause = "";
                                    if ($userType == "CES Representative") {
                                        $whereClause = "WHERE course = '$course'";
                                    }
                                    $selectQuery = "SELECT user_id, idnum, user_name, course, firstName, lastName, userType, emailAdd, yr FROM tblusers $whereClause ORDER BY 
                                                    CASE 
                                                        WHEN userType = 'CES Coordinator' THEN 1
                                                        WHEN userType = 'CES Representative' THEN 2
                                                        WHEN userType = 'Faculty' THEN 3
                                                        WHEN userType = 'Student' THEN 4
                                                        ELSE 5
                                                    END, user_id ASC";
                                    $result = mysqli_query($conn, $selectQuery);
                                    if (!$result) {
                                        die(mysqli_error($conn));
                                    }
                                    if (mysqli_num_rows($result) > 0) {
                                        while ($row = mysqli_fetch_assoc($result)) {
                                            echo '<tr>';
                                            if ($row['user_id'] == $current_user_id || $row['emailAdd'] == "admin@usc.edu.ph" || $userType == "Faculty") {
                                                //Don't display checkbox 
                                                echo '<td style="display: none; text-align: center;" class="checkbox-cell"><input style="display: none" type="checkbox" name="selectRow"></td>';
                                            } elseif ($row['userType'] == "Student" && $userType == "CES Representative"){
                                                echo '<td style="display: none; text-align: center;" class="checkbox-cell"><input type="checkbox" name="selectRow"></td>';
                                            } elseif ($userType == "CES Coordinator") {
                                                echo '<td style="display: none; text-align: center;" class="checkbox-cell"><input type="checkbox" name="selectRow"></td>';
                                            } elseif ($userType == "CES Representative" && $row['userType'] == "CES Representative" || $row['userType'] == "CES Coordinator") {
                                                echo '<td style="display: none; text-align: center;" class="checkbox-cell"><input style="display: none" type="checkbox" name="selectRow"></td>';
                                            } else {
                                                // Output an empty cell or any placeholder if needed for current user row
                                                echo '<td style="display: none; text-align: center;" class="checkbox-cell"><input type="checkbox" name="selectRow"></td>';
                                            }
                                            echo '<td style="display: none;">' . $row["user_id"] . '</td>';
                                            echo '<td>' . $row["idnum"] . '</td>';
                                            echo '<td>' . $row['lastName'] .', '. $row['firstName'] . '</td>';
                                            echo '<td>' . $row['course'] . '</td>';
                                            echo '<td>' . $row['yr'] . '</td>';
                                            echo '<td>' . $row['userType'] . '</td>';
                                            echo '<td>' . $row['emailAdd'] . '</td>';
                                            echo '<td class="action-cell" style="text-align: center;">';
                                            if ($row['user_id'] == $current_user_id || $row['emailAdd'] == "admin@usc.edu.ph" || $userType == "Faculty"){
                                                echo '<button class="green-button" style="border: none; opacity: 0.5; pointer-events: none;">Update</button>';
                                                echo '<button class="red-button" style="border: none; opacity: 0.5; pointer-events: none;">Delete</button>';
                                            } elseif ($row['userType'] == "Student" && $userType == "CES Representative"){
                                                echo '<button class="green-button" onclick="openModal(\'updateUser\', \'' . $row["user_id"] . '\', \'' . $row["firstName"] . '\', \'' . $row['lastName'] . '\', \'' . $row['course'] . '\', \'' . $row['yr'] . '\', \'' . $row['userType'] . '\', \'' . $row['emailAdd'] . '\', \'' . $row['idnum'] . '\')" style="border: none">Update</button>';
                                                echo '<button class="red-button" onclick="openModal(\'deleteUser\', \'' . $row["user_id"] . '\', \'' . $row["firstName"] . '\', \'' . $row['lastName'] . '\', \'' . $row['course'] . '\', \'' . $row['yr'] . '\', \'' . $row['userType'] . '\', \'' . $row['emailAdd'] . '\', \'' . $row['idnum'] . '\')" style="border: none">Delete</button>';
                                            } elseif ($emailAdd == "admin@usc.edu.ph" || $userType == "CES Coordinator") {
                                                echo '<button class="green-button" onclick="openModal(\'updateUser\', \'' . $row["user_id"] . '\', \'' . $row["firstName"] . '\', \'' . $row['lastName'] . '\', \'' . $row['course'] . '\', \'' . $row['yr'] . '\', \'' . $row['userType'] . '\', \'' . $row['emailAdd'] . '\', \'' . $row['idnum'] . '\')" style="border: none">Update</button>';
                                                echo '<button class="red-button" onclick="openModal(\'deleteUser\', \'' . $row["user_id"] . '\', \'' . $row["firstName"] . '\', \'' . $row['lastName'] . '\', \'' . $row['course'] . '\', \'' . $row['yr'] . '\', \'' . $row['userType'] . '\', \'' . $row['emailAdd'] . '\', \'' . $row['idnum'] . '\')" style="border: none">Delete</button>';
                                            } elseif ($userType == "CES Representative" && $row['userType'] == "CES Representative" || $row['userType'] == "CES Coordinator") {
                                                // Disable buttons for CES Representatives modifying other CES Representatives and CES Coordinator
                                                echo '<button class="green-button" style="border: none; opacity: 0.5; pointer-events: none;">Update</button>';
                                                echo '<button class="red-button" style="border: none; opacity: 0.5; pointer-events: none;">Delete</button>';
                                            }  else {
                                                echo '<button class="green-button" onclick="openModal(\'updateUser\', \'' . $row["user_id"] . '\', \'' . $row["firstName"] . '\', \'' . $row['lastName'] . '\', \'' . $row['course'] . '\', \'' . $row['yr'] . '\', \'' . $row['userType'] . '\', \'' . $row['emailAdd'] . '\', \'' . $row['idnum'] . '\')" style="border: none">Update</button>';
                                                echo '<button class="red-button" onclick="openModal(\'deleteUser\', \'' . $row["user_id"] . '\', \'' . $row["firstName"] . '\', \'' . $row['lastName'] . '\', \'' . $row['course'] . '\', \'' . $row['yr'] . '\', \'' . $row['userType'] . '\', \'' . $row['emailAdd'] . '\', \'' . $row['idnum'] . '\')" style="border: none">Delete</button>';
                                            }
                                            
                                            echo '</td>';
                                            echo '</tr>';
                                        }
                                    } else {
                                        echo '<tr><td colspan="6">No Record found</td></tr>';
                                    }
                                }
                            } else {
                                echo '<tr><td colspan="10">You do not have permission to view this content.</td></tr>';
                            }
                            ?>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Update User Modal -->
    <div id="updateUserModal" class="modal">
        <div class="modal-content" style="padding: 15px">
            <p>Update User</p>
            <form action="update_user.php" method="POST" enctype="multipart/form-data" id="updateUserForm">
                <div class="floating-label-container">
                    <textarea id='firstName' rows="1" name="firstName" style="padding-right: 10px; resize: none; box-shadow: none" required placeholder=" " class="floating-label-input" readonly></textarea>
                    <label for="firstName" class="floating-label">First Name</label>
                </div>
                <div class="floating-label-container">
                    <textarea id='lastName' rows="1" name="lastName" style="padding-right: 10px; resize: none; box-shadow: none" required placeholder=" " class="floating-label-input" readonly></textarea>
                    <label for="lastName" class="floating-label">Last Name</label>
                </div>
                <div class="floating-label-container">
                    <textarea id='course' rows="1" name="course" style="padding-right: 10px; resize: none; box-shadow: none" required placeholder=" " class="floating-label-input" readonly></textarea>
                    <label for="course" class="floating-label">Course</label>
                </div>
                <div class="floating-label-container">
                    <select name="yr" class="floating-label-input">
                        <option value="N/A">N/A</option>
                        <option value="1st Year">1st Year</option>
                        <option value="2nd Year">2nd Year</option>
                        <option value="3rd Year">3rd Year</option>
                        <option value="4th Year">4th Year</option>
                    </select>
                    <label for="yr" class="floating-label">Year</label>
                </div>
                <div class="floating-label-container">
                    <select name="userType" class="floating-label-input">
                        <option value="">~</option>
                        <option value="Student">Student</option>
                        <option value="Faculty">Faculty</option>
                        <option value="CES Representative">CES Representative</option>
                        <option value="CES Coordinator">CES Coordinator</option>
                    </select>
                    <label for="userType" class="floating-label">User Type</label>
                </div>
                <!--<div class="floating-label-container">-->
                <!--    <textarea id='userType' rows="1" name="userType" style="padding-right: 10px; resize: none; box-shadow: none" required placeholder=" " class="floating-label-input" readonly></textarea>-->
                <!--    <label for="userType" class="floating-label">User Type</label>-->
                <!--</div>-->
                <div class="floating-label-container">
                    <textarea id='emailAdd' rows="1" name="emailAdd" style="padding-right: 10px; resize: none; box-shadow: none" required placeholder=" " class="floating-label-input" readonly></textarea>
                    <label for="emailAdd" class="floating-label">USC Email</label>
                </div>
                <div class="floating-label-container">
                    <textarea id='idnum' rows="1" name="idnum" style="padding-right: 10px; resize: none; box-shadow: none" required placeholder=" " class="floating-label-input" readonly></textarea>
                    <label for="idnum" class="floating-label">ID Number</label>
                </div>
                <div style="height: 0; display: none">
                    <input type="text" name="user_id" value="<?php echo $user_id;  ?>" readonly>
                </div>     
            </form>
            <br>
            <div style="align-items: right; text-align: right; right: 0">
                <button class="cancel-button" type="button" onclick="closeModal('updateUser')">Cancel</button>
                <button class="join-event" style="margin: 0" onclick="updateUserSubmit()">Confirm</button>
            </div>
        </div>
    </div>

    <!-- Delete User Modal -->
    <div id="deleteUserModal" class="modal">
        <div class="modal-content" style="padding: 15px">
            <p>Proceed to delete this user?</p>
            <p style="font-size: 14px; color: #6E6E6E;">This will delete all the files that this user submitted.</p>
            <form action="delete_user.php" method="POST" enctype="multipart/form-data" id="deleteUserForm">
                <div class="floating-label-container">
                    <textarea id='firstName' rows="1" name="firstName" style="padding-right: 10px; resize: none; box-shadow: none" required placeholder=" " class="floating-label-input" readonly></textarea>
                    <label for="firstName" class="floating-label">First Name</label>
                </div>
                <div class="floating-label-container">
                    <textarea id='lastName' rows="1" name="lastName" style="padding-right: 10px; resize: none; box-shadow: none" required placeholder=" " class="floating-label-input" readonly></textarea>
                    <label for="lastName" class="floating-label">Last Name</label>
                </div>
                <div class="floating-label-container">
                    <textarea id='course' rows="1" name="course" style="padding-right: 10px; resize: none; box-shadow: none" required placeholder=" " class="floating-label-input" readonly></textarea>
                    <label for="course" class="floating-label">Course</label>
                </div>
                <div class="floating-label-container">
                    <textarea id='yr' rows="1" name="yr" style="padding-right: 10px; resize: none; box-shadow: none" required placeholder=" " class="floating-label-input" readonly></textarea>
                    <label for="yr" class="floating-label">Year</label>
                </div>
                <div class="floating-label-container">
                    <textarea id='userType' rows="1" name="userType" style="padding-right: 10px; resize: none; box-shadow: none" required placeholder=" " class="floating-label-input" readonly></textarea>
                    <label for="userType" class="floating-label">User Type</label>
                </div>
                <div class="floating-label-container">
                    <textarea id='emailAdd' rows="1" name="emailAdd" style="padding-right: 10px; resize: none; box-shadow: none" required placeholder=" " class="floating-label-input" readonly></textarea>
                    <label for="emailAdd" class="floating-label">USC Email</label>
                </div>
                <div class="floating-label-container">
                    <textarea id='idnum' rows="1" name="idnum" style="padding-right: 10px; resize: none; box-shadow: none" required placeholder=" " class="floating-label-input" readonly></textarea>
                    <label for="idnum" class="floating-label">ID Number</label>
                </div>
                <div style="height: 0; display: none">
                    <input type="text" name="user_id" value="<?php echo $user_id;  ?>" readonly>
                </div>     
                <div class="floating-label-container">
                    <input rows="1" name="confirmType" id="confirmType" oninput="removeSpaces(this)" style="padding-right: 10px; resize: none" required placeholder=" " class="floating-label-input">
                    <label for="confirmType" class="floating-label">Type 'Confirm' to continue</label>
                </div>
            </form>
            <br>
            <div style="align-items: right; text-align: right; right: 0">
                <button class="cancel-button" type="button" onclick="closeModalAndClear()">Cancel</button>
                <button class="red-button" style="margin: 0; opacity: 0.5; pointer-events: none;" id="confirmButton" onclick="deleteUserSubmit()">Confirm</button>
            </div>
        </div>
    </div>

    <!-- Delete User Modal Using the Checkbox -->
    <div id="deleteConfirmationModal" class="modal">
        <div class="modal-content" style="padding: 15px">
            <div class="red-bar-vertical">
                <h1 style="color: rgb(126, 11, 34); font-size: 50px"><i class="fa fa-trash" aria-hidden="true"></i></h1>
                <p id="deleteConfirmationText">Proceed to delete these selected users?</p>
                <br>
                <div style="align-items: right; text-align: right; right: 0">
                    <button class="cancel-button" type="button" onclick="closeDeleteConfirmationModal()">Cancel</button>
                    <button class="red-button" id="confirmDeleteButton" onclick="confirmDelete()">Confirm</button>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Summary of Users Modal -->
    <div id="summaryModal" class="modal">
        <div class="modal-content" style="max-width: 900px; padding: 15px">
            <p>Summary of Users</p>
            <div class="table-container">
                <?php
                // Get course summary with year levels for students
                $courseSummaryQuery = "SELECT 
                    course,
                    SUM(CASE WHEN userType = 'Student' AND yr = '1st Year' THEN 1 ELSE 0 END) as first_year,
                    SUM(CASE WHEN userType = 'Student' AND yr = '2nd Year' THEN 1 ELSE 0 END) as second_year,
                    SUM(CASE WHEN userType = 'Student' AND yr = '3rd Year' THEN 1 ELSE 0 END) as third_year,
                    SUM(CASE WHEN userType = 'Student' AND yr = '4th Year' THEN 1 ELSE 0 END) as fourth_year,
                    SUM(CASE WHEN userType = 'Student' AND (yr = 'N/A' OR yr = '') THEN 1 ELSE 0 END) as na_year,
                    SUM(CASE WHEN userType = 'Student' THEN 1 ELSE 0 END) as total_students,
                    SUM(CASE WHEN userType = 'Faculty' THEN 1 ELSE 0 END) as faculty,
                    SUM(CASE WHEN userType = 'CES Representative' THEN 1 ELSE 0 END) as ces_rep,
                    SUM(CASE WHEN userType = 'CES Coordinator' THEN 1 ELSE 0 END) as ces_coord,
                    COUNT(*) as total
                    FROM tblusers 
                    WHERE course != ''
                    GROUP BY course 
                    ORDER BY course ASC";
                
                $courseSummaryResult = mysqli_query($conn, $courseSummaryQuery);
                ?>
                
                <table class="cust" style="margin-top: 10px;">
                    <tr>
                        <th rowspan="2" style="text-align: center">Course</th>
                        <th colspan="6" style="text-align: center">Students</th>
                        <th rowspan="2" style="text-align: center">Faculty</th>
                        <th rowspan="2" style="text-align: center">CES Representative</th>
                        <th rowspan="2" style="text-align: center">CES Coordinator</th>
                        <th rowspan="2" style="text-align: center">Total</th>
                    </tr>
                    <tr>
                        <th style="text-align: center">1st Year</th>
                        <th style="text-align: center">2nd Year</th>
                        <th style="text-align: center">3rd Year</th>
                        <th style="text-align: center">4th Year</th>
                        <th style="text-align: center">N/A</th>
                        <th style="text-align: center">Total</th>
                    </tr>
                    <?php
                    $totalFirstYear = 0;
                    $totalSecondYear = 0;
                    $totalThirdYear = 0;
                    $totalFourthYear = 0;
                    $totalNAYear = 0;
                    $totalStudents = 0;
                    $totalFaculty = 0;
                    $totalCESRep = 0;
                    $totalCESCoord = 0;
                    $grandTotal = 0;

                    while ($row = mysqli_fetch_assoc($courseSummaryResult)) {
                        echo "<tr>";
                        echo "<td>" . $row['course'] . "</td>";
                        echo "<td style='text-align: center'>" . $row['first_year'] . "</td>";
                        echo "<td style='text-align: center'>" . $row['second_year'] . "</td>";
                        echo "<td style='text-align: center'>" . $row['third_year'] . "</td>";
                        echo "<td style='text-align: center'>" . $row['fourth_year'] . "</td>";
                        echo "<td style='text-align: center'>" . $row['na_year'] . "</td>";
                        echo "<td style='text-align: center'>" . $row['total_students'] . "</td>";
                        echo "<td style='text-align: center'>" . $row['faculty'] . "</td>";
                        echo "<td style='text-align: center'>" . $row['ces_rep'] . "</td>";
                        echo "<td style='text-align: center'>" . $row['ces_coord'] . "</td>";
                        echo "<td style='text-align: center'>" . $row['total'] . "</td>";
                        echo "</tr>";

                        $totalFirstYear += $row['first_year'];
                        $totalSecondYear += $row['second_year'];
                        $totalThirdYear += $row['third_year'];
                        $totalFourthYear += $row['fourth_year'];
                        $totalNAYear += $row['na_year'];
                        $totalStudents += $row['total_students'];
                        $totalFaculty += $row['faculty'];
                        $totalCESRep += $row['ces_rep'];
                        $totalCESCoord += $row['ces_coord'];
                        $grandTotal += $row['total'];
                    }
                    ?>
                    <tr style="font-weight: bold; background-color: #f2f2f2;">
                        <td>Total</td>
                        <td style='text-align: center'><?php echo $totalFirstYear; ?></td>
                        <td style='text-align: center'><?php echo $totalSecondYear; ?></td>
                        <td style='text-align: center'><?php echo $totalThirdYear; ?></td>
                        <td style='text-align: center'><?php echo $totalFourthYear; ?></td>
                        <td style='text-align: center'><?php echo $totalNAYear; ?></td>
                        <td style='text-align: center'><?php echo $totalStudents; ?></td>
                        <td style='text-align: center'><?php echo $totalFaculty; ?></td>
                        <td style='text-align: center'><?php echo $totalCESRep; ?></td>
                        <td style='text-align: center'><?php echo $totalCESCoord; ?></td>
                        <td style='text-align: center'><?php echo $grandTotal; ?></td>
                    </tr>
                </table>
            </div>
            <br>
            <div style="align-items: right; text-align: right; right: 0">
                <button class="cancel-button" style="margin-right: 0" type="button" onclick="closeModal('summary')">Close</button>
            </div>
        </div>
    </div>
    <?php include('create_pdfviewer.php'); ?>
</body>
<script>
    function openSummaryModal() {
        document.getElementById('summaryModal').style.display = 'flex';
    }
    
    function sortTable(tableId, n) {
        var table, rows, switching, i, x, y, shouldSwitch, dir, switchcount = 0;
        table = document.getElementById(tableId);
        switching = true;
        // Set the sorting direction to ascending
        dir = "asc";
        
        // Remove sorting indicators from all headers
        var headers = table.getElementsByTagName("th");
        for (i = 0; i < headers.length; i++) {
            headers[i].classList.remove("asc", "desc");
        }
        
        while (switching) {
            switching = false;
            rows = table.getElementsByTagName("tr");
            
            for (i = 1; i < (rows.length - 1); i++) {
                shouldSwitch = false;
                x = rows[i].getElementsByTagName("td")[n];
                y = rows[i + 1].getElementsByTagName("td")[n];
                
                // Check if the two rows should switch
                if (dir == "asc") {
                    if (x.innerHTML.toLowerCase() > y.innerHTML.toLowerCase()) {
                        shouldSwitch = true;
                        break;
                    }
                } else if (dir == "desc") {
                    if (x.innerHTML.toLowerCase() < y.innerHTML.toLowerCase()) {
                        shouldSwitch = true;
                        break;
                    }
                }
            }
            
            if (shouldSwitch) {
                rows[i].parentNode.insertBefore(rows[i + 1], rows[i]);
                switching = true;
                switchcount++;
            } else {
                if (switchcount == 0 && dir == "asc") {
                    dir = "desc";
                    switching = true;
                }
            }
        }
        
        // Add sorting indicator to the clicked header
        headers[n].classList.add(dir);
    }

    // Function to search the table based on user input
    function searchTable() {
        var input, filter, table, tr, td, i, txtValue;
        input = document.getElementById("search-input");
        filter = input.value.toUpperCase();
        table = document.getElementById("usersTable");
        tr = table.getElementsByTagName("tr");
        for (i = 1; i < tr.length; i++) {
            var found = false;
            for (var j = 0; j < tr[i].cells.length; j++) {
                td = tr[i].getElementsByTagName("td")[j];
                if (td) {
                    txtValue = td.textContent || td.innerText;
                    if (txtValue.toUpperCase().indexOf(filter) > -1) {
                        found = true;
                        break;
                    }
                }
            }
            if (found) {
                tr[i].style.display = "";
            } else {
                tr[i].style.display = "none";
            }
        }
    }

    function toggleCheckboxes() {
        var table = document.getElementById("usersTable");
        var rows = table.rows;
        var selectHeader = document.getElementById("selectHeader");
        var actionHeader = document.getElementById("actionHeader");
        var toggleMultipleCheckboxes = document.getElementById("toggleMultipleCheckboxes");
        var deleteSelection = document.getElementById("deleteSelection");

        if (selectHeader.style.display === "none") {
            toggleMultipleCheckboxes.innerText = "Cancel";
            selectHeader.style.display = "";
            actionHeader.style.display = "none";
            deleteSelection.style.display = "block";
        } else {
            toggleMultipleCheckboxes.innerText = "Select Multiple Rows";
            selectHeader.style.display = "none";
            actionHeader.style.display = "";
            deleteSelection.style.display = "none";
        }

        for (var i = 1; i < rows.length; i++) {
            var checkboxCell = rows[i].getElementsByClassName("checkbox-cell")[0];
            var checkbox = checkboxCell.getElementsByTagName("input")[0];
            var actionCell = rows[i].getElementsByClassName("action-cell")[0];
            if (checkboxCell.style.display === "none") {
                checkboxCell.style.display = "";
                actionCell.style.display = "none";
            } else {
                checkboxCell.style.display = "none";
                checkbox.checked = false;
                actionCell.style.display = "";
            }
        }
    }

    function deleteMultipleUsers() {
        var table = document.getElementById("usersTable");
        var rows = table.rows;
        var selectedUsers = [];

        for (var i = 1; i < rows.length; i++) {
            var checkboxCell = rows[i].getElementsByClassName("checkbox-cell")[0];
            var checkbox = checkboxCell.getElementsByTagName("input")[0];
            if (checkbox.checked) {
                var userIdCell = rows[i].getElementsByTagName("td")[1]; // Adjust index to match the user_id column
                var idnumCell = rows[i].getElementsByTagName("td")[2];  // Adjust index to match the idnum column
                selectedUsers.push({
                    user_id: userIdCell.innerText.trim(),
                    idnum: idnumCell.innerText.trim()
                });
            }
        }

        if (selectedUsers.length > 0) {
            // Display custom delete confirmation modal
            document.getElementById("deleteConfirmationModal").style.display = "flex";
        } else {
            alert("No users selected for deletion.");
        }
    }

    // Function to close the delete confirmation modal
    function closeDeleteConfirmationModal() {
        document.getElementById("deleteConfirmationModal").style.display = "none";
    }

    // Function to confirm delete after user confirmation
    function confirmDelete() {
        var selectedUsers = [];

        // Gather selected user details
        var table = document.getElementById("usersTable");
        var rows = table.rows;
        for (var i = 1; i < rows.length; i++) {
            var checkboxCell = rows[i].getElementsByClassName("checkbox-cell")[0];
            var checkbox = checkboxCell.getElementsByTagName("input")[0];
            if (checkbox.checked) {
                var userIdCell = rows[i].getElementsByTagName("td")[1]; // Adjust index to match the user_id column
                var idnumCell = rows[i].getElementsByTagName("td")[2];  // Adjust index to match the idnum column
                selectedUsers.push({
                    user_id: userIdCell.innerText.trim(),
                    idnum: idnumCell.innerText.trim()
                });
            }
        }

        // Close the delete confirmation modal
        closeDeleteConfirmationModal();

        // Perform AJAX request to delete users
        var xhr = new XMLHttpRequest();
        xhr.open("POST", "delete_user.php", true);
        xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
        xhr.onreadystatechange = function () {
            if (xhr.readyState == 4 && xhr.status == 200) {
                window.location.reload();
            }
        };
        xhr.send("selectedUsers=" + JSON.stringify(selectedUsers) + "&confirmType=Confirm");
    }

    function openModal(modalId, userId, firstName, lastName, course, year, userType, emailAdd, idNumber) {
        var modal = document.getElementById(modalId + 'Modal');
        var firstNameInput = document.querySelector('#' + modalId + 'Modal [name="firstName"]');
        var lastNameInput = document.querySelector('#' + modalId + 'Modal [name="lastName"]');
        var courseInput = document.querySelector('#' + modalId + 'Modal [name="course"]');
        var yearInput = document.querySelector('#' + modalId + 'Modal [name="yr"]');
        var userTypeInput = document.querySelector('#' + modalId + 'Modal [name="userType"]');
        var emailAddressInput = document.querySelector('#' + modalId + 'Modal [name="emailAdd"]');
        var idNumberInput = document.querySelector('#' + modalId + 'Modal [name="idnum"]');
        var userIdInput = document.querySelector('#' + modalId + 'Modal [name="user_id"]');

        firstNameInput.value = firstName;
        lastNameInput.value = lastName;
        courseInput.value = course;
        yearInput.value = year;
        userTypeInput.value = userType;
        emailAddressInput.value = emailAdd;
        idNumberInput.value = idNumber;
        userIdInput.value = userId;
        modal.style.display = 'flex';
    }

    function closeModal(modalId) {
        var modal = document.getElementById(modalId + 'Modal');
        modal.style.display = 'none';
    }

    // Function to close modal and clear textarea
    function closeModalAndClear() {
        closeModal('deleteUser');
        document.getElementById('confirmType').value = '';
        resetConfirmButton();
    }

    // Function to reset the confirm button
    function resetConfirmButton() {
        const confirmButton = document.getElementById("confirmButton");
        confirmButton.style.opacity = "0.5";
        confirmButton.style.pointerEvents = "none";
    }

    function updateUserSubmit() {
        document.getElementById('updateUserForm').submit();
    }

    function deleteUserSubmit() {
        document.getElementById('deleteUserForm').submit();
    }

    document.getElementById("confirmType").addEventListener("input", function() {
        const confirmInput = this.value.trim();
        const confirmButton = document.getElementById("confirmButton");

        // Check if the input matches "Confirm"
        if (confirmInput === "Confirm") {
            // Activate the button
            confirmButton.style.opacity = "1";
            confirmButton.style.pointerEvents = "auto";
        } else {
            // Deactivate the button
            confirmButton.style.opacity = "0.5";
            confirmButton.style.pointerEvents = "none";
        }
    });
    
    function removeSpaces(input) {
        input.value = input.value.replace(/\s/g, '');
    }

    // Reset confirm button when modal is reopened
    document.getElementById("deleteUserModal").addEventListener("click", function() {
        resetConfirmButton();
    });

</script>
</html>