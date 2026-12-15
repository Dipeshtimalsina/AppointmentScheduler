<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require '../PHPMailer/src/PHPMailer.php';
require '../PHPMailer/src/SMTP.php';
require '../PHPMailer/src/Exception.php';

include('connectiondb.php');

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];

    $sql = "SELECT id FROM users WHERE email = ?";
    $stmt = $conn->prepare($sql);
    if ($stmt === false) {
        $error = "Database error: Unable to prepare statement. " . $conn->error;
    } else {
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            $user_id = $user['id'];

            $token = bin2hex(random_bytes(32));
            $expires = date("Y-m-d H:i:s", strtotime('+1 hour'));

            $sql = "INSERT INTO password_resets (user_id, token, expires) VALUES (?, ?, ?)";
            $stmt = $conn->prepare($sql);
            if ($stmt === false) {
                $error = "Database error: Unable to prepare statement. " . $conn->error;
            } else {
                $stmt->bind_param("iss", $user_id, $token, $expires);
                if ($stmt->execute()) {

                    $mail = new PHPMailer(true);
                    try {
                        
                        $mail->isSMTP();
                        $mail->Host = 'smtp.gmail.com';
                        $mail->SMTPAuth = true;
                        $mail->Username = 'clinicproject12@gmail.com';
                        $mail->Password = 'mhyx gukm rmpw wqih';
                        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                        $mail->Port = 587;

                        
                        $mail->setFrom('clinicproject12@gmail.com', 'MediBook');
                        $mail->addAddress($email);

                     
                        $reset_link = "http://localhost/project_appointment/patients/reset_password.php?token=" . urlencode($token);
                        file_put_contents('debug.log', "Generated reset link: $reset_link\n", FILE_APPEND);
                        $mail->isHTML(true);
                        $mail->Subject = 'Password Reset Request';
                        $mail->Body = "Hello,<br><br>Please click the following link to reset your password: <a href='$reset_link'>Reset Password</a><br><br>This link will expire in 1 hour.<br><br>Best regards,<br>MediBook Team";

                        $mail->send();
                        $success = "A password reset link has been sent to your email.";
                    } catch (Exception $e) {
                        $error = "Failed to send email. Please try again later. Error: " . $mail->ErrorInfo;
                        file_put_contents('debug.log', "Email error: " . $mail->ErrorInfo . "\n", FILE_APPEND);
                    }
                } else {
                    $error = "Failed to store reset token: " . $stmt->error;
                }
            }
        } else {
            $error = "Email not found!";
        }
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>MediBook - Forgot Password</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" />
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
    </style>
</head>
<body class="bg-gradient-to-br from-teal-100 to-white min-h-screen">
    <nav class="bg-teal-700 p-4 text-white flex justify-between items-center fixed top-0 w-full z-10 shadow-md">
        <div class="flex items-center">
            <a href="#" class="text-xl font-bold mr-4 flex items-center">
                <i class="fa-solid fa-briefcase-medical text-2xl mr-2"></i> MediBook
            </a>
        </div>
        <div>
            <a href="../index.php" class="mr-4 hover:text-teal-200">Home</a>
            <a href="login.php" class="mr-4 hover:text-teal-200">Login</a>
            <a href="signup.php" class="mr-4 hover:text-teal-200">Register</a>
            <button onclick="redirectToBooking()" class="bg-white text-teal-700 py-2 px-4 rounded-md font-semibold hover:bg-teal-100 transition">
                Book Appointment
            </button>
        </div>
    </nav>

    <div class="flex justify-center items-center min-h-screen">
        <div class="bg-white p-10 rounded-2xl shadow-xl w-full max-w-md mt-16">
            <h2 class="text-3xl font-extrabold text-teal-700 mb-6 text-center">Forgot Password</h2>

            <?php if (!empty($error)): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative text-sm text-center mb-4">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative text-sm text-center mb-4">
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-5">
                <input
                    type="email"
                    name="email"
                    placeholder="Enter your email"
                    required
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500"
                />
                <button
                    type="submit"
                    class="w-full bg-teal-700 text-white py-3 rounded-lg font-semibold hover:bg-teal-800 transition"
                >
                    Send Reset Link
                </button>
                <p class="text-center text-gray-600">
                    Remembered your password?
                    <a href="login.php" class="text-teal-700 font-semibold hover:underline">Login</a>
                </p>
            </form>
        </div>
    </div>

    <script>
        function redirectToBooking() {
            window.location.href = "login.php";
        }
    </script>
</body>
</html>