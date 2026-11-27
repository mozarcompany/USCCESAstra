<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
  session_start();
}

?>
<?php
    include_once 'db_connection.php';
    $userid = $_SESSION['user_id'];
    $event_id = $_REQUEST['event_id'];
    
    $sqls = "UPDATE tblevent SET IsCancelled=False WHERE event_id='$event_id'";
    $result = mysqli_query($conn, $sqls); 
    $resultB =mysqli_affected_rows($conn);
    if(!$resultB){
        die(mysqli_error($conn));
    }
    
    if ($resultB>0) {
        echo "<meta http-equiv=\"refresh\" content=\"0;URL=archives.php?pageid=Archives\">";
	} else {
        $error[] = "Cannot restore this event. Try again later";
    }
    
?>