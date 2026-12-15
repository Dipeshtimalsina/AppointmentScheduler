<?php
session_start(); // Start the session to access $_SESSION variables

// Check if the doctor is logged in
if (!isset($_SESSION['doctor_id'])) {
    echo '<div class="text-red-500 p-4 bg-red-100 border border-red-400 rounded">Unauthorized access. Please log in as a doctor.</div>';
    exit();
}

// Ensure you have a connection to your database.
// This path should be correct relative to where view_patient_appointments.php is located.
require_once '../patients/connectiondb.php';

$logged_in_doctor_id = $_SESSION['doctor_id'];
$user_id = $_GET['user_id'] ?? null;
// This variable might be passed from the dashboard, helpful for "Back to Patients" link
$selected_doctor = $_GET['doctor'] ?? ''; // This might not be strictly needed here, but keeping it for consistency

// --- Validate user_id from URL ---
if (!$user_id) {
    echo '<div class="text-red-500 p-4 bg-red-100 border border-red-400 rounded">Invalid patient ID!</div>';
    exit();
}

// --- Fetch Logged-in Doctor's Name ---
// Required because 'booked_appointments.doctor' might store either name or ID
$stmt_doctor_name = $conn->prepare("SELECT doctor_name FROM doctors_info WHERE doctor_id = ?");
if (!$stmt_doctor_name) {
    die("Error preparing doctor name query: " . $conn->error);
}
$stmt_doctor_name->bind_param("i", $logged_in_doctor_id);
$stmt_doctor_name->execute();
$result_doctor_name = $stmt_doctor_name->get_result();
$doctor_row = $result_doctor_name->fetch_assoc();
$logged_in_doctor_name = $doctor_row['doctor_name'] ?? '';
$stmt_doctor_name->close();

// --- SECURITY CHECK: Verify if this patient has appointments with the logged-in doctor ---
$auth_query = "SELECT COUNT(id) AS count FROM booked_appointments
               WHERE user_id = ? AND (doctor = ? OR doctor = ?)";
$stmt_auth = $conn->prepare($auth_query);
if (!$stmt_auth) {
    die("Error preparing authorization query: " . $conn->error);
}
$stmt_auth->bind_param("iss", $user_id, $logged_in_doctor_name, $logged_in_doctor_id);
$stmt_auth->execute();
$auth_result = $stmt_auth->get_result();
$auth_data = $auth_result->fetch_assoc();
$stmt_auth->close();

if ($auth_data['count'] == 0) {
    // If no appointments found for this user with the logged-in doctor, deny access
    echo '<div class="text-red-500 p-4 bg-red-100 border border-red-400 rounded">You are not authorized to view this patient\'s appointments or no appointments exist for this patient with you.</div>';
    exit();
}

// --- Fetch User Details (only if authorized) ---
$user_query = "SELECT name, email FROM users WHERE id = ?";
$stmt = $conn->prepare($user_query);
if (!$stmt) {
    die("Error preparing user query: " . $conn->error);
}
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_result = $stmt->get_result();
if (!$user_result || $user_result->num_rows == 0) {
    echo '<div class="text-red-500 p-4 bg-red-100 border border-red-400 rounded">Patient record not found.</div>';
    exit();
}
$user = $user_result->fetch_assoc();
$stmt->close();

// --- Fetch Appointments and Comments for this patient and this doctor ---
$appointments_query = "SELECT ba.id AS appointment_id, ba.appointment_date, ba.appointment_time, ba.procedure_name, ba.status, ba.doctor, c.comment
                       FROM booked_appointments ba
                       LEFT JOIN comments c ON ba.id = c.appointment_id
                       WHERE ba.user_id = ?
                         AND (ba.doctor = ? OR ba.doctor = ?)
                         AND ba.status != 'canceled'
                         AND ba.status != 'accepted'
                       ORDER BY ba.appointment_date, ba.appointment_time";

$stmt = $conn->prepare($appointments_query);
if (!$stmt) {
    die("Error preparing appointments query: " . $conn->error);
}
$stmt->bind_param("iss", $user_id, $logged_in_doctor_name, $logged_in_doctor_id);
$stmt->execute();
$result = $stmt->get_result();

$appointments = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $appointments[] = $row;
    }
}
$stmt->close();
$conn->close(); // Close the database connection once all data is fetched
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Appointments for <?= htmlspecialchars($user['name']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100 p-4">

<div class="max-w-5xl mx-auto bg-white rounded-lg shadow-md p-8">
    <h1 class="text-2xl font-semibold text-teal-800 mb-6">Appointments for <?= htmlspecialchars($user['name']) ?></h1>
    <p class="text-gray-600 mb-4">Email: <?= htmlspecialchars($user['email']) ?></p>

    <?php if (empty($appointments)): ?>
        <div class="bg-yellow-100 border-l-4 border-yellow-500 text-yellow-700 p-4 rounded-md mb-4">
            <p>No appointments found for this patient with you (excluding canceled and accepted appointments).</p>
        </div>
        <a href="dashboard.php?section=all_patients<?= $selected_doctor ? '&doctor=' . urlencode($selected_doctor) : '' ?>" style="display: inline-block; background-color: #2dd4bf; color: white; padding: 0.5rem 1rem; border-radius: 0.375rem; transition: background-color 0.2s ease; margin-top: 1.5rem;" onmouseover="this.style.backgroundColor='#0f766e'" onmouseout="this.style.backgroundColor='#2dd4bf'">
            Back to Patients
        </a>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-100 text-gray-600 uppercase text-sm">
                    <tr>
                        <th class="px-6 py-3 text-left">Appt ID</th>
                        <th class="px-6 py-3 text-left" style="min-width: 120px;">Date</th>
                        <th class="px-6 py-3 text-left" style="min-width: 100px;">Time</th>
                        <th class="px-6 py-3 text-left" style="min-width: 180px;">Procedure</th>
                        <th class="px-6 py-3 text-left">Status</th>
                        <th class="px-6 py-3 text-left" style="min-width: 180px;">Doctor</th>
                        <th class="px-6 py-3 text-left" style="min-width: 200px;">Doctor Comment</th>
                    </tr>
                </thead>
                <tbody class="text-gray-700 text-base divide-y divide-gray-200">
                    <?php foreach ($appointments as $appointment): ?>
                        <tr class="hover:bg-teal-50 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap"><?= htmlspecialchars($appointment['appointment_id']) ?></td>
                            <td class="px-6 py-4 whitespace-nowrap" style="min-width: 120px;"><?= htmlspecialchars($appointment['appointment_date']) ?></td>
                            <td class="px-6 py-4 whitespace-nowrap" style="min-width: 100px;"><?= htmlspecialchars($appointment['appointment_time']) ?></td>
                            <td class="px-6 py-4 whitespace-nowrap" style="min-width: 180px;"><?= htmlspecialchars($appointment['procedure_name']) ?></td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="inline-block px-2 py-1 rounded bg-indigo-200 text-indigo-800 text-xs">
                                    <?= htmlspecialchars($appointment['status']) ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap" style="min-width: 180px;"><?= htmlspecialchars($appointment['doctor']) ?></td>
                            <td class="px-6 py-4" style="min-width: 200px;"><?= htmlspecialchars($appointment['comment'] ?? '') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <a href="dashboard.php?section=all_patients<?= $selected_doctor ? '&doctor=' . urlencode($selected_doctor) : '' ?>" style="display: inline-block; background-color: #2dd4bf; color: white; padding: 0.5rem 1rem; border-radius: 0.375rem; transition: background-color 0.2s ease; margin-top: 1.5rem;" onmouseover="this.style.backgroundColor='#0f766e'" onmouseout="this.style.backgroundColor='#2dd4bf'">
            Back to Patients
        </a>
    <?php endif; ?>
</div>

</body>
</html>