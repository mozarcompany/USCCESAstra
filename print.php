<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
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
        .cust {
            width: 100%;
            border-collapse: collapse;
        }

        .cust th, .cust td {
            border: 1px solid #ddd; 
            padding: 8px;
            text-align: left;
        }

        .cust th {
            background-color: #f2f2f2; /* Header background color */
            color: #333; /* Header text color */
        }
    </style>
</head>
<body>
    <br><br><br>
        <!-- Role Table -->
        <table id="customers" class="cust">
            <tr>
                <th style="text-align: center; background-color: #f2f2f2; font-weight: bolder">Role</th>
                <th style="text-align: center; background-color: #f2f2f2; font-weight: bolder">Points</th>
            </tr>
            <?php
            $selectQuery = "SELECT * FROM tblroles ORDER BY points ASC";
            $result = mysqli_query($conn, $selectQuery);
            
            if ($result && mysqli_num_rows($result) > 0) {
                while ($row = mysqli_fetch_assoc($result)) {
                    echo '<tr>';
                    echo '<td>' . $row['role'] . '</td>';
                    echo '<td style="text-align: center">' . $row['points'] . '</td>';
                    echo '</tr>';
                }
            } else {
                echo '<tr><td colspan="3">No Record found</td></tr>';
            }
            ?>
        </table>
        <br><br>
        <!-- Beneficiaries Table -->
        <table id="customers" class="cust">
            <tr>
                <th style="text-align: center; background-color: #f2f2f2; font-weight: bolder">Beneficiaries</th>
                <th style="text-align: center; background-color: #f2f2f2; font-weight: bolder">Points</th>
            </tr>
            <?php
            $selectQuery = "SELECT * FROM tblevent_ben ORDER BY ben_points ASC";
            $result = mysqli_query($conn, $selectQuery);
            
            if ($result && mysqli_num_rows($result) > 0) {
                while ($row = mysqli_fetch_assoc($result)) {
                    echo '<tr>';
                    echo '<td>' . $row['ben'] . '</td>';
                    echo '<td style="text-align: center">' . $row['ben_points'] . '</td>';
                    echo '</tr>';
                }
            } else {
                echo '<tr><td colspan="3">No Record found</td></tr>';
            }
            ?>
        </table>
        <br><br>
        <!-- Approach Table -->
        <table id="customers" class="cust">
            <tr>
                <th style="text-align: center; background-color: #f2f2f2; font-weight: bolder">Approach</th>
                <th style="text-align: center; background-color: #f2f2f2; font-weight: bolder">Points</th>
            </tr>
            <?php
            $selectQuery = "SELECT * FROM tblevent_app ORDER BY app_points ASC";
            $result = mysqli_query($conn, $selectQuery);
            
            if ($result && mysqli_num_rows($result) > 0) {
                while ($row = mysqli_fetch_assoc($result)) {
                    echo '<tr>';
                    echo '<td>' . $row['app'] . '</td>';
                    echo '<td style="text-align: center">' . $row['app_points'] . '</td>';
                    echo '</tr>';
                }
            } else {
                echo '<tr><td colspan="3">No Record found</td></tr>';
            }
            ?>
        </table>
        <br><br>
        <!-- Scope Table -->
        <table id="customers" class="cust">
            <tr>
                <th style="text-align: center; background-color: #f2f2f2; font-weight: bolder">Scope</th>
                <th style="text-align: center; background-color: #f2f2f2; font-weight: bolder">Points</th>
            </tr>
            <?php
            $selectQuery = "SELECT * FROM tblevent_scope ORDER BY scope_points ASC";
            $result = mysqli_query($conn, $selectQuery);
            
            if ($result && mysqli_num_rows($result) > 0) {
                while ($row = mysqli_fetch_assoc($result)) {
                    echo '<tr>';
                    echo '<td>' . $row['scope'] . '</td>';
                    echo '<td style="text-align: center">' . $row['scope_points'] . '</td>';
                    echo '</tr>';
                }
            } else {
                echo '<tr><td colspan="3">No Record found</td></tr>';
            }
            ?>
        </table>
        <br><br>
        <!-- Nature of the Event Table -->
        <table id="customers" class="cust">
            <tr>
                <th style="text-align: center; background-color: #f2f2f2; font-weight: bolder">Nature of the Event</th>
                <th style="text-align: center; background-color: #f2f2f2; font-weight: bolder">Points</th>
            </tr>
            <?php
            $selectQuery = "SELECT * FROM tblevent_nat ORDER BY nat_points ASC";
            $result = mysqli_query($conn, $selectQuery);
            
            if ($result && mysqli_num_rows($result) > 0) {
                while ($row = mysqli_fetch_assoc($result)) {
                    echo '<tr>';
                    echo '<td>' . $row['nat'] . '</td>';
                    echo '<td style="text-align: center">' . $row['nat_points'] . '</td>';
                    echo '</tr>';
                }
            } else {
                echo '<tr><td colspan="3">No Record found</td></tr>';
            }
            ?>
        </table>
        <br><br>
        <p style="text-align: center">Note: <b>Student's CES Points = 50% (Role + Beneficiaries + Approach + Scope + Nature of the event) + 50% (Number of Hours)</b></p>
</body>
</html>
