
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

<div class="mb-8">

    <p class="text-sm text-gray-500 mb-2">
        Admin Panel / Timings
    </p>

    <h2 class="text-3xl font-bold text-gray-800">
        Doctor Timings Management
    </h2>

    <p class="text-gray-500 mt-2">
        View and manage the general working hours of your doctors.
    </p>

</div>

<?php if (!empty($timings_message)): ?>

    <div class="mb-6 p-4 rounded-lg border
        <?= $timings_message_type === 'success'
            ? 'bg-green-50 text-green-700 border-green-200'
            : 'bg-red-50 text-red-700 border-red-200' ?>">

        <i class="fas <?= $timings_message_type === 'success'
            ? 'fa-check-circle'
            : 'fa-exclamation-circle' ?> mr-2"></i>

        <?= htmlspecialchars($timings_message) ?>

    </div>

    <?php
    unset($_SESSION['timings_message']);
    unset($_SESSION['timings_message_type']);
    ?>

<?php endif; ?>


<!-- Current Doctor General Hours -->

<div class="bg-white rounded-xl border border-gray-100 shadow-sm mb-8 overflow-hidden">

    <div class="p-6 border-b border-gray-100 flex items-center gap-4">

        <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-xl">
            <i class="fas fa-clock"></i>
        </div>

        <div>
            <h3 class="text-xl font-bold text-gray-800">
                Current Doctor General Hours
            </h3>

            <p class="text-sm text-gray-500 mt-1">
                Overview of the current working hours assigned to doctors.
            </p>
        </div>

    </div>

    <div class="p-6">

        <?php if (!empty($doctors_with_timings)): ?>

            <div class="overflow-x-auto">

                <table class="min-w-full text-sm text-gray-700">

                    <thead>
                        <tr class="bg-gray-50 text-gray-500 uppercase text-xs tracking-wider">

                            <th class="px-6 py-4 text-left font-semibold">
                                Doctor
                            </th>

                            <th class="px-6 py-4 text-left font-semibold">
                                Start Time
                            </th>

                            <th class="px-6 py-4 text-left font-semibold">
                                End Time
                            </th>

                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100">

                        <?php foreach ($doctors_with_timings as $doctor): ?>

                            <tr class="hover:bg-blue-50 transition">

                                <td class="px-6 py-4">

                                    <div class="flex items-center gap-3">

                                        <div class="w-9 h-9 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center">
                                            <i class="fas fa-user-md"></i>
                                        </div>

                                        <span class="font-semibold text-gray-800">
                                            <?= htmlspecialchars($doctor['doctor_name']) ?>
                                        </span>

                                    </div>

                                </td>

                                <td class="px-6 py-4">

                                    <span class="inline-flex items-center gap-2 text-gray-700">

                                        <i class="fas fa-sun text-blue-500"></i>

                                        <?= !empty($doctor['start_time'])
                                            ? htmlspecialchars(date('h:i A', strtotime($doctor['start_time'])))
                                            : 'Not Set' ?>

                                    </span>

                                </td>

                                <td class="px-6 py-4">

                                    <span class="inline-flex items-center gap-2 text-gray-700">

                                        <i class="fas fa-moon text-indigo-500"></i>

                                        <?= !empty($doctor['end_time'])
                                            ? htmlspecialchars(date('h:i A', strtotime($doctor['end_time'])))
                                            : 'Not Set' ?>

                                    </span>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php else: ?>

            <div class="text-center py-12">

                <div class="w-16 h-16 rounded-full bg-gray-100 text-gray-400 flex items-center justify-center text-2xl mx-auto mb-4">
                    <i class="fas fa-user-md"></i>
                </div>

                <h4 class="font-semibold text-gray-700">
                    No Doctors Available
                </h4>

                <p class="text-sm text-gray-500 mt-2">
                    No active doctors found or no general hours have been set yet.
                </p>

            </div>

        <?php endif; ?>

    </div>

</div>


<!-- Update Doctor General Hours -->

<div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">

    <div class="p-6 border-b border-gray-100 flex items-center gap-4">

        <div class="w-12 h-12 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-xl">
            <i class="fas fa-edit"></i>
        </div>

        <div>
            <h3 class="text-xl font-bold text-gray-800">
                Update Doctor's General Hours
            </h3>

            <p class="text-sm text-gray-500 mt-1">
                Select a doctor and assign their working hours.
            </p>
        </div>

    </div>

    <div class="p-6">

        <form action="dashboard.php?section=timings"
              method="POST"
              id="updateTimingForm">

            <input type="hidden" name="section" value="timings">

            <!-- Doctor Selection -->

            <div class="mb-6">

                <label for="update_doctor_id"
                       class="block text-sm font-semibold text-gray-700 mb-2">

                    <i class="fas fa-user-md text-blue-500 mr-2"></i>
                    Select Doctor

                </label>

                <select name="doctor_id"
                        id="update_doctor_id"
                        class="w-full border border-gray-200 rounded-lg px-4 py-3 text-gray-700 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition"
                        required>

                    <option value="">Select a doctor</option>

                    <?php if (!empty($doctors_for_form)): ?>

                        <?php foreach ($doctors_for_form as $doctor): ?>

                            <option value="<?= htmlspecialchars($doctor['doctor_id']) ?>">
                                <?= htmlspecialchars($doctor['doctor_name']) ?>
                            </option>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <option value="">No doctors available</option>

                    <?php endif; ?>

                </select>

            </div>


            <!-- Working Hours -->

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-7">

                <div>

                    <label for="update_start_time"
                           class="block text-sm font-semibold text-gray-700 mb-2">

                        <i class="fas fa-sun text-blue-500 mr-2"></i>
                        Start Time

                    </label>

                    <input type="time"
                           name="start_time"
                           id="update_start_time"
                           required
                           class="w-full border border-gray-200 rounded-lg px-4 py-3 text-gray-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition">

                </div>


                <div>

                    <label for="update_end_time"
                           class="block text-sm font-semibold text-gray-700 mb-2">

                        <i class="fas fa-moon text-indigo-500 mr-2"></i>
                        End Time

                    </label>

                    <input type="time"
                           name="end_time"
                           id="update_end_time"
                           required
                           class="w-full border border-gray-200 rounded-lg px-4 py-3 text-gray-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition">

                </div>

            </div>


            <input type="hidden" name="action" value="update_general_timing">


            <!-- Submit -->

            <button type="submit"
                    class="inline-flex items-center justify-center bg-blue-600 hover:bg-blue-700 text-white font-semibold px-6 py-3 rounded-lg shadow-sm transition">

                <i class="fas fa-save mr-2"></i>

                Update General Hours

            </button>

        </form>

    </div>

</div>

<?php
$conn->close();
?>
