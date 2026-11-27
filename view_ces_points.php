<?php

include("db_connection.php");
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Check if the required session variables are set
if (!isset($_SESSION['userType']) || !isset($_SESSION['course']) || !isset($_SESSION['idnum'])) {
    // Redirect the user to the login page or display an error message
    header('location: login.php?pageid=Login');
    exit;
}

$id_num = $_SESSION['idnum'];
$userType = $_SESSION['userType'];
$course = $_SESSION['course'];
$user_id = $_SESSION['user_id'];

// Redirect user if userType is Faculty, CES Representative, or CES Coordinator
if($userType == 'Faculty' || $userType == 'CES Representative' || $userType == 'CES Coordinator'){
    header('location: homepage.php?pageid=Home');
    exit;
}

// $selectQuery = "SELECT S.uid, U.firstName, U.lastName, IFNULL(SUM(S.Points), 0) AS pnts, S.date_posted
//                 FROM tblsubmission S 
//                 LEFT JOIN tblusers U 
//                 ON S.uid = U.user_id 
//                 LEFT JOIN tblroles R 
//                 ON S.Roles = R.role_id
//                 GROUP BY S.uid, U.firstName, U.lastName
//                 ORDER BY pnts DESC";

// $result = mysqli_query($conn, $selectQuery);
// $total_ces_points = 0; // Initialize the total CES points variable

// while ($row = mysqli_fetch_assoc($result)) {
//     $total_ces_points += $row['pnts']; // Accumulate the CES points
// }


$selectQuery = "SELECT IFNULL(SUM(S.Points), 0) AS total_ces_points, S.isDiscipline
                FROM tblsubmission S 
                LEFT JOIN tblusers U ON S.uid = U.user_id 
                WHERE U.idnum = '$id_num'";
$result = mysqli_query($conn, $selectQuery);

if ($result) {
    $row = mysqli_fetch_assoc($result);
    $total_ces_points = $row['total_ces_points']; // Retrieve the total CES points for the user
} else {
    // Handle the case where the query fails
    $total_ces_points = 0; // Set total CES points to 0 or display an error message
}

// Query for disciplined points
$disciplined_query = "SELECT IFNULL(SUM(S.Points), 0) as disciplined_points
                     FROM tblsubmission S 
                     JOIN tblevent E ON S.event_id = E.event_id
                     JOIN tblusers U ON S.uid = U.user_id
                     WHERE U.idnum = '$id_num' AND E.isDiscipline = 1";
$disciplined_result = mysqli_query($conn, $disciplined_query);
$disciplined_row = mysqli_fetch_assoc($disciplined_result);
$disciplined_points = $disciplined_row['disciplined_points'];

// Query for non-disciplined points
$non_disciplined_query = "SELECT IFNULL(SUM(S.Points), 0) as non_disciplined_points
                         FROM tblsubmission S 
                         JOIN tblevent E ON S.event_id = E.event_id
                         JOIN tblusers U ON S.uid = U.user_id
                         WHERE U.idnum = '$id_num' AND (E.isDiscipline = 0 OR E.isDiscipline IS NULL)";
$non_disciplined_result = mysqli_query($conn, $non_disciplined_query);
$non_disciplined_row = mysqli_fetch_assoc($non_disciplined_result);
$non_disciplined_points = $non_disciplined_row['non_disciplined_points'];

$page = basename($_SERVER['PHP_SELF']);

?>


<!DOCTYPE html>
<html lang="en">
<head>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View CES Points</title>
    <link rel="icon" href="images/CES Logo.png">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto+Flex:opsz,wght@8..144,100..1000&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="style.css">
    <link href='https://fonts.googleapis.com/css?family=Libre Baskerville' rel='stylesheet'>
    <link href="https://fonts.googleapis.com/css2?family=Questrial&display=swap" rel="stylesheet">
    <style>
        th, td {
            font-size: 12px;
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
    </style>
</head>
<body>
    <div class="main-section" id="all-content">
        <?php include('top_header.php'); ?>
        <?php include('sidebar.php'); ?>
        
        <div class="main-container">
            <div class="column1">
                <div class="form-wrapper">
                    <h1 class="content-title-no-background" style="color: black">
                        <i class="fa fa-product-hunt" style="padding-right: 5px"></i>CES Points
                        <p class="content-title-no-background" style="text-align: left; color: black; font-size: 16px; font-weight: bold">Your Total CES Points: 
                            <span class="content-title-no-background" style="background: yellow; font-size: 16px; border-radius: 10px"><?php echo $total_ces_points;?></span> / 60.00
                            <?php
                                if ($total_ces_points >= 60){
                                    echo '<p style="text-align: left; color: black; font-size: 16px; font-weight: bold; margin-bottom: 15px; margin-top: 10px; color: green">Congratulations! You are now cleared.</p>';
                                } else {
                                    echo '<p style="text-align: left; color: black; font-size: 16px; font-weight: bold; margin-bottom: 15px; margin-top: 10px; color: crimson">Not cleared. Need ' . (60 - $total_ces_points) . ' more CES Points.</p>';
                                }
                            ?>
                        </p>
                        <div style="text-align: left; margin-top: 5px;">
                            <p style="color: #6e7072; font-weight: bold; font-size: 12px;">
                                <i class="fa fa-check-circle" style="color: #28a745"></i> Disciplined Event Points: <?php echo $disciplined_points; ?>
                            </p>
                            <p style="color: #6e7072; font-weight: bold; font-size: 12px;">
                                <i class="fa fa-check-circle" style="color: #17a2b8"></i> Non-Disciplined Event Points: <?php echo $non_disciplined_points; ?> / 18.00
                                <?php if($non_disciplined_points >= 18) { ?>
                                    <span style="color: #dc3545; font-size: 11px;">(Maximum reached)</span>
                                <?php } ?>
                            </p>
                        </div>
                        <div class="show-hide-buttons-mobile">
                            <button class="green-button" style="margin-right: auto; margin-left: 0; display: flex" onclick="openModal('cesPointsSystem')"><i class="fa fa-eye" aria-hidden="true" style="margin-right: 4px"></i>View CES Points System</button>
                            <button class="green-button" style="margin-right: auto; margin-left: 0; display: flex" onclick="viewPDF('print_student_ces.php?pageid=PrintCESPoints&user_id=<?php echo $user_id; ?>')">Export Table to PDF</button>
                        </div>
                    </h1>
                    <div class="split-con">
                        <div style="display: flex; width: 100%;">
                            <div class="search-column" style="margin-right: 35px">
                                <label for="search-bar" style="margin-right: 3px; color: black">Search:</label>
                                <input type="text" name="search-bar" placeholder="Search Table" class="search-bar" onkeyup="searchCESTable()">
                            </div>
                            <div class="show-hide-buttons-desktop" style="margin-top: 22px; align-self: center">
                                <button class="green-button" onclick="openModal('cesPointsSystem')"><i class="fa fa-eye" aria-hidden="true" style="margin-right: 4px"></i>View CES Points System</button>
                                <button class="green-button" style="margin-right: auto; margin-left: 0; display: flex" onclick="viewPDF('print_student_ces.php?pageid=PrintCESPoints&user_id=<?php echo $user_id; ?>')">Export Table to PDF</button>
                            </div>
                        </div>
                    </div>
                    <div class="table-container" style="border-radius: 0">
                        <?php include('error_message.php'); ?>
                        <p style="font-size: 14px; color: #333333; font-weight: bold; padding: 10px; text-align: center; background: #f2f2f2">My Submissions</p>
                        <table id="userSubmissionsTable" class="cust" style="width: 100%;">
                            <thead>
                                <tr>
                                    <th onclick="sortTable('userSubmissionsTable', 0)">Event Name</th>
                                    <th onclick="sortTable('userSubmissionsTable', 1)">Event Venue</th>
                                    <th onclick="sortTable('userSubmissionsTable', 2)">Reflection</th>
                                    <th onclick="sortTable('userSubmissionsTable', 3)">Pre-Event Photo</th>
                                    <th onclick="sortTable('userSubmissionsTable', 4)">Mid-Event Photo</th>
                                    <th onclick="sortTable('userSubmissionsTable', 5)">Post-Event Photo</th>
                                    <th onclick="sortTable('userSubmissionsTable', 6)">Donation Receipt</th>
                                    <th onclick="sortTable('userSubmissionsTable', 7)">Date Submitted</th>
                                    <th onclick="sortTable('userSubmissionsTable', 8)">Date Registered</th>
                                    <th onclick="sortTable('userSubmissionsTable', 9)">Event Type</th>
                                    <th onclick="sortTable('userSubmissionsTable', 10)" style="text-align: center">Points</th>
                                    <th onclick="sortTable('userSubmissionsTable', 11)">Status</th>
                                </tr>
                            </thead>
                            <?php
                            include("db_connection.php");
                            $userType=$_SESSION['userType'];
                            $user_id=$_SESSION['user_id'];
                            if($_SESSION['userType']=="Student") {
                                if(mysqli_connect_errno()) {
                                    echo mysqli_connect_error();
                                    exit();
                                } else {
                                    $selectQuery = "SELECT S.file_id, S.file_desc, S.file_details, S.file_attached, S.file_attachedA, 
                                                S.file_attachedB, S.file_attachedC, S.file_donation_receipt, S.date_posted, 
                                                S.dateregistered, U.firstName, U.lastName, S.Points, S.rateby_id, 
                                                S.isApproved, S.isDiscipline, E.isDonation
                                        FROM tblsubmission S 
                                        LEFT JOIN tblusers U ON S.uid = U.user_id
                                        LEFT JOIN tblevent E ON S.event_id = E.event_id
                                        WHERE U.user_id = $user_id 
                                        ORDER BY S.dateregistered DESC";
                                    $result = mysqli_query($conn,$selectQuery);
                                    if(mysqli_num_rows($result) > 0) {
                                    } else {
                                        $error[] = "No Record found";
                                    }
                                }
                            }
                            else {
                            if(mysqli_connect_errno()) {
                                echo mysqli_connect_error();
                                exit();
                            } else {
                                $selectQuery = "SELECT S.file_id, S.file_desc, S.file_details, S.file_attached, S.file_attachedA, 
                                            S.file_attachedB, S.file_attachedC, S.file_donation_receipt, S.date_posted, 
                                            S.dateregistered, U.firstName, U.lastName, S.Points, S.rateby_id, 
                                            S.isApproved, S.isDiscipline, E.isDonation
                                    FROM tblsubmission S 
                                    LEFT JOIN tblusers U ON S.uid = U.user_id
                                    LEFT JOIN tblevent E ON S.event_id = E.event_id
                                    WHERE U.user_id = $user_id 
                                    ORDER BY S.dateregistered DESC";
                                $result = mysqli_query($conn,$selectQuery);
                                if(!$result) {
                                    die(mysqli_error($conn));
                                }

                                if(mysqli_num_rows($result) > 0) {
                                } else {
                                    $error[] = "No Record found";
                                }
                            }
                            }
                            ?>
                            <?php
                            $dir = "uploads/" . $id_num . "/";
                            while($row = mysqli_fetch_assoc($result)){
                                echo '<tbody><tr>';
                                echo '<td>'.$row['file_desc'].'</td>';
                                echo '<td>'.$row['file_details'].'</td>';
                                if ($row['isDonation'] == 1) {
                                    // If isDonation is 1, only display file_donation_receipt
                                    echo '<td>---</td>';
                                    echo '<td>---</td>';
                                    echo '<td>---</td>';
                                    echo '<td>---</td>';
                                    if($row['file_donation_receipt'] === "" || $row['file_donation_receipt'] === null) {
                                        echo '<td style="color: crimson">Not submitted</td>';
                                    } else {
                                        echo '<td><button class="no-style-button" onclick="viewPDF(\''.$dir.$row['file_donation_receipt'].'\')" style="color: black">View File</button></td>';
                                    }
                                } else {
                                    // If isDonation is 0, display other files as is
                                    if($row['file_attached'] === "") {
                                        echo '<td style="color: crimson">Not submitted</td>';
                                    } else {
                                        echo '<td><button class="no-style-button" onclick="viewPDF(\''.$dir.$row['file_attached'].'\')" style="color: black">View File</button></td>';
                                    }
                                    if($row['file_attachedA'] === "") {
                                        echo '<td style="color: crimson">Not submitted</td>';
                                    } else {
                                        echo '<td><button class="no-style-button" onclick="viewPDF(\''.$dir.$row['file_attachedA'].'\')" style="color: black">View File</button></td>';
                                    }
                                    if($row['file_attachedB'] === "") {
                                        echo '<td style="color: crimson">Not submitted</td>';
                                    } else {
                                        echo '<td><button class="no-style-button" onclick="viewPDF(\''.$dir.$row['file_attachedB'].'\')" style="color: black">View File</button></td>';
                                    }
                                    if($row['file_attachedC'] === "") {
                                        echo '<td style="color: crimson">Not submitted</td>';
                                    } else {
                                        echo '<td><button class="no-style-button" onclick="viewPDF(\''.$dir.$row['file_attachedC'].'\')" style="color: black">View File</button></td>';
                                    }
                                    echo '<td>---</td>'; // file_donation_receipt not needed
                                }
                                echo '<td style="color: '.($row['date_posted'] !== '0000-00-00 00:00:00' ? 'black' : 'crimson').'">';
                                echo ($row['date_posted'] !== '0000-00-00 00:00:00' ? date("F j, Y-h:i A", strtotime($row['date_posted'])) : 'Not submitted');
                                echo '</td>';
                                echo '<td>' . date("F j, Y-h:i A", strtotime($row['dateregistered'])) . '</td>';
                                if ($row['isDiscipline'] == 1 && ($row['isDonation'] == 0 || $row['isDonation'] == null)) {
                                    echo '<td>Disciplined-based</td>';
                                } else if (($row['isDiscipline'] == 0 || $row['isDiscipline'] == null) && ($row['isDonation'] == 0 || $row['isDonation'] == null)) {
                                    echo '<td>Non-Disciplined-based</td>';
                                } else if (($row['isDiscipline'] == 0 || $row['isDiscipline'] == null) && ($row['isDonation'] == 1)) {
                                    echo '<td>Non-Disciplined-based</td>';
                                }
                                echo '<td style="text-align: center">'.$row['Points'].'</td>';
                                $isApproved = $row['isApproved'];
                                $textColor = ($isApproved == 'For Approval') ? 'crimson' : 'black';
                                echo '<td style="color: ' . $textColor . ';">' . $isApproved . '</td>';
                                // echo '<td>'.$row['isApproved'].'</td>';
                                echo '</tr></tbody>';
                            }?>
                        </table>
                    </div>
                    
                </div>
            </div>
        </div>
    </div>
    <!-- View CES Points System Modal -->
    <div id="cesPointsSystemModal" class="modal">
        <div class="modal-content" style="max-width: 550px; max-height: auto; overflow: auto; padding: 15px">
            <p>CES Points System</p>
            <p style="font-size: 14px; color: #6E6E6E;">The current CES Points System as of 2024</p>
            <br>
            <button class="green-button" onclick="exportAndCloseModal('print_ces_points.php?pageid=PrintCESPoints', 'cesPointsSystem')" style="margin-right: auto; margin-left: 0; display: flex">
                <i class="fa fa-print" style="margin-right: 4px" aria-hidden="true"></i> Export as PDF
            </button>
            <br>
            <div class="table-container-psystem" style="max-height: 400px; overflow: auto">
                    <!-- Role Table -->
                    <table id="customers" class="cust">
                        <tr>
                            <th style="text-align: center">Seq.</th>
                            <th>Role</th>
                            <th style="text-align: center">Points</th>
                        </tr>

                        <?php
                        $selectQuery = "SELECT * FROM tblroles";
                        $result = mysqli_query($conn, $selectQuery);
                        
                        if ($result && mysqli_num_rows($result) > 0) {
                            while ($row = mysqli_fetch_assoc($result)) {
                                echo '<tr>';
                                echo '<td style="text-align: center">' . $row['role_id'] . '</td>';
                                echo '<td>' . $row['role'] . '</td>';
                                echo '<td style="text-align: center">' . $row['points'] . '</td>';
                                echo '</tr>';
                            }
                        } else {
                            echo '<tr><td colspan="3">No Record found</td></tr>';
                        }
                        ?>
                    </table>

                    <!-- Beneficiaries Table -->
                    <table id="customers" class="cust">
                        <tr>
                            <th style="text-align: center">Seq.</th>
                            <th>Beneficiaries</th>
                            <th style="text-align: center">Points</th>
                        </tr>

                        <?php
                        $selectQuery = "SELECT * FROM tblevent_ben";
                        $result = mysqli_query($conn, $selectQuery);
                        
                        if ($result && mysqli_num_rows($result) > 0) {
                            while ($row = mysqli_fetch_assoc($result)) {
                                echo '<tr>';
                                echo '<td style="text-align: center">' . $row['ben_id'] . '</td>';
                                echo '<td>' . $row['ben'] . '</td>';
                                echo '<td style="text-align: center">' . $row['ben_points'] . '</td>';
                                echo '</tr>';
                            }
                        } else {
                            echo '<tr><td colspan="3">No Record found</td></tr>';
                        }
                        ?>
                    </table>

                    <!-- Approach Table -->
                    <table id="customers" class="cust">
                        <tr>
                            <th style="text-align: center">Seq.</th>
                            <th>Approach</th>
                            <th style="text-align: center">Points</th>
                        </tr>

                        <?php
                        $selectQuery = "SELECT * FROM tblevent_app";
                        $result = mysqli_query($conn, $selectQuery);
                        
                        if ($result && mysqli_num_rows($result) > 0) {
                            while ($row = mysqli_fetch_assoc($result)) {
                                echo '<tr>';
                                echo '<td style="text-align: center">' . $row['app_id'] . '</td>';
                                echo '<td>' . $row['app'] . '</td>';
                                echo '<td style="text-align: center">' . $row['app_points'] . '</td>';
                                echo '</tr>';
                            }
                        } else {
                            echo '<tr><td colspan="3">No Record found</td></tr>';
                        }
                        ?>
                    </table>

                    <!-- Scope Table -->
                    <table id="customers" class="cust">
                        <tr>
                            <th style="text-align: center">Seq.</th>
                            <th>Scope</th>
                            <th style="text-align: center">Points</th>
                        </tr>

                        <?php
                        $selectQuery = "SELECT * FROM tblevent_scope";
                        $result = mysqli_query($conn, $selectQuery);
                        
                        if ($result && mysqli_num_rows($result) > 0) {
                            while ($row = mysqli_fetch_assoc($result)) {
                                echo '<tr>';
                                echo '<td style="text-align: center">' . $row['scope_id'] . '</td>';
                                echo '<td>' . $row['scope'] . '</td>';
                                echo '<td style="text-align: center">' . $row['scope_points'] . '</td>';
                                echo '</tr>';
                            }
                        } else {
                            echo '<tr><td colspan="3">No Record found</td></tr>';
                        }
                        ?>
                    </table>

                    <!-- Nature of the Event Table -->
                    <table id="customers" class="cust">
                        <tr>
                            <th style="text-align: center">Seq.</th>
                            <th>Nature of the Event</th>
                            <th style="text-align: center">Points</th>
                        </tr>

                        <?php
                        $selectQuery = "SELECT * FROM tblevent_nat";
                        $result = mysqli_query($conn, $selectQuery);
                        
                        if ($result && mysqli_num_rows($result) > 0) {
                            while ($row = mysqli_fetch_assoc($result)) {
                                echo '<tr>';
                                echo '<td style="text-align: center">' . $row['nat_id'] . '</td>';
                                echo '<td>' . $row['nat'] . '</td>';
                                echo '<td style="text-align: center">' . $row['nat_points'] . '</td>';
                                echo '</tr>';
                            }
                        } else {
                            echo '<tr><td colspan="3">No Record found</td></tr>';
                        }
                        ?>
                    </table>
                </div>
            <br>
            <div style="align-items: right; text-align: right; right: 0">
                <button class="cancel-button" onclick="closeModal('cesPointsSystem')">Close</button>
            </div>
        </div>
    </div>
    <?php include('create_pdfviewer.php'); ?>
</body>
<script>
    function exportAndCloseModal(pdfUrl, modalId) {
        viewPDF(pdfUrl);
        closeModal(modalId);
    }

    function sortTable(tableId, n) {
        var table, rows, switching, i, x, y, shouldSwitch, dir, switchcount = 0;
        table = document.getElementById(tableId);
        switching = true;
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
                
                // Convert to numbers for numerical columns (4, 5, 6, 7 are the point columns)
                if (n == 10) {
                    var xValue = parseFloat(x.innerHTML) || 0;
                    var yValue = parseFloat(y.innerHTML) || 0;
                    
                    if (dir === "asc") {
                        if (xValue > yValue) {
                            shouldSwitch = true;
                            break;
                        }
                    } else if (dir === "desc") {
                        if (xValue < yValue) {
                            shouldSwitch = true;
                            break;
                        }
                    }
                } else {
                    // Original string comparison for other columns
                    if (dir === "asc") {
                        if (x.innerHTML.toLowerCase() > y.innerHTML.toLowerCase()) {
                            shouldSwitch = true;
                            break;
                        }
                    } else if (dir === "desc") {
                        if (x.innerHTML.toLowerCase() < y.innerHTML.toLowerCase()) {
                            shouldSwitch = true;
                            break;
                        }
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

    function searchCESTable() {
        var input, filter, table, tr, td, i, txtValue;
        input = document.getElementsByClassName("search-bar")[0];
        filter = input.value.toUpperCase();
        table = document.getElementById("userSubmissionsTable");
        tr = table.getElementsByTagName("tr");
        for (i = 0; i < tr.length; i++) {
            td = tr[i].getElementsByTagName("td");
            for (var j = 0; j < td.length; j++) {
                if (td[j]) {
                    txtValue = td[j].textContent || td[j].innerText;
                    if (txtValue.toUpperCase().indexOf(filter) > -1) {
                        tr[i].style.display = "";
                        break;
                    } else {
                        tr[i].style.display = "none";
                    }
                }
            }
        }
    }

    function openModal(modalId) {
        var modal = document.getElementById(modalId + 'Modal');
        modal.style.display = 'flex';
    }

    function closeModal(modalId) {
        var modal = document.getElementById(modalId + 'Modal');
        modal.style.display = 'none';
    }


</script>

</html>