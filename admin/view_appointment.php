<?php
include('../patients/connectiondb.php');

$user_id = $_GET['user_id'] ?? null;
$selected_doctor = $_GET['doctor'] ?? '';

if (!$user_id) {
    echo '<div class="text-red-500 p-4 bg-red-100 border border-red-400 rounded">Invalid user ID!</div>';
    exit();
}

$user_query = "SELECT name, email FROM users WHERE id = ?";
$stmt = $conn->prepare($user_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_result = $stmt->get_result();
if (!$user_result || $user_result->num_rows == 0) {
    echo '<div class="text-red-500 p-4 bg-red-100 border border-red-400 rounded">User not found!</div>';
    exit();
}
$user = $user_result->fetch_assoc();
$stmt->close();

$query = "SELECT ba.id AS appointment_id, ba.appointment_date, ba.appointment_time, ba.procedure_name, ba.status, ba.doctor, c.comment
          FROM booked_appointments ba
          LEFT JOIN comments c ON ba.id = c.appointment_id
          WHERE ba.user_id = ? AND ba.status != 'canceled' 
          ORDER BY ba.appointment_date, ba.appointment_time";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$appointments = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $appointments[] = $row;
    }
}
$stmt->close();
?>

<div class="max-w-5xl mx-auto bg-white rounded-lg shadow-md p-8">
    <h1 class="text-2xl font-semibold text-teal-800 mb-6">Appointments for <?= htmlspecialchars($user['name']) ?></h1>
    <p class="text-gray-600 mb-4">Email: <?= htmlspecialchars($user['email']) ?></p>

    <?php if (empty($appointments)): ?>
        <div class="bg-yellow-100 border-l-4 border-yellow-500 text-yellow-700 p-4 rounded-md mb-4">
            <p>No appointments found for this user (excluding canceled and accepted appointments).</p>
        </div>
        <a href="dashboard.php?section=patients<?= $selected_doctor ? '&doctor=' . urlencode($selected_doctor) : '' ?>" class="inline-block bg-teal-500 text-white px-4 py-2 rounded-md hover:bg-teal-600 transition-colors">
            Back to Patients
        </a>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="min-w-full">
                <thead class="bg-gray-100 text-gray-600 uppercase text-sm">
                    <tr>
                        <th class="px-6 py-3 text-left">Appt ID</th>
                        <th class="px-6 py-3 text-left" style="min-width: 180px;">Date</th>
                        <th class="px-6 py-3 text-left" style="min-width: 100px;">Time</th>
                        <th class="px-6 py-3 text-left" style="min-width: 180px;">Procedure</th>
                        <th class="px-6 py-3 text-left">Status</th>
                        <th class="px-6 py-3 text-left" style="min-width: 180px;">Doctor</th>
                        <th class="px-6 py-3 text-left" style="min-width: 200px;">Doctor Comment</th>
                    </tr>
                </thead>
                <tbody class="text-gray-700 text-base">
                    <?php foreach ($appointments as $appointment): ?>
                        <tr class="border-t border-gray-200 hover:bg-teal-50 transition-colors">
                            <td class="px-6 py-4"><?= htmlspecialchars($appointment['appointment_id']) ?></td>
                            <td class="px-6 py-4" style="min-width: 180px;"><?= htmlspecialchars($appointment['appointment_date']) ?></td>
                            <td class="px-6 py-4" style="min-width: 100px;"><?= htmlspecialchars($appointment['appointment_time']) ?></td>
                            <td class="px-6 py-4" style="min-width: 180px;"><?= htmlspecialchars($appointment['procedure_name']) ?></td>
                            <td class="px-6 py-4"><span class="inline-block px-2 py-1 rounded bg-indigo-200 text-indigo-800 text-xs"><?= htmlspecialchars($appointment['status']) ?></span></td>
                            <td class="px-6 py-4" style="min-width: 180px;"><?= htmlspecialchars($appointment['doctor']) ?></td>
                            <td class="px-6 py-4" style="min-width: 200px;"><?= htmlspecialchars($appointment['comment'] ?? '') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <a href="dashboard.php?section=patients<?= $selected_doctor ? '&doctor=' . urlencode($selected_doctor) : '' ?>" class="inline-block mt-6 bg-teal-500 text-white px-4 py-2 rounded-md hover:bg-teal-600 transition-colors">
            Back to Patients
        </a>
    <?php endif; ?>
</div>