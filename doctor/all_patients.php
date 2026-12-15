<?php
session_start();
if (!isset($_SESSION['doctor_id'])) {
    echo "Unauthorized access.";
    exit();
}

require_once '../patients/connectiondb.php';

$doctor_id = $_SESSION['doctor_id'];
$stmt = $conn->prepare("SELECT doctor_name FROM doctors_info WHERE doctor_id = ?");
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$result = $stmt->get_result();
$doctor_row = $result->fetch_assoc();
$doctor_name = $doctor_row['doctor_name'] ?? '';
$stmt->close();

$stmt = $conn->prepare("
    SELECT u.id, u.name, u.email, COUNT(b.id) as total_appointments
    FROM booked_appointments b
    JOIN users u ON b.user_id = u.id
    WHERE (b.doctor = ? OR b.doctor = ?) AND b.status IN ('completed', 'accepted')
    GROUP BY u.id, u.name, u.email
    ORDER BY u.name ASC
");
$stmt->bind_param("ss", $doctor_name, $doctor_id);
$stmt->execute();
$result = $stmt->get_result();

?>

<div class="bg-white p-6 rounded-lg shadow-md">
    <h2 class="text-2xl font-bold mb-4">All Patients</h2>

    <?php if ($result->num_rows > 0): ?>
        <table class="w-full table-auto border border-gray-300">
            <thead>
                <tr class="bg-gray-100">
                    <th class="border px-4 py-2">S.N</th>
                    <th class="border px-4 py-2 text-left">Patient Name</th>
                    <th class="border px-4 py-2 text-left">Email</th>
                    <th class="border px-4 py-2 text-center">Total Appointments</th>
                    <th class="border px-4 py-2 text-center">Actions</th> </tr>
            </thead>
            <tbody>
                <?php $i = 1; while ($row = $result->fetch_assoc()): ?>
                <tr class="hover:bg-yellow-50">
                    <td class="border px-4 py-2 text-center"><?= $i++ ?></td>
                    <td class="border px-4 py-2"><?= htmlspecialchars($row['name']) ?></td>
                    <td class="border px-4 py-2"><?= htmlspecialchars($row['email']) ?></td>
                    <td class="border px-4 py-2 text-center"><?= $row['total_appointments'] ?></td>
                    <td class="border px-4 py-2 text-center">
                        <a href="view_patient_appointments.php?user_id=<?= $row['id'] ?>" class="text-teal-600 hover:text-teal-800 font-semibold">
                            View Appointments
                        </a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>No patients found with completed or accepted appointments.</p>
    <?php endif; ?>
</div>

<?php
$stmt->close();
$conn->close();
?>