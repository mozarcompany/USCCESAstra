<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
  session_start();
}

?>
<?php
    include_once 'db_connection.php';
    $userid = $_SESSION['user_id'];
    $ann_id = $_REQUEST['ann_id'];
    
    $sqls = "UPDATE tblannouncement SET status=1 WHERE ann_id='$ann_id'";
    $result = mysqli_query($conn, $sqls); 
    $resultB =mysqli_affected_rows($conn);
    if(!$resultB){
        die(mysqli_error($conn));
    }
    
    if ($resultB>0) {
        echo "<meta http-equiv=\"refresh\" content=\"0;URL=archives.php?pageid=Archives\">";
	} else {
        $error[] = "Cannot restore this announcement. Try again later";
    }
    
?>  