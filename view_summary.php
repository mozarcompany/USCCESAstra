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
    <title>Summary</title>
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
                    <div style="display: flex">
                        <h1 class="content-title-no-background" style="color: black"><i class="fa fa-file" style="padding-right: 5px"></i>Summary</h1>
                    </div>
                    <div class="split-con">
                        <div class="search-column" style="margin-left: 10px;" >
                            <label for="search-bar" style="margin-right: 3px; color: black">Search:</label>
                            <input type="text" name="search-bar" placeholder="Search table" class="search-bar" onkeyup="searchTable()">
                        </div>
                    </div>
                    <div class="table-container" style="overflow: auto">
                        <table id="summaryTable" class="cust">
                            <thead>
                            <tr> 
                                <th style="text-align: center" onclick="sortTable('summaryTable', 0)">ID Number</th>
                                <th style="text-align: center" onclick="sortTable('summaryTable', 1)">Name</th>
                                <th style="text-align: center" onclick="sortTable('summaryTable', 2)">Course</th>
                                <th style="text-align: center" onclick="sortTable('summaryTable', 3)">Year Level</th>
                                <th style="text-align: center" onclick="sortTable('summaryTable', 4)">Disciplined Points</th>
                                <th style="text-align: center" onclick="sortTable('summaryTable', 5)">Non Disciplined Points</th>
                                <th style="text-align: center" onclick="sortTable('summaryTable', 6)">Accumulated CES Points</th>
                                <th style="text-align: center" onclick="sortTable('summaryTable', 7)">Lacking CES Points</th>
                                <th style="text-align: center" onclick="sortTable('summaryTable', 8)">Status</th>
                                <th style="text-align: center">Actions</th>
                            </tr>
                            </thead>

                            <?php
                            if(mysqli_connect_errno()){
                                echo mysqli_connect_error();
                                exit();
                            } else {
                                    if ($_SESSION['userType'] == "CES Representative" || $_SESSION['userType'] == "Faculty") {
                                        // Filter by CES Representative's or Faculty's course
                                        $selectQuery = "SELECT 
                                                            S.uid, 
                                                            U.firstName, 
                                                            U.lastName, 
                                                            U.idnum AS id_num,
                                                            U.course,
                                                            U.yr,
                                                            IFNULL(SUM(CASE WHEN E.isDiscipline = 1 THEN S.Points ELSE 0 END), 0) AS disciplined_points,
                                                            IFNULL(SUM(CASE WHEN E.isDiscipline = 0 OR E.isDiscipline IS NULL THEN S.Points ELSE 0 END), 0) AS non_disciplined_points,
                                                            IFNULL(SUM(S.Points), 0) AS total_points
                                                        FROM 
                                                            tblsubmission S
                                                        LEFT JOIN 
                                                            tblusers U ON S.uid = U.user_id
                                                        LEFT JOIN 
                                                            tblroles R ON S.Roles = R.role_id
                                                        LEFT JOIN
                                                            tblevent E ON S.event_id = E.event_id
                                                        WHERE 
                                                            U.course = (SELECT course FROM tblusers WHERE user_id = {$_SESSION['user_id']})
                                                        GROUP BY 
                                                            S.uid, U.firstName, U.lastName, U.idnum, U.course
                                                        ORDER BY 
                                                            U.lastName ASC";
                                    } elseif ($_SESSION['userType'] == "CES Coordinator") {
                                        // Similar modification for CES Coordinator query
                                        $selectQuery = "SELECT 
                                                            S.uid, 
                                                            U.firstName, 
                                                            U.lastName, 
                                                            U.idnum AS id_num,
                                                            U.course,
                                                            U.yr,
                                                            IFNULL(SUM(CASE WHEN E.isDiscipline = 1 THEN S.Points ELSE 0 END), 0) AS disciplined_points,
                                                            IFNULL(SUM(CASE WHEN E.isDiscipline = 0 OR E.isDiscipline IS NULL THEN S.Points ELSE 0 END), 0) AS non_disciplined_points,
                                                            IFNULL(SUM(S.Points), 0) AS total_points
                                                        FROM 
                                                            tblsubmission S
                                                        LEFT JOIN 
                                                            tblusers U ON S.uid = U.user_id
                                                        LEFT JOIN 
                                                            tblroles R ON S.Roles = R.role_id
                                                        LEFT JOIN
                                                            tblevent E ON S.event_id = E.event_id
                                                        GROUP BY 
                                                            S.uid, U.firstName, U.lastName, U.idnum, U.course
                                                        ORDER BY 
                                                            U.lastName ASC";
                                    }
                                
                                    $result = mysqli_query($conn, $selectQuery);
                                
                                    if (!$result) {
                                        die(mysqli_error($conn));
                                    }
                                
                                    if (mysqli_num_rows($result) > 0) {
                                        while ($row = mysqli_fetch_assoc($result)) {
                                            if (!empty($row['firstName']) && !empty($row['lastName'])) {
                                                echo '<tbody><tr>';
                                                echo '<td style="text-align: center">' . $row["id_num"] . '</td>';
                                                echo '<td>' . $row['lastName'] . ", " . $row['firstName'] . '</td>';
                                                echo '<td>' . $row['course'] . '</td>';
                                                echo '<td>' . $row['yr'] . '</td>';
                                                echo '<td style="text-align: center">' . $row['disciplined_points'] . '</td>';
                                                echo '<td style="text-align: center">' . $row['non_disciplined_points'] . '</td>';
                                                echo '<td style="text-align: center">' . $row['total_points'] . '</td>';
                                                if ((60 - $row['total_points']) <= 0) {
                                                    echo '<td style="text-align: center">0.00</td>';
                                                } else {
                                                    echo '<td style="text-align: center">' . number_format(60 - $row['total_points'], 2) . '</td>';
                                                }
                                                
                                                if ($row['total_points'] >= 60){
                                                    echo '<td style="text-align: center; color: green"><p style="background: #334b35; font-weight: bold; font-size: 10px; color: white; border-radius: 10px; padding: 5px">Cleared</p></td>';
                                                }
                                                else{
                                                    echo '<td style="text-align: center; color: red"><p style="background: crimson; font-weight: bold; font-size: 10px; color: white; border-radius: 10px; padding: 5px">Not Cleared</p></td>';
                                                }
                                                echo '<td style="text-align: center;">';
                                                echo '<button class="green-button" onclick="window.location.href=\'view_submission_details.php?user_id=' . $row["uid"] . '\'">Details</button>';
                                                echo '</td>';
                                                echo '</tr></tbody>';
                                            }
                                        }
                                    } else {
                                        echo '<tr><td colspan="5">No Records Found</td></tr>';
                                    }
                                }
                            ?>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php include('create_pdfviewer.php'); ?>
</body>
<script>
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
                if (n >= 4 && n <= 7) {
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

    function searchTable() {
        var input = document.getElementsByClassName("search-bar")[0];
        var filter = input.value.toUpperCase();
        var table = document.getElementById("summaryTable");
        var tr = table.getElementsByTagName("tr");

        // Start from index 1 to skip the header row
        for (var i = 1; i < tr.length; i++) {
            var found = false;
            var td = tr[i].getElementsByTagName("td");
            
            // Check all columns
            for (var j = 0; j < td.length - 1; j++) { // -1 to skip the Actions column
                var cell = td[j];
                if (cell) {
                    var txtValue = cell.textContent || cell.innerText;
                    if (txtValue.toUpperCase().indexOf(filter) > -1) {
                        found = true;
                        break;
                    }
                }
            }
            
            tr[i].style.display = found ? "" : "none";
        }
    }

    function closeModal(modalId) {
        var modal = document.getElementById(modalId + 'Modal');
        modal.style.display = 'none';
    }
</script>
</html>