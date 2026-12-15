<?php
include('../patients/connectiondb.php');
session_start();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password = $_POST['password'];

    if ($conn) {
        $stmt = $conn->prepare("SELECT * FROM admin_users WHERE username = ?");
        if ($stmt === false) {
            die("Error preparing statement: " . $conn->error);  
        }

        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result === false) {
            die("Error executing query: " . $stmt->error);    
        }

        if ($result->num_rows === 1) {
            $admin = $result->fetch_assoc();
            if (password_verify($password, $admin['password'])) {
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_username'] = $admin['username'];
                header("Location: dashboard.php");
                exit();
            } else {
                $error = "Incorrect password!";
            }
        } else {
            $error = "Admin not found!";
        }
    } else {
        $error = "Database connection failed!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Login</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .dropdown {
            position: relative;
            display: inline-block;
        }

        .dropdown-content {
            display: none;
            position: absolute;
            background-color: #2d7b71;
            min-width: 160px;
            box-shadow: 0px 8px 16px 0px rgba(0,0,0,0.2);
            z-index: 1;
            right: 0;
        }

        .dropdown-content a {
            color: white;
            padding: 12px 16px;
            text-decoration: none;
            display: block;
        }

        .dropdown-content a:hover {
            background-color: #3a9688;
        }

        .show {
            display: block !important;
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
<body class="flex justify-center items-center min-h-screen bg-gradient-to-br from-teal-100 to-white">
    <nav class="bg-teal-700 p-4 text-white flex justify-between items-center fixed top-0 w-full z-10 shadow-md">
    <div class="flex items-center">
        <a href="../patients/index.php" class="text-xl font-bold mr-4 flex items-center">
            <i class="fa-solid fa-briefcase-medical text-2xl mr-2"></i> MediBook
        </a>
    </div>
    <div>
        <a href="../patients/index.php" class="mr-4 hover:text-teal-200">Home</a>
        <div class="dropdown inline-block relative">
            <button onclick="toggleDropdown(event)" class="mr-4 hover:text-teal-200 inline-flex items-center">
                Login <i class="fa fa-caret-down ml-1"></i>
            </button>
            <div id="loginDropdown" class="dropdown-content absolute text-white pt-1 rounded-md" onclick="event.stopPropagation()">
                <a href="/project_appointment/patients/login.php" class="hover:bg-teal-600 py-2 px-4 block whitespace-no-wrap rounded-t-md">Login as Patient</a>
                <a href="/project_appointment/doctor/login.php" class="hover:bg-teal-600 py-2 px-4 block whitespace-no-wrap">Login as Doctor</a>
                <a href="/project_appointment/admin/login.php" class="hover:bg-teal-600 py-2 px-4 block whitespace-no-wrap rounded-b-md">Login as Admin</a>
            </div>
        </div>
        <a class="mr-4 text-gray-400 cursor-not-allowed pointer-events-none">Register</a>
        <button class="bg-gray-300 text-gray-600 py-2 px-4 rounded-md font-semibold cursor-not-allowed" disabled>
            Book Appointment
        </button>
    </div>
</nav>


    <div class="bg-white p-10 rounded-2xl shadow-xl w-full max-w-md mt-16">
        <h2 class="text-3xl font-extrabold text-teal-700 mb-6 text-center">Admin Login</h2>
        <form method="POST" class="space-y-5">
            <input type="text" name="username" placeholder="Username" required
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500">
                            <div class="password-wrapper">
                    <input type="password" name="password" placeholder="Password" required id="password" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500"/>
                    <i class="fa-solid fa-eye toggle-password" id="togglePassword" title="Show/Hide Password"onclick="togglePasswordVisibility()"></i>
                </div>
            <button type="submit" class="w-full bg-teal-700 text-white py-3 rounded-lg font-semibold hover:bg-teal-800 transition">
                Login
            </button>
            <p class="text-center text-gray-600">
                    Forgot your password?
                    <a href="forgot_password1.php" class="text-teal-700 font-semibold hover:underline">Reset Password</a>
                </p>

        </form>
        <?php if (!empty($error)): ?>
            <p class="mt-4 text-red-600 font-semibold text-center"><?php echo $error; ?></p>
        <?php endif; ?>
    </div>

    <script>
        function redirectToBooking() {
            window.location.href = "../login.php";
        }

        function toggleDropdown(event) {
            event.stopPropagation();
            document.getElementById("loginDropdown").classList.toggle("show");
        }

        window.onclick = function(event) {
            if (!event.target.matches('.dropdown button')) {
                var dropdowns = document.getElementsByClassName("dropdown-content");
                for (var i = 0; i < dropdowns.length; i++) {
                    var openDropdown = dropdowns[i];
                    if (openDropdown.classList.contains('show')) {
                        openDropdown.classList.remove('show');
                    }
                }
            }
        }

    function togglePasswordVisibility() {
            const passwordInput = document.getElementById('password');
            const toggleIcon = document.getElementById('togglePassword');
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