<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
  session_start();
}
?>

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8" />
        <meta http-equiv="X-UA-Compatible" content="IE=edge" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        <title>Files Submitted</title>
    </head>
    <center>
        <input type="hidden" name="action">
        <?php
            $action=&$_GET['action'];
        ?>
        
        <?php
            $selectQuery1 = "SELECT EV.event_id,EV.event_name,EV.event_details,EV.date_start,EV.timestart,EV.date_end,EV.timeend, EV.event_points, U.firstName,U.lastName,SU.file_attached,SU.file_attachedA, SU.file_attachedB, SU.file_attachedC,SU.Points FROM tblsubmission SU LEFT JOIN tblevent EV ON SU.event_id=EV.event_id LEFT JOIN tblusers U ON U.user_id=SU.uid WHERE IsCancelled=False AND EV.event_id=".$_GET['event_id']."";
            $result1 = mysqli_query($conn,$selectQuery1);
            if($result1) {
                $eventname='No Participants';
            }
            
            $count=0;
            
            while($row1 = mysqli_fetch_assoc($result1)) {
                $count+=1;
                $pnts=$row1['Points'];
                $event_id=$row1['event_id'];
                
                if($row1['event_name']=='') {
                    $eventname='No Participants';
                }
                
                else{
                    $eventname=$row1['event_name'];
                }
            }
        ?>
        
        <div class="scrollit">
            <a href='ViewEvents.php'>View Events</a>
            <table id="customers" class="cust" border=1>
                <form name="frmtable" method="post">
                    <tr><td colspan="10" style="text-align:left"><?php echo '<font color="red">Event/Activity:</font> <font color="blue">'.$eventname.'</font>'; ?></td></tr>
                    <tr>  
                        <th>Seq.</th>
                        <th>ID Number</th>
                        <th>Name</th>
                        <th>Course</th>
                        <th>Year</th>
                        <th>Actual Attendance</th>
                        <th>Attachment/Reflection</th>
                        <th>Photo 1</th>
                        <th>Photo 2</th>
                        <th>Photo 3</th>
                        <th>Points</th>
                        <th>No. of Hrs</th>
                        <th>Role</th>
                    </tr>
                    
                    <body class="parent-cont">
                        <div class="sidebar">
                            <p>
                                <?php include("DBConnection.php");
                                $userType=$_SESSION['userType'];
                                $user_id=$_SESSION['user_id'];
                                if($_SESSION['userType']=="Student"){
                                    if(mysqli_connect_errno()){
                                        echo mysqli_connect_error();
                                        exit();
                                    }else{
                                        // $selectQuery = "SELECT S.file_id,S.file_desc,S.file_details,S.file_attached,S.date_posted,U.firstName,U.lastName,S.Points,S.rateby_id,S.isApproved FROM tblsubmission S LEFT JOIN tblusers U ON S.uid=U.user_id WHERE U.user_id=$user_id  ORDER BY S.date_posted DESC";
                                        $selectQuery = "SELECT EV.event_id,EV.event_name,EV.event_details,EV.date_start,
                                        EV.timestart,EV.date_end,EV.timeend,U.firstName,U.lastName,SU.file_attached,SU.file_attachedA, SU.file_attachedB, SU.file_attachedC,SU.uid,
                                        SU.attendance,SU.Points,U.idnum,SU.course,SU.yr,SU.Roles
                                        FROM tblsubmission SU LEFT JOIN tblevent EV ON SU.event_id=EV.event_id 
                                        LEFT JOIN tblusers U ON U.user_id=SU.uid WHERE U.user_id=$user_id ORDER BY SU.date_posted DESC"; 
                                        $result = mysqli_query($conn,$selectQuery);
                                        
                                        if(mysqli_num_rows($result) > 0) {

                                        }else{
                                            $msg = "No Record found";
                                        }
                                    }
                                }
                                
                                else {
        if(mysqli_connect_errno()){
          echo mysqli_connect_error();
          exit();
          }else{
          $selectQuery = "SELECT EV.event_id,EV.event_name,EV.event_details,EV.date_start,
                            EV.timestart,EV.date_end,EV.timeend,EV.event_points,EV.no_of_hrs,U.firstName,U.lastName,SU.file_attached, SU.file_attachedA, SU.file_attachedB, SU.file_attachedC,SU.uid,
                            SU.attendance,R.points,U.idnum,SU.course,SU.yr,SU.Roles,R.role,SU.numHrs
                            FROM tblsubmission SU LEFT JOIN tblevent EV ON SU.event_id=EV.event_id 
                            LEFT JOIN tblusers U ON U.user_id=SU.uid LEFT JOIN tblroles R ON SU.Roles=R.role_id
                            WHERE IsCancelled=False AND EV.event_id=".$_GET['event_id'].""; 
          $result = mysqli_query($conn,$selectQuery);
          if(!$result){
            die(mysqli_error($conn));
          }
          if(mysqli_num_rows($result) > 0){
          }else{
          $msg = "No Record found";
        }
      }
      }       
     ?>
    
            <?php
            $dir="uploads/";
            $count=0;
                while($row = mysqli_fetch_assoc($result)){
                  $count+=1;
                  $eventid=$row['event_id'];
                  $uid=$row['uid'];
                  $idnum=$row['idnum'];
                  $course=$row['course'];
                  $yr=$row['yr'];
                  $role_points=$row['points'];
                   if ($row['attendance'] == 1){
                    $status = "checked";
                    }elseif($row['attendance'] == 0){
                    $status = "";
                  }
                  $role=$row['role'];
                  $numhrs=$row['numHrs'];
                  $ev_points = $row['event_points'];
                  $no_of_hours = $row['no_of_hrs'];
                echo '<tbody><tr>';
                echo '<td>'.$count.'</td>';
                echo '<td>'.$idnum.'</td>';
                echo '<td><font color="black"><font color="black"><a href="MainPage.php?pageid=ViewSub&action=select&event_id='.$eventid.'&uid='.$uid.'">'.$row['firstName']." ".$row['lastName'].'</a></font></td>';
                echo '<td>'.$course.'</td>';
                echo '<td>'.$yr.'</td>';
                echo '<td><input type="checkbox" name="attendance" id="viewed" value="'.$row['attendance'].'" '.$status.'></td>';
               echo '<td>';
        if (!empty($row['file_attached'])) {
            echo '<a href="uploads/' . $row['file_attached'] . '">' . $row['file_attached'] . '</a><br>';
            echo '<a href="Download.php?path=uploads/' . $row['file_attached'] . '">Download</a>';
        } else {
            echo 'No file attached';
        }
        echo '</td>';
        echo '<td>';
        if (!empty($row['file_attachedA'])) {
            echo '<a href="uploads/' . $row['file_attachedA'] . '">Photo 1</a><br>';
            echo '<a href="Download.php?path=uploads/' . $row['file_attachedA'] . '">Download</a>';
        } else {
            echo 'No file attached';
        }
        echo '</td>';

        echo '<td>';
        if (!empty($row['file_attachedB'])) {
            echo '<a href="uploads/' . $row['file_attachedB'] . '">Photo 2</a><br>';
            echo '<a href="Download.php?path=uploads/' . $row['file_attachedB'] . '">Download</a>';
        } else {
            echo 'No file attached';
        }
        echo '</td>';

        echo '<td>';
        if (!empty($row['file_attachedC'])) {
            echo '<a href="uploads/' . $row['file_attachedC'] . '">Photo 3</a><br>';
            echo '<a href="Download.php?path=uploads/' . $row['file_attachedC'] . '">Download</a>';
        } else {
            echo 'No file attached';
        }
        echo '</td>';
                $new_points = 0.50 * ($role_points + $ev_points) + 0.50 * ($no_of_hours);
                echo '<td>'.$new_points.'</td>';
                echo '<td>'.$no_of_hours.'</td>';
                  echo '<td id="select1-value"><form name="select" method="post"><select id="selectapp3A" name="selectapp3" onchange="this.form.submit()">';
   echo '<option value="" selected>'.$role.'</option>';
     $sqlApp3 = "SELECT role_id,role,points FROM tblroles";
     $resApp3 = mysqli_query($conn, $sqlApp3);
     if(mysqli_num_rows($resApp3)>0){
     while($rsApp3=mysqli_fetch_array($resApp3)){
     echo '<option value="'.$rsApp3['role_id'].'">'.$rsApp3['role'].'</option>';
          }
        }
        echo '</a></select></form></td>';
                echo '</form></tr></tbody>'; 
            }?>

        <script type="text/javascript">
   function getValue(data)
            {
             var myDiv = document.getElementById( data.id + '-value' );
              document.getElementById("txtrole").value=data.value;
              document.getElementById("selectapp3").value=data.value;   
         }
         function getValueText(data)
            {
             var myDiv = document.getElementById( data.id + '-valuetext' );
              document.getElementById("txthrs").value=data.value;
             
         }
  </script>
<?php

if(($_GET['pageid'] == 'ViewSub') && isset($_POST['selectapp3']) && isset($_GET['event_id'])  && isset($_GET['uid'])){
            $sqls = "UPDATE tblsubmission SET Roles='$App3',rateby_id='$user_id' WHERE event_id =".$_GET['event_id']." AND uid=".$_GET['uid']."";
            $result12 = $conn->query($sqls);
            $resultB12 =mysqli_affected_rows($conn); 

            $sqls = "UPDATE tblsubmission T SET attendance=1,Points=FORMAT(((SELECT points FROM tblroles WHERE T.Roles=tblroles.role_id)+othpoints)*.50,2)+numhrs1  WHERE event_id =".$_GET['event_id']." AND uid=".$_GET['uid']."";
            $result12 = $conn->query($sqls);
            $resultB12 =mysqli_affected_rows($conn); 
            date_default_timezone_set('Asia/Manila');
            $dateposted = date("Y-m-d H:i:s");
            $postedby= $_SESSION['user_id'];
            echo "<meta http-equiv=\"refresh\" content=\"0;URL=MainPage.php?pageid=ViewSub&event_id=".$eventid."\">";
          }

?>

            <?php
             $numHrsE=&$_POST['txthrs'];
            if(($_GET['pageid'] == 'ViewSub') && isset($_POST['btnupdate']) && isset($_GET['event_id'])){
             $sqls3 = "UPDATE tblsubmission SET numHrs='$numHrsE' WHERE event_id =".$_GET['event_id']."";
            $result123 = $conn->query($sqls3);
            $resultB123 =mysqli_affected_rows($conn); 
            echo "<meta http-equiv=\"refresh\" content=\"0;URL=MainPage.php?pageid=ViewSub&event_id=".$eventid."\">";
            }else{
          
            }
           
          
        ?>
        
            <?php
             $App3=&$_POST['selectapp3'];
            if(($_GET['pageid'] == 'ViewSub') && ($_GET['action'] == 'update') && isset($_GET['event_id'])  && isset($_GET['uid'])){

            $sqls = "UPDATE tblsubmission SET Roles='$App3',rateby_id='$user_id' WHERE event_id =".$_GET['event_id']." AND uid=".$_GET['uid']."";
            $result12 = $conn->query($sqls);
            $resultB12 =mysqli_affected_rows($conn); 

            $sqls = "UPDATE tblsubmission T SET attendance=1,Points=FORMAT(((SELECT points FROM tblroles WHERE T.Roles=tblroles.role_id)+othpoints)*.50,2)+numhrs1   WHERE event_id =".$_GET['event_id']." AND uid=".$_GET['uid']."";
            $result12 = $conn->query($sqls);
            $resultB12 =mysqli_affected_rows($conn); 
            date_default_timezone_set('Asia/Manila');
            $dateposted = date("Y-m-d H:i:s");
            $postedby= $_SESSION['user_id'];
            echo "<meta http-equiv=\"refresh\" content=\"0;URL=MainPage.php?pageid=ViewSub&event_id=".$eventid."\">";

          }
        ?>
         <?php
            if(($_GET['pageid'] == 'ViewSub') && ($_GET['action'] == 'cancel') && isset($_GET['event_id'])  && isset($_GET['uid'])){
            $sqlsD = "UPDATE tblsubmission SET attendance=0,isApproved='For Approval',Points=0 WHERE event_id =".$_GET['event_id']." AND uid=".$_GET['uid']."";
            $result12D = $conn->query($sqlsD);
            $resultB12D =mysqli_affected_rows($conn); 
            date_default_timezone_set('Asia/Manila');
            $dateposted = date("Y-m-d H:i:s");
            $postedby= $_SESSION['user_id'];
            echo "<meta http-equiv=\"refresh\" content=\"0;URL=MainPage.php?pageid=ViewSub&event_id=".$eventid."&uid=".$_GET['uid']."\">";
          }
        ?>
        <?php
            if(($_GET['pageid'] == 'ViewSub') && ($_GET['action'] == 'select') && isset($_GET['event_id'])  && isset($_GET['uid'])){
            echo '<td colspan="10"  style="text-align:left"><input type="text" name="uid" value='.$_GET["uid"].' readonly></td>';
          }
        ?>
        <?php

             $selectQueryCheckLeader = "SELECT * FROM tblsubmission WHERE event_id=".$_GET['event_id']." AND Roles='Event Leader'";
          $result1CheckLead = mysqli_query($conn,$selectQueryCheckLeader );
          if(mysqli_num_rows($result1CheckLead)==0){
             if(($_GET['pageid'] == 'ViewSub') && isset($_POST['btnsetLead']) && isset($_GET['event_id'])){
            if(isset($_GET['uid'])!=""){
            $sqls = "UPDATE tblsubmission SET Roles='Event Leader' WHERE event_id =".$_GET['event_id']." AND uid=".$_GET['uid']."";
            $result123 = $conn->query($sqls);
            $resultB123 =mysqli_affected_rows($conn); 
            echo "<meta http-equiv=\"refresh\" content=\"0;URL=MainPage.php?pageid=ViewSub&event_id=".$eventid."\">";
            }else{
            echo "<font color=red>Please Select Student Name</font>";
            }
          }
          }else{
          }
        ?>
        <?php
            if(($_GET['pageid'] == 'ViewSub') && isset($_POST['btnsetChangeRole']) && isset($_GET['event_id'])){
            if(isset($_GET['uid'])!=""){
            $sqls = "UPDATE tblsubmission SET Roles='Member' WHERE event_id =".$_GET['event_id']." AND uid=".$_GET['uid']."";
            $result123 = $conn->query($sqls);
            $resultB123 =mysqli_affected_rows($conn); 
            echo "<meta http-equiv=\"refresh\" content=\"0;URL=MainPage.php?pageid=ViewSub&event_id=".$eventid."\">";
            }else{
            echo "<font color=red>Please select student name!</font>";
            }
          }
        ?>
        <?php
            $pointsLead = &$_POST['Points'];
            if(($_GET['pageid'] == 'ViewSub') && isset($_POST['btnupdateLead']) && isset($_GET['event_id'])){
            $sqls = "UPDATE tblsubmission SET Points='$pointsLead',rateby_id='$user_id' WHERE event_id =".$_GET['event_id']." AND Roles='Event Leader'";
            $result12 = $conn->query($sqls);
            $resultB12 =mysqli_affected_rows($conn); 
            date_default_timezone_set('Asia/Manila');
            $dateposted = date("Y-m-d H:i:s");
            $postedby= $_SESSION['user_id'];
            echo "<meta http-equiv=\"refresh\" content=\"0;URL=MainPage.php?pageid=ViewSub&event_id=".$eventid."\">";
          }
        ?>
         <?php
       
          if(($_GET['pageid'] == 'ViewSub') && isset($_GET['event_id'])  && isset($_GET['uid'])){
             $selectQueryCheckLeader = "SELECT * FROM tblsubmission WHERE event_id=".$_GET['event_id']." AND Roles!=4 AND uid=".$_GET['uid']."";
          $result1CheckLead = mysqli_query($conn,$selectQueryCheckLeader );
          if(mysqli_num_rows($result1CheckLead)==0){
            if(($_GET['pageid'] == 'ViewSub') && isset($_POST['btnupdateAllPart']) && isset($_GET['event_id'])  && isset($_GET['uid'])){
            $sqls = "UPDATE tblsubmission SET Roles='$App3',rateby_id='$user_id' WHERE event_id =".$_GET['event_id']." AND uid=".$_GET['uid']."";
            $result12 = $conn->query($sqls);
            $resultB12 =mysqli_affected_rows($conn); 

            $sqls = "UPDATE tblsubmission T SET attendance=1,Points=FORMAT(((SELECT points FROM tblroles WHERE T.Roles=tblroles.role_id)+othpoints)*.50,2)+numhrs1  WHERE event_id =".$_GET['event_id']." AND uid=".$_GET['uid']."";
            $result12 = $conn->query($sqls);
            $resultB12 =mysqli_affected_rows($conn); 
            date_default_timezone_set('Asia/Manila');
            $dateposted = date("Y-m-d H:i:s");
            $postedby= $_SESSION['user_id'];
            echo "<meta http-equiv=\"refresh\" content=\"0;URL=MainPage.php?pageid=ViewSub&event_id=".$eventid."\">";
          }
          }else{
            echo '<script>alert("Student Role has been posted already. You cannot change the same role once you have assigned it")</script>';
          }
        }  
        
        ?>
         <?php
          
          
            if(($_GET['pageid'] == 'ViewSub') && isset($_POST['selectapp3']) && isset($_GET['event_id'])  && isset($_GET['uid'])){
            $sqls = "UPDATE tblsubmission SET Roles='$App3',rateby_id='$user_id' WHERE event_id =".$_GET['event_id']." AND uid=".$_GET['uid']."";
            $result12 = $conn->query($sqls);
            $resultB12 =mysqli_affected_rows($conn); 

            $sqls = "UPDATE tblsubmission T SET attendance=1,Points=FORMAT(((SELECT points FROM tblroles WHERE T.Roles=tblroles.role_id)+othpoints)*.50,2)+numhrs1  WHERE event_id =".$_GET['event_id']." AND uid=".$_GET['uid']."";
            $result12 = $conn->query($sqls);
            $resultB12 =mysqli_affected_rows($conn); 
            date_default_timezone_set('Asia/Manila');
            $dateposted = date("Y-m-d H:i:s");
            $postedby= $_SESSION['user_id'];
            echo "<meta http-equiv=\"refresh\" content=\"0;URL=MainPage.php?pageid=ViewSub&event_id=".$eventid."\">";
          }
        
        ?>
        
        <script type="text/javascript">
  function enable(){
    document.getElementById("btnupdate").disabled = true;   

    
}
  </script>
</form>
</html>
</div>
</center>

