<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require '../PHPMailer/src/PHPMailer.php';
require '../PHPMailer/src/SMTP.php';
require '../PHPMailer/src/Exception.php';

include('../patients/connectiondb.php');
date_default_timezone_set('Asia/Kathmandu');

$today = date('Y-m-d');

$query = "SELECT f.id, f.follow_up_date, a.appointment_date, a.appointment_time, 
                 u.name, u.email, a.procedure_name
          FROM follow_up_reminders f
          JOIN booked_appointments a ON f.appointment_id = a.id
          JOIN users u ON f.user_id = u.id
          WHERE DATE_SUB(f.follow_up_date, INTERVAL 2 DAY) = '$today' 
          AND f.reminder_sent = 0";

$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) > 0) {
    while ($row = mysqli_fetch_assoc($result)) {
        $reminder_id = $row['id'];
        $email = $row['email'];
        $name = $row['name'];
        $procedure = $row['procedure_name'];
        $followUpDate = $row['follow_up_date'];

        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = 'clinicproject12@gmail.com';
            $mail->Password   = 'mhyx gukm rmpw wqih';
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = 587;

            $mail->setFrom('clinicproject12@gmail.com', 'MediBook');
            $mail->addAddress($email, $name);

            $mail->isHTML(true);
            $mail->Subject = 'Follow-up Reminder for Your Appointment';
            $mail->Body    = "<p>Dear $name,</p>
                              <p>This is a reminder for your follow-up appointment scheduled for <strong>$followUpDate</strong>.Pleaase Book an appointment.</p>
                              <p>Thank you for choosing our clinic.</p>";

            $mail->send();
            $updateQuery = "UPDATE follow_up_reminders SET reminder_sent = 1 WHERE id = $reminder_id";
            mysqli_query($conn, $updateQuery);

            echo "✅ Reminder sent to: $name ($email)<br>";
        } catch (Exception $e) {
            echo "❌ Could not send to $email. Error: {$mail->ErrorInfo}<br>";
        }
    }
} else {
    echo "No reminders to send today.";
}
?>
