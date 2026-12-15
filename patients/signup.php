<?php
include 'connectiondb.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require '../PHPMailer/src/PHPMailer.php';
require '../PHPMailer/src/SMTP.php';
require '../PHPMailer/src/Exception.php';

$error = "";
$success = "";
date_default_timezone_set('Asia/Kathmandu');

session_start();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $_POST['name'];
    $gender = $_POST['gender'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $password = $_POST['password'];

    $sql = "SELECT id FROM users WHERE email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $error = "Email already registered!";
    } else {
        $otp = sprintf("%06d", mt_rand(100000, 999999));
        $expires = date("Y-m-d H:i:s", strtotime('+10 minutes'));

        $sql = "INSERT INTO otps (email, otp, expires) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $email, $otp, $expires);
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

                $mail->isHTML(true);
                $mail->Subject = 'Email Verification OTP';
                $mail->Body = "Hello $name,<br><br>Your OTP for email verification is: <strong>$otp</strong><br><br>This OTP will expire in 10 minutes.<br><br>Best regards,<br>MediBook Team";

                $mail->send();
                file_put_contents('debug.log', "OTP sent to $email at " . date('Y-m-d H:i:s') . "\n", FILE_APPEND);

                $_SESSION['signup_data'] = [
                    'name' => $name,
                    'gender' => $gender,
                    'email' => $email,
                    'phone' => $phone,
                    'password' => $password
                ];
                header("Location: verify_otp.php");
                exit();
            } catch (Exception $e) {
                $error = "Failed to send OTP. Error: " . $mail->ErrorInfo;
                file_put_contents('debug.log', "Email error: " . $mail->ErrorInfo . "\n", FILE_APPEND);
                $sql = "DELETE FROM otps WHERE email = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $email);
                $stmt->execute();
            }
        } else {
            $error = "Failed to store OTP: " . $conn->error;
        }
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <script src="all.js"></script>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
    </style>
</head>
<body class="flex justify-center items-center min-h-screen bg-gradient-to-br from-teal-100 to-white">
    <nav class="bg-teal-700 p-4 text-white flex justify-between items-center fixed top-0 w-full z-10 shadow-md">
        <div class="flex items-center">
            <a href="#" class="text-xl font-bold mr-4 flex items-center">
                <i class="fa-solid fa-briefcase-medical text-2xl mr-2"></i> MediBook
            </a>
        </div>
        <div>
            <a href="index.php" class="mr-4 hover:text-teal-200">Home</a>
            <a href="login.php" class="mr-4 hover:text-teal-200">Login</a>
            <a href="signup.php" class="mr-4 hover:text-teal-200">Register</a>
            <button onclick="redirectToBooking()" class="bg-white text-teal-700 py-2 px-4 rounded-md font-semibold hover:bg-teal-100 transition">
                Book Appointment
            </button>
        </div>
    </nav>

    <div class="bg-white p-8 rounded-lg shadow-lg text-center w-[500px] mt-20">
        <h2 class="text-2xl font-bold mb-4">Register</h2>
        <form method="POST" id="signupForm" class="space-y-4">
            <label for="name" class="block text-left font-bold">Full Name</label>
            <input type="text" id="name" name="name" required
                class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-gray-400">
            <small class="text-red-500 hidden" id="nameError">Name is required</small>

            <label class="block text-left font-bold">Gender</label>
            <div class="flex justify-start items-center space-x-6">
                <div>
                    <input type="radio" id="male" name="gender" value="Male" class="mr-2" required>
                    <label for="male">Male</label>
                </div>
                <div>
                    <input type="radio" id="female" name="gender" value="Female" class="mr-2">
                    <label for="female">Female</label>
                </div>
            </div>

            <label for="email" class="block text-left font-bold">Email</label>
            <input type="email" id="email" name="email" required
                class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-gray-400">
            <small class="text-red-500 hidden" id="emailError">Invalid email format</small>

            <label for="phone" class="block text-left font-bold">Phone Number</label>
            <input type="tel" id="phone" name="phone" pattern="[0-9]{10}" required
                class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-gray-400">
            <small class="text-red-500 hidden" id="phoneError">Phone number must be 10 digits</small>

            <label for="password" class="block text-left font-bold">Password</label>
            <input type="password" id="password" name="password" required
                class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-gray-400">
            <small class="text-red-500 hidden" id="passwordError">Password must be at least 6 characters and contain at least one special character (@, #, %, _)</small>

            <button type="submit" class="w-full bg-teal-700 text-white py-2 rounded-lg font-bold hover:bg-teal-800 transition">
                Register
            </button>
        </form>

        <p class="text-center text-gray-600 mt-4">
            Already have an account?
            <a href="login.php" class="text-teal-700 font-semibold hover:underline">Login</a>
        </p>
        <?php if (!empty($error)): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative text-sm text-center mt-4">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        <?php if (!empty($success)): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative text-sm text-center mt-4">
                <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>
    </div>

    <script>
        function redirectToBooking() {
            window.location.href = "login.php";
        }
    </script>
    <script src="all.js"></script>
</body>
</html>