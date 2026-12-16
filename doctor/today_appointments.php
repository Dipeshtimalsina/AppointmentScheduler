
<?php
session_start();
require_once '../patients/connectiondb.php';

if (!isset($_SESSION['doctor_id'])) {
    http_response_code(403);
    exit('Unauthorized');
}

$doctor_id = $_SESSION['doctor_id'];

$stmt = $conn->prepare("SELECT doctor_name FROM doctors_info WHERE doctor_id = ?");
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$res = $stmt->get_result();
$row = $res->fetch_assoc();
$doctor_db_name = $row['doctor_name'] ?? '';
$stmt->close();

$today = date('Y-m-d');
$message = isset($_GET['message']) ? htmlspecialchars($_GET['message']) : '';

$sql = "
    SELECT b.id AS appointment_id, b.user_id, u.name AS patient_name, b.appointment_time, b.procedure_name
    FROM booked_appointments b
    JOIN users u ON b.user_id = u.id
    WHERE b.doctor = ?
      AND DATE(b.appointment_date) = ?
      AND LOWER(b.status) = 'accepted'
    ORDER BY b.appointment_time ASC
";

$stmt2 = $conn->prepare($sql);
$stmt2->bind_param("ss", $doctor_db_name, $today);
$stmt2->execute();
$result = $stmt2->get_result();
?>

<div class="space-y-6">

    <!-- Page Heading -->
    <div>
        <h2 class="text-2xl md:text-3xl font-bold text-slate-800">
            Today's Appointments
        </h2>
        <p class="text-sm text-slate-500 mt-1">
            Manage today's accepted appointments and update patient records.
        </p>
    </div>

    <!-- Notifications -->
    <?php if ($message): ?>
        <div class="flex items-center gap-3 p-4 rounded-lg bg-green-50 border border-green-200 text-green-700">
            <i class="fas fa-check-circle text-lg"></i>
            <p><?= $message ?></p>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['success'])): ?>
        <div class="flex items-center gap-3 p-4 rounded-lg bg-green-50 border border-green-200 text-green-700">
            <i class="fas fa-check-circle text-lg"></i>
            <p><?= htmlspecialchars($_SESSION['success']) ?></p>
        </div>
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="flex items-center gap-3 p-4 rounded-lg bg-red-50 border border-red-200 text-red-700">
            <i class="fas fa-exclamation-circle text-lg"></i>
            <p><?= htmlspecialchars($_SESSION['error']) ?></p>
        </div>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>

    <!-- Appointments Card -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">

        <div class="p-5 md:p-6 border-b border-slate-100 flex items-center justify-between gap-3">

            <div>
                <h3 class="text-lg font-bold text-slate-800">
                    Appointment List
                </h3>
                <p class="text-sm text-slate-500 mt-1">
                    Accepted appointments scheduled for today.
                </p>
            </div>

            <div class="w-11 h-11 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                <i class="fas fa-calendar-day text-lg"></i>
            </div>

        </div>

        <div class="p-5 md:p-6">

            <?php if ($result->num_rows === 0): ?>

                <div class="flex flex-col items-center justify-center text-center py-12">

                    <div class="w-16 h-16 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center text-2xl mb-4">
                        <i class="fas fa-calendar-check"></i>
                    </div>

                    <h3 class="text-lg font-bold text-slate-800 mb-2">
                        No Appointments Today
                    </h3>

                    <p class="text-sm text-slate-500">
                        There are no accepted appointments scheduled for today.
                    </p>

                </div>

            <?php else: ?>

                <div class="overflow-x-auto rounded-lg border border-slate-200">

                    <table class="min-w-[1050px] w-full text-sm">

                        <thead class="bg-slate-50">

                            <tr>
                                <th class="px-5 py-4 text-left text-xs font-bold uppercase tracking-wide text-slate-600 min-w-[160px]">
                                    Patient Name
                                </th>

                                <th class="px-5 py-4 text-left text-xs font-bold uppercase tracking-wide text-slate-600 min-w-[120px]">
                                    Time
                                </th>

                                <th class="px-5 py-4 text-left text-xs font-bold uppercase tracking-wide text-slate-600 min-w-[160px]">
                                    Procedure
                                </th>

                                <th class="px-5 py-4 text-left text-xs font-bold uppercase tracking-wide text-slate-600 min-w-[220px]">
                                    Doctor Comment
                                </th>

                                <th class="px-5 py-4 text-left text-xs font-bold uppercase tracking-wide text-slate-600 min-w-[170px]">
                                    Follow-Up Date
                                </th>

                                <th class="px-5 py-4 text-center text-xs font-bold uppercase tracking-wide text-slate-600 min-w-[160px]">
                                    Action
                                </th>
                            </tr>

                        </thead>

                        <tbody class="divide-y divide-slate-100">

                            <?php while ($row = $result->fetch_assoc()): ?>

                                <tr class="hover:bg-blue-50/40 transition">

                                    <td class="px-5 py-4">
                                        <div class="flex items-center gap-3">

                                            <div class="w-9 h-9 rounded-full bg-blue-100 text-blue-700 flex items-center justify-center font-bold flex-shrink-0">
                                                <?= strtoupper(substr($row['patient_name'], 0, 1)) ?>
                                            </div>

                                            <span class="font-semibold text-slate-800">
                                                <?= htmlspecialchars($row['patient_name']) ?>
                                            </span>

                                        </div>
                                    </td>

                                    <td class="px-5 py-4 text-slate-600 whitespace-nowrap">
                                        <i class="far fa-clock text-blue-500 mr-2"></i>
                                        <?= htmlspecialchars($row['appointment_time']) ?>
                                    </td>

                                    <td class="px-5 py-4 text-slate-700">
                                        <?= htmlspecialchars($row['procedure_name']) ?>
                                    </td>

                                    <td class="px-5 py-4">

                                        <textarea
                                            class="w-full min-w-[200px] border border-slate-300 rounded-lg px-3 py-2.5 text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 resize-y"
                                            name="comment"
                                            placeholder="Write comment..."
                                            rows="2"
                                            form="completeForm<?= $row['appointment_id'] ?>"
                                            oninput="document.getElementById('hiddenComment<?= $row['appointment_id'] ?>').value = this.value"
                                        ></textarea>

                                    </td>

                                    <td class="px-5 py-4">

                                        <input
                                            type="date"
                                            name="follow_up_date"
                                            class="w-full min-w-[150px] border border-slate-300 rounded-lg px-3 py-2.5 text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                            form="completeForm<?= $row['appointment_id'] ?>"
                                        >

                                    </td>

                                    <td class="px-5 py-4 text-center">

                                        <form
                                            method="POST"
                                            action="marked_completed.php"
                                            id="completeForm<?= $row['appointment_id'] ?>"
                                        >

                                            <input
                                                type="hidden"
                                                name="id"
                                                value="<?= htmlspecialchars($row['appointment_id']) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="user_id"
                                                value="<?= htmlspecialchars($row['user_id']) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="comment"
                                                id="hiddenComment<?= $row['appointment_id'] ?>"
                                                value=""
                                            >

                                            <button
                                                type="submit"
                                                class="inline-flex items-center justify-center gap-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2.5 px-4 rounded-lg text-sm transition shadow-sm whitespace-nowrap"
                                            >
                                                <i class="fas fa-check"></i>
                                                Mark Completed
                                            </button>

                                        </form>

                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        </tbody>

                    </table>

                </div>

                <p class="text-xs text-slate-400 mt-4">
                    <i class="fas fa-info-circle mr-1"></i>
                    Add a comment or follow-up date before marking an appointment as completed.
                </p>

            <?php endif; ?>

        </div>

    </div>

</div>

<?php
$stmt2->close();
$conn->close();
?>
