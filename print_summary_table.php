<?php
// Get course from URL
$course = isset($_GET['course']) ? $_GET['course'] : '';
if ($course == 'AllEngineeringPrograms') {
    $course = 'All Engineering Programs';
}

// Prepare the query based on the course
if ($course == 'All Engineering Programs') {
    $query = "SELECT 
                S.uid, 
                U.firstName, 
                U.lastName, 
                U.idnum AS id_num,
                U.course,
                U.yr,
                IFNULL(SUM(S.Points), 0) AS pnts
            FROM 
                tblsubmission S
            LEFT JOIN 
                tblusers U ON S.uid = U.user_id
            LEFT JOIN 
                tblroles R ON S.Roles = R.role_id
            GROUP BY 
                S.uid, U.firstName, U.lastName, U.idnum, U.course
            ORDER BY 
                U.course ASC, U.lastName ASC";
} else {
    $query = "SELECT 
                S.uid, 
                U.firstName, 
                U.lastName, 
                U.idnum AS id_num,
                U.course,
                U.yr,
                IFNULL(SUM(S.Points), 0) AS pnts
            FROM 
                tblsubmission S
            LEFT JOIN 
                tblusers U ON S.uid = U.user_id
            LEFT JOIN 
                tblroles R ON S.Roles = R.role_id
            WHERE 
                U.course = ?
            GROUP BY 
                S.uid, U.firstName, U.lastName, U.idnum, U.course
            ORDER BY 
                U.lastName ASC";
}

$stmt = $conn->prepare($query);
if ($course != 'All Engineering Programs') {
    $stmt->bind_param("s", $course);
}
$stmt->execute();
$result = $stmt->get_result();

// Start building the HTML table
$html = '<h2 style="text-align: center; color: black;">Report on Student Status';
if ($course != 'All Engineering Programs') {
    $html .= ' for ' . htmlspecialchars($course);
} else {
    $html .= ' for All Engineering Programs';
}
$html .= '</h2>';

// Check if there are any results
if ($result->num_rows == 0) {
    // No students found
    $html .= '<p style="text-align: center; font-style: italic; margin: 20px 0;">No students found for ' . htmlspecialchars($course) . '</p>';
} else if ($course != 'All Engineering Programs') {
    // Students found, create the table
    $html .= '<table border="1" cellpadding="4" style="width: 100%;">
        <thead>
            <tr style="background-color: #f3fff5;">
                <th style="font-weight: bold; text-align: center; vertical-align: middle; width: 4%;"></th>
                <th style="font-weight: bold; text-align: center; vertical-align: middle;">ID Number</th>
                <th style="font-weight: bold; text-align: center; vertical-align: middle;">Name of Student</th>
                <th style="font-weight: bold; text-align: center; vertical-align: middle;">Year Level</th>
                <th style="font-weight: bold; text-align: center; vertical-align: middle;">Accumulated CES Points</th>
                <th style="font-weight: bold; text-align: center; vertical-align: middle;">CES Clearance Status</th>
                <th style="font-weight: bold; text-align: center; vertical-align: middle;">Lacking CES Points</th>
            </tr>
        </thead>
        <tbody>';
    $row_number = 1;
    while ($row = $result->fetch_assoc()) {
        $html .= '<tr>
            <td style="text-align: center; vertical-align: middle; width: 4%;">' . htmlspecialchars($row_number) . '</td>
            <td style="text-align: center; vertical-align: middle;">' . htmlspecialchars($row['id_num']) . '</td>
            <td style="text-align: left; vertical-align: middle;">' . htmlspecialchars($row['lastName'] . ', ' . $row['firstName']) . '</td>
            <td style="text-align: center; vertical-align: middle;">' . htmlspecialchars($row['yr']) . '</td>
            <td style="text-align: center; vertical-align: middle;">' . htmlspecialchars(number_format($row['pnts'], 2)) . '</td>';
        if ($row['pnts'] >= 60) {
            $html .= '<td style="text-align: center; vertical-align: middle; color: #264B2B;">Cleared</td>';
        } else {
            $html .= '<td style="text-align: center; vertical-align: middle; color: #FF0000;">Not Cleared</td>';
        }

        $html .= '<td style="text-align: center; vertical-align: middle;">' . htmlspecialchars(number_format(60 - $row['pnts'], 2)) . '</td>';

        $html .= '</tr>';
        $row_number++;
    }

    $html .= '</tbody>
        </table>';
} else {
    // Students found, create the table
    $html .= '<table border="1" cellpadding="4" style="width: 100%;">
        <thead>
            <tr style="background-color: #f3fff5;">
                <th style="font-weight: bold; text-align: center; vertical-align: middle; width: 4%;"></th>
                <th style="font-weight: bold; text-align: center; vertical-align: middle;">ID Number</th>
                <th style="font-weight: bold; text-align: center; vertical-align: middle;">Name of Student</th>
                <th style="font-weight: bold; text-align: center; vertical-align: middle;">Course</th>
                <th style="font-weight: bold; text-align: center; vertical-align: middle;">Year Level</th>
                <th style="font-weight: bold; text-align: center; vertical-align: middle;">Accumulated CES Points</th>
                <th style="font-weight: bold; text-align: center; vertical-align: middle;">CES Clearance Status</th>
                <th style="font-weight: bold; text-align: center; vertical-align: middle;">Lacking CES Points</th>
            </tr>
        </thead>
        <tbody>';
    $row_number = 1;
    while ($row = $result->fetch_assoc()) {
        $html .= '<tr>
            <td style="text-align: center; vertical-align: middle; width: 4%;">' . htmlspecialchars($row_number) . '</td>
            <td style="text-align: center; vertical-align: middle;">' . htmlspecialchars($row['id_num']) . '</td>
            <td style="text-align: left; vertical-align: middle;">' . htmlspecialchars($row['lastName'] . ', ' . $row['firstName']) . '</td>
            <td style="text-align: center; vertical-align: middle;">' . htmlspecialchars($row['course']) . '</td>
            <td style="text-align: center; vertical-align: middle;">' . htmlspecialchars($row['yr']) . '</td>
            <td style="text-align: center; vertical-align: middle;">' . htmlspecialchars(number_format($row['pnts'], 2)) . '</td>';
        if ($row['pnts'] >= 60) {
            $html .= '<td style="text-align: center; vertical-align: middle; color: #264B2B;">Cleared</td>';
        } else {
            $html .= '<td style="text-align: center; vertical-align: middle; color: #FF0000;">Not Cleared</td>';
        }

        $html .= '<td style="text-align: center; vertical-align: middle;">' . htmlspecialchars(number_format(60 - $row['pnts'], 2)) . '</td>';

        $html .= '</tr>';
        $row_number++;
    }

    $html .= '</tbody>
        </table>';
}

// Add generation date at the bottom
$html .= '<p style="text-align: right; font-size: 8pt; font-style: italic; margin-top: 10px;">Generated on: ' . date('F d, Y h:i A') . '</p>';

// The HTML will be captured by ob_get_clean() in print_summary.php
echo $html;
?>