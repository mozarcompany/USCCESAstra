<?php
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
?>
<?php
    include_once 'db_connection.php';
    
    $event_id = $_REQUEST['event_id'];
    $sqls = "UPDATE tblevent SET IsCancelled=True WHERE event_id='$event_id'";
    $result = mysqli_query($conn, $sqls); 
    $resultB = mysqli_affected_rows($conn);
    if(!$resultB){
        die(mysqli_error($conn));
    }
    if ($resultB > 0) {
        echo "<meta http-equiv=\"refresh\" content=\"0;URL=homepage.php?pageid=Home\">";
    } else {
        echo "<font color=red>Cannot Delete Event.</font>";
    }
?>  