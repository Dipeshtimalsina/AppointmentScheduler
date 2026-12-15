<?php
session_start();

if (!isset($_SESSION['doctor_id'])) {
    header("Location: ../login.php");
    exit();
}

require_once '../patients/connectiondb.php';

$doctor_id = $_SESSION['doctor_id'];
$doctor_name_display = htmlspecialchars($_SESSION['doctor_name'] ?? 'Doctor');

$stmt = $conn->prepare("SELECT doctor_name FROM doctors_info WHERE doctor_id = ?");
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$result = $stmt->get_result();
$doctor_row = $result->fetch_assoc();
$doctor_name = $doctor_row['doctor_name'] ?? '';
$stmt->close();
$today = date('Y-m-d');

$stmt_today = $conn->prepare("SELECT COUNT(*) AS today_count 
    FROM booked_appointments 
    WHERE doctor = ? 
    AND appointment_date = ? 
    AND status IN ('pending', 'booked', 'accepted')");

$stmt_today->bind_param("ss", $doctor_name, $today); 
$stmt_today->execute();
$stmt_today->store_result();
$stmt_today->bind_result($today_appointments);
$stmt_today->fetch(); 

$stmt_today->close();

$stmt_total = $conn->prepare("SELECT COUNT(DISTINCT user_id) AS total_patients FROM booked_appointments WHERE (doctor = ? OR doctor = ?) AND status IN ('completed')");
$stmt_total->bind_param("si", $doctor_name, $doctor_id); 
$stmt_total->execute();
$res_total = $stmt_total->get_result();
$total_patients = $res_total->fetch_assoc()['total_patients'] ?? 0;
$stmt_total->close();
$stmt_future = $conn->prepare("SELECT COUNT(*) AS future_count FROM booked_appointments WHERE doctor = ? AND appointment_date > ? AND status != 'canceled'");

$stmt_future->bind_param("ss", $doctor_name, $today);

$stmt_future->execute();
$res_future = $stmt_future->get_result();
$future_appointments = $res_future->fetch_assoc()['future_count'] ?? 0;
$stmt_future->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Doctor Dashboard</title>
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
    </style>
</head>
<body class="min-h-screen bg-gradient-to-br from-teal-50 to-white flex font-sans">

    <aside class="w-64 bg-gray-800 text-white shadow-lg p-6">
        <div class="text-center mb-6">
             <div class="avatar-circle">
                  <i class="fas fa-user-md"></i>
             </div>
            <h2 class="text-xl font-semibold"><?= $doctor_name_display ?></h2>
            <p class="text-xs text-gray-400">Doctor</p>
        </div>
        <nav class="space-y-4">
            <a href="dashboard.php?section=dashboard" data-section="dashboard" class="flex items-center px-4 py-2 rounded-lg bg-gray-700 font-medium transition hover:bg-gray-600">
                <i class="fas fa-home mr-3"></i>
                Dashboard
            </a>
            <a href="dashboard.php?section=today_appointments" data-section="today_appointments" class="flex items-center px-4 py-2 rounded-lg hover:bg-gray-700 transition">
                <i class="fas fa-calendar-day mr-3"></i>
                Today Appointments
            </a>
            <a href="dashboard.php?section=future_appointments" data-section="future_appointments" class="flex items-center px-4 py-2 rounded-lg hover:bg-gray-700 transition">
                <i class="fas fa-calendar-alt mr-3"></i>
                Future Appointments
            </a>
            <a href="dashboard.php?section=all_patients" data-section="all_patients" class="flex items-center px-4 py-2 rounded-lg hover:bg-gray-700 transition">
                <i class="fas fa-users mr-3"></i>
                All Patients
            </a>
            <a href="../logout.php" id="logout-link" class="block mt-6 px-4 py-2 bg-teal-600 hover:bg-teal-700 rounded-lg font-semibold text-center transition">
                <i class="fas fa-sign-out-alt mr-3"></i>
                Logout
            </a>
        </nav>
    </aside>

    <main class="flex-1 p-8">
        <div id="dashboard" class="section">
            <h1 class="text-3xl font-bold text-teal-900 mb-6">Welcome, <?= $doctor_name_display ?></h1>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="bg-white p-6 rounded-lg shadow-md text-center flex flex-col justify-between h-32">
                    <div>
                        <p class="text-gray-500">Today's Appointments</p>
                        <p class="text-2xl font-bold text-teal-700"><?= $today_appointments ?></p>
                    </div>
                </div>
                <div class="bg-white p-6 rounded-lg shadow-md text-center flex flex-col justify-between h-32">
                    <div>
                        <p class="text-gray-500">Future Appointments</p>
                        <p class="text-2xl font-bold text-teal-700"><?= $future_appointments ?></p>
                    </div>
                </div>
                <div class="bg-white p-6 rounded-lg shadow-md text-center flex flex-col justify-between h-32">
                    <div>
                        <p class="text-gray-500">Total Patients</p>
                        <p class="text-2xl font-bold text-teal-700"><?= $total_patients ?></p>
                    </div>
                </div>
            </div>
        </div>

        <div id="today_appointments" class="section hidden bg-white rounded-lg shadow-md p-6">
            <h2 class="text-2xl font-bold text-teal-900 mb-4">Today's Appointments</h2>
            <div id="today_appointments_content">
                </div>
        </div>

        <div id="future_appointments" class="section hidden bg-white rounded-lg shadow-md p-6">
            <h2 class="text-2xl font-bold text-teal-900 mb-4">Future Appointments</h2>
            <div id="future_appointments_content">
                </div>
        </div>

        <div id="all_patients" class="section hidden bg-white rounded-lg shadow-md p-6">
            <div id="all_patients_content">
                </div>
        </div>
    </main>

    <script>
    const navLinks = document.querySelectorAll("aside nav a[data-section]");
    const sections = document.querySelectorAll(".section");

    function loadSection(sectionId, targetId) {
        fetch(sectionId + '.php')
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }
                return response.text();
            })
            .then(data => {
                const target = document.getElementById(targetId);
                if (target) {
                    target.innerHTML = data;
                }
            })
            .catch(error => {
                console.error('Error loading section:', error);
                const target = document.getElementById(targetId);
                if (target) {
                    target.innerHTML = `<div class="text-red-500">Failed to load ${sectionId.replace(/_/g, ' ')}. Please try again.</div>`;
                }
            });
    }

    navLinks.forEach(link => {
        link.addEventListener("click", (e) => {
            e.preventDefault();
            const sectionId = link.dataset.section;

            navLinks.forEach(l => l.classList.remove("bg-gray-700", "text-white"));
            link.classList.add("bg-gray-700", "text-white");

            sections.forEach(s => s.classList.add("hidden"));
            const target = document.getElementById(sectionId);
            target.classList.remove("hidden");

            history.pushState(null, '', `dashboard.php?section=${sectionId}`);

            if (sectionId === 'today_appointments') {
                loadSection('today_appointments', 'today_appointments_content');
            } else if (sectionId === 'future_appointments') {
                loadSection('future_appointments', 'future_appointments_content');
            } else if (sectionId === 'all_patients') {
                loadSection('all_patients', 'all_patients_content');
            }
        });
    });
    window.addEventListener("load", () => {
        const urlParams = new URLSearchParams(window.location.search);
        const sectionId = urlParams.get('section') || 'dashboard';
        const target = document.getElementById(sectionId);
        if (target) {
            sections.forEach(s => s.classList.add('hidden'));
            target.classList.remove('hidden');
            navLinks.forEach(l => l.classList.remove("bg-gray-700", "text-white"));
            const activeLink = document.querySelector(`aside nav a[data-section="${sectionId}"]`);
            if (activeLink) {
                activeLink.classList.add('bg-gray-700', 'text-white');
            }

             if (sectionId === 'today_appointments') {
                 loadSection('today_appointments', 'today_appointments_content');
             } else if (sectionId === 'future_appointments') {
                 loadSection('future_appointments', 'future_appointments_content');
             } else if (sectionId === 'all_patients') {
                 loadSection('all_patients', 'all_patients_content');
             }
        }
    });

    document.addEventListener('DOMContentLoaded', function() {
        const logoutLink = document.getElementById('logout-link');

        if (logoutLink) {
            logoutLink.addEventListener('click', function(event) {
                event.preventDefault(); 

                const confirmation = confirm("Are you sure you want to log out?");

                if (confirmation) {
                    window.location.href = 'login.php';
                } else {
                    console.log("Logout canceled");
                }
            });
        }
    });
    </script>
</body>
</html>