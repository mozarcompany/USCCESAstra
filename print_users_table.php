<?php
// Get course from URL
$course = isset($_GET['course']) ? $_GET['course'] : '';
if ($course == 'AllEngineeringPrograms') {
    $course = 'All Engineering Programs';
}

// Prepare the query based on the course
if ($course == 'All Engineering Programs') {
    $query = "SELECT 
                user_id,
                idnum,
                user_name,
                firstName,
                lastName,
                course,
                yr,
                userType,
                emailAdd
            FROM 
                tblusers
            ORDER BY 
                CASE 
                    WHEN userType = 'CES Coordinator' THEN 1
                    WHEN userType = 'CES Representative' THEN 2
                    WHEN userType = 'Faculty' THEN 3
                    WHEN userType = 'Student' THEN 4
                    ELSE 5
                END,
                course ASC,
                lastName ASC";
} else {
    $query = "SELECT 
                user_id,
                idnum,
                user_name,
                firstName,
                lastName,
                course,
                yr,
                userType,
                emailAdd
            FROM 
                tblusers
            WHERE 
                course = ?
            ORDER BY 
                CASE 
                    WHEN userType = 'CES Coordinator' THEN 1
                    WHEN userType = 'CES Representative' THEN 2
                    WHEN userType = 'Faculty' THEN 3
                    WHEN userType = 'Student' THEN 4
                    ELSE 5
                END,
                lastName ASC";
}

$stmt = $conn->prepare($query);
if ($course != 'All Engineering Programs') {
    $stmt->bind_param("s", $course);
}
$stmt->execute();
$result = $stmt->get_result();

// Start building the HTML table
$html = '<h2 style="text-align: center;">List of Users';
if ($course != 'All Engineering Programs') {
    $html .= ' for ' . htmlspecialchars($course);
} else {
    $html .= ' for All Engineering Programs';
}
$html .= '</h2>';

// Check if there are any results
if ($result->num_rows == 0) {
    // No users found
    $html .= '<p style="text-align: center; font-style: italic; margin: 20px 0;">No users found for ' . htmlspecialchars($course) . '</p>';
} else {
    // Users found, create the table
    $html .= '<table border="1" cellpadding="4" style="width: 100%;">
        <thead>
            <tr style="background-color: #f3fff5;">
                <th style="font-weight: bold; text-align: center; vertical-align: middle; ">Row Number</th>
                <th style="font-weight: bold; text-align: center; vertical-align: middle; ">ID Number</th>
                <th style="font-weight: bold; text-align: center; vertical-align: middle; ">Username</th>
                <th style="font-weight: bold; text-align: center; vertical-align: middle; ">Name</th>';
    
    if ($course == 'All Engineering Programs') {
        $html .= '<th style="font-weight: bold; text-align: center; vertical-align: middle; ">Course</th>';
    }
    
    $html .= '<th style="font-weight: bold; text-align: center; vertical-align: middle; ">Year</th>
              <th style="font-weight: bold; text-align: center; vertical-align: middle; ">User Type</th>
              <th style="font-weight: bold; text-align: center; vertical-align: middle; ">Email Address</th>
            </tr>
        </thead>
        <tbody>';

    $rowNumber = 1; // Initialize row counter
    while ($row = $result->fetch_assoc()) {
        $html .= '<tr>
            <td style="text-align: center; vertical-align: middle;">' . $rowNumber . '</td>
            <td style="text-align: center; vertical-align: middle;">' . htmlspecialchars($row['idnum']) . '</td>
            <td style="text-align: center; vertical-align: middle;">' . htmlspecialchars($row['user_name']) . '</td>
            <td style="text-align: left; vertical-align: middle;">' . htmlspecialchars($row['lastName'] . ', ' . $row['firstName']) . '</td>';
        
        if ($course == 'All Engineering Programs') {
            $html .= '<td style="text-align: center; vertical-align: middle;">' . htmlspecialchars($row['course']) . '</td>';
        }
        
        $html .= '<td style="text-align: center; vertical-align: middle;">' . htmlspecialchars($row['yr']) . '</td>
            <td style="text-align: center; vertical-align: middle;">' . htmlspecialchars($row['userType']) . '</td>
            <td style="text-align: center; vertical-align: middle;">' . htmlspecialchars($row['emailAdd']) . '</td>
        </tr>';
        
        $rowNumber++; // Increment row counter
    }

    $html .= '</tbody></table>';
}

// Add generation date at the bottom
$html .= '<p style="text-align: right; font-size: 8pt; font-style: italic; margin-top: 10px;">Generated on: ' . date('F d, Y h:i A') . '</p>';

// The HTML will be captured by ob_get_clean() in print_users.php
echo $html;
?>