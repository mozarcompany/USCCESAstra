<?php
include("db_connection.php");

require 'phpmailer/vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (isset($_POST['event_id']) && isset($_POST['user_id'])) {
    $eventId = $_POST['event_id'];
    $userId = $_POST['user_id'];
    $isDonation = $_POST['isDonation'];

    if ($isDonation == 1) {
        $donationInfo = $_POST['donation_info'];
        list($donationPoints, $donationAmount) = explode(',', $donationInfo);

        // Set attendance to 1
        $attendance = 1;
        
        $isApproved = 'Approved';

        // Prepare the dynamic SQL query for point calculation
        $sql = "UPDATE tblsubmission T 
                SET attendance = $attendance, 
                    Points = $donationPoints, 
                    donated_amount = $donationAmount
                WHERE event_id = $eventId AND uid = $userId";

        $conn->query($sql); // Execute the SQL query directly

        // Update approval status
        $updateApproval = "UPDATE tblsubmission SET isApproved = ? WHERE event_id = ? AND uid = ?";
        $stmt = $conn->prepare($updateApproval);
        $stmt->bind_param("sii", $isApproved, $eventId, $userId);
        $stmt->execute();
        $stmt->close();
    
        // Retrieve participant's email address
        $getEmail = "SELECT emailAdd FROM tblusers WHERE user_id = ?";
        $stmt = $conn->prepare($getEmail);
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $stmt->bind_result($email);
        $stmt->fetch();
        $stmt->close();

        // Retrieve event description
        $getEventDetails = "SELECT file_desc FROM tblsubmission WHERE event_id = ?";
        $stmt = $conn->prepare($getEventDetails);
        $stmt->bind_param("i", $eventId);
        $stmt->execute();
        $stmt->bind_result($fileDesc);
        $stmt->fetch();
        $stmt->close();

        // Send email notification
        if ($email) {
            $mail = new PHPMailer(true);
            try {
                // Server settings
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com';
                $mail->SMTPAuth = true;
                $mail->Username = 'usc.ces.ceb@gmail.com';
                $mail->Password = 'yqph bmcj lztu djuf'; // SMTP password
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port = 587;
    
                // Recipients
                $mail->setFrom('usc.ces.ceb@gmail.com', 'Event Evaluator');
                $mail->addAddress($email);
    
                // Content
                $mail->isHTML(true);
                $mail->Subject = $fileDesc;
                $mail->Body    = 'Dear participant,<br><br>Your participation in the event, <b>' . $fileDesc . '</b>, has been evaluated.<br><br>Best regards,<br>USC CES';
    
                $mail->send();
                error_log("Email sent successfully to " . $email);
            } catch (Exception $e) {
                error_log("Message could not be sent. Mailer Error: {$mail->ErrorInfo}");
            }
        } else {
            error_log("No email found for user: " . $userId);
        }

        // Redirect back to previous page
        header("Location: {$_SERVER['HTTP_REFERER']}");
    } else if ($isDonation == 0 || $isDonation == '' || $isDonation == null) {
        $roleId = $_POST['role'];

        if ($roleId == 0) {
            echo '<script>
                alert("Role must be assigned.");
                window.location.href = "view_submission.php?pageid=ViewSubmission&event_id=' . $eventId . '&user_id=' . $userId . '";
            </script>';
        } else {
            // Set attendance to 1
            $attendance = 1;
                
            // Set approval status based on checkbox value
            $isApproved = 'Approved';

            // Fetch formula from tblformula
            $queryFormula = "SELECT formula_text FROM tblformula WHERE formula_id = 1";
            $resultFormula = $conn->query($queryFormula);
            $formulaText = $resultFormula->fetch_assoc()['formula_text'];

            // Replace percentage with decimal
            $formulaText = preg_replace_callback('/(\d+)%/', function($matches) {
                return $matches[1] / 100;
            }, $formulaText);


            // Replace placeholders with actual values
            $placeholders = [
                'SELECT Role FROM tblevent WHERE event_id = $event_id' => "(SELECT points FROM tblroles WHERE role_id = $roleId)",
                'SELECT beneficiary FROM tblevent WHERE event_id = $event_id' => "(SELECT beneficiary FROM tblevent WHERE event_id = $eventId)",
                'SELECT approach FROM tblevent WHERE event_id = $event_id' => "(SELECT approach FROM tblevent WHERE event_id = $eventId)",
                'SELECT scope FROM tblevent WHERE event_id = $event_id' => "(SELECT scope FROM tblevent WHERE event_id = $eventId)",
                'SELECT nature_of_event FROM tblevent WHERE event_id = $event_id' => "(SELECT nature_of_event FROM tblevent WHERE event_id = $eventId)",
                'SELECT no_of_hrs FROM tblevent WHERE event_id = $event_id' => "(SELECT no_of_hrs FROM tblevent WHERE event_id = $eventId)"
            ];

            foreach ($placeholders as $key => $value) {
                $formulaText = str_replace($key, $value, $formulaText);
            }

            // Replace event_id and role_id directly in the formula text
            $formulaText = str_replace('$event_id', $eventId, $formulaText);
            $formulaText = str_replace('$roleId', $roleId, $formulaText);

            // Prepare the dynamic SQL query for point calculation
            $sql = "UPDATE tblsubmission T 
                    SET attendance = $attendance, 
                        Points = FORMAT(({$formulaText}), 2),
                        Roles = $roleId
                    WHERE event_id = $eventId AND uid = $userId";

            $conn->query($sql); // Execute the SQL query directly

            // Update approval status
            $updateApproval = "UPDATE tblsubmission SET isApproved = ? WHERE event_id = ? AND uid = ?";
            $stmt = $conn->prepare($updateApproval);
            $stmt->bind_param("sii", $isApproved, $eventId, $userId);
            $stmt->execute();
            $stmt->close();

            // Retrieve participant's email address
            $getEmail = "SELECT emailAdd FROM tblusers WHERE user_id = ?";
            $stmt = $conn->prepare($getEmail);
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            $stmt->bind_result($email);
            $stmt->fetch();
            $stmt->close();

            // Retrieve event description
            $getEventDetails = "SELECT file_desc FROM tblsubmission WHERE event_id = ?";
            $stmt = $conn->prepare($getEventDetails);
            $stmt->bind_param("i", $eventId);
            $stmt->execute();
            $stmt->bind_result($fileDesc);
            $stmt->fetch();
            $stmt->close();

            // Send email notification
            if ($email) {
                $mail = new PHPMailer(true);
                try {
                    // Server settings
                    $mail->isSMTP();
                    $mail->Host = 'smtp.gmail.com';
                    $mail->SMTPAuth = true;
                    $mail->Username = 'usc.ces.ceb@gmail.com';
                    $mail->Password = 'yqph bmcj lztu djuf'; // SMTP password
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                    $mail->Port = 587;

                    // Recipients
                    $mail->setFrom('usc.ces.ceb@gmail.com', 'Event Evaluator');
                    $mail->addAddress($email);

                    // Content
                    $mail->isHTML(true);
                    $mail->Subject = $fileDesc;
                    $mail->Body    = 'Dear participant,<br><br>Your participation in the event, <b>' . $fileDesc . '</b>, has been evaluated.<br><br>Best regards,<br>USC CES';

                    $mail->send();
                    error_log("Email sent successfully to " . $email);
                } catch (Exception $e) {
                    error_log("Message could not be sent. Mailer Error: {$mail->ErrorInfo}");
                }
            } else {
                error_log("No email found for user: " . $userId);
            }

            // Redirect back to previous page
            header("Location: {$_SERVER['HTTP_REFERER']}");
        }
    }
    

} else {
    // Redirect to error page if event_id or user_id is not set
    header("Location: error.php");
    exit();
}
?>
