
<?php
session_start();

if (!isset($_SESSION['doctor_id'])) {
    echo '<div class="text-red-500 p-4 bg-red-100 border border-red-400 rounded">Unauthorized access. Please log in as a doctor.</div>';
    exit();
}

require_once '../patients/connectiondb.php';

$logged_in_doctor_id = $_SESSION['doctor_id'];
$user_id = $_GET['user_id'] ?? null;
$selected_doctor = $_GET['doctor'] ?? '';

// Validate user ID
if (!$user_id) {
    echo '<div class="text-red-500 p-4 bg-red-100 border border-red-400 rounded">Invalid patient ID!</div>';
    exit();
}

// Fetch logged-in doctor's name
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

// Verify whether this patient has appointments with the logged-in doctor
$auth_query = "SELECT COUNT(id) AS count
               FROM booked_appointments
               WHERE user_id = ?
               AND (doctor = ? OR doctor = ?)";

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
    echo '<div class="text-red-500 p-4 bg-red-100 border border-red-400 rounded">You are not authorized to view this patient\'s appointments or no appointments exist for this patient with you.</div>';
    exit();
}

// Fetch patient details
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

// Fetch appointments and comments for this patient and doctor
$appointments_query = "SELECT ba.id AS appointment_id,
                              ba.appointment_date,
                              ba.appointment_time,
                              ba.procedure_name,
                              ba.status,
                              ba.doctor,
                              c.comment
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
$conn->close();

$back_url = "dashboard.php?section=all_patients" .
    ($selected_doctor ? '&doctor=' . urlencode($selected_doctor) : '');
?>

<div class="space-y-6">

    <!-- Page Heading -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">

        <div>
            <h2 class="text-2xl md:text-3xl font-bold text-slate-800">
                Patient Appointment History
            </h2>

            <p class="text-sm text-slate-500 mt-1">
                Review this patient's previous appointments and doctor comments.
            </p>
        </div>

        <a href="<?= htmlspecialchars($back_url) ?>"
           class="inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-white border border-slate-200 text-slate-700 font-semibold rounded-lg hover:bg-slate-50 transition shadow-sm">
            <i class="fas fa-arrow-left text-blue-600"></i>
            Back to Patients
        </a>

    </div>

    <!-- Patient Information -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 md:p-6">

        <div class="flex items-center gap-4">

            <div class="w-14 h-14 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-2xl flex-shrink-0">
                <i class="fas fa-user"></i>
            </div>

            <div class="min-w-0">

                <p class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-1">
                    Patient Information
                </p>

                <h3 class="text-xl font-bold text-slate-800 break-words">
                    <?= htmlspecialchars($user['name']) ?>
                </h3>

                <p class="text-sm text-slate-500 mt-1 break-all">
                    <i class="fas fa-envelope text-blue-500 mr-1"></i>
                    <?= htmlspecialchars($user['email']) ?>
                </p>

            </div>

        </div>

    </div>

    <!-- Appointment Records -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">

        <div class="p-5 md:p-6 border-b border-slate-100 flex items-center justify-between gap-3">

            <div>
                <h3 class="text-lg font-bold text-slate-800">
                    Appointment Records
                </h3>

                <p class="text-sm text-slate-500 mt-1">
                    Appointments associated with your doctor account.
                </p>
            </div>

            <div class="w-10 h-10 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center flex-shrink-0">
                <i class="fas fa-calendar-check"></i>
            </div>

        </div>

        <div class="p-5 md:p-6">

            <?php if (empty($appointments)): ?>

                <div class="flex flex-col items-center justify-center text-center py-12">

                    <div class="w-16 h-16 rounded-full bg-amber-50 text-amber-500 flex items-center justify-center text-2xl mb-4">
                        <i class="fas fa-calendar-xmark"></i>
                    </div>

                    <h3 class="text-lg font-bold text-slate-800 mb-2">
                        No Appointment Records
                    </h3>

                    <p class="text-sm text-slate-500 max-w-md">
                        No appointments found for this patient with you, excluding canceled and accepted appointments.
                    </p>

                    <a href="<?= htmlspecialchars($back_url) ?>"
                       class="mt-5 inline-flex items-center gap-2 px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-lg transition">
                        <i class="fas fa-arrow-left"></i>
                        Back to Patients
                    </a>

                </div>

            <?php else: ?>

                <div class="overflow-x-auto rounded-lg border border-slate-200">

                    <table class="min-w-[1050px] w-full text-sm">

                        <thead class="bg-slate-50">

                            <tr>
                                <th class="px-5 py-4 text-left text-xs font-bold uppercase tracking-wide text-slate-600">
                                    Appt ID
                                </th>

                                <th class="px-5 py-4 text-left text-xs font-bold uppercase tracking-wide text-slate-600 min-w-[140px]">
                                    Date
                                </th>

                                <th class="px-5 py-4 text-left text-xs font-bold uppercase tracking-wide text-slate-600 min-w-[120px]">
                                    Time
                                </th>

                                <th class="px-5 py-4 text-left text-xs font-bold uppercase tracking-wide text-slate-600 min-w-[180px]">
                                    Procedure
                                </th>

                                <th class="px-5 py-4 text-left text-xs font-bold uppercase tracking-wide text-slate-600">
                                    Status
                                </th>

                                <th class="px-5 py-4 text-left text-xs font-bold uppercase tracking-wide text-slate-600 min-w-[180px]">
                                    Doctor
                                </th>

                                <th class="px-5 py-4 text-left text-xs font-bold uppercase tracking-wide text-slate-600 min-w-[220px]">
                                    Doctor Comment
                                </th>
                            </tr>

                        </thead>

                        <tbody class="divide-y divide-slate-100">

                            <?php foreach ($appointments as $appointment): ?>

                                <?php
                                $status = strtolower($appointment['status']);
                                $status_classes = 'bg-slate-100 text-slate-700';

                                if ($status === 'completed') {
                                    $status_classes = 'bg-green-100 text-green-700';
                                } elseif ($status === 'pending') {
                                    $status_classes = 'bg-amber-100 text-amber-700';
                                } elseif ($status === 'accepted') {
                                    $status_classes = 'bg-blue-100 text-blue-700';
                                }
                                ?>

                                <tr class="hover:bg-blue-50/40 transition">

                                    <td class="px-5 py-4 font-semibold text-slate-700 whitespace-nowrap">
                                        #<?= htmlspecialchars($appointment['appointment_id']) ?>
                                    </td>

                                    <td class="px-5 py-4 text-slate-600 whitespace-nowrap">
                                        <i class="far fa-calendar text-blue-500 mr-2"></i>
                                        <?= htmlspecialchars($appointment['appointment_date']) ?>
                                    </td>

                                    <td class="px-5 py-4 text-slate-600 whitespace-nowrap">
                                        <i class="far fa-clock text-blue-500 mr-2"></i>
                                        <?= htmlspecialchars($appointment['appointment_time']) ?>
                                    </td>

                                    <td class="px-5 py-4 text-slate-700">
                                        <?= htmlspecialchars($appointment['procedure_name']) ?>
                                    </td>

                                    <td class="px-5 py-4">
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold <?= $status_classes ?>">
                                            <?= htmlspecialchars(ucfirst($appointment['status'])) ?>
                                        </span>
                                    </td>

                                    <td class="px-5 py-4 text-slate-700">
                                        <?= htmlspecialchars($appointment['doctor']) ?>
                                    </td>

                                    <td class="px-5 py-4 text-slate-600 min-w-[220px]">
                                        <div class="whitespace-normal break-words">
                                            <?= htmlspecialchars($appointment['comment'] ?? '') ?: '<span class="text-slate-400 italic">No comment</span>' ?>
                                        </div>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mt-5">

                    <p class="text-sm text-slate-500">
                        Showing
                        <strong class="text-slate-800"><?= count($appointments) ?></strong>
                        appointment records
                    </p>

                    <a href="<?= htmlspecialchars($back_url) ?>"
                       class="inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-lg transition">
                        <i class="fas fa-arrow-left"></i>
                        Back to Patients
                    </a>

                </div>

            <?php endif; ?>

        </div>

    </div>

</div>
