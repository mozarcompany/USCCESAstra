<?php
include("db_connection.php");

if (isset($_POST['calculate_roles'])) {
    // Get the formula from database
    $formula_query = "SELECT formula_text FROM tblformula WHERE formula_id = 1";
    $formula_result = $conn->query($formula_query);
    $formula_text = $formula_result->fetch_assoc()['formula_text'];

    // Get values from POST
    $beneficiary_id = $_POST['beneficiary'];
    $app_id = $_POST['approach'];
    $scope_id = $_POST['scope'];
    $nat_id = $_POST['nature'];

    $hours = $_POST['hours'];

    // Retrieve points for each ID from respective tables
    $beneficiary_points_result = mysqli_query($conn, "SELECT ben_points FROM tblevent_ben WHERE ben_id = '$beneficiary_id'");
    $app_points_result = mysqli_query($conn, "SELECT app_points FROM tblevent_app WHERE app_id = '$app_id'");
    $scope_points_result = mysqli_query($conn, "SELECT scope_points FROM tblevent_scope WHERE scope_id = '$scope_id'");
    $nat_points_result = mysqli_query($conn, "SELECT nat_points FROM tblevent_nat WHERE nat_id = '$nat_id'");

    // Fetch points from the result sets
    $beneficiary_points = mysqli_fetch_assoc($beneficiary_points_result)['ben_points'];
    $app_points = mysqli_fetch_assoc($app_points_result)['app_points'];
    $scope_points = mysqli_fetch_assoc($scope_points_result)['scope_points'];
    $nat_points = mysqli_fetch_assoc($nat_points_result)['nat_points'];

    // Get all roles
    $roles_query = "SELECT * FROM tblroles ORDER BY points ASC";
    $roles_result = $conn->query($roles_query);
    
    $calculations = array();
    
    while ($role = mysqli_fetch_assoc($roles_result)) {
        // Create a copy of formula text for this role
        $roleFormula = $formula_text;
        
        // Replace percentage with decimal first
        $roleFormula = preg_replace_callback('/(\d+)%/', function($matches) {
            return $matches[1] / 100;
        }, $roleFormula);
        
        // Replace placeholders with actual values
        $placeholders = [
            'SELECT Role FROM tblevent WHERE event_id = $event_id' => $role['points'],
            'SELECT beneficiary FROM tblevent WHERE event_id = $event_id' => $beneficiary_points,
            'SELECT approach FROM tblevent WHERE event_id = $event_id' => $app_points,
            'SELECT scope FROM tblevent WHERE event_id = $event_id' => $scope_points,
            'SELECT nature_of_event FROM tblevent WHERE event_id = $event_id' => $nat_points,
            'SELECT no_of_hrs FROM tblevent WHERE event_id = $event_id' => $hours
        ];

        // Replace all placeholders with their values
        foreach ($placeholders as $key => $value) {
            $roleFormula = str_replace($key, $value, $roleFormula);
        }
        
        // Calculate points using the formula
        $points_query = "SELECT FORMAT(({$roleFormula}), 2) as points";
        
        try {
            $points_result = $conn->query($points_query);
            if (!$points_result) {
                throw new Exception($conn->error);
            }
            $points = $points_result->fetch_assoc()['points'];
            
            $calculations[] = array(
                'role' => $role['role'],
                'role_points' => $role['points'],
                'points' => $points
            );
        } catch (Exception $e) {
            error_log("Error in formula calculation: " . $points_query);
            error_log("Error message: " . $e->getMessage());
            
            $calculations[] = array(
                'role' => $role['role'],
                'points' => 'Error calculating points'
            );
        }
    }
    
    header('Content-Type: application/json');
    echo json_encode($calculations);
    exit;
}
?>