<?php
include 'connectiondb.php';
session_start();

date_default_timezone_set('Asia/Kathmandu'); 

$error = "";
$success = "";

if (!isset($_SESSION['signup_data'])) {
    header("Location: signup.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $entered_otp = $_POST['otp'];
    $email = $_SESSION['signup_data']['email'];

    $sql = "SELECT otp, expires FROM otps WHERE email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $stored_otp = $row['otp'];
        $expires_at = $row['expires'];
        $current_time = date("Y-m-d H:i:s");

        if ($current_time < $expires_at) {
            if ($stored_otp === $entered_otp) {
                $sql = "DELETE FROM otps WHERE email = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $email);
                $stmt->execute();

                $name = $_SESSION['signup_data']['name'];
                $gender = $_SESSION['signup_data']['gender'];
                $email = $_SESSION['signup_data']['email'];
                $phone = $_SESSION['signup_data']['phone'];
                $password = $_SESSION['signup_data']['password'];

                echo "<form id='signupForm' method='POST' action='signup1.php' style='display:none;'>";
                echo "<input type='text' name='name' value='" . htmlspecialchars($name) . "'>";
                echo "<input type='text' name='gender' value='" . htmlspecialchars($gender) . "'>";
                echo "<input type='email' name='email' value='" . htmlspecialchars($email) . "'>";
                echo "<input type='text' name='phone' value='" . htmlspecialchars($phone) . "'>";
                echo "<input type='text' name='password' value='" . htmlspecialchars($password) . "'>";
                echo "</form>";
                echo "<script>document.getElementById('signupForm').submit();</script>";
                exit();
            } else {
                $error = "Invalid OTP!";
            }
        } else {
            $error = "OTP expired!";
        }
    } else {
        $error = "OTP not found!";
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Verify OTP</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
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
        <h2 class="text-2xl font-bold mb-4">Verify OTP</h2>
        <p class="text-gray-600 mb-4">An OTP has been sent to <?php echo htmlspecialchars($_SESSION['signup_data']['email']); ?>. Please enter it below.</p>
        <form method="POST" class="space-y-4">
            <input type="text" name="otp" placeholder="Enter OTP" required
                class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-gray-400"
                pattern="[0-9]{6}" maxlength="6">
            <button type="submit" class="w-full bg-teal-700 text-white py-2 rounded-lg font-bold hover:bg-teal-800 transition">
                Verify OTP
            </button>
        </form>

        <?php if (!empty($error)): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative text-sm text-center mt-4">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        <?php if (!empty($success)): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative text-sm text-center mt-4">
                <?php echo $success; ?>
            </div>
        <?php endif; ?>
    </div>

    <script>
        function redirectToBooking() {
            window.location.href = "login.php";
        }
    </script>
</body>
</html>
