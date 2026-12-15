<?php
session_start();
require_once '../patients/connectiondb.php';
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION['doctor_id'])) {
    http_response_code(403);
    exit('Unauthorized');
}

$doctor_id = $_SESSION['doctor_id'];
$appointment_id = intval($_POST['id'] ?? 0);
$user_id = intval($_POST['user_id'] ?? 0);
$comment = trim($_POST['comment'] ?? '');
$follow_up_date = $_POST['follow_up_date'] ?? null;

if ($comment === '') {
    $_SESSION['error'] = "Please provide a comment before marking the appointment as completed.";
    header("Location: ./dashboard.php?section=today_appointments");
    exit();
}

if ($appointment_id <= 0 || $user_id <= 0) {
    $_SESSION['error'] = "Invalid appointment or user ID.";
    header("Location: ./dashboard.php?section=today_appointments");
    exit();
}

$updateStmt = $conn->prepare("UPDATE booked_appointments SET status = 'completed', paid = 1 WHERE id = ?");
$updateStmt->bind_param("i", $appointment_id);
$updateSuccess = $updateStmt->execute();
$updateStmt->close();

if ($updateSuccess) {
    $commentStmt = $conn->prepare("INSERT INTO comments (appointment_id, doctor_id, comment, created_at) VALUES (?, ?, ?, NOW())");
    $commentStmt->bind_param("iis", $appointment_id, $doctor_id, $comment);
    $commentStmt->execute();
    $commentStmt->close();

    if ($follow_up_date) {
        $checkStmt = $conn->prepare("SELECT * FROM follow_up_reminders WHERE appointment_id = ?");
        $checkStmt->bind_param("i", $appointment_id);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();

        if ($checkResult->num_rows > 0) {
            $followUpStmt = $conn->prepare("UPDATE follow_up_reminders SET follow_up_date = ? WHERE appointment_id = ?");
            $followUpStmt->bind_param("si", $follow_up_date, $appointment_id);
            $followUpStmt->execute();
            $followUpStmt->close();
        } else {
            $followUpStmt = $conn->prepare("INSERT INTO follow_up_reminders (user_id, appointment_id, follow_up_date) VALUES (?, ?, ?)");
            $followUpStmt->bind_param("iis", $user_id, $appointment_id, $follow_up_date);
            $followUpStmt->execute();
            $followUpStmt->close();
        }
        $checkStmt->close();
    }

    $message = "Your appointment has been marked as completed. ";
    $message .= "<a href='/project_appointment/patients/view_comments.php?id={$appointment_id}' class='text-blue-600 underline'>View comments</a>";
    if ($follow_up_date) {
        $message .= " A follow-up is scheduled for {$follow_up_date}.";
    }

    $notifStmt = $conn->prepare("INSERT INTO notifications (user_id, message, is_read, created_at) VALUES (?, ?, 0, NOW())");
    $notifStmt->bind_param("is", $user_id, $message);
    $notifStmt->execute();
    $notifStmt->close();

    $_SESSION['success'] = "Appointment marked as completed.";
    if ($follow_up_date) {
        $_SESSION['success'] .= " Follow-up date set for {$follow_up_date}.";
    }
    header("Location: ./dashboard.php?section=today_appointments");
    exit();
} else {
    $_SESSION['error'] = "Failed to update appointment status.";
    header("Location: ./dashboard.php?section=today_appointments");
    exit();
}
?>