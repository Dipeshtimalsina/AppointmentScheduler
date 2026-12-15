<?php
session_start();
require_once '../patients/connectiondb.php';

if (!isset($_SESSION['admin_id'])) {
    error_log("Session admin_id not set in cancel_appointment.php");
    header("Location: login.php");
    exit();
}

if (isset($_GET['id'])) {
    $appointment_id = intval($_GET['id']);
    $type = $_GET['type'] ?? 'Today';
    $date = $_GET['date'] ?? '';
    $cancel_reason = isset($_GET['reason']) && !empty(trim($_GET['reason'])) 
        ? trim($_GET['reason']) 
        : "The doctor is not available at this time. Sorry for the inconvenience, please reschedule your appointment.";

    $stmt_get_doctor = $conn->prepare("SELECT doctor, user_id, appointment_date, appointment_time, procedure_name FROM booked_appointments WHERE id = ?");
    if (!$stmt_get_doctor) {
        error_log("Prepare failed: " . $conn->error);
        $_SESSION['appointment_message'] = "Error preparing query: " . $conn->error;
        $_SESSION['appointment_message_type'] = "error";
        header("Location: dashboard.php?section=appointments&type=" . urlencode($type) . "&date=" . urlencode($date));
        exit();
    }
    $stmt_get_doctor->bind_param("i", $appointment_id);
    $stmt_get_doctor->execute();
    $stmt_get_doctor->bind_result($doctor_name, $user_id, $appointment_date, $appointment_time, $procedure_name);

    if ($stmt_get_doctor->fetch()) {
        $stmt_get_doctor->close();

        $stmt_cancel = $conn->prepare("UPDATE booked_appointments SET status = 'canceled', cancel_reason = ? WHERE id = ?");
        if (!$stmt_cancel) {
            error_log("Prepare failed for cancel: " . $conn->error);
            $_SESSION['appointment_message'] = "Error preparing cancel query: " . $conn->error;
            $_SESSION['appointment_message_type'] = "error";
            header("Location: dashboard.php?section=appointments&type=" . urlencode($type) . "&date=" . urlencode($date));
            exit();
        }
        $stmt_cancel->bind_param("si", $cancel_reason, $appointment_id);
        $stmt_cancel->execute();

        if ($stmt_cancel->affected_rows > 0) {
            $stmt_cancel->close();

            // Create notification
            $type_notif = 'appointment_canceled';
            $message = sprintf(
                'Your appointment with %s for %s on %s at %s has been canceled. Reason: %s.',
                $doctor_name,
                $procedure_name,
                $appointment_date,
                $appointment_time,
                htmlspecialchars($cancel_reason)
            );
            
            $stmt_notify = $conn->prepare("INSERT INTO notifications (user_id, type, message) VALUES (?, ?, ?)");
            if (!$stmt_notify) {
                error_log("Prepare failed for notification: " . $conn->error);
                $_SESSION['appointment_message'] = "Appointment canceled, but failed to prepare notification: " . $conn->error;
                $_SESSION['appointment_message_type'] = "error";
                header("Location: dashboard.php?section=appointments&type=" . urlencode($type) . "&date=" . urlencode($date));
                exit();
            }
            $stmt_notify->bind_param("iss", $user_id, $type_notif, $message);
            if ($stmt_notify->execute()) {
                $_SESSION['appointment_message'] = "Appointment canceled and notification sent successfully.";
                $_SESSION['appointment_message_type'] = "success";
            } else {
                error_log("Notification insert failed: " . $stmt_notify->error);
                $_SESSION['appointment_message'] = "Appointment canceled, but failed to send notification: " . $stmt_notify->error;
                $_SESSION['appointment_message_type'] = "error";
            }
            $stmt_notify->close();
        } else {
            $stmt_cancel->close();
            $_SESSION['appointment_message'] = "No matching appointment found or already canceled.";
            $_SESSION['appointment_message_type'] = "error";
        }
    } else {
        $stmt_get_doctor->close();
        $_SESSION['appointment_message'] = "Appointment not found.";
        $_SESSION['appointment_message_type'] = "error";
    }
} else {
    $_SESSION['appointment_message'] = "No appointment ID provided.";
    $_SESSION['appointment_message_type'] = "error";
}

header("Location: dashboard.php?section=appointments&type=" . urlencode($type) . "&date=" . urlencode($date));
exit();
?>