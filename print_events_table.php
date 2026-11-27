<?php
// Get course from URL
$course = isset($_GET['course']) ? $_GET['course'] : '';
if ($course == 'AllEngineeringPrograms') {
    $course = 'All Engineering Programs';
}

// Prepare the query based on the course
if ($course == 'All Engineering Programs') {
    $query = "SELECT EV.event_id, EV.event_name, EV.event_info, EV.event_details, EV.isDonation, EV.isDiscipline,
                     DATE_FORMAT(EV.date_start, '%b %d, %Y') as date_start,
                     DATE_FORMAT(EV.timestart, '(%l:%i%p)') as timestart,
                     DATE_FORMAT(EV.date_end, '%b %d, %Y') as date_end,
                     DATE_FORMAT(EV.timeend, '(%l:%i%p)') as timeend,
                     EV.course, EV.yr, EV.no_of_hrs, EV.event_points, EV.dateposted,
                     U.firstName, U.lastName, EV.participant_limit, EV.current_participant_count
              FROM tblevent EV
              LEFT JOIN tblusers U ON EV.user_id = U.user_id
              ORDER BY EV.course ASC, EV.date_start ASC, EV.timestart ASC";
} else {
    $query = "SELECT EV.event_id, EV.event_name, EV.event_info, EV.event_details, EV.isDonation, EV.isDiscipline,
                     DATE_FORMAT(EV.date_start, '%b %d, %Y') as date_start,
                     DATE_FORMAT(EV.timestart, '(%l:%i%p)') as timestart,
                     DATE_FORMAT(EV.date_end, '%b %d, %Y') as date_end,
                     DATE_FORMAT(EV.timeend, '(%l:%i%p)') as timeend,
                     EV.course, EV.yr, EV.no_of_hrs, EV.event_points, EV.dateposted,
                     U.firstName, U.lastName, EV.participant_limit, EV.current_participant_count
              FROM tblevent EV
              LEFT JOIN tblusers U ON EV.user_id = U.user_id
              WHERE EV.course = ?
              ORDER BY EV.date_start ASC, EV.timestart ASC";
}

function getAcademicYearAndTerm($dateposted) {
    $date = DateTime::createFromFormat('Y-m-d H:i:s', $dateposted);
    if (!$date) {
        return 'Invalid Date'; // Handle invalid date format
    }
    
    $month = (int)$date->format('n'); // 1-12
    $year = (int)$date->format('Y');
    
    // First semester: August to December
    // Second semester: January to June
    if ($month >= 8 && $month <= 12) {
        return ($year) . '-' . ($year + 1) . ' 1st Semester';
    } else if ($month >= 1 && $month <= 6) {
        return ($year - 1) . '-' . $year . ' 2nd Semester';
    } else {
        return ($year - 1) . '-' . $year . ' Summer';
    }
}

$stmt = $conn->prepare($query);
if ($course != 'All Engineering Programs') {
    $stmt->bind_param("s", $course);
}
$stmt->execute();
$result = $stmt->get_result();

// Start building the HTML table
$html = '<h2 style="text-align: center;">Report on CES Activities';
if ($course != 'All Engineering Programs') {
    $html .= ' for ' . htmlspecialchars($course);
} else {
    $html .= ' for All Engineering Programs';
}
$html .= '</h2>';

// Check if there are any results
if ($result->num_rows == 0) {
    // No events found
    $html .= '<p style="text-align: center; font-style: italic; margin: 20px 0;">No events found for ' . htmlspecialchars($course) . '</p>';
} else if ($course != 'All Engineering Programs') {
    $html .= '<table border="1" cellpadding="8" style="width: 100%; margin: 0 auto;">
        <thead>
            <tr style="background-color: #f3fff5;">
                <th style="font-weight: bold; text-align: center; vertical-align: middle; width: 4%;"></th>
                <th style="font-weight: bold; text-align: center; vertical-align: middle; ">Academic Year & Term</th>
                <th style="font-weight: bold; text-align: center; vertical-align: middle; ">Name of Activity</th>
                <th style="font-weight: bold; text-align: center; vertical-align: middle; ">Event Type</th>
                <th style="font-weight: bold; text-align: center; vertical-align: middle; ">Description</th>
                <th style="font-weight: bold; text-align: center; vertical-align: middle; ">Start Date & Time</th>
                <th style="font-weight: bold; text-align: center; vertical-align: middle; ">End Date & Time</th>
                <th style="font-weight: bold; text-align: center; vertical-align: middle; ">Venue</th>
                <th style="font-weight: bold; text-align: center; vertical-align: middle; ">Number of Participants</th>
                <th style="font-weight: bold; text-align: center; vertical-align: middle; ">Participant Year Level</th>
                <th style="font-weight: bold; text-align: center; vertical-align: middle; ">Minimum CES Points (Role)</th>
                <th style="font-weight: bold; text-align: center; vertical-align: middle; ">Maximum CES Points (Role)</th>
            </tr>
        </thead>
        <tbody>';
    $rowNumber = 1;
    while ($row = $result->fetch_assoc()) {
        $eventType = '';
        if ($row["isDonation"] == 1 && $row["isDiscipline"] == 0) {
            $eventType = 'Non-Discipline';
        } else if ($row["isDiscipline"] == 1 && ($row["isDonation"] == 0 || $row["isDonation"] == NULL || $row["isDonation"] == '')) {
            $eventType = 'Discipline';
        } else if (($row["isDonation"] == 0 || $row["isDonation"] == NULL || $row["isDonation"] == '') && ($row["isDiscipline"] == 0 || $row["isDiscipline"] == NULL || $row["isDiscipline"] == '')) {
            $eventType = 'Non-Discipline';
        }
        $html .= '<tr>
            <td style="text-align: center; vertical-align: middle; width: 4%;">'. $rowNumber . '</td>
            <td style="text-align: center; vertical-align: middle;">' . getAcademicYearAndTerm(htmlspecialchars($row['dateposted'])) . '</td>
            <td style="text-align: left; vertical-align: middle;">' . htmlspecialchars($row['event_name']) . '</td>
            <td style="text-align: center; vertical-align: middle;">' . $eventType . '</td>
            <td style="text-align: left; vertical-align: middle;">' . htmlspecialchars($row['event_info']) . '</td>
            <td style="text-align: center; vertical-align: middle;">' . htmlspecialchars($row['date_start']) . '<br>' . htmlspecialchars($row['timestart']) . '</td>
            <td style="text-align: center; vertical-align: middle;">' . htmlspecialchars($row['date_end']) . '<br>' . htmlspecialchars($row['timeend']) . '</td>
            <td style="text-align: left; vertical-align: middle;">' . htmlspecialchars($row['event_details']) . '</td>
            <td style="text-align: center; vertical-align: middle;">' . htmlspecialchars($row['current_participant_count']) . ' / ' . htmlspecialchars($row['participant_limit']) . '</td>
            <td style="text-align: center; vertical-align: middle;">' . htmlspecialchars($row['yr']) . '</td>';

        if ($row["isDonation"] == 1) {
            // For donation events, get min points from tblevent_donation_points
            $minPointsQuery = "SELECT MIN(points) as min_points FROM tblevent_donation_points WHERE event_id = " . $row['event_id'];
            $minPointsResult = $conn->query($minPointsQuery);
            $minPoints = $minPointsResult->fetch_assoc()['min_points'];
            $html .= '<td style="text-align: center; vertical-align: middle;">' . htmlspecialchars($minPoints ?? 'N/A') . '</td>';
        } else {
            // For discipline/non-discipline events, calculate using formula
            // Fetch formula from tblformula
            $queryFormula = "SELECT formula_text FROM tblformula WHERE formula_id = 1";
            $resultFormula = $conn->query($queryFormula);
            $formulaText = $resultFormula->fetch_assoc()['formula_text'];
            
            // Replace percentage with decimal
            $formulaText = preg_replace_callback('/(\d+)%/', function($matches) {
                return $matches[1] / 100;
            }, $formulaText);
            
            // Get minimum role points
            $minRoleQuery = "SELECT MIN(points) as min_role_points FROM tblroles";
            $minRoleResult = $conn->query($minRoleQuery);
            $minRolePoints = $minRoleResult->fetch_assoc()['min_role_points'];
            
            // Replace placeholders with actual values
            $roleFormula = str_replace('SELECT Role FROM tblevent WHERE event_id = $event_id', $minRolePoints, $formulaText);
            $placeholders = [
                'SELECT beneficiary FROM tblevent WHERE event_id = $event_id' => "(SELECT beneficiary FROM tblevent WHERE event_id = {$row['event_id']})",
                'SELECT approach FROM tblevent WHERE event_id = $event_id' => "(SELECT approach FROM tblevent WHERE event_id = {$row['event_id']})",
                'SELECT scope FROM tblevent WHERE event_id = $event_id' => "(SELECT scope FROM tblevent WHERE event_id = {$row['event_id']})",
                'SELECT nature_of_event FROM tblevent WHERE event_id = $event_id' => "(SELECT nature_of_event FROM tblevent WHERE event_id = {$row['event_id']})",
                'SELECT no_of_hrs FROM tblevent WHERE event_id = $event_id' => "(SELECT no_of_hrs FROM tblevent WHERE event_id = {$row['event_id']})"
            ];
            
            foreach ($placeholders as $key => $value) {
                $roleFormula = str_replace($key, $value, $roleFormula);
            }
            
            $points_query = "SELECT FORMAT(({$roleFormula}), 2) as points";
            $points_result = $conn->query($points_query);
            $html .= '<td style="text-align: center; vertical-align: middle;">' . htmlspecialchars($points_result->fetch_assoc()['points']) . '</td>';
        }

        if ($row["isDonation"] == 1) {
            // For donation events, get max points from tblevent_donation_points
            $maxPointsQuery = "SELECT MAX(points) as max_points FROM tblevent_donation_points WHERE event_id = " . $row['event_id'];
            $maxPointsResult = $conn->query($maxPointsQuery);
            $maxPoints = $maxPointsResult->fetch_assoc()['max_points'];
            $html .= '<td style="text-align: center; vertical-align: middle;">' . htmlspecialchars($maxPoints ?? 'N/A') . '</td>';
        } else {
            // For discipline/non-discipline events, calculate using formula
            // Get maximum role points
            $maxRoleQuery = "SELECT MAX(points) as max_role_points FROM tblroles";
            $maxRoleResult = $conn->query($maxRoleQuery);
            $maxRolePoints = $maxRoleResult->fetch_assoc()['max_role_points'];
            
            // Replace role points in formula
            $roleFormula = str_replace('SELECT Role FROM tblevent WHERE event_id = $event_id', $maxRolePoints, $formulaText);
            
            // Placeholders already replaced above, reuse them
            foreach ($placeholders as $key => $value) {
                $roleFormula = str_replace($key, $value, $roleFormula);
            }
            
            $points_query = "SELECT FORMAT(({$roleFormula}), 2) as points";
            $points_result = $conn->query($points_query);
            $html .= '<td style="text-align: center; vertical-align: middle;">' . htmlspecialchars($points_result->fetch_assoc()['points']) . '</td>';
        }

        $html .= '</tr>';
        $rowNumber++;

    }

    $html .= '</tbody>
        </table>';
} else {
    $html .= '<table border="1" cellpadding="7" style="width: 100%; margin: 0 auto;">
        <thead>
        <tr style="background-color: #f3fff5;">
            <th style="font-weight: bold; text-align: center; vertical-align: middle; width: 4%;"></th>
            <th style="font-weight: bold; text-align: center; vertical-align: middle; ">Academic Year & Term</th>
            <th style="font-weight: bold; text-align: center; vertical-align: middle; ">Name of Activity</th>
            <th style="font-weight: bold; text-align: center; vertical-align: middle; ">Event Type</th>
            <th style="font-weight: bold; text-align: center; vertical-align: middle; ">Description</th>
            <th style="font-weight: bold; text-align: center; vertical-align: middle; ">Start Date & Time</th>
            <th style="font-weight: bold; text-align: center; vertical-align: middle; ">End Date & Time</th>
            <th style="font-weight: bold; text-align: center; vertical-align: middle; ">Venue</th>
            <th style="font-weight: bold; text-align: center; vertical-align: middle; ">Number of Participants</th>
            <th style="font-weight: bold; text-align: center; vertical-align: middle; ">Participant Year Level</th>
            <th style="font-weight: bold; text-align: center; vertical-align: middle; ">Participant Course</th>
            <th style="font-weight: bold; text-align: center; vertical-align: middle; ">Minimum CES Points (Role)</th>
            <th style="font-weight: bold; text-align: center; vertical-align: middle; ">Maximum CES Points (Role)</th>
        </tr>
        </thead>
        <tbody>';
    $rowNumber = 1;
    while ($row = $result->fetch_assoc()) {
        $eventType = '';
        if ($row["isDonation"] == 1 && $row["isDiscipline"] == 0) {
            $eventType = 'Non-Discipline';
        } else if ($row["isDiscipline"] == 1 && ($row["isDonation"] == 0 || $row["isDonation"] == NULL || $row["isDonation"] == '')) {
            $eventType = 'Discipline';
        } else if (($row["isDonation"] == 0 || $row["isDonation"] == NULL || $row["isDonation"] == '') && ($row["isDiscipline"] == 0 || $row["isDiscipline"] == NULL || $row["isDiscipline"] == '')) {
            $eventType = 'Non-Discipline';
        }
        $html .= '<tr>
            <td style="text-align: center; vertical-align: middle; width: 4%;">'. $rowNumber . '</td>
            <td style="text-align: center; vertical-align: middle;">' . getAcademicYearAndTerm(htmlspecialchars($row['dateposted'])) . '</td>
            <td style="text-align: left; vertical-align: middle;">' . htmlspecialchars($row['event_name']) . '</td>
            <td style="text-align: center; vertical-align: middle;">' . $eventType . '</td>
            <td style="text-align: left; vertical-align: middle;">' . htmlspecialchars($row['event_info']) . '</td>
            <td style="text-align: center; vertical-align: middle;">' . htmlspecialchars($row['date_start']) . '<br>' . htmlspecialchars($row['timestart']) . '</td>
            <td style="text-align: center; vertical-align: middle;">' . htmlspecialchars($row['date_end']) . '<br>' . htmlspecialchars($row['timeend']) . '</td>
            <td style="text-align: left; vertical-align: middle;">' . htmlspecialchars($row['event_details']) . '</td>
            <td style="text-align: center; vertical-align: middle;">' . htmlspecialchars($row['current_participant_count']) . ' / ' . htmlspecialchars($row['participant_limit']) . '</td>
            <td style="text-align: center; vertical-align: middle;">' . htmlspecialchars($row['yr']) . '</td>
            <td style="text-align: center; vertical-align: middle;">' . htmlspecialchars($row['course']) . '</td>';
        $rowNumber++;

        if ($row["isDonation"] == 1) {
            // For donation events, get min points from tblevent_donation_points
            $minPointsQuery = "SELECT MIN(points) as min_points FROM tblevent_donation_points WHERE event_id = " . $row['event_id'];
            $minPointsResult = $conn->query($minPointsQuery);
            $minPoints = $minPointsResult->fetch_assoc()['min_points'];
            $html .= '<td style="text-align: center; vertical-align: middle;">' . htmlspecialchars($minPoints ?? 'N/A') . '</td>';
        } else {
            // For discipline/non-discipline events, calculate using formula
            // Fetch formula from tblformula
            $queryFormula = "SELECT formula_text FROM tblformula WHERE formula_id = 1";
            $resultFormula = $conn->query($queryFormula);
            $formulaText = $resultFormula->fetch_assoc()['formula_text'];
            
            // Replace percentage with decimal
            $formulaText = preg_replace_callback('/(\d+)%/', function($matches) {
                return $matches[1] / 100;
            }, $formulaText);
            
            // Get minimum role points
            $minRoleQuery = "SELECT MIN(points) as min_role_points FROM tblroles";
            $minRoleResult = $conn->query($minRoleQuery);
            $minRolePoints = $minRoleResult->fetch_assoc()['min_role_points'];
            
            // Replace placeholders with actual values
            $roleFormula = str_replace('SELECT Role FROM tblevent WHERE event_id = $event_id', $minRolePoints, $formulaText);
            $placeholders = [
                'SELECT beneficiary FROM tblevent WHERE event_id = $event_id' => "(SELECT beneficiary FROM tblevent WHERE event_id = {$row['event_id']})",
                'SELECT approach FROM tblevent WHERE event_id = $event_id' => "(SELECT approach FROM tblevent WHERE event_id = {$row['event_id']})",
                'SELECT scope FROM tblevent WHERE event_id = $event_id' => "(SELECT scope FROM tblevent WHERE event_id = {$row['event_id']})",
                'SELECT nature_of_event FROM tblevent WHERE event_id = $event_id' => "(SELECT nature_of_event FROM tblevent WHERE event_id = {$row['event_id']})",
                'SELECT no_of_hrs FROM tblevent WHERE event_id = $event_id' => "(SELECT no_of_hrs FROM tblevent WHERE event_id = {$row['event_id']})"
            ];
            
            foreach ($placeholders as $key => $value) {
                $roleFormula = str_replace($key, $value, $roleFormula);
            }
            
            $points_query = "SELECT FORMAT(({$roleFormula}), 2) as points";
            $points_result = $conn->query($points_query);
            $html .= '<td style="text-align: center; vertical-align: middle;">' . htmlspecialchars($points_result->fetch_assoc()['points']) . '</td>';
        }

        if ($row["isDonation"] == 1) {
            // For donation events, get max points from tblevent_donation_points
            $maxPointsQuery = "SELECT MAX(points) as max_points FROM tblevent_donation_points WHERE event_id = " . $row['event_id'];
            $maxPointsResult = $conn->query($maxPointsQuery);
            $maxPoints = $maxPointsResult->fetch_assoc()['max_points'];
            $html .= '<td style="text-align: center; vertical-align: middle;">' . htmlspecialchars($maxPoints ?? 'N/A') . '</td>';
        } else {
            // For discipline/non-discipline events, calculate using formula
            // Get maximum role points
            $maxRoleQuery = "SELECT MAX(points) as max_role_points FROM tblroles";
            $maxRoleResult = $conn->query($maxRoleQuery);
            $maxRolePoints = $maxRoleResult->fetch_assoc()['max_role_points'];
            
            // Replace role points in formula
            $roleFormula = str_replace('SELECT Role FROM tblevent WHERE event_id = $event_id', $maxRolePoints, $formulaText);
            
            // Placeholders already replaced above, reuse them
            foreach ($placeholders as $key => $value) {
                $roleFormula = str_replace($key, $value, $roleFormula);
            }
            
            $points_query = "SELECT FORMAT(({$roleFormula}), 2) as points";
            $points_result = $conn->query($points_query);
            $html .= '<td style="text-align: center; vertical-align: middle;">' . htmlspecialchars($points_result->fetch_assoc()['points']) . '</td>';
        }

        $html .= '</tr>';
    }

    $html .= '</tbody>
        </table>';
}


// Add generation date at the bottom
$html .= '<p style="text-align: right; font-size: 8pt; font-style: italic; margin-top: 10px;">Generated on: ' . date('F d, Y h:i A') . '</p>';

// The HTML will be captured by ob_get_clean() in print_events.php
echo $html;
?>