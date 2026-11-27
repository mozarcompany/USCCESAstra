<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
include("db_connection.php");

// Check if the required session variables are set
if (!isset($_REQUEST['desc_name']) || !isset($_REQUEST['details']) || !isset($_REQUEST['user_id']) || !isset($_REQUEST['event_id'])) {
    // Redirect the user to the homepage when error occurs
    $error[] = "error";
    header('location: homepage.php?pageid=Home');
    exit;
}

// Taking all 7 values from the form data(input)
$id_num = $_REQUEST['idnum'];
$desc_name = $_REQUEST['desc_name'];
$file_details = $_REQUEST['details'];
$uid = $_REQUEST['user_id'];
date_default_timezone_set('Asia/Manila');
$dateposted = date("Y-m-d H:i:s");
$eventid = $_REQUEST['event_id'];
$isDonation = $_REQUEST['isDonation'];

// File upload path
$targetDir = "uploads/" . $id_num . "/";

// Check if the target directory exists, if not, create it
if (!file_exists($targetDir)) {
    mkdir($targetDir, 0777, true);
}

// Check if the form is submitted
if (isset($_POST['submit'])) {
    $uploadSuccess = true; // Flag to track if all files are uploaded successfully
    
    // Array to store file paths
    $filePaths = [];

    if ($isDonation == 1) {
        // Handle donation receipt upload
        $fileName = basename($_FILES["fileDonation"]["name"]);
        $fileName = str_replace(' ', '', $eventid . '_' . $fileName);
        $targetFilePath = $targetDir . $fileName;
        $fileType = pathinfo($targetFilePath, PATHINFO_EXTENSION);
        
        // Check if file type is PDF
        if ($fileType != "pdf") {
            echo "Sorry, only PDF files are allowed.";
            $uploadSuccess = false;
        }
        
        // Check if file is uploaded successfully
        if ($uploadSuccess && !move_uploaded_file($_FILES["fileDonation"]["tmp_name"], $targetFilePath)) {
            echo "File upload failed.";
            $uploadSuccess = false;
        }
        
        if ($uploadSuccess) {
            // Store file path
            $filePaths['fileDonation'] = $fileName;
            
            // Prepare SQL for donation submission
            $stmt = $conn->prepare(
                "UPDATE tblsubmission 
                 SET file_desc=?, 
                     file_details=?, 
                     file_donation_receipt=?,
                     date_posted=?
                 WHERE uid=? AND event_id=?"
            );
             // Bind parameters for donation submission
            $stmt->bind_param(
                "ssssis", 
                $desc_name, 
                $file_details, 
                $filePaths['fileDonation'],
                $dateposted,
                $uid, 
                $eventid
            );

            // Execute the prepared statement
            if ($stmt->execute()) {
                header("location:" . $_SERVER['HTTP_REFERER']);
            } else {
                echo "Error: " . $stmt->error;
            }

            // Close the statement
            $stmt->close();
        }
    } else {
        // Loop through each file input field
        $fileInputs = ['file', 'fileA', 'fileB', 'fileC'];
        foreach ($fileInputs as $inputName) {
            $fileName = basename($_FILES[$inputName]["name"]);
            $fileName = str_replace(' ', '', $eventid . '_' . $fileName);
            $targetFilePath = $targetDir . $fileName;
            $fileType = pathinfo($targetFilePath, PATHINFO_EXTENSION);
            
            // Check if file type is PDF
            if ($fileType != "pdf") {
                echo "Sorry, only PDF files are allowed.";
                $uploadSuccess = false;
                break; // Stop processing further files
            }
            
            // Check if file is uploaded successfully
            if (!move_uploaded_file($_FILES[$inputName]["tmp_name"], $targetFilePath)) {
                echo "File upload failed.";
                $uploadSuccess = false;
                break; // Stop processing further files
            }
            
            // Store file path
            $filePaths[$inputName] = $fileName;
        }

        if ($uploadSuccess) {
            // Prepare the SQL statement to update the database with file details
            $stmt = $conn->prepare(
                "UPDATE tblsubmission 
                SET file_desc=?, 
                    file_details=?, 
                    file_attached=?, 
                    file_attachedA=?, 
                    file_attachedB=?, 
                    file_attachedC=?, 
                    date_posted=?, 
                    othpoints=(SELECT beneficiary + approach + scope + nature_of_event FROM tblevent WHERE event_id=?),
                    numhrs1=(SELECT (no_of_hrs)*.50 FROM tblevent WHERE event_id=?) 
                WHERE uid=? AND event_id=?"
            );

            // Bind the parameters
            $stmt->bind_param(
                "ssssssssiii", 
                $desc_name, 
                $file_details, 
                $filePaths['file'], 
                $filePaths['fileA'], 
                $filePaths['fileB'], 
                $filePaths['fileC'], 
                $dateposted, 
                $eventid, 
                $eventid, 
                $uid, 
                $eventid
            );

            // Execute the prepared statement
            if ($stmt->execute()) {
                header("location:" . $_SERVER['HTTP_REFERER']);
            } else {
                echo "Error: " . $stmt->error;
            }

            // Close the statement
            $stmt->close();
        }
    }
    
    
}
?>
