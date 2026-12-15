<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include("../patients/connectiondb.php");

if (!isset($conn) || $conn->connect_error) {
    echo '<div class="text-red-500 p-4 bg-red-100 border border-red-400 rounded">Error: Database connection failed.</div>';
    exit;
}

$doctors_with_timings = [];
$doctors_query = "SELECT doctor_id, doctor_name, start_time, end_time FROM doctors_info WHERE is_disabled = 0 ORDER BY doctor_name";
$doctors_result = mysqli_query($conn, $doctors_query);

if ($doctors_result) {
    while ($row = mysqli_fetch_assoc($doctors_result)) {
        $doctors_with_timings[] = $row;
    }
}

$doctors_for_form = [];
$doctor_result_form = mysqli_query($conn, "SELECT doctor_id, doctor_name FROM doctors_info WHERE is_disabled = 0");
if ($doctor_result_form) {
    while ($row = mysqli_fetch_assoc($doctor_result_form)) {
        $doctors_for_form[] = $row;
    }
}

$timings_message = isset($_SESSION['timings_message']) ? $_SESSION['timings_message'] : '';
$timings_message_type = isset($_SESSION['timings_message_type']) ? $_SESSION['timings_message_type'] : '';

?>

<h2 class="text-3xl font-bold text-teal-900 mb-6">Doctor Timings Management</h2>

<?php if (!empty($timings_message)): ?>
    <div class="mb-4 p-3 rounded-md <?= $timings_message_type === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>">
        <?= htmlspecialchars($timings_message) ?>
    </div>
    <?php
    unset($_SESSION['timings_message']);
    unset($_SESSION['timings_message_type']);
    ?>
<?php endif; ?>

<div class="bg-white p-6 rounded-lg shadow-md mb-8">
    <h3 class="text-xl font-semibold text-teal-700 mb-4">Current Doctor General Hours</h3>
    <?php if (!empty($doctors_with_timings)): ?>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm text-gray-700">
                <thead class="bg-gray-100 text-gray-600 uppercase text-xs">
                    <tr>
                        <th class="px-6 py-3 text-left">Doctor</th>
                        <th class="px-6 py-3 text-left">Start Time</th>
                        <th class="px-6 py-3 text-left">End Time</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($doctors_with_timings as $doctor): ?>
                        <tr class="border-t hover:bg-teal-50">
                            <td class="px-6 py-4"><?= htmlspecialchars($doctor['doctor_name']) ?></td>
                            <td class="px-6 py-4">
                                <?= !empty($doctor['start_time']) ? htmlspecialchars(date('h:i A', strtotime($doctor['start_time']))) : 'Not Set' ?>
                            </td>
                            <td class="px-6 py-4">
                                <?= !empty($doctor['end_time']) ? htmlspecialchars(date('h:i A', strtotime($doctor['end_time']))) : 'Not Set' ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <p class="text-gray-500">No doctors found or no general hours set yet.</p>
    <?php endif; ?>
</div>

<div class="bg-white p-6 rounded-lg shadow-md mb-8">
    <h3 class="text-xl font-semibold text-teal-700 mb-4">Update Doctor's General Hours</h3>
    <form action="dashboard.php?section=timings" method="POST" id="updateTimingForm">
        <input type="hidden" name="section" value="timings">
        <div class="mb-4">
            <label for="update_doctor_id" class="block text-gray-700 text-sm font-bold mb-2">Doctor:</label>
            <select name="doctor_id" id="update_doctor_id" class="shadow border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline" required>
                <option value="">Select a doctor</option>
                <?php if (!empty($doctors_for_form)): ?>
                    <?php foreach ($doctors_for_form as $doctor): ?>
                        <option value="<?= htmlspecialchars($doctor['doctor_id']) ?>"><?= htmlspecialchars($doctor['doctor_name']) ?></option>
                    <?php endforeach; ?>
                <?php else: ?>
                    <option value="">No doctors available</option>
                <?php endif; ?>
            </select>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
            <div>
                <label for="update_start_time" class="block text-gray-700 text-sm font-bold mb-2">Start Time:</label>
                <input type="time" name="start_time" id="update_start_time" required class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
            </div>
            <div>
                <label for="update_end_time" class="block text-gray-700 text-sm font-bold mb-2">End Time:</label>
                <input type="time" name="end_time" id="update_end_time" required class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
            </div>
        </div>
        <input type="hidden" name="action" value="update_general_timing">
        <button type="submit" class="bg-teal-600 hover:bg-teal-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline">
            Update General Hours
        </button>
    </form>
</div>

<?php
$conn->close();
?>