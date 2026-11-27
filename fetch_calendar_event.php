<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$userType = $_SESSION['userType'];
$yr = $_SESSION['yr'];
$course = $_SESSION['course'];

// Live Host
$connect = new PDO('mysql:host=localhost; dbname=u565864691_uscces', 'u565864691_usc_ces_user', 'USCcescebu123!');

// Testing in localhost
// $connect = new PDO('mysql:host=localhost; dbname=u565864691_uscces', 'root', '');

$data = array();

if ($userType == "Student") {
    $query = "SELECT DISTINCT EV.*, U.course AS user_course 
              FROM tblevent EV
              LEFT JOIN tblusers U ON U.user_id = :user_id
              WHERE EV.isCancelled = 0 AND (
                        (EV.course = :course AND EV.yr = :yr) OR 
                        (EV.course = :course AND EV.yr = 'All Year Levels') OR 
                        (EV.course = 'All Engineering Programs' AND EV.yr = :yr) OR
                        (EV.course = 'All Engineering Programs' AND EV.yr = 'All Year Levels')
                    )   
              GROUP BY EV.event_id";
    $user_id = $_SESSION['user_id'];
    $statement = $connect->prepare($query);
    $statement->bindParam(':user_id', $user_id, PDO::PARAM_INT);
    $statement->bindParam(':course', $course, PDO::PARAM_STR);
    $statement->bindParam(':yr', $yr, PDO::PARAM_STR);
} else if ($userType == "Faculty" || $userType == "CES Representative") {
    $query = "SELECT DISTINCT EV.*, U.course AS user_course 
              FROM tblevent EV
              LEFT JOIN tblusers U ON EV.course = U.course
              WHERE EV.isCancelled = 0 AND 
                        (EV.course = 'All Engineering Programs' OR 
                        EV.course IN (SELECT course FROM tblusers WHERE user_id = :user_id))
              GROUP BY EV.event_id";
    $user_id = $_SESSION['user_id'];
    $statement = $connect->prepare($query);
    $statement->bindParam(':user_id', $user_id, PDO::PARAM_INT);
} else {
    $query = "SELECT * FROM tblevent WHERE isCancelled = 0";
    $statement = $connect->prepare($query);
}

$statement->execute();

$result = $statement->fetchAll();

foreach ($result as $row) {
    $data[] = array(
        'id'   => $row["event_id"],
        'title'   => $row["event_name"],
        'start'   => $row["date_start"],
        'end'   => date('Y-m-d', strtotime($row["date_end"] . ' +1 day')),
        'user_id' => $row["user_id"]
    );
}

echo json_encode($data);

?>
