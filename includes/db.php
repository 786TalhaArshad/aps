<?php
// Database connection
$host = "localhost";
$user = "aps";
$pass = "";
$dbname = "aps";

$conn = mysqli_connect($host, $user, $pass, $dbname);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Return the shift's logical date (shift runs 9am → next morning 9am)
function getShiftDate() {
    $hour = (int)date('H');
    if ($hour < 9) {
        return date('Y-m-d', strtotime('-1 day'));
    }
    return date('Y-m-d');
}
?>