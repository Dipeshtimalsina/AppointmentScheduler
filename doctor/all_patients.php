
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
    WHERE (b.doctor = ? OR b.doctor = ?)
    AND b.status IN ('completed', 'accepted')
    GROUP BY u.id, u.name, u.email
    ORDER BY u.name ASC
");

$stmt->bind_param("ss", $doctor_name, $doctor_id);
$stmt->execute();
$result = $stmt->get_result();
?>

<div class="space-y-6">

    <!-- Page Heading -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">

        <div>
            <h2 class="text-2xl md:text-3xl font-bold text-slate-800">
                All Patients
            </h2>
            <p class="text-sm text-slate-500 mt-1">
                View patients and their appointment history.
            </p>
        </div>

        <div class="flex items-center gap-2 bg-blue-50 text-blue-700 border border-blue-100 rounded-lg px-4 py-2.5 w-fit">
            <i class="fas fa-users"></i>
            <span class="text-sm font-semibold">Patient Records</span>
        </div>

    </div>

    <!-- Patient Table Card -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">

        <div class="p-5 md:p-6 border-b border-slate-100 flex items-center justify-between gap-3">

            <div>
                <h3 class="text-lg font-bold text-slate-800">
                    Patient List
                </h3>
                <p class="text-sm text-slate-500 mt-1">
                    Patients with accepted or completed appointments.
                </p>
            </div>

            <div class="w-10 h-10 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
                <i class="fas fa-clipboard-list"></i>
            </div>

        </div>

        <div class="p-5 md:p-6">

            <?php if ($result->num_rows > 0): ?>

                <div class="overflow-x-auto rounded-lg border border-slate-200">

                    <table class="w-full min-w-[750px] text-sm">

                        <thead class="bg-slate-50">

                            <tr>
                                <th class="px-5 py-4 text-center text-xs font-bold uppercase tracking-wide text-slate-600">
                                    S.N
                                </th>

                                <th class="px-5 py-4 text-left text-xs font-bold uppercase tracking-wide text-slate-600">
                                    Patient Name
                                </th>

                                <th class="px-5 py-4 text-left text-xs font-bold uppercase tracking-wide text-slate-600">
                                    Email
                                </th>

                                <th class="px-5 py-4 text-center text-xs font-bold uppercase tracking-wide text-slate-600">
                                    Total Appointments
                                </th>

                                <th class="px-5 py-4 text-center text-xs font-bold uppercase tracking-wide text-slate-600">
                                    Actions
                                </th>
                            </tr>

                        </thead>

                        <tbody class="divide-y divide-slate-100">

                            <?php $i = 1; ?>

                            <?php while ($row = $result->fetch_assoc()): ?>

                                <tr class="hover:bg-blue-50/40 transition">

                                    <td class="px-5 py-4 text-center text-slate-500 font-medium">
                                        <?= $i++ ?>
                                    </td>

                                    <td class="px-5 py-4">
                                        <div class="flex items-center gap-3">

                                            <div class="w-9 h-9 rounded-full bg-blue-100 text-blue-700 flex items-center justify-center font-bold flex-shrink-0">
                                                <?= strtoupper(substr($row['name'], 0, 1)) ?>
                                            </div>

                                            <span class="font-semibold text-slate-800">
                                                <?= htmlspecialchars($row['name']) ?>
                                            </span>

                                        </div>
                                    </td>

                                    <td class="px-5 py-4 text-slate-600">
                                        <?= htmlspecialchars($row['email']) ?>
                                    </td>

                                    <td class="px-5 py-4 text-center">

                                        <span class="inline-flex items-center justify-center min-w-9 px-3 py-1.5 rounded-full bg-blue-50 text-blue-700 font-bold">
                                            <?= htmlspecialchars($row['total_appointments']) ?>
                                        </span>

                                    </td>

                                    <td class="px-5 py-4 text-center">

                                        <a
                                            href="view_patient_appointments.php?user_id=<?= urlencode($row['id']) ?>"
                                            class="inline-flex items-center justify-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-lg transition shadow-sm whitespace-nowrap"
                                        >
                                            <i class="fas fa-eye"></i>
                                            View Appointments
                                        </a>

                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        </tbody>

                    </table>

                </div>

            <?php else: ?>

                <div class="flex flex-col items-center justify-center text-center py-12">

                    <div class="w-16 h-16 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center text-2xl mb-4">
                        <i class="fas fa-user-slash"></i>
                    </div>

                    <h3 class="text-lg font-bold text-slate-800 mb-2">
                        No Patients Found
                    </h3>

                    <p class="text-sm text-slate-500 max-w-md">
                        No patients found with accepted or completed appointments.
                    </p>

                </div>

            <?php endif; ?>

        </div>

    </div>

</div>

<?php
$stmt->close();
$conn->close();
?>
