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

$selectFormulaTable = "SELECT * FROM tblformula";
$result = $conn->query($selectFormulaTable);

$result->num_rows;
$formula = $result->fetch_assoc(); // Fetching the first row for demonstration
$formula_id = $formula['formula_id']; // Storing the formula_id in a variable
$formula_text = $formula['formula_text'];

// Function to replace SQL queries with placeholders for display
function replaceSqlWithPlaceholders($formula_text) {
    // Define mappings for SQL queries and their corresponding placeholders
    $sqlToPlaceholder = [
        "SELECT Role FROM tblevent WHERE event_id = \$event_id" => 'Role ',
        "SELECT beneficiary FROM tblevent WHERE event_id = \$event_id" => 'Beneficiary ',
        "SELECT approach FROM tblevent WHERE event_id = \$event_id" => 'Approach ',
        "SELECT scope FROM tblevent WHERE event_id = \$event_id" => 'Scope ',
        "SELECT nature_of_event FROM tblevent WHERE event_id = \$event_id" => 'Nature_of_Event ',
        "SELECT no_of_hrs FROM tblevent WHERE event_id = \$event_id" => 'Number_of_Hours ',
    ];

    // Replace each SQL query with its placeholder
    foreach ($sqlToPlaceholder as $sql => $placeholder) {
        $formula_text = str_replace($sql, $placeholder, $formula_text);
    }

    return $formula_text;
}

$display_formula_text = replaceSqlWithPlaceholders($formula_text);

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
    <title>Points System</title>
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
                <div class="form-wrapper">
                    <h1 class="content-title-no-background" style="color: black"><i class="fa fa-clipboard" style="padding-right: 5px"></i>Points System</h1>
                    <button class="green-button"><a href="print_ces_points.php?pageid=PrintCESPoints" style="text-decoration: none; color: white"><i class="fa fa-print" aria-hidden="true"></i> Export as PDF</a></button>
                    <?php 
                        if ($userType == "CES Coordinator") {
                            echo '<button class="green-button" onclick="window.location.href=\'change_formula_form.php?formula_id=' . $formula_id . '\'"><i class="fa fa-pencil" aria-hidden="true"></i> Change Formula</button>';
                        }
                    ?>
                    <br>
                    <br>
                    <div style="text-align: center">
                        <!-- <h4> Formula:
                            <span style="background-color: yellow; font-size: 16px;">Student's CES Points = 50% (Role + Beneficiaries + Approach + Scope + Nature of the event) + 50% (Number of Hours)</span>
                        </h4> -->
                        <h4> Formula: 
                            <span style="background-color: yellow; font-size: 16px;">Student's CES Points = <?php echo $display_formula_text; ?></span>
                        </h4>
                    </div>
                    <br>
                    <?php if (isset($error_message)) : ?>
                    <div class="error-msg"><?php echo $error_message; ?></div>
                    <?php elseif (isset($success_message)) : ?>
                        <div class="success-msg"><?php echo $success_message; ?></div>
                    <?php endif; ?>
                    <div class="table-container-psystem">
                        <!-- Role Table -->
                        <table id="customers" class="cust">
                            <tr>
                                <th style="text-align: center; display: none">Seq.</th>
                                <th>Role</th>
                                <th style="text-align: center">Points</th>
                                <?php 
                                    if ($userType == "CES Coordinator")
                                        echo '<th style="text-align: center">Actions</th>';
                                ?>
                            </tr>
                            <?php
                            $selectQuery = "SELECT * FROM tblroles ORDER BY points ASC";
                            $result = mysqli_query($conn, $selectQuery);
                            
                            if ($result && mysqli_num_rows($result) > 0) {
                                while ($row = mysqli_fetch_assoc($result)) {
                                    echo '<tr>';
                                    echo '<td style="text-align: center; display: none">' . $row['role_id'] . '</td>';
                                    echo '<td>' . $row['role'] . '</td>';
                                    echo '<td style="text-align: center">' . $row['points'] . '</td>';
                                    if ($userType == "CES Coordinator"){
                                        echo '<td style="text-align: center">';
                                        echo '<button class="green-button" onclick="openUpdateRoleModal(' . $row['role_id'] . ', ' . htmlspecialchars(json_encode($row['role']), ENT_QUOTES, 'UTF-8') . ', ' . $row['points'] . ')">Update</button>';
                                        echo '<button class="red-button" onclick="openDeleteRoleModal(' . $row['role_id'] . ', ' . htmlspecialchars(json_encode($row['role']), ENT_QUOTES, 'UTF-8') . ', ' . $row['points'] . ')">Delete</button>';
                                        echo '</td>';
                                    }
                                    echo '</tr>';
                                }
                            } else {
                                echo '<tr><td colspan="3">No Record found</td></tr>';
                            }
                            ?>
                            <?php
                                if ($userType == "CES Coordinator") {
                                    echo '<tr>';
                                    echo '<th colspan = "4" style="text-align: center"><button class="green-button" onclick="openAddNewRoleModal()"><i class="fa fa-plus" aria-hidden="true"></i> Add New Role</button></th>';
                                    echo '</tr>';
                                }
                            ?>
                        </table>

                        <!-- Beneficiaries Table -->
                        <table id="customers" class="cust">
                            <tr>
                                <th style="text-align: center; display: none">Seq.</th>
                                <th>Beneficiaries</th>
                                <th style="text-align: center">Points</th>
                                <?php 
                                    if ($userType == "CES Coordinator")
                                        echo '<th style="text-align: center">Actions</th>';
                                ?>
                            </tr>

                            <?php
                            $selectQuery = "SELECT * FROM tblevent_ben ORDER BY ben_points ASC";
                            $result = mysqli_query($conn, $selectQuery);
                            
                            if ($result && mysqli_num_rows($result) > 0) {
                                while ($row = mysqli_fetch_assoc($result)) {
                                    echo '<tr>';
                                    echo '<td style="text-align: center; display: none">' . $row['ben_id'] . '</td>';
                                    echo '<td>' . $row['ben'] . '</td>';
                                    echo '<td style="text-align: center">' . $row['ben_points'] . '</td>';
                                    if ($userType == "CES Coordinator"){
                                        echo '<td style="text-align: center">';
                                        echo '<button class="green-button" onclick="openUpdateBenModal(' . $row['ben_id'] . ', ' . htmlspecialchars(json_encode($row['ben']), ENT_QUOTES, 'UTF-8') . ', ' . $row['ben_points'] . ')">Update</button>';
                                        echo '<button class="red-button" onclick="openDeleteBenModal(' . $row['ben_id'] . ', ' . htmlspecialchars(json_encode($row['ben']), ENT_QUOTES, 'UTF-8') . ', ' . $row['ben_points'] . ')">Delete</button>';
                                        echo '</td>';
                                    }
                                    echo '</tr>';
                                }
                            } else {
                                echo '<tr><td colspan="3">No Record found</td></tr>';
                            }
                            ?>
                            <?php
                                if ($userType == "CES Coordinator") {
                                    echo '<tr>';
                                    echo '<th colspan = "4" style="text-align: center"><button class="green-button" onclick="openAddNewBenModal()"><i class="fa fa-plus" aria-hidden="true"></i> Add New Beneficiary</button></th>';
                                    echo '</tr>';
                                }
                            ?>
                        </table>

                        <!-- Approach Table -->
                        <table id="customers" class="cust">
                            <tr>
                                <th style="text-align: center; display: none">Seq.</th>
                                <th>Approach</th>
                                <th style="text-align: center">Points</th>
                                <?php 
                                    if ($userType == "CES Coordinator")
                                        echo '<th style="text-align: center">Actions</th>';
                                ?>
                            </tr>

                            <?php
                            $selectQuery = "SELECT * FROM tblevent_app ORDER BY app_points";
                            $result = mysqli_query($conn, $selectQuery);
                            
                            if ($result && mysqli_num_rows($result) > 0) {
                                while ($row = mysqli_fetch_assoc($result)) {
                                    echo '<tr>';
                                    echo '<td style="text-align: center; display: none">' . $row['app_id'] . '</td>';
                                    echo '<td>' . $row['app'] . '</td>';
                                    echo '<td style="text-align: center">' . $row['app_points'] . '</td>';
                                    if ($userType == "CES Coordinator"){
                                        echo '<td style="text-align: center">';
                                        echo '<button class="green-button" onclick="openUpdateAppModal(' . $row['app_id'] . ', ' . htmlspecialchars(json_encode($row['app']), ENT_QUOTES, 'UTF-8') . ', ' . $row['app_points'] . ')">Update</button>';
                                        echo '<button class="red-button" onclick="openDeleteAppModal(' . $row['app_id'] . ', ' . htmlspecialchars(json_encode($row['app']), ENT_QUOTES, 'UTF-8') . ', ' . $row['app_points'] . ')">Delete</button>';
                                        echo '</td>';
                                    }
                                    echo '</tr>';
                                }
                            } else {
                                echo '<tr><td colspan="3">No Record found</td></tr>';
                            }
                            ?>
                            <?php
                                if ($userType == "CES Coordinator") {
                                    echo '<tr>';
                                    echo '<th colspan = "4" style="text-align: center"><button class="green-button" onclick="openAddNewAppModal()"><i class="fa fa-plus" aria-hidden="true"></i> Add New Approach</button></th>';
                                    echo '</tr>';
                                }
                            ?>
                        </table>

                        <!-- Scope Table -->
                        <table id="customers" class="cust">
                            <tr>
                                <th style="text-align: center; display: none">Seq.</th>
                                <th>Scope</th>
                                <th style="text-align: center">Points</th>
                                <?php 
                                    if ($userType == "CES Coordinator")
                                        echo '<th style="text-align: center">Actions</th>';
                                ?>
                            </tr>

                            <?php
                            $selectQuery = "SELECT * FROM tblevent_scope ORDER BY scope_points";
                            $result = mysqli_query($conn, $selectQuery);
                            
                            if ($result && mysqli_num_rows($result) > 0) {
                                while ($row = mysqli_fetch_assoc($result)) {
                                    echo '<tr>';
                                    echo '<td style="text-align: center; display: none">' . $row['scope_id'] . '</td>';
                                    echo '<td>' . $row['scope'] . '</td>';
                                    echo '<td style="text-align: center">' . $row['scope_points'] . '</td>';
                                    if ($userType == "CES Coordinator"){
                                        echo '<td style="text-align: center">';
                                        echo '<button class="green-button" onclick="openUpdateScopeModal(' . $row['scope_id'] . ', ' . htmlspecialchars(json_encode($row['scope']), ENT_QUOTES, 'UTF-8') . ', ' . $row['scope_points'] . ')">Update</button>';
                                        echo '<button class="red-button" onclick="openDeleteScopeModal(' . $row['scope_id'] . ', ' . htmlspecialchars(json_encode($row['scope']), ENT_QUOTES, 'UTF-8') . ', ' . $row['scope_points'] . ')">Delete</button>';
                                        echo '</td>';
                                    }
                                    echo '</tr>';
                                }
                            } else {
                                echo '<tr><td colspan="3">No Record found</td></tr>';
                            }
                            ?>
                            <?php
                                if ($userType == "CES Coordinator") {
                                    echo '<tr>';
                                    echo '<th colspan = "4" style="text-align: center"><button class="green-button" onclick="openAddNewScopeModal()"><i class="fa fa-plus" aria-hidden="true"></i> Add New Scope</button></th>';
                                    echo '</tr>';
                                }
                            ?>
                        </table>

                        <!-- Nature of the Event Table -->
                        <table id="customers" class="cust">
                            <tr>
                                <th style="text-align: center; display: none">Seq.</th>
                                <th>Nature of the Event</th>
                                <th style="text-align: center">Points</th>
                                <?php 
                                    if ($userType == "CES Coordinator")
                                        echo '<th style="text-align: center">Actions</th>';
                                ?>
                            </tr>

                            <?php
                            $selectQuery = "SELECT * FROM tblevent_nat ORDER BY nat_points";
                            $result = mysqli_query($conn, $selectQuery);
                            
                            if ($result && mysqli_num_rows($result) > 0) {
                                while ($row = mysqli_fetch_assoc($result)) {
                                    echo '<tr>';
                                    echo '<td style="text-align: center; display: none">' . $row['nat_id'] . '</td>';
                                    echo '<td>' . $row['nat'] . '</td>';
                                    echo '<td style="text-align: center">' . $row['nat_points'] . '</td>';
                                    if ($userType == "CES Coordinator"){
                                        echo '<td style="text-align: center">';
                                        echo '<button class="green-button" onclick="openUpdateNatModal(' . $row['nat_id'] . ', ' . htmlspecialchars(json_encode($row['nat']), ENT_QUOTES, 'UTF-8') . ', ' . $row['nat_points'] . ')">Update</button>';
                                        echo '<button class="red-button" onclick="openDeleteNatModal(' . $row['nat_id'] . ', ' . htmlspecialchars(json_encode($row['nat']), ENT_QUOTES, 'UTF-8') . ', ' . $row['nat_points'] . ')">Delete</button>';
                                        echo '</td>';
                                    }
                                    echo '</tr>';
                                }
                            } else {
                                echo '<tr><td colspan="3">No Record found</td></tr>';
                            }
                            ?>
                            <?php
                                if ($userType == "CES Coordinator") {
                                    echo '<tr>';
                                    echo '<th colspan = "4" style="text-align: center"><button class="green-button" onclick="openAddNewNatModal()"><i class="fa fa-plus" aria-hidden="true"></i> Add New Nature of the Event</button></th>';
                                    echo '</tr>';
                                }
                            ?>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add New Role Modal -->
    <div id="addNewRoleModal" class="modal">
        <div class="modal-content" style="padding: 15px">
            <p id="addNewRoleText">Add New Role</p>
            <form action="add_new_role.php" method="POST" enctype="multipart/form-data" id="addNewRoleForm">
                <div class="floating-label-container">
                    <input type="text" id="role" name="role" style="padding-right: 10px; resize: none;" required placeholder=" " class="floating-label-input">
                    <label for="role" class="floating-label">Role</label>
                </div>
                <div class="floating-label-container">
                    <input type="number" id="points" name="points" style="padding-right: 10px; resize: none;" required placeholder=" " class="floating-label-input">
                    <label for="points" class="floating-label">Points</label>
                </div>
            </form>
            <br>
            <div style="align-items: right; text-align: right; right: 0">
                <button class="cancel-button" type="button" onclick="closeAddNewRoleModal()">Cancel</button>
                <button class="green-button" id="confirmAddRoleButton" onclick="addNewRoleSubmit()">Confirm</button>
            </div>
        </div>
    </div>

    <!-- Add New Beneficiary Modal -->
    <div id="addNewBenModal" class="modal">
        <div class="modal-content" style="padding: 15px">
            <p id="addNewBenText">Add New Beneficiary</p>
            <form action="add_new_ben.php" method="POST" enctype="multipart/form-data" id="addNewBenForm">
                <div class="floating-label-container">
                    <input type="text" id="ben" name="ben" style="padding-right: 10px; resize: none;" required placeholder=" " class="floating-label-input">
                    <label for="ben" class="floating-label">Beneficiary</label>
                </div>
                <div class="floating-label-container">
                    <input type="number" id="ben_points" name="ben_points" style="padding-right: 10px; resize: none;" required placeholder=" " class="floating-label-input">
                    <label for="ben_points" class="floating-label">Points</label>
                </div>
            </form>
            <br>
            <div style="align-items: right; text-align: right; right: 0">
                <button class="cancel-button" type="button" onclick="closeAddNewBenModal()">Cancel</button>
                <button class="green-button" id="confirmAddBenButton" onclick="addNewBenSubmit()">Confirm</button>
            </div>
        </div>
    </div>

    <!-- Add New Approach Modal -->
    <div id="addNewAppModal" class="modal">
        <div class="modal-content" style="padding: 15px">
            <p id="addNewAppText">Add New Approach</p>
            <form action="add_new_app.php" method="POST" enctype="multipart/form-data" id="addNewAppForm">
                <div class="floating-label-container">
                    <input type="text" id="app" name="app" style="padding-right: 10px; resize: none;" required placeholder=" " class="floating-label-input">
                    <label for="app" class="floating-label">Approach</label>
                </div>
                <div class="floating-label-container">
                    <input type="number" id="app_points" name="app_points" style="padding-right: 10px; resize: none;" required placeholder=" " class="floating-label-input">
                    <label for="app_points" class="floating-label">Points</label>
                </div>
            </form>
            <br>
            <div style="align-items: right; text-align: right; right: 0">
                <button class="cancel-button" type="button" onclick="closeAddNewAppModal()">Cancel</button>
                <button class="green-button" id="confirmAddAppButton" onclick="addNewAppSubmit()">Confirm</button>
            </div>
        </div>
    </div>
    
    <!-- Add New Scope Modal -->
    <div id="addNewScopeModal" class="modal">
        <div class="modal-content" style="padding: 15px">
            <p id="addNewScopeText">Add New Scope</p>
            <form action="add_new_scope.php" method="POST" enctype="multipart/form-data" id="addNewScopeForm">
                <div class="floating-label-container">
                    <input type="text" id="scope" name="scope" style="padding-right: 10px; resize: none;" required placeholder=" " class="floating-label-input">
                    <label for="scope" class="floating-label">Scope</label>
                </div>
                <div class="floating-label-container">
                    <input type="number" id="scope_points" name="scope_points" style="padding-right: 10px; resize: none;" required placeholder=" " class="floating-label-input">
                    <label for="scope_points" class="floating-label">Points</label>
                </div>
            </form>
            <br>
            <div style="align-items: right; text-align: right; right: 0">
                <button class="cancel-button" type="button" onclick="closeAddNewScopeModal()">Cancel</button>
                <button class="green-button" id="confirmAddScopeButton" onclick="addNewScopeSubmit()">Confirm</button>
            </div>
        </div>
    </div>

    <!-- Add New Nature of Event Modal -->
    <div id="addNewNatModal" class="modal">
        <div class="modal-content" style="padding: 15px">
            <p id="addNewNatText">Add New Nature of the Event</p>
            <form action="add_new_nat.php" method="POST" enctype="multipart/form-data" id="addNewNatForm">
                <div class="floating-label-container">
                    <input type="text" id="nat" name="nat" style="padding-right: 10px; resize: none;" required placeholder=" " class="floating-label-input">
                    <label for="nat" class="floating-label">Nature of the Event</label>
                </div>
                <div class="floating-label-container">
                    <input type="number" id="nat_points" name="nat_points" style="padding-right: 10px; resize: none;" required placeholder=" " class="floating-label-input">
                    <label for="nat_points" class="floating-label">Points</label>
                </div>
            </form>
            <br>
            <div style="align-items: right; text-align: right; right: 0">
                <button class="cancel-button" type="button" onclick="closeAddNewNatModal()">Cancel</button>
                <button class="green-button" id="confirmAddNatButton" onclick="addNewNatSubmit()">Confirm</button>
            </div>
        </div>
    </div>

    <!-- Update Role Modal -->
    <div id="updateRoleModal" class="modal">
        <div class="modal-content" style="padding: 15px">
            <p id="updateRoleText">Update Role</p>
            <form action="update_role.php" method="POST" enctype="multipart/form-data" id="updateRoleForm">
                <input type="hidden" id="updateRoleId" name="role_id">
                <div class="floating-label-container">
                    <input type="text" id="updateRole" name="role" style="padding-right: 10px; resize: none;" required placeholder=" " class="floating-label-input">
                    <label for="updateRole" class="floating-label">Role</label>
                </div>
                <div class="floating-label-container">
                    <input type="number" id="updatePoints" name="points" style="padding-right: 10px; resize: none;" required placeholder=" " class="floating-label-input">
                    <label for="updatePoints" class="floating-label">Points</label>
                </div>
            </form>
            <br>
            <div style="align-items: right; text-align: right; right: 0">
                <button class="cancel-button" type="button" onclick="closeUpdateRoleModal()">Cancel</button>
                <button class="green-button" id="confirmUpdateRoleButton" onclick="updateRoleSubmit()">Confirm</button>
            </div>
        </div>
    </div>

    <!-- Update Beneficiary Modal -->
    <div id="updateBenModal" class="modal">
        <div class="modal-content" style="padding: 15px">
            <p id="updateBenText">Update Beneficiary</p>
            <form action="update_ben.php" method="POST" enctype="multipart/form-data" id="updateBenForm">
                <input type="hidden" id="updateBenId" name="ben_id">
                <div class="floating-label-container">
                    <input type="text" id="updateBen" name="ben" style="padding-right: 10px; resize: none;" required placeholder=" " class="floating-label-input">
                    <label for="updateBen" class="floating-label">Beneficiary</label>
                </div>
                <div class="floating-label-container">
                    <input type="number" id="updateBenPoints" name="ben_points" style="padding-right: 10px; resize: none;" required placeholder=" " class="floating-label-input">
                    <label for="updateBenPoints" class="floating-label">Points</label>
                </div>
            </form>
            <br>
            <div style="align-items: right; text-align: right; right: 0">
                <button class="cancel-button" type="button" onclick="closeUpdateBenModal()">Cancel</button>
                <button class="green-button" id="confirmUpdateBenButton" onclick="updateBenSubmit()">Confirm</button>
            </div>
        </div>
    </div>

    <!-- Update Approach Modal -->
    <div id="updateAppModal" class="modal">
        <div class="modal-content" style="padding: 15px">
            <p id="updateAppText">Update Approach</p>
            <form action="update_app.php" method="POST" enctype="multipart/form-data" id="updateAppForm">
                <input type="hidden" id="updateAppId" name="app_id">
                <div class="floating-label-container">
                    <input type="text" id="updateApp" name="app" style="padding-right: 10px; resize: none;" required placeholder=" " class="floating-label-input">
                    <label for="updateApp" class="floating-label">Approach</label>
                </div>
                <div class="floating-label-container">
                    <input type="number" id="updateAppPoints" name="app_points" style="padding-right: 10px; resize: none;" required placeholder=" " class="floating-label-input">
                    <label for="updateAppPoints" class="floating-label">Points</label>
                </div>
            </form>
            <br>
            <div style="align-items: right; text-align: right; right: 0">
                <button class="cancel-button" type="button" onclick="closeUpdateAppModal()">Cancel</button>
                <button class="green-button" id="confirmUpdateAppButton" onclick="updateAppSubmit()">Confirm</button>
            </div>
        </div>
    </div>

    <!-- Update Scope Modal -->
    <div id="updateScopeModal" class="modal">
        <div class="modal-content" style="padding: 15px">
            <p id="updateScopeText">Update Scope</p>
            <form action="update_scope.php" method="POST" enctype="multipart/form-data" id="updateScopeForm">
                <input type="hidden" id="updateScopeId" name="scope_id">
                <div class="floating-label-container">
                    <input type="text" id="updateScope" name="scope" style="padding-right: 10px; resize: none;" required placeholder=" " class="floating-label-input">
                    <label for="updateScope" class="floating-label">Scope</label>
                </div>
                <div class="floating-label-container">
                    <input type="number" id="updateScopePoints" name="scope_points" style="padding-right: 10px; resize: none;" required placeholder=" " class="floating-label-input">
                    <label for="updateScopePoints" class="floating-label">Points</label>
                </div>
            </form>
            <br>
            <div style="align-items: right; text-align: right; right: 0">
                <button class="cancel-button" type="button" onclick="closeUpdateScopeModal()">Cancel</button>
                <button class="green-button" id="confirmUpdateScopeButton" onclick="updateScopeSubmit()">Confirm</button>
            </div>
        </div>
    </div>

    <!-- Update Nature of the Event Modal -->
    <div id="updateNatModal" class="modal">
        <div class="modal-content" style="padding: 15px">
            <p id="updateNatText">Update Nature of the Event</p>
            <form action="update_nat.php" method="POST" enctype="multipart/form-data" id="updateNatForm">
                <input type="hidden" id="updateNatId" name="nat_id">
                <div class="floating-label-container">
                    <input type="text" id="updateNat" name="nat" style="padding-right: 10px; resize: none;" required placeholder=" " class="floating-label-input">
                    <label for="updateNat" class="floating-label">Nature of the Event</label>
                </div>
                <div class="floating-label-container">
                    <input type="number" id="updateNatPoints" name="nat_points" style="padding-right: 10px; resize: none;" required placeholder=" " class="floating-label-input">
                    <label for="updateNatPoints" class="floating-label">Points</label>
                </div>
            </form>
            <br>
            <div style="align-items: right; text-align: right; right: 0">
                <button class="cancel-button" type="button" onclick="closeUpdateNatModal()">Cancel</button>
                <button class="green-button" id="confirmUpdateNatButton" onclick="updateNatSubmit()">Confirm</button>
            </div>
        </div>
    </div>

    <!-- Delete Role Modal -->
    <div id="deleteRoleModal" class="modal">
        <div class="modal-content" style="padding: 15px">
            <div class="red-bar-vertical">
                <h1 style="color: rgb(126, 11, 34); font-size: 50px"><i class="fa fa-trash" aria-hidden="true"></i></h1>
                <p id="deleteRoleText">Proceed to delete this role?</p>
                <br>
                <form action="delete_role.php" method="POST" enctype="multipart/form-data" id="deleteRoleForm">
                    <div style="height: 0; display: none">
                        <input type="hidden" id="deleteRoleId" style="display: none" name="role_id">
                        <input type="hidden" id="deleteRole" name="role" style="display: none" required placeholder=" " class="floating-label-input">
                        <input type="hidden" id="deletePoints" name="points" style="display: none" required placeholder=" " class="floating-label-input">
                    </div>
                </form>
                <div style="align-items: right; text-align: right; right: 0">
                    <button class="cancel-button" type="button" onclick="closeDeleteRoleModal()">Cancel</button>
                    <button class="red-button" id="confirmDeleteRoleButton" onclick="deleteRoleSubmit()">Yes, I want to delete</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Beneficiary Modal -->
    <div id="deleteBenModal" class="modal">
        <div class="modal-content" style="padding: 15px">
            <div class="red-bar-vertical">
                <h1 style="color: rgb(126, 11, 34); font-size: 50px"><i class="fa fa-trash" aria-hidden="true"></i></h1>
                <p id="deleteBenText">Proceed to delete this beneficiary?</p>
                <br>
                <form action="delete_ben.php" method="POST" enctype="multipart/form-data" id="deleteBenForm">
                    <div style="height: 0; display: none">
                        <input type="hidden" id="deleteBenId" style="display: none" name="ben_id">
                        <input type="hidden" id="deleteBen" name="ben" style="display: none" required placeholder=" " class="floating-label-input">
                        <input type="hidden" id="deleteBenPoints" name="points" style="display: none" required placeholder=" " class="floating-label-input">
                    </div>
                </form>
                <div style="align-items: right; text-align: right; right: 0">
                    <button class="cancel-button" type="button" onclick="closeDeleteBenModal()">Cancel</button>
                    <button class="red-button" id="confirmDeleteBenButton" onclick="deleteBenSubmit()">Yes, I want to delete</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Approach Modal -->
    <div id="deleteAppModal" class="modal">
        <div class="modal-content" style="padding: 15px">
            <div class="red-bar-vertical">
                <h1 style="color: rgb(126, 11, 34); font-size: 50px"><i class="fa fa-trash" aria-hidden="true"></i></h1>
                <p id="deleteAppText">Proceed to delete this approach?</p>
                <br>
                <form action="delete_app.php" method="POST" enctype="multipart/form-data" id="deleteAppForm">
                    <div style="height: 0; display: none">
                        <input type="hidden" id="deleteAppId" style="display: none" name="app_id">
                        <input type="hidden" id="deleteApp" name="app" style="display: none" required placeholder=" " class="floating-label-input">
                        <input type="hidden" id="deleteAppPoints" name="points" style="display: none" required placeholder=" " class="floating-label-input">
                    </div>
                </form>
                <div style="align-items: right; text-align: right; right: 0">
                    <button class="cancel-button" type="button" onclick="closeDeleteAppModal()">Cancel</button>
                    <button class="red-button" id="confirmDeleteAppButton" onclick="deleteAppSubmit()">Yes, I want to delete</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Scope Modal -->
    <div id="deleteScopeModal" class="modal">
        <div class="modal-content" style="padding: 15px">
            <div class="red-bar-vertical">
                <h1 style="color: rgb(126, 11, 34); font-size: 50px"><i class="fa fa-trash" aria-hidden="true"></i></h1>
                <p id="deleteScopeText">Proceed to delete this scope?</p>
                <br>
                <form action="delete_scope.php" method="POST" enctype="multipart/form-data" id="deleteScopeForm">
                    <div style="height: 0; display: none">
                        <input type="hidden" id="deleteScopeId" style="display: none" name="scope_id">
                        <input type="hidden" id="deleteScope" name="scope" style="display: none" required placeholder=" " class="floating-label-input">
                        <input type="hidden" id="deleteScopePoints" name="points" style="display: none" required placeholder=" " class="floating-label-input">
                    </div>
                </form>
                <div style="align-items: right; text-align: right; right: 0">
                    <button class="cancel-button" type="button" onclick="closeDeleteScopeModal()">Cancel</button>
                    <button class="red-button" id="confirmDeleteScopeButton" onclick="deleteScopeSubmit()">Yes, I want to delete</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Nature of the Event Modal -->
    <div id="deleteNatModal" class="modal">
        <div class="modal-content" style="padding: 15px">
            <div class="red-bar-vertical">
                <h1 style="color: rgb(126, 11, 34); font-size: 50px"><i class="fa fa-trash" aria-hidden="true"></i></h1>
                <p id="deleteNatText">Proceed to delete this nature of the event?</p>
                <br>
                <form action="delete_nat.php" method="POST" enctype="multipart/form-data" id="deleteNatForm">
                    <div style="height: 0; display: none">
                        <input type="hidden" id="deleteNatId" style="display: none" name="nat_id">
                        <input type="hidden" id="deleteNat" name="nat" style="display: none" required placeholder=" " class="floating-label-input">
                        <input type="hidden" id="deleteNatPoints" name="points" style="display: none" required placeholder=" " class="floating-label-input">
                    </div>
                </form>
                <div style="align-items: right; text-align: right; right: 0">
                    <button class="cancel-button" type="button" onclick="closeDeleteNatModal()">Cancel</button>
                    <button class="red-button" id="confirmDeleteNatButton" onclick="deleteNatSubmit()">Yes, I want to delete</button>
                </div>
            </div>
        </div>
    </div>
    
    <?php include('create_pdfviewer.php'); ?>

</body>
<script>
    // Add New Modals
    function openAddNewRoleModal() {
        document.getElementById("addNewRoleModal").style.display = "flex";
    }
    function openAddNewBenModal() {
        document.getElementById("addNewBenModal").style.display = "flex";
    }
    function openAddNewAppModal() {
        document.getElementById("addNewAppModal").style.display = "flex";
    }
    function openAddNewScopeModal() {
        document.getElementById("addNewScopeModal").style.display = "flex";
    }
    function openAddNewNatModal() {
        document.getElementById("addNewNatModal").style.display = "flex";
    }

    // Close Add New Modals
    function closeAddNewRoleModal() {
        document.getElementById("addNewRoleModal").style.display = "none";
    }
    function closeAddNewBenModal() {
        document.getElementById("addNewBenModal").style.display = "none";
    }
    function closeAddNewAppModal() {
        document.getElementById("addNewAppModal").style.display = "none";
    }
    function closeAddNewScopeModal() {
        document.getElementById("addNewScopeModal").style.display = "none";
    }
    function closeAddNewNatModal() {
        document.getElementById("addNewNatModal").style.display = "none";
    }

    // Submit New Modals
    function addNewRoleSubmit() {
        document.getElementById("addNewRoleForm").submit();
    }
    function addNewBenSubmit() {
        document.getElementById("addNewBenForm").submit();
    }
    function addNewAppSubmit() {
        document.getElementById("addNewAppForm").submit();
    }
    function addNewScopeSubmit() {
        document.getElementById("addNewScopeForm").submit();
    }
    function addNewNatSubmit() {
        document.getElementById("addNewNatForm").submit();
    }

    // Display Fields Update Modals
    function openUpdateRoleModal(roleId, role, points) {
        document.getElementById("updateRoleModal").style.display = "flex";
        document.getElementById("updateRoleId").value = roleId;
        document.getElementById("updateRole").value = role;
        document.getElementById("updatePoints").value = points;
    }
    function openUpdateBenModal(benId, ben, points) {
        document.getElementById("updateBenModal").style.display = "flex";
        document.getElementById("updateBenId").value = benId;
        document.getElementById("updateBen").value = ben;
        document.getElementById("updateBenPoints").value = points;
    }
    function openUpdateAppModal(appId, app, points) {
        document.getElementById("updateAppModal").style.display = "flex";
        document.getElementById("updateAppId").value = appId;
        document.getElementById("updateApp").value = app;
        document.getElementById("updateAppPoints").value = points;
    }
    function openUpdateScopeModal(scopeId, scope, points) {
        document.getElementById("updateScopeModal").style.display = "flex";
        document.getElementById("updateScopeId").value = scopeId;
        document.getElementById("updateScope").value = scope;
        document.getElementById("updateScopePoints").value = points;
    }
    function openUpdateNatModal(natId, nat, points) {
        document.getElementById("updateNatModal").style.display = "flex";
        document.getElementById("updateNatId").value = natId;
        document.getElementById("updateNat").value = nat;
        document.getElementById("updateNatPoints").value = points;
    }

    //
    function openDeleteRoleModal(roleId, role, points) {
        document.getElementById("deleteRoleModal").style.display = "flex";
        document.getElementById("deleteRoleId").value = roleId;
        document.getElementById("deleteRole").value = role;
        document.getElementById("deletePoints").value = points;
    }
    function openDeleteBenModal(benId, ben, points) {
        document.getElementById("deleteBenModal").style.display = "flex";
        document.getElementById("deleteBenId").value = benId;
        document.getElementById("deleteBen").value = ben;
        document.getElementById("deletePoints").value = points;
    }
    function openDeleteAppModal(appId, app, points) {
        document.getElementById("deleteAppModal").style.display = "flex";
        document.getElementById("deleteAppId").value = appId;
        document.getElementById("deleteApp").value = app;
        document.getElementById("deletePoints").value = points;
    }
    function openDeleteScopeModal(scopeId, scope, points) {
        document.getElementById("deleteScopeModal").style.display = "flex";
        document.getElementById("deleteScopeId").value = scopeId;
        document.getElementById("deleteScope").value = scope;
        document.getElementById("deletePoints").value = points;
    }
    function openDeleteNatModal(natId, nat, points) {
        document.getElementById("deleteNatModal").style.display = "flex";
        document.getElementById("deleteNatId").value = natId;
        document.getElementById("deleteNat").value = nat;
        document.getElementById("deletePoints").value = points;
    }

    //
    function closeUpdateRoleModal() {
        document.getElementById("updateRoleModal").style.display = "none";
    }
    function closeUpdateBenModal() {
        document.getElementById("updateBenModal").style.display = "none";
    }
    function closeUpdateAppModal() {
        document.getElementById("updateAppModal").style.display = "none";
    }
    function closeUpdateScopeModal() {
        document.getElementById("updateScopeModal").style.display = "none";
    }
    function closeUpdateNatModal() {
        document.getElementById("updateNatModal").style.display = "none";
    }

    //
    function closeDeleteRoleModal() {
        document.getElementById("deleteRoleModal").style.display = "none";
    }
    function closeDeleteBenModal() {
        document.getElementById("deleteBenModal").style.display = "none";
    }
    function closeDeleteAppModal() {
        document.getElementById("deleteAppModal").style.display = "none";
    }
    function closeDeleteScopeModal() {
        document.getElementById("deleteScopeModal").style.display = "none";
    }
    function closeDeleteNatModal() {
        document.getElementById("deleteNatModal").style.display = "none";
    }
    function closeModal(modalId) {
        var modal = document.getElementById(modalId + 'Modal');
        modal.style.display = 'none';
    }


    function updateRoleSubmit() {
        document.getElementById("updateRoleForm").submit();
    }
    function updateBenSubmit() {
        document.getElementById("updateBenForm").submit();
    }
    function updateAppSubmit() {
        document.getElementById("updateAppForm").submit();
    }
    function updateScopeSubmit() {
        document.getElementById("updateScopeForm").submit();
    }
    function updateNatSubmit() {
        document.getElementById("updateNatForm").submit();
    }


    function deleteRoleSubmit() {
        document.getElementById("deleteRoleForm").submit();
    }
    function deleteBenSubmit() {
        document.getElementById("deleteBenForm").submit();
    }
    function deleteAppSubmit() {
        document.getElementById("deleteAppForm").submit();
    }
    function deleteScopeSubmit() {
        document.getElementById("deleteScopeForm").submit();
    }
    function deleteNatSubmit() {
        document.getElementById("deleteNatForm").submit();
    }
    
</script>
</html>