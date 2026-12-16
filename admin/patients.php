
<?php

include('../patients/connectiondb.php');

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Get all active doctors
$doctor_result = mysqli_query($conn, "SELECT doctor_name FROM doctors_info WHERE is_disabled = 0");
$doctors = [];

while ($row = mysqli_fetch_assoc($doctor_result)) {
    $doctors[] = $row['doctor_name'];
}

$selected_doctor = $_POST['doctor'] ?? ($_GET['doctor'] ?? '');
$filter_applied = false;
$patients = [];

if (!empty($selected_doctor)) {
    $selected_doctor_escaped = mysqli_real_escape_string($conn, $selected_doctor);
    $filter_applied = true;

    $query = "SELECT u.id AS user_id, u.name, u.email, u.phone,
                     GROUP_CONCAT(DISTINCT c.comment ORDER BY c.id SEPARATOR ' | ') AS doctor_comments,
                     GROUP_CONCAT(DISTINCT DATE_FORMAT(fr.follow_up_date, '%Y-%m-%d') ORDER BY fr.follow_up_date SEPARATOR ' | ') AS follow_up_dates
              FROM booked_appointments b
              JOIN users u ON b.user_id = u.id
              LEFT JOIN comments c ON b.id = c.appointment_id
              LEFT JOIN follow_up_reminders fr ON b.id = fr.appointment_id
              WHERE b.doctor = '$selected_doctor_escaped'
              AND b.status IN ('accepted', 'completed')
              GROUP BY u.id";

    $result = mysqli_query($conn, $query);

    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $patients[] = $row;
        }
    } else {
        error_log("MySQL Error in patients.php: " . mysqli_error($conn));
    }
}
?>

<div class="space-y-6">

    <!-- Page Heading -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl md:text-3xl font-bold text-slate-800">
                Patients
            </h1>
            <p class="text-sm text-slate-500 mt-1">
                View patients assigned to your active doctors.
            </p>
        </div>

        <div class="flex items-center gap-2 text-sm text-blue-700 bg-blue-50 px-4 py-2 rounded-lg border border-blue-100 w-fit">
            <i class="fas fa-users"></i>
            <span>Patient Management</span>
        </div>
    </div>

    <!-- Doctor Filter -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 md:p-6">

        <div class="flex items-center gap-3 mb-5">
            <div class="w-10 h-10 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
                <i class="fas fa-filter"></i>
            </div>

            <div>
                <h2 class="text-lg font-bold text-slate-800">
                    Filter Patients
                </h2>
                <p class="text-sm text-slate-500">
                    Select a doctor to view their patients.
                </p>
            </div>
        </div>

        <form method="POST" class="flex flex-col sm:flex-row sm:items-end gap-4">

            <div class="flex-1">
                <label for="doctorSelect" class="block text-sm font-semibold text-slate-700 mb-2">
                    Select Doctor
                </label>

                <select
                    name="doctor"
                    id="doctorSelect"
                    class="w-full px-4 py-3 rounded-lg border border-slate-300 bg-white text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition"
                >
                    <option value="">Select a doctor</option>

                    <?php foreach ($doctors as $doctor): ?>
                        <option
                            value="<?= htmlspecialchars($doctor) ?>"
                            <?= ($selected_doctor === $doctor) ? 'selected' : '' ?>
                        >
                            <?= htmlspecialchars($doctor) ?>
                        </option>
                    <?php endforeach; ?>

                </select>
            </div>

            <button
                type="submit"
                class="px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-lg transition shadow-sm flex items-center justify-center gap-2"
            >
                <i class="fas fa-search"></i>
                Filter Patients
            </button>

        </form>
    </div>

    <!-- Patient Results -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">

        <div class="p-5 md:p-6 border-b border-slate-100">

            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">

                <div>
                    <h2 class="text-lg font-bold text-slate-800">
                        Patient Records
                    </h2>

                    <?php if ($filter_applied): ?>
                        <p class="text-sm text-slate-500 mt-1">
                            Patients under
                            <span class="font-semibold text-blue-600">
                                <?= htmlspecialchars($selected_doctor) ?>
                            </span>
                        </p>
                    <?php else: ?>
                        <p class="text-sm text-slate-500 mt-1">
                            Select a doctor to display patient records.
                        </p>
                    <?php endif; ?>
                </div>

                <?php if ($filter_applied && !empty($patients)): ?>
                    <div class="bg-blue-50 text-blue-700 px-4 py-2 rounded-lg text-sm font-semibold w-fit">
                        <i class="fas fa-users mr-1"></i>
                        <?= count($patients) ?> Patients
                    </div>
                <?php endif; ?>

            </div>
        </div>

        <div class="p-5 md:p-6">

            <?php if ($filter_applied): ?>

                <?php if (!empty($patients)): ?>

                    <div class="overflow-x-auto rounded-lg border border-slate-200">

                        <table class="min-w-full text-sm">

                            <thead class="bg-slate-50">
                                <tr>
                                    <th class="px-5 py-4 text-left font-bold text-slate-600 uppercase tracking-wide text-xs">
                                        Patient
                                    </th>

                                    <th class="px-5 py-4 text-left font-bold text-slate-600 uppercase tracking-wide text-xs">
                                        Email
                                    </th>

                                    <th class="px-5 py-4 text-left font-bold text-slate-600 uppercase tracking-wide text-xs">
                                        Phone
                                    </th>

                                    <th class="px-5 py-4 text-left font-bold text-slate-600 uppercase tracking-wide text-xs">
                                        Doctor Comments
                                    </th>

                                    <th class="px-5 py-4 text-left font-bold text-slate-600 uppercase tracking-wide text-xs">
                                        Follow-up Dates
                                    </th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-slate-100">

                                <?php foreach ($patients as $patient): ?>

                                    <tr class="hover:bg-blue-50/40 transition">

                                        <td class="px-5 py-4">
                                            <div class="flex items-center gap-3">
                                                <div class="w-9 h-9 rounded-full bg-blue-100 text-blue-700 flex items-center justify-center font-bold flex-shrink-0">
                                                    <?= strtoupper(substr($patient['name'], 0, 1)) ?>
                                                </div>

                                                <span class="font-semibold text-slate-800">
                                                    <?= htmlspecialchars($patient['name']) ?>
                                                </span>
                                            </div>
                                        </td>

                                        <td class="px-5 py-4 text-slate-600">
                                            <?= htmlspecialchars($patient['email']) ?>
                                        </td>

                                        <td class="px-5 py-4 text-slate-600 whitespace-nowrap">
                                            <?= htmlspecialchars($patient['phone']) ?>
                                        </td>

                                        <td class="px-5 py-4 text-slate-600 max-w-xs">
                                            <div class="whitespace-normal break-words">
                                                <?= htmlspecialchars($patient['doctor_comments'] ?: 'N/A') ?>
                                            </div>
                                        </td>

                                        <td class="px-5 py-4 text-slate-600 max-w-xs">
                                            <div class="whitespace-normal break-words">
                                                <?= htmlspecialchars($patient['follow_up_dates'] ?: 'N/A') ?>
                                            </div>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                <?php else: ?>

                    <div class="flex flex-col items-center justify-center text-center py-12">

                        <div class="w-16 h-16 rounded-full bg-amber-50 text-amber-500 flex items-center justify-center text-2xl mb-4">
                            <i class="fas fa-user-slash"></i>
                        </div>

                        <h3 class="text-lg font-bold text-slate-800 mb-1">
                            No Patients Found
                        </h3>

                        <p class="text-sm text-slate-500">
                            No patients found under
                            <strong><?= htmlspecialchars($selected_doctor) ?></strong>.
                        </p>

                    </div>

                <?php endif; ?>

            <?php else: ?>

                <div class="flex flex-col items-center justify-center text-center py-12">

                    <div class="w-16 h-16 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center text-2xl mb-4">
                        <i class="fas fa-user-group"></i>
                    </div>

                    <h3 class="text-lg font-bold text-slate-800 mb-1">
                        Select a Doctor
                    </h3>

                    <p class="text-sm text-slate-500">
                        Choose a doctor from the filter above to view their patient records.
                    </p>

                </div>

            <?php endif; ?>

        </div>
    </div>

</div>
