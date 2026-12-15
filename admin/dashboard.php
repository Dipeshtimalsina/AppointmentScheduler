<?php
session_start();

include('../patients/connectiondb.php');

date_default_timezone_set('Asia/Kathmandu');

if (!isset($_SESSION['admin_id']) && !in_array($section, ['login', 'logout'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['section']) && $_POST['section'] === 'appointments') {
    $type = $_POST['type'] ?? 'Today';
    $date = $_POST['date'] ?? '';
    if (isset($_POST['reset'])) {
        $type = 'Today';
        $date = '';
    }
    header("Location: dashboard.php?section=appointments&type=" . urlencode($type) . "&date=" . urlencode($date));
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['section']) && $_POST['section'] === 'timings' && isset($_POST['action']) && $_POST['action'] === 'update_general_timing') {
    $doctor_id = $conn->real_escape_string($_POST['doctor_id']);
    $start_time = $conn->real_escape_string($_POST['start_time']);
    $end_time = $conn->real_escape_string($_POST['end_time']);

    $stmt_update = $conn->prepare("UPDATE doctors_info SET start_time = ?, end_time = ? WHERE doctor_id = ?");
    if ($stmt_update) {
        $stmt_update->bind_param("ssi", $start_time, $end_time, $doctor_id);
        if ($stmt_update->execute()) {
            $_SESSION['timings_message'] = "Doctor's general hours updated successfully!";
            $_SESSION['timings_message_type'] = "success";
        } else {
            $_SESSION['timings_message'] = "Error updating general hours: " . $stmt_update->error;
            $_SESSION['timings_message_type'] = "error";
        }
        $stmt_update->close();
    } else {
        $_SESSION['timings_message'] = "Error preparing update statement: " . $conn->error;
        $_SESSION['timings_message_type'] = "error";
    }
    header("Location: dashboard.php?section=timings");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['section']) && $_POST['section'] === 'patients') {
    $doctor = $_POST['doctor'] ?? '';
    header("Location: dashboard.php?section=patients&doctor=" . urlencode($doctor));
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['section']) && $_POST['section'] === 'doctors') {
    $status = $_POST['status'] ?? 'all';
    header("Location: dashboard.php?section=doctors&status=" . urlencode($status));
    exit();
}

// Dashboard Analysis Queries
// Today Appointments (appointments for the current date)
$current_date = date('Y-m-d');
$stmt_today = $conn->prepare("SELECT COUNT(*) as c FROM booked_appointments WHERE DATE(appointment_date) = ? AND status != 'cancel'");
$stmt_today->bind_param("s", $current_date);
$stmt_today->execute();
$today_appointments = $stmt_today->get_result()->fetch_assoc()['c'];
$stmt_today->close();

// Completed Appointments
$stmt_completed = $conn->prepare("SELECT COUNT(*) as c FROM booked_appointments WHERE status = 'completed'");
$stmt_completed->execute();
$completed_appointments = $stmt_completed->get_result()->fetch_assoc()['c'];
$stmt_completed->close();

// Future Appointments (appointments after the current date)
$stmt_future = $conn->prepare("SELECT COUNT(*) as c FROM booked_appointments WHERE DATE(appointment_date) > ? AND status != 'cancel'");
$stmt_future->bind_param("s", $current_date);
$stmt_future->execute();
$future_appointments = $stmt_future->get_result()->fetch_assoc()['c'];
$stmt_future->close();

// Total Doctors
$stmt_doctors = $conn->prepare("SELECT COUNT(*) as c FROM doctors_info");
$stmt_doctors->execute();
$total_doctors = $stmt_doctors->get_result()->fetch_assoc()['c'];
$stmt_doctors->close();

// Total Admins
$stmt_admins = $conn->prepare("SELECT COUNT(*) as c FROM admin_users");
$stmt_admins->execute();
$total_admins = $stmt_admins->get_result()->fetch_assoc()['c'];
$stmt_admins->close();

// Total Patients
$total_patients = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(DISTINCT user_id) AS c FROM booked_appointments WHERE status IN ('completed','accepted')"))['c'];

// Report Data: Procedures (from booked_appointments), excluding canceled appointments
$stmt_procedures = $conn->prepare("SELECT procedure_name, COUNT(*) as count FROM booked_appointments WHERE procedure_name IS NOT NULL AND status != 'cancel' GROUP BY procedure_name");
$stmt_procedures->execute();
$result_procedures = $stmt_procedures->get_result();
$procedure_counts = [];
while ($row = $result_procedures->fetch_assoc()) {
    $procedure_counts[$row['procedure_name']] = $row['count'];
}
$stmt_procedures->close();

$admin_name_display = "Admin";
$section = $_GET['section'] ?? 'dashboard';
$timings_message = $_SESSION['timings_message'] ?? '';
$timings_message_type = $_SESSION['timings_message_type'] ?? '';

// CSV Download Logic
if (isset($_GET['download_csv'])) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="patient_procedure_report_' . date('Ymd_His') . '.csv"');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Category', 'Count']);
    fputcsv($output, ['Total Patients', $total_patients]);
    foreach ($procedure_counts as $procedure => $count) {
        fputcsv($output, [$procedure, $count]);
    }
    fclose($output);
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        .chart-container {
            margin-top: 1rem;
            max-width: 100%;
        }
        canvas {
            width: 100%;
            height: auto;
        }
    </style>
</head>
<body class="min-h-screen bg-gradient-to-br from teal-50 to-white flex font-sans">
    <aside class="w-64 bg-gray-800 text-white shadow-lg p-6">
        <div class="text-center mb-6">
            <div class="avatar-circle">
                <i class="fas fa-user-shield"></i>
            </div>
            <h2 class="text-xl font-semibold"><?php echo $admin_name_display; ?></h2>
            <p class="text-xs text-gray-400">Administrator</p>
        </div>
        <nav class="space-y-4">
            <a href="dashboard.php?section=dashboard" data-section="dashboard" class="flex items-center px-4 py-2 rounded-lg <?php echo $section === 'dashboard' ? 'bg-gray-700 font-medium' : 'hover:bg-gray-700'; ?> transition">
                <i class="fas fa-home mr-3"></i> Dashboard
            </a>
            <a href="dashboard.php?section=appointments" data-section="appointments" class="flex items-center px-4 py-2 rounded-lg <?php echo $section === 'appointments' ? 'bg-gray-700 font-medium' : 'hover:bg-gray-700'; ?> transition">
                <i class="fas fa-calendar-day mr-3"></i> Appointments
            </a>
            <div class="relative dropdown">
                <a href="#" class="flex items-center px-4 py-2 rounded-lg <?php echo in_array($section, ['doctors', 'change_password', 'forgot_password']) ? 'bg-gray-700 font-medium' : 'hover:bg-gray-700'; ?> transition">
                    <i class="fas fa-user-md mr-3"></i> Doctors
                    <i class="fas fa-chevron-down ml-auto"></i>
                </a>
                <div class="dropdown-menu absolute left-0 mt-1 w-full bg-gray-700 rounded-lg shadow-lg z-10">
                    <a href="dashboard.php?section=doctors" class="block px-4 py-2 text-sm hover:bg-gray-600 <?php echo $section === 'doctors' ? 'bg-gray-600' : ''; ?>">Manage Doctors</a>
                    <a href="change_password.php" class="block px-4 py-2 text-sm hover:bg-gray-600 <?php echo $section === 'change_password' ? 'bg-gray-600' : ''; ?>">Change Password</a>
                    <a href="forgot_password.php" class="block px-4 py-2 text-sm hover:bg-gray-600 <?php echo $section === 'forgot_password' ? 'bg-gray-600' : ''; ?>">Forgot Password</a>
                </div>
            </div>
            <a href="dashboard.php?section=patients" data-section="patients" class="flex items-center px-4 py-2 rounded-lg <?php echo $section === 'patients' ? 'bg-gray-700 font-medium' : 'hover:bg-gray-700'; ?> transition">
                <i class="fas fa-users mr-3"></i> Patients
            </a>
            <a href="dashboard.php?section=timings" data-section="timings" class="flex items-center px-4 py-2 rounded-lg <?php echo $section === 'timings' ? 'bg-gray-700 font-medium' : 'hover:bg-gray-700'; ?> transition">
                <i class="fas fa-clock mr-3"></i> Timings
            </a>
            <a href="dashboard.php?section=reports" data-section="reports" class="flex items-center px-4 py-2 rounded-lg <?php echo $section === 'reports' ? 'bg-gray-700 font-medium' : 'hover:bg-gray-700'; ?> transition">
                <i class="fas fa-file-alt mr-3"></i> Reports
            </a>
            <a href="logout.php" 
   class="bg-green-500 hover:bg-green-700 text-white font-bold py-2 px-6 rounded w-32 text-center inline-block">
    Logout
</a>


        </nav>
    </aside>

    <main class="flex-1 p-8">
        <?php if ($timings_message && $section !== 'timings'): ?>
            <div class="mb-4 p-3 rounded-md <?php echo $timings_message_type === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
                <?php echo htmlspecialchars($timings_message); ?>
            </div>
            <?php
            unset($_SESSION['timings_message']);
            unset($_SESSION['timings_message_type']);
            ?>
        <?php endif; ?>

        <?php if ($section === 'dashboard') : ?>
            <div id="dashboard" class="section">
                <h1 class="text-3xl font-bold text-teal-900 mb-6">Admin Dashboard</h1>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <div class="bg-white p-6 rounded-lg shadow-md text-center flex flex-col justify-between h-32">
                        <div>
                            <p class="text-gray-500">Today Appointments</p>
                            <p class="text-2xl font-bold text-teal-700"><?php echo $today_appointments; ?></p>
                        </div>
                    </div>
                    <div class="bg-white p-6 rounded-lg shadow-md text-center flex flex-col justify-between h-32">
                        <div>
                            <p class="text-gray-500">Completed Appointments</p>
                            <p class="text-2xl font-bold text-teal-700"><?php echo $completed_appointments; ?></p>
                        </div>
                    </div>
                    <div class="bg-white p-6 rounded-lg shadow-md text-center flex flex-col justify-between h-32">
                        <div>
                            <p class="text-gray-500">Future Appointments</p>
                            <p class="text-2xl font-bold text-teal-700"><?php echo $future_appointments; ?></p>
                        </div>
                    </div>
                    <div class="bg-white p-6 rounded-lg shadow-md text-center flex flex-col justify-between h-32">
                        <div>
                            <p class="text-gray-500">Total Doctors</p>
                            <p class="text-2xl font-bold text-teal-700"><?php echo $total_doctors; ?></p>
                        </div>
                    </div>
                    <div class="bg-white p-6 rounded-lg shadow-md text-center flex flex-col justify-between h-32">
                        <div>
                            <p class="text-gray-500">Total Admins</p>
                            <p class="text-2xl font-bold text-teal-700"><?php echo $total_admins; ?></p>
                        </div>
                    </div>
                    <div class="bg-white p-6 rounded-lg shadow-md text-center flex flex-col justify-between h-32">
                        <div>
                            <p class="text-gray-500">Total Patients</p>
                            <p class="text-2xl font-bold text-teal-700"><?php echo $total_patients; ?></p>
                        </div>
                    </div>
                </div>
            </div>
        <?php elseif ($section === 'appointments') : ?>
            <?php include('appointments.php'); ?>
        <?php elseif ($section === 'doctors') : ?>
            <?php include('doctors.php'); ?>
        <?php elseif ($section === 'patients') : ?>
            <?php include('patients.php'); ?>
        <?php elseif ($section === 'timings') : ?>
            <?php include('timings.php'); ?>
        <?php elseif ($section === 'patient_appointments') : ?>
            <?php include('view_appointment.php'); ?>
        <?php elseif ($section === 'reports') : ?>
            <div id="reports" class="section">
                <h1 class="text-3xl font-bold text-teal-900 mb-6">Reports</h1>
                <h3 class="text-xl font-semibold text-teal-900 mb-2">Patient Statistics</h3>
                <p class="mb-4">Total Patients: <?php echo $total_patients; ?></p>
                <h3 class="text-xl font-semibold text-teal-900 mt-4 mb-2">Procedure Statistics</h3>
                <table class="w-full text-left border-collapse mb-4">
                    <thead>
                        <tr class="bg-teal-100">
                            <th class="p-2">Procedure</th>
                            <th class="p-2">Count</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($procedure_counts as $procedure => $count): ?>
                            <tr><td class="p-2"><?php echo htmlspecialchars($procedure); ?></td><td class="p-2"><?php echo $count; ?></td></tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <div class="mb-4">
                    <a href="?download_csv=1" class="bg-teal-600 text-white px-4 py-2 rounded hover:bg-teal-700 inline-block">Download CSV</a>
                </div>
                <div class="chart-container">
                    <h3 class="text-xl font-semibold text-teal-900 mb-2">Statistics Chart</h3>
                    <?php if (empty($procedure_counts) && $total_patients == 0): ?>
                        <p class="text-red-500">No data available to display the chart.</p>
                    <?php else: ?>
                        <canvas id="statsChart" width="400" height="200"></canvas>
                    <?php endif; ?>
                </div>
            </div>
        <?php else : ?>
            <div id="<?php echo htmlspecialchars($section); ?>" class="section">
                <h1 class="text-3xl font-bold text-teal-900 mb-6"><?php echo ucfirst($section); ?></h1>
                <div class="text-red-500 p-4 bg-red-100 border border-red-400 rounded">
                    Section '<?php echo htmlspecialchars($section); ?>' is not fully implemented yet.
                </div>
            </div>
        <?php endif; ?>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const ctx = document.getElementById('statsChart');
            if (ctx) {
                new Chart(ctx.getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: ["Total Patients", <?php echo implode(',', array_map(function($proc) { return '"' . addslashes($proc) . '"'; }, array_keys($procedure_counts))); ?>],
                        datasets: [{
                            label: 'Count',
                            data: [<?php echo $total_patients . ',' . implode(',', array_values($procedure_counts)); ?>],
                            backgroundColor: ['#4a90e2', '#50e3c2', '#b8e986', '#f5a623', '#d0021b', '#9013fe']
                        }]
                    },
                    options: {
                        scales: {
                            y: {
                                beginAtZero: true
                            }
                        }
                    }
                });
            }

            const logoutLink = document.getElementById('logout-link');
            if (logoutLink) {
                logoutLink.addEventListener('click', function(event) {
                    event.preventDefault();
                    const confirmation = confirm("Are you sure you want to log out?");
                    if (confirmation) {
                        window.location.href = '../logout.php';
                    } else {
                        console.log("Logout canceled");
                    }
                });
            }
        });
    </script>
</body>
</html>