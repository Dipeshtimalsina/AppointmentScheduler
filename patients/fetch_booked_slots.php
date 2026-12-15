<?php
include('connectiondb.php');

$doctor = $_GET['doctor'] ?? '';
$appointment_date = $_GET['date'] ?? '';
$bookedSlots = [];

if ($doctor && $appointment_date) {
    $stmt = $conn->prepare("SELECT appointment_time FROM booked_appointments WHERE doctor = ? AND appointment_date = ? AND status != 'canceled'");
    $stmt->bind_param("ss", $doctor, $appointment_date);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $bookedSlots[] = date('g:i A', strtotime($row['appointment_time']));
    }

    $stmt->close();
}

echo json_encode($bookedSlots);
$conn->close();
?>
