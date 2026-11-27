<?php

$countCesPoints = "SELECT IFNULL(SUM(S.Points), 0) AS total_ces_points 
FROM tblsubmission S 
LEFT JOIN tblusers U ON S.uid = U.user_id 
WHERE U.idnum = '$id_num'";
$resultCesPoints = mysqli_query($conn, $countCesPoints);

if ($resultCesPoints) {
$row = mysqli_fetch_assoc($resultCesPoints);
$total_ces_points = $row['total_ces_points']; // Retrieve the total CES points for the user
} else {
// Handle the case where the query fails
$total_ces_points = 0; // Set total CES points to 0 or display an error message
}

?>