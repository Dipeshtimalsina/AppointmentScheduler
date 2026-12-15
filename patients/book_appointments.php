<?php
session_start();
include('connectiondb.php');

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$doctor = $_POST['doctor'] ?? '';
$procedure = $_POST['procedure'] ?? '';
$appointment_date = $_POST['appointment_date'] ?? '';
$appointment_time = $_POST['selected_time'] ?? '';
$appointment_status = 'pending'; 

if ($appointment_time && (strpos($appointment_time, 'AM') !== false || strpos($appointment_time, 'PM') !== false)) {
    $appointment_time = date("H:i:s", strtotime($appointment_time));
}

if ($doctor && $procedure && $appointment_date && $appointment_time) {
    $stmt = $conn->prepare("INSERT INTO booked_appointments (user_id, doctor, appointment_date, appointment_time, procedure_name, status) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isssss", $user_id, $doctor, $appointment_date, $appointment_time, $procedure, $appointment_status);

    if ($stmt->execute()) {
        $_SESSION['latest_appointment'] = [
            'doctor' => $doctor,
            'procedure' => $procedure,
            'appointment_date' => $appointment_date,
            'appointment_time' => $appointment_time,
        ];

        $_SESSION['success_message'] = "Appointment booked successfully! Awaiting doctor's confirmation.";
        header("Location: dash.php");
        exit();
    } else {
        $_SESSION['error_message'] = "Error booking appointment: " . $stmt->error;
    }

    $stmt->close();
} else {
    echo "Please fill in all fields.";
}

$conn->close();
?>