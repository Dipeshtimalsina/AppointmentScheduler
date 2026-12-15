<?php
require 'connectiondb.php';

if (isset($_GET['id'])) {
    $appointment_id = $_GET['id'];

    $query = "UPDATE booked_appointments SET status='canceled'WHERE id=?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $appointment_id);

    if ($stmt->execute()) {
        header("Location: dash.php?msg=Appointment Canceled");
    } else {
        header("Location: dash.php?msg=Error Cancelling Appointment");
    }
}
?>