<?php
session_start();
include('../patients/connectiondb.php'); 

if (!isset($_SESSION['admin_id'])) {
    error_log("Session admin_id not set in accept_appointment.php");
    header("Location: login.php");
    exit();
}

if (isset($_GET['id'])) {
    $appointment_id = $_GET['id'];
    $type = $_GET['type'] ?? 'Today'; 
    $update_query = "UPDATE booked_appointments SET status = 'accepted' WHERE id = ?";
    $stmt = $conn->prepare($update_query);
    if ($stmt === false) {
        error_log("Prepare failed in accept_appointment.php: " . $conn->error);
        $_SESSION['error_message'] = "Internal error occurred.";
        $redirect = $_GET['redirect'] ?? 'dashboard.php?section=appointments&type=' . urlencode($type) . '&date=';
        header("Location: $redirect");
        exit();
    }
    $stmt->bind_param("i", $appointment_id);

    if ($stmt->execute()) {
        $select_query = "SELECT user_id FROM booked_appointments WHERE id = ?";
        $stmt2 = $conn->prepare($select_query);
        $stmt2->bind_param("i", $appointment_id);
        $stmt2->execute();

        $result = $stmt2->get_result();
        if ($row = $result->fetch_assoc()) {
            $user_id = $row['user_id'];

            $type_notif = 'appointment_accepted';
            $message = 'Your appointment has been accepted.';
            $insert_stmt = $conn->prepare("INSERT INTO notifications (user_id, type, message) VALUES (?, ?, ?)");
            $insert_stmt->bind_param("iss", $user_id, $type_notif, $message);
            $insert_stmt->execute();
            $insert_stmt->close();
        }
        $stmt2->close();

        $_SESSION['success_message'] = "Appointment accepted successfully!";
    } else {
        $_SESSION['error_message'] = "Error accepting appointment: " . $stmt->error;
    }

    $stmt->close();
    $conn->close();

    $redirect = "dashboard.php?section=appointments&type=" . urlencode($type) . "&date=";
    header("Location: $redirect");
    exit();
} else {
    $_SESSION['error_message'] = "Invalid request: Appointment ID not provided.";
    $redirect = $_GET['redirect'] ?? 'dashboard.php?section=appointments&type=Today&date=';
    header("Location: $redirect");
    exit();
}
?>