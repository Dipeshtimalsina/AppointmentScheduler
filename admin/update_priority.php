<?php 
session_start();
include('../patients/connectiondb.php');

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $appointment_id = $_POST['appointment_id'];
    $priority = $_POST['priority'];

    // Step 1: Update priority for selected appointment
    $stmt = $conn->prepare("UPDATE booked_appointments SET priority = ? WHERE id = ?");
    $stmt->bind_param("si", $priority, $appointment_id);
    $stmt->execute();
    $stmt->close();

    // Step 2: Get user_id and appointment_date of this appointment
    $stmt2 = $conn->prepare("SELECT user_id, appointment_date FROM booked_appointments WHERE id = ?");
    $stmt2->bind_param("i", $appointment_id);
    $stmt2->execute();
    $stmt2->bind_result($user_id, $appointment_date);
    $stmt2->fetch();
    $stmt2->close();

    // Step 3: Send notification to the patient of this appointment
    $message = "Due to an urgent case, your appointment may be slightly adjusted. Thank you for your understanding.";
    $type = 'priority_change';

    $stmt3 = $conn->prepare("INSERT INTO notifications (user_id, appointment_id, type, message) VALUES (?, ?, ?, ?)");
    $stmt3->bind_param("iiss", $user_id, $appointment_id, $type, $message);
    $stmt3->execute();
    $stmt3->close();

    // Step 4: Notify other accepted patients with same appointment_date
    $stmt4 = $conn->prepare("SELECT id, user_id FROM booked_appointments WHERE appointment_date = ? AND status = 'accepted' AND id != ?");
    $stmt4->bind_param("si", $appointment_date, $appointment_id);
    $stmt4->execute();
    $result = $stmt4->get_result();

    while ($row = $result->fetch_assoc()) {
        $other_user_id = $row['user_id'];
        $other_appointment_id = $row['id'];
        $other_message = "Please note: A VIP or emergency case has been prioritized today. Your appointment may be slightly delayed.PLease book a new appointment 
        if you are not able to wait";

        $notifyStmt = $conn->prepare("INSERT INTO notifications (user_id, appointment_id, type, message) VALUES (?, ?, ?, ?)");
        $notifyStmt->bind_param("iiss", $other_user_id, $other_appointment_id, $type, $other_message);
        $notifyStmt->execute();
        $notifyStmt->close();
    }

    $stmt4->close();

    // Done
    header("Location: dashboard.php?section=appointments");
    exit();
}
?>
