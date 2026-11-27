<?php
/**
 * Database connection
 * Includes the database connection file
 * Used for connecting to the database
 */
if ($_SERVER['HTTP_HOST'] == 'localhost' || $_SERVER['HTTP_HOST'] == '127.0.0.1') {
    // Localhost configuration (Testing purposes only)
    $server = 'localhost';
    $username = 'root';
    $password = '';
    $dbname = 'database1';
} else {
    // Production server configuration
    $server = 'localhost'; //hostname
    $username = 'u565864691_usc_ces_user';
    $password = 'USCcescebu123!';
    $dbname = 'u565864691_uscces';
}

$conn = mysqli_connect($server, $username, $password, $dbname);

if (!$conn) {
    die('Connection Failed: ' . mysqli_connect_error());
}
?>