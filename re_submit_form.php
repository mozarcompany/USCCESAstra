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

if ($isDonation == 0) {
    // Retrieve existing file paths from the database
    $selectQuery = "SELECT file_attached, file_attachedA, file_attachedB, file_attachedC 
                    FROM tblsubmission 
                    WHERE uid=? AND event_id=?";
    $stmt = $conn->prepare($selectQuery);
    $stmt->bind_param('ii', $uid, $eventid);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        
        // Delete existing files from the server
        foreach ($row as $filePath) {
            if (!empty($filePath)) {
                $fullPath = $targetDir . $filePath;
                if (file_exists($fullPath)) {
                    unlink($fullPath);
                }
            }
        }
    }
    $stmt->close();

    // Upload new files
    $uploadSuccess = true;
    $fileInputs = ['file', 'fileA', 'fileB', 'fileC'];
    $filePaths = [];
    foreach ($fileInputs as $inputName) {
        // Upload file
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
        // Prepare the SQL statement to update the database with new file details
        $sql = "UPDATE tblsubmission 
                SET file_desc=?, 
                    file_details=?, 
                    file_attached=?, 
                    file_attachedA=?, 
                    file_attachedB=?, 
                    file_attachedC=?, 
                    date_posted=?, 
                    othpoints=(SELECT beneficiary + approach + scope + nature_of_event FROM tblevent WHERE event_id=?),
                    numhrs1=(SELECT (no_of_hrs)*.50 FROM tblevent WHERE event_id=?) 
                WHERE uid=? AND event_id=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            'ssssssssiii', 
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
            header("location:".$_SERVER['HTTP_REFERER']);
        } else {
            echo "Error: " . $stmt->error;
        }
        $stmt->close();
    }
} elseif ($isDonation == 1) {
    // Handle donation receipt upload
    // Retrieve existing file paths from the database
    $selectQuery = "SELECT file_donation_receipt 
                    FROM tblsubmission 
                    WHERE uid=? AND event_id=?";
    $stmt = $conn->prepare($selectQuery);
    $stmt->bind_param('ii', $uid, $eventid);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        
        // Delete existing files from the server
        foreach ($row as $filePath) {
            if (!empty($filePath)) {
                $fullPath = $targetDir . $filePath;
                if (file_exists($fullPath)) {
                    unlink($fullPath);
                }
            }
        }
    }
    $stmt->close();

    // Upload new files
    $uploadSuccess = true;
    $fileInputs = ['file'];
    $filePaths = [];
    foreach ($fileInputs as $inputName) {
        // Upload file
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
        // Prepare the SQL statement to update the database with new file details
        $sql = "UPDATE tblsubmission 
                SET file_desc=?, 
                    file_details=?, 
                    file_donation_receipt=?,
                    date_posted=?, 
                    othpoints=0 
                WHERE uid=? AND event_id=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            'ssssii', 
            $desc_name, 
            $file_details, 
            $filePaths['file'], 
            $dateposted, 
            $uid, 
            $eventid
        );

        // Execute the prepared statement
        if ($stmt->execute()) {
            header("location:".$_SERVER['HTTP_REFERER']);
        } else {
            echo "Error: " . $stmt->error;
        }
        $stmt->close();
    }
}

?>
