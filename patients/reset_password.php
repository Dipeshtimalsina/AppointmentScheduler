<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include('connectiondb.php');
session_start();

$error = "";
$success = "";
$token = isset($_GET['token']) ? trim($_GET['token']) : '';
$user_id = null;

file_put_contents('debug.log', "Token received: $token\n", FILE_APPEND);

if (empty($token)) {
    $error = "Invalid or missing token!";
}

if ($_SERVER["REQUEST_METHOD"] != "POST" && !empty($token)) {
    $sql = "SELECT user_id, expires FROM password_resets WHERE token = ?";
    $stmt = $conn->prepare($sql);
    if ($stmt === false) {
        $error = "Database error: Unable to prepare statement. " . $conn->error;
        file_put_contents('debug.log', "Prepare error: " . $conn->error . "\n", FILE_APPEND);
    } else {
        $stmt->bind_param("s", $token);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $user_id = $row['user_id'];
            $expires = strtotime($row['expires']);
            $current_time = time();

            file_put_contents('debug.log', "Token found: user_id=$user_id, expires=" . date('Y-m-d H:i:s', $expires) . ", current_time=" . date('Y-m-d H:i:s', $current_time) . "\n", FILE_APPEND);

            if ($expires < $current_time) {
                $error = "This password reset link has expired!";

                $sql_delete = "DELETE FROM password_resets WHERE token = ?";
                $stmt_delete = $conn->prepare($sql_delete);
                $stmt_delete->bind_param("s", $token);
                $stmt_delete->execute();
            }
        } else {
            $error = "Invalid token!";
            file_put_contents('debug.log', "No token found in database\n", FILE_APPEND);
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && empty($error)) {
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    $token = $_POST['token'];
    $user_id = $_POST['user_id'];

    if ($new_password !== $confirm_password) {
        $error = "Passwords do not match!";
    } elseif (strlen($new_password) < 6) {
        $error = "Password must be at least 6 characters long!";
    } else {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

        $sql = "UPDATE users SET password = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        if ($stmt === false) {
            $error = "Database error: Unable to prepare statement. " . $conn->error;
        } else {
            $stmt->bind_param("si", $hashed_password, $user_id);
            if ($stmt->execute()) {

                $sql_delete = "DELETE FROM password_resets WHERE token = ?";
                $stmt_delete = $conn->prepare($sql_delete);
                $stmt_delete->bind_param("s", $token);
                $stmt_delete->execute();

                $success = "Your password has been successfully reset! Please <a href='login.php' class='text-teal-700 font-semibold hover:underline'>login</a> with your new password.";
            } else {
                $error = "Failed to update password: " . $stmt->error;
            }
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
    <title>MediBook - Reset Password</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" />
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .password-wrapper {
            position: relative;
        }
        .toggle-password {
            position: absolute;
            top: 50%;
            right: 15px;
            transform: translateY(-50%);
            cursor: pointer;
            color: #718096;
        }
        .toggle-password:hover {
            color: #2c7a7b;
        }
    </style>
</head>
<body class="bg-gradient-to-br from-teal-100 to-white min-h-screen">
    <nav class="bg-teal-700 p-4 text-white flex justify-between items-center fixed top-0 w-full z-10 shadow-md">
        <div class="flex items-center">
            <a href="../index.php" class="text-xl font-bold mr-4 flex items-center">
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

    <!-- Reset Password Form -->
    <div class="flex justify-center items-center min-h-screen">
        <div class="bg-white p-10 rounded-2xl shadow-xl w-full max-w-md mt-16">
            <h2 class="text-3xl font-extrabold text-teal-700 mb-6 text-center">Reset Password</h2>

            <?php if (!empty($error)): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative text-sm text-center mb-4">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative text-sm text-center mb-4">
                    <?php echo $success; ?>
                </div>
            <?php else: ?>
                <form method="POST" class="space-y-5" id="resetPasswordForm">
                    <div class="password-wrapper">
                        <input type="password"name="new_password"placeholder="New Password"required id="newPassword" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500" />
                        <i class="fa-solid fa-eye toggle-password"id="toggleNewPassword"title="Show/Hide Password"onclick="togglePasswordVisibility('newPassword', 'toggleNewPassword')" ></i>
                    </div>
                    <div class="password-wrapper">
                        <input
                            type="password"
                            name="confirm_password"
                            placeholder="Confirm Password"
                            required
                            id="confirmPassword"
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500"
                        />
                        <i
                            class="fa-solid fa-eye toggle-password"
                            id="toggleConfirmPassword"
                            title="Show/Hide Password"
                            onclick="togglePasswordVisibility('confirmPassword', 'toggleConfirmPassword')"
                        ></i>
                    </div>
                    <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                    <input type="hidden" name="user_id" value="<?php echo htmlspecialchars($user_id); ?>">
                    <button
                        type="submit"
                        class="w-full bg-teal-700 text-white py-3 rounded-lg font-semibold hover:bg-teal-800 transition"
                    >
                        Reset Password
                    </button>
                    <p class="text-center text-gray-600">
                        Remembered your password?
                        <a href="login.php" class="text-teal-700 font-semibold hover:underline">Login</a>
                    </p>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function redirectToBooking() {
            window.location.href = "login.php";
        }

        function togglePasswordVisibility(inputId, toggleId) {
            const passwordInput = document.getElementById(inputId);
            const toggleIcon = document.getElementById(toggleId);
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.classList.remove('fa-eye');
                toggleIcon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                toggleIcon.classList.remove('fa-eye-slash');
                toggleIcon.classList.add('fa-eye');
            }
        }
    </script>
</body>
</html>