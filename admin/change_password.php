<?php
session_start();

include('../patients/connectiondb.php');

date_default_timezone_set('Asia/Kathmandu');

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $doctor_id = $conn->real_escape_string($_POST['doctor_id']);
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    if (empty($doctor_id) || empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $_SESSION['password_message'] = "All fields are required!";
        $_SESSION['password_message_type'] = "error";
    } elseif ($new_password !== $confirm_password) {
        $_SESSION['password_message'] = "New passwords do not match!";
        $_SESSION['password_message_type'] = "error";
    } elseif (strlen($new_password) < 6) {
        $_SESSION['password_message'] = "New password must be at least 6 characters long!";
        $_SESSION['password_message_type'] = "error";
    } else {
        $stmt = $conn->prepare("SELECT password FROM doctors WHERE id = ?");
        $stmt->bind_param("i", $doctor_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            if (password_verify($current_password, $row['password'])) {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt_update = $conn->prepare("UPDATE doctors SET password = ? WHERE id = ?");
                $stmt_update->bind_param("si", $hashed_password, $doctor_id);
                if ($stmt_update->execute()) {
                    $_SESSION['password_message'] = "Password updated successfully!";
                    $_SESSION['password_message_type'] = "success";
                } else {
                    $_SESSION['password_message'] = "Error updating password: " . $stmt_update->error;
                    $_SESSION['password_message_type'] = "error";
                }
                $stmt_update->close();
            } else {
                $_SESSION['password_message'] = "Current password is incorrect!";
                $_SESSION['password_message_type'] = "error";
            }
        } else {
            $_SESSION['password_message'] = "Doctor not found!";
            $_SESSION['password_message_type'] = "error";
        }
        $stmt->close();
    }
    header("Location: change_password.php");
    exit();
}

$doctors_query = "SELECT id, name FROM doctors ORDER BY name";
$doctors_result = mysqli_query($conn, $doctors_query);

$password_message = $_SESSION['password_message'] ?? '';
$password_message_type = $_SESSION['password_message_type'] ?? '';
unset($_SESSION['password_message']);
unset($_SESSION['password_message_type']);
$admin_name_display = "Admin";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Change Doctor Password</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        .avatar-circle {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background-color: #4a5568;
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 0 auto 1rem;
            border: 3px solid #a0aec0;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .avatar-circle i {
            font-size: 3rem;
            color: white;
        }
        body, main {
            overflow-x: hidden;
        }
        .dropdown-menu {
            display: none;
        }
        .dropdown:hover .dropdown-menu {
            display: block;
        }
    </style>
</head>
<body class="min-h-screen bg-gradient-to-br from-teal-50 to-white flex font-sans">
    <aside class="w-64 bg-gray-800 text-white shadow-lg p-6">
        <div class="text-center mb-6">
            <div class="avatar-circle">
                <i class="fas fa-user-shield"></i>
            </div>
            <h2 class="text-xl font-semibold"><?php echo $admin_name_display; ?></h2>
            <p class="text-xs text-gray-400">Administrator</p>
        </div>
        <nav class="space-y-4">
            <a href="dashboard.php?section=dashboard" class="flex items-center px-4 py-2 rounded-lg hover:bg-gray-700 transition">
                <i class="fas fa-home mr-3"></i> Dashboard
            </a>
            <a href="dashboard.php?section=appointments" class="flex items-center px-4 py-2 rounded-lg hover:bg-gray-700 transition">
                <i class="fas fa-calendar-day mr-3"></i> Appointments
            </a>
            <div class="relative dropdown">
                <a href="#" class="flex items-center px-4 py-2 rounded-lg bg-gray-700 font-medium transition">
                    <i class="fas fa-user-md mr-3"></i> Doctors
                    <i class="fas fa-chevron-down ml-auto"></i>
                </a>
                <div class="dropdown-menu absolute left-0 mt-1 w-full bg-gray-700 rounded-lg shadow-lg z-10">
                    <a href="dashboard.php?section=doctors" class="block px-4 py-2 text-sm hover:bg-gray-600">Manage Doctors</a>
                    <a href="change_password.php" class="block px-4 py-2 text-sm bg-gray-600">Change Password</a>
                    <a href="forgot_password.php" class="block px-4 py-2 text-sm hover:bg-gray-600">Forgot Password</a>
                </div>
            </div>
            <a href="dashboard.php?section=patients" class="flex items-center px-4 py-2 rounded-lg hover:bg-gray-700 transition">
                <i class="fas fa-users mr-3"></i> Patients
            </a>
            <a href="dashboard.php?section=timings" class="flex items-center px-4 py-2 rounded-lg hover:bg-gray-700 transition">
                <i class="fas fa-clock mr-3"></i> Timings
            </a>
            <a href="logout.php" id="admin-logout-link" class="block mt-6 px-4 py-2 bg-teal-600 hover:bg-teal-700 rounded-lg font-semibold text-center transition">
                <i class="fas fa-sign-out-alt mr-3"></i> Logout
            </a>
        </nav>
    </aside>

    <main class="flex-1 p-8">
        <?php if ($password_message): ?>
            <div class="mb-4 p-3 rounded-md <?php echo $password_message_type === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
                <?php echo htmlspecialchars($password_message); ?>
            </div>
        <?php endif; ?>

        <div id="change_password" class="section">
            <h1 class="text-3xl font-bold text-teal-900 mb-6">Change Doctor Password</h1>
            <div class="bg-white p-6 rounded-lg shadow-md">
                <form method="POST" action="change_password.php">
                    <div class="mb-4">
                        <label for="doctor_id" class="block text-gray-700">Select Doctor</label>
                        <select name="doctor_id" id="doctor_id" class="border rounded-lg p-2 w-full" required>
                            <option value="">-- Select Doctor --</option>
                            <?php while ($doctor = mysqli_fetch_assoc($doctors_result)) : ?>
                                <option value="<?php echo $doctor['id']; ?>"><?php echo htmlspecialchars($doctor['name']); ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="mb-4">
                        <label for="current_password" class="block text-gray-700">Current Password</label>
                        <input type="password" name="current_password" id="current_password" class="border rounded-lg p-2 w-full" required>
                    </div>
                    <div class="mb-4">
                        <label for="new_password" class="block text-gray-700">New Password</label>
                        <input type="password" name="new_password" id="new_password" class="border rounded-lg p-2 w-full" required>
                    </div>
                    <div class="mb-4">
                        <label for="confirm_password" class="block text-gray-700">Confirm Password</label>
                        <input type="password" name="confirm_password" id="confirm_password" class="border rounded-lg p-2 w-full" required>
                    </div>
                    <button type="submit" class="bg-teal-600 text-white px-4 py-2 rounded-lg hover:bg-teal-700">Change Password</button>
                </form>
            </div>
        </div>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const logoutLink = document.getElementById('admin-logout-link');
            if (logoutLink) {
                logoutLink.addEventListener('click', function(event) {
                    event.preventDefault();
                    const confirmation = confirm("Are you sure you want to log out?");
                    if (confirmation) {
                        window.location.href = 'logout.php';
                    }
                });
            }
        });
    </script>
</body>
</html>