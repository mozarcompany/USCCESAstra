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

// Redirect user to homepage
// Student, Faculty, and CES Representative have no access to this page
if($userType == 'Student' || $userType == 'Faculty' || $userType == 'CES Representative'){
    header('location: homepage.php?pageid=Home');
    exit;
}

$selectFormulaTable = "SELECT * FROM tblformula";
$result = $conn->query($selectFormulaTable);

if ($result->num_rows > 0){
    $formula = $result->fetch_assoc(); // Fetching the first row for demonstration
    $formula_id = $formula['formula_id']; // Storing the formula_id in a variable
    $formula_text = $formula['formula_text'];
}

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

// Function to replace placeholders with their SQL queries for storing in the database
function replacePlaceholdersWithSql($formula_text) {
    // Define mappings for placeholders and their corresponding SQL queries
    $placeholderToSql = [
        'Role ' => "SELECT Role FROM tblevent WHERE event_id = \$event_id",
        'Beneficiary ' => "SELECT beneficiary FROM tblevent WHERE event_id = \$event_id",
        'Approach ' => "SELECT approach FROM tblevent WHERE event_id = \$event_id",
        'Scope ' => "SELECT scope FROM tblevent WHERE event_id = \$event_id",
        'Nature_of_Event ' => "SELECT nature_of_event FROM tblevent WHERE event_id = \$event_id",
        'Number_of_Hours ' => "SELECT no_of_hrs FROM tblevent WHERE event_id = \$event_id",
    ];

    // Replace each placeholder with its SQL query
    foreach ($placeholderToSql as $placeholder => $sql) {
        $formula_text = str_replace($placeholder, $sql, $formula_text);
    }

    return $formula_text;
}

// Check if form is submitted
if (isset($_POST['submit'])) {
    // Get the submitted formula text
    $formula_text = $_POST['formula_text'];

    // Replace placeholders with SQL queries
    $formula_text = replacePlaceholdersWithSql($formula_text);

    // Update the formula in tblformula based on formula_id
    $updateFormulaQuery = "UPDATE tblformula SET formula_text = ? WHERE formula_id = ?";
    $stmt = $conn->prepare($updateFormulaQuery);
    $stmt->bind_param("si", $formula_text, $formula_id);
    $stmt->execute();
    $stmt->close();

    // Redirect or show success message
    header('location: view_points_system.php?pageid=ViewPointsSystem');
    exit;
}

// Prepare the formula text for display
$display_formula_text = replaceSqlWithPlaceholders($formula_text);

$page = basename($_SERVER['PHP_SELF']);

?>


<!DOCTYPE html>
<html lang="en">
<head>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Formula</title>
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
                    <h1 class="content-title-no-background" style="color: black"><i class="fa fa-pencil" style="padding-right: 5px"></i>Change Formula</h1>
                    <button class="green-button" style="text-align: left; cursor: pointer; width: auto; margin-bottom: 10px" onclick="location.href='view_points_system.php?pageid=ViewPointsSystem'"><i class="fa fa-arrow-left" style="padding-right: 5px"></i>Back</button>
                    <button class="green-button" style="text-align: left; cursor: pointer; width: auto;" onclick="setDefaultFormula()">Default Formula</button>
                    <div id="error-message" style="color: red; display: none; text-align: center;">Error: The formula cannot be null.</div>
                    <form action="change_formula_form.php" method="POST" enctype="multipart/form-data" onsubmit="return validateForm()">
                        <div style="text-align: center">
                            <br>
                            <textarea id='formula_text' name="formula_text" rows="2" required placeholder=" " style="background: none; border: none; text-align: center; width: 100%; font-weight: bold; font-size: 20px; resize: none; pointer-events: none; overflow: hidden" oninput="autoResize(this)"><?php echo $display_formula_text?></textarea>
                            <br><br>
                            <div>
                                <button type="button" style="padding: 10px; background: crimson; color: white; margin: 3px" onclick="clearTextarea()"><i class="fa fa-eraser" aria-hidden="true"></i> Clear</button>
                                <button type="button" style="padding: 10px; margin: 3px" onclick="appendToTextarea('Role')">Role</button>
                                <button type="button" style="padding: 10px; margin: 3px" onclick="appendToTextarea('Beneficiary')">Beneficiary</button>
                                <button type="button" style="padding: 10px; margin: 3px" onclick="appendToTextarea('Approach')">Approach</button>
                                <button type="button" style="padding: 10px; margin: 3px" onclick="appendToTextarea('Scope')">Scope</button>
                                <button type="button" style="padding: 10px; margin: 3px" onclick="appendToTextarea('Nature_of_Event')">Nature_of_Event</button>
                                <button type="button" style="padding: 10px; margin: 3px" onclick="appendToTextarea('Number_of_Hours')">Number_of_Hours</button>
                                <button type="button" style="padding: 10px; margin: 3px" onclick="backspace()"><i class="fa fa-step-backward" aria-hidden="true"></i> Backspace</button>
                                <div></div>
                                <button type="button" style="padding: 10px; margin: 3px" onclick="appendNumberToTextarea('1')">1</button>
                                <button type="button" style="padding: 10px; margin: 3px" onclick="appendNumberToTextarea('2')">2</button>
                                <button type="button" style="padding: 10px; margin: 3px" onclick="appendNumberToTextarea('3')">3</button>
                                <button type="button" style="padding: 10px; margin: 3px" onclick="appendNumberToTextarea('4')">4</button>
                                <button type="button" style="padding: 10px; margin: 3px" onclick="appendNumberToTextarea('5')">5</button>
                                <button type="button" style="padding: 10px; margin: 3px" onclick="appendNumberToTextarea('6')">6</button>
                                <button type="button" style="padding: 10px; margin: 3px" onclick="appendNumberToTextarea('7')">7</button>
                                <button type="button" style="padding: 10px; margin: 3px" onclick="appendNumberToTextarea('8')">8</button>
                                <button type="button" style="padding: 10px; margin: 3px" onclick="appendNumberToTextarea('9')">9</button>
                                <button type="button" style="padding: 10px; margin: 3px" onclick="appendNumberToTextarea('0')">0</button>
                                <button type="button" style="padding: 10px; margin: 3px" onclick="appendNumberToTextarea('(')">(</button>
                                <button type="button" style="padding: 10px; margin: 3px" onclick="appendNumberToTextarea(')')">)</button>
                                <button type="button" style="padding: 10px; margin: 3px" onclick="appendNumberToTextarea('%')">%</button>
                                <button type="button" style="padding: 10px; margin: 3px" onclick="appendToTextarea('*')">*</button>
                                <button type="button" style="padding: 10px; margin: 3px" onclick="appendToTextarea('-')">-</button>
                                <button type="button" style="padding: 10px; margin: 3px" onclick="appendToTextarea('+')">+</button>
                                <button type="button" style="padding: 10px; margin: 3px" onclick="appendToTextarea('/')">/</button>
                            </div>
                        </div>
                        <div class="right-side-input">
                            <button class="post-event-button" type="submit" name="submit"><i class="fa fa-paper-plane" style="margin-right: 6px" aria-hidden="true"></i>Update Formula</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php include('create_pdfviewer.php'); ?>
    </div>
</body>
<script>
    function appendToTextarea(value) {
        var textarea = document.getElementById('formula_text');
        textarea.value += value + ' ';
        autoResize(textarea);
    }

    function appendNumberToTextarea(value) {
        var textarea = document.getElementById('formula_text');
        textarea.value += value;
        autoResize(textarea);
    }

    function clearTextarea() {
        var textarea = document.getElementById('formula_text');
        textarea.value = '';
        autoResize(textarea);
    }

    function backspace() {
        var textarea = document.getElementById('formula_text');
        var text = textarea.value.trim();
        
        // Check if the last character is a number or a symbol
        if (/[0-9*/+%-]/.test(text.slice(-1))) {
            textarea.value = text.slice(0, -1);
        } else {
            // Remove the last word (set of characters before a space)
            var words = text.split(' ');
            if (words.length > 1) {
                words.pop();
                textarea.value = words.join(' ') + ' ';
            } else {
                // If there's only one word, clear it
                textarea.value = '';
            }
        }
        autoResize(textarea);
    }

    function validateForm() {
        var textarea = document.getElementById('formula_text');
        if (textarea.value.trim() === '') {
            document.getElementById('error-message').style.display = 'block';
            return false; // Prevent form submission
        } else {
            document.getElementById('error-message').style.display = 'none';
        }
        return true; // Allow form submission
    }

    function autoResize(textarea) {
        textarea.style.height = 'auto';
        textarea.style.height = (textarea.scrollHeight) + 'px';
    }

    function setDefaultFormula() {
        var textarea = document.getElementById('formula_text');
        clearTextarea();
        textarea.value = '50%* (Role + Beneficiary + Approach + Scope + Nature_of_Event )+ 50%* (Number_of_Hours )';
        autoResize(textarea);
    }

    // Initial call to set the height based on content
    document.addEventListener("DOMContentLoaded", function() {
        var textarea = document.getElementById('formula_text');
        autoResize(textarea);
    });
    
    function closeModal(modalId) {
        var modal = document.getElementById(modalId + 'Modal');
        modal.style.display = 'none';
    }
</script>
</html>