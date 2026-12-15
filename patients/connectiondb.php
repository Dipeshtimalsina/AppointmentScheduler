<?php

$servername = "ethiodeploy-shared-mysql";
$username = "u_cmxok7e1w00u101l8e7on81c3";
$password = getenv("DB_PASSWORD");
$dbname = "a_cmxok7e1w00u101l8e7on81c3";

$conn = new mysqli(
    $servername,
    $username,
    $password,
    $dbname,
    3306
);

if ($conn->connect_error) {
    error_log($conn->connect_error);
    die("Database connection failed.");
}
?>
