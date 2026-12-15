<?php
include('../patients/connectiondb.php');
session_start();

$error = '';
$success = '';

if (!isset($_SESSION['admin_id'])) {
    $error = "Please initiate password reset from the login page!";
    header("Location: login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    $admin_id = $_SESSION['admin_id'];

    if ($new_password !== $confirm_password) {
        $error = "Passwords do not match!";
    } elseif (strlen($new_password) < 8) {
        $error = "Password must be at least 8 characters long!";
    } else {
        if ($conn) {

            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE admin_users SET password = ? WHERE id = ?");
            if ($stmt === false) {
                die("Error preparing statement: " . $conn->error);
            }

            $stmt->bind_param("si", $hashed_password, $admin_id);
            if ($stmt->execute()) {
                $success = "Password reset successfully! <a href='login.php' class='text-teal-700 font-semibold hover:underline'>Return to login</a>";
                session_destroy();
            } else {
                $error = "Error updating password: " . $stmt->error;
            }
            $stmt->close();
        } else {
            $error = "Database connection failed!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reset Password</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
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
            <a href="../patients/index.php" class="text-xl font-bold mr-4 flex items-center">
                <i class="fa-solid fa-briefcase-medical text-2xl mr-2"></i> MediBook
            </a>
        </div>
        <div>
            <a href="../patients/index.php" class="mr-4 hover:text-teal-200">Home</a>
            <a href="login.php" class="mr-4 hover:text-teal-200">Login</a>
            <a class="mr-4 text-gray-400 cursor-not-allowed pointer-events-none">Register</a>
            <button class="bg-gray-300 text-gray-600 py-2 px-4 rounded-md font-semibold cursor-not-allowed" disabled>
                Book Appointment
            </button>
        </div>
    </nav>

    <div class="bg-white p-10 rounded-2xl shadow-xl w-full max-w-md mt-16">
        <h2 class="text-3xl font-extrabold text-teal-700 mb-6 text-center">Reset Password</h2>
        <form method="POST" class="space-y-5">
            <input type="password" name="new_password" placeholder="New Password" required
                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500">
            <input type="password" name="confirm_password" placeholder="Confirm New Password" required
                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500">
            <button type="submit" class="w-full bg-teal-700 text-white py-3 rounded-lg font-semibold hover:bg-teal-800 transition">
                Reset Password
            </button>
            <p class="text-center text-gray-600">
                Back to <a href="login.php" class="text-teal-700 font-semibold hover:underline">Login</a>
            </p>
        </form>
        <?php if (!empty($error)): ?>
            <p class="mt-4 text-red-600 font-semibold text-center"><?php echo $error; ?></p>
        <?php endif; ?>
        <?php if (!empty($success)): ?>
            <p class="mt-4 text-green-600 font-semibold text-center"><?php echo $success; ?></p>
        <?php endif; ?>
    </div>
</body>
</html>