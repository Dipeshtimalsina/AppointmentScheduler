
<?php
include('../patients/connectiondb.php');

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$type = $_GET['type'] ?? 'Today';
$selected_date = $_GET['date'] ?? '';
$appointments = [];

// Base select fields
$selectFields = "ba.id AS appointment_id, ba.user_id, ba.appointment_date, ba.appointment_time, ba.procedure_name, ba.status, ba.paid, ba.doctor, u.email, u.phone";

// Base where clause
$baseWhere = "ba.status != 'canceled'";

// Function to execute query safely
function getAppointments($conn, $query, $params = [], $types = '') {
    if (!empty($params)) {
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, $types, ...$params);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        mysqli_stmt_close($stmt);
    } else {
        $result = mysqli_query($conn, $query);
    }

    if (!$result) {
        die("Query failed: " . mysqli_error($conn));
    }

    $appointments = [];

    while ($row = mysqli_fetch_assoc($result)) {
        $appointments[] = $row;
    }

    if (empty($params)) {
        mysqli_free_result($result);
    }

    return $appointments;
}

// Build query based on type
if ($type === 'Today') {
    $query = "SELECT $selectFields
              FROM booked_appointments AS ba
              INNER JOIN users u ON ba.user_id = u.id
              WHERE DATE(ba.appointment_date) = CURDATE() AND $baseWhere AND ba.status != 'completed'";

    $appointments = getAppointments($conn, $query);

} elseif ($type === 'Future') {
    $query = "SELECT $selectFields
              FROM booked_appointments AS ba
              INNER JOIN users u ON ba.user_id = u.id
              WHERE DATE(ba.appointment_date) > CURDATE() AND $baseWhere AND ba.status != 'completed'";

    $appointments = getAppointments($conn, $query);

} elseif ($type === 'Custom' && !empty($selected_date)) {
    $formatted_date = date('Y-m-d', strtotime($selected_date));

    $query = "SELECT $selectFields
              FROM booked_appointments AS ba
              INNER JOIN users u ON ba.user_id = u.id
              WHERE DATE(ba.appointment_date) = ? AND $baseWhere";

    $appointments = getAppointments($conn, $query, [$formatted_date], 's');

} else {
    $query = "SELECT $selectFields
              FROM booked_appointments AS ba
              INNER JOIN users u ON ba.user_id = u.id
              WHERE DATE(ba.appointment_date) = CURDATE() AND $baseWhere AND ba.status != 'completed'";

    $appointments = getAppointments($conn, $query);
}
?>

<div id="appointments" class="section">

    <!-- Page Heading -->
    <div class="flex flex-wrap justify-between items-center gap-3 mb-7">
        <div>
            <h1 class="text-2xl md:text-3xl font-bold text-[#142d63]">
                Appointments
            </h1>
            <p class="text-sm text-gray-500 mt-2">
                View and manage patient appointment requests.
            </p>
        </div>

        <div class="flex items-center gap-2 bg-blue-50 text-blue-700 px-4 py-2.5 rounded-xl text-sm font-medium">
            <i class="fas fa-calendar-check"></i>
            Appointment Management
        </div>
    </div>


    <!-- Appointment Filter -->
    <div class="bg-white border border-gray-200 rounded-2xl shadow-sm p-5 md:p-6 mb-7">

        <div class="flex items-center gap-3 mb-5">
            <div class="w-10 h-10 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center">
                <i class="fas fa-filter"></i>
            </div>

            <div>
                <h2 class="text-base font-semibold text-[#142d63]">
                    Filter Appointments
                </h2>
                <p class="text-xs text-gray-500 mt-1">
                    Select a date range or a specific date.
                </p>
            </div>
        </div>

        <form method="POST" action="dashboard.php">

            <input type="hidden" name="section" value="appointments">

            <div class="flex flex-wrap items-end gap-4">

                <div class="flex flex-col flex-1 min-w-[170px]">
                    <label for="typeSelect" class="text-sm text-gray-700 font-semibold mb-2">
                        Filter By
                    </label>

                    <select
                        name="type"
                        id="typeSelect"
                        class="w-full p-3 border border-gray-300 rounded-xl bg-white text-gray-700 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100 transition"
                    >
                        <option value="Today" <?php echo $type === 'Today' ? 'selected' : ''; ?>>
                            Today
                        </option>

                        <option value="Future" <?php echo $type === 'Future' ? 'selected' : ''; ?>>
                            Future
                        </option>

                        <option value="Custom" <?php echo $type === 'Custom' ? 'selected' : ''; ?>>
                            Custom Date
                        </option>
                    </select>
                </div>


                <div class="flex flex-col flex-1 min-w-[170px]">
                    <label for="dateInput" class="text-sm text-gray-700 font-semibold mb-2">
                        Select Date
                    </label>

                    <input
                        type="date"
                        name="date"
                        value="<?php echo htmlspecialchars($selected_date); ?>"
                        id="dateInput"
                        class="w-full p-3 border border-gray-300 rounded-xl bg-white text-gray-700 text-sm outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100 transition"
                        <?php echo $type !== 'Custom' ? 'style="display:none;"' : ''; ?>
                    >
                </div>


                <div class="flex flex-wrap gap-2">

                    <button
                        type="submit"
                        name="filter"
                        value="1"
                        class="bg-blue-600 text-white py-3 px-6 rounded-xl hover:bg-blue-700 transition font-semibold text-sm shadow-sm"
                    >
                        <i class="fas fa-filter mr-2"></i>
                        Apply Filter
                    </button>

                    <button
                        type="submit"
                        name="reset"
                        value="1"
                        class="bg-gray-100 text-gray-700 py-3 px-6 rounded-xl hover:bg-gray-200 transition font-semibold text-sm border border-gray-200"
                    >
                        <i class="fas fa-undo mr-2"></i>
                        Reset
                    </button>

                </div>

            </div>

        </form>
    </div>


    <!-- Appointment Table -->
    <div class="bg-white border border-gray-200 rounded-2xl shadow-sm overflow-hidden">

        <div class="flex flex-wrap justify-between items-center gap-3 p-5 border-b border-gray-100">

            <div>
                <h2 class="text-lg font-bold text-[#142d63]">
                    Appointment Records
                </h2>

                <p class="text-sm text-gray-500 mt-1">
                    <?php
                    echo $type === 'Today'
                        ? "Today's appointments"
                        : ($type === 'Future'
                            ? "Upcoming appointments"
                            : "Appointments for selected date");
                    ?>
                </p>
            </div>

            <span class="bg-blue-50 text-blue-700 px-3 py-2 rounded-lg text-sm font-semibold">
                <i class="fas fa-list-ul mr-1"></i>
                <?php echo count($appointments); ?> Records
            </span>

        </div>


        <div class="overflow-x-auto">

            <table class="min-w-full text-sm text-gray-700 whitespace-nowrap">

                <thead class="bg-[#142d63] text-white uppercase text-xs tracking-wide">

                    <tr>
                        <th class="px-6 py-4 text-center min-w-[100px]">
                            Apt. No
                        </th>

                        <th class="px-6 py-4 text-center min-w-[120px]">
                            Apt. Date
                        </th>

                        <th class="px-6 py-4 text-left min-w-[200px]">
                            Email
                        </th>

                        <th class="px-6 py-4 text-left min-w-[120px]">
                            Phone
                        </th>

                        <th class="px-6 py-4 text-left min-w-[150px]">
                            Procedure
                        </th>

                        <th class="px-6 py-4 text-left min-w-[120px]">
                            Doctor
                        </th>

                        <th class="px-6 py-4 text-center min-w-[110px]">
                            Status
                        </th>

                        <th class="px-6 py-4 text-center min-w-[110px]">
                            Payment
                        </th>

                        <?php if ($type !== 'Custom'): ?>
                            <th class="px-6 py-4 text-center min-w-[200px]">
                                Action
                            </th>
                        <?php endif; ?>

                    </tr>

                </thead>


                <tbody class="divide-y divide-gray-100">

                    <?php if (!empty($appointments)) : ?>

                        <?php foreach ($appointments as $apt) : ?>

                            <tr class="hover:bg-blue-50/60 transition">

                                <td class="px-6 py-4 text-center font-semibold text-[#142d63]">
                                    #<?php echo $apt['appointment_id']; ?>
                                </td>


                                <td class="px-6 py-4 text-center text-gray-600">
                                    <div class="flex flex-col items-center">
                                        <span>
                                            <?php echo $apt['appointment_date']; ?>
                                        </span>
                                    </div>
                                </td>


                                <td class="px-6 py-4 text-gray-700">
                                    <div class="flex items-center gap-2">
                                        <i class="fas fa-envelope text-blue-400"></i>
                                        <?php echo $apt['email']; ?>
                                    </div>
                                </td>


                                <td class="px-6 py-4 text-gray-600">
                                    <div class="flex items-center gap-2">
                                        <i class="fas fa-phone text-blue-400"></i>
                                        <?php echo $apt['phone']; ?>
                                    </div>
                                </td>


                                <td class="px-6 py-4 font-medium text-gray-700">
                                    <?php echo $apt['procedure_name']; ?>
                                </td>


                                <td class="px-6 py-4 text-gray-600">
                                    <div class="flex items-center gap-2">
                                        <i class="fas fa-user-md text-blue-400"></i>
                                        <?php echo $apt['doctor']; ?>
                                    </div>
                                </td>


                                <!-- Appointment Status -->
                                <td class="px-6 py-4 text-center">

                                    <?php
                                    $statusClass = '';

                                    switch (strtolower($apt['status'])) {
                                        case 'pending':
                                            $statusClass = 'bg-yellow-100 text-yellow-800 border border-yellow-200';
                                            break;

                                        case 'accepted':
                                            $statusClass = 'bg-green-100 text-green-800 border border-green-200';
                                            break;

                                        case 'completed':
                                            $statusClass = 'bg-blue-100 text-blue-800 border border-blue-200';
                                            break;

                                        default:
                                            $statusClass = 'bg-gray-100 text-gray-700 border border-gray-200';
                                    }
                                    ?>

                                    <span class="inline-flex items-center px-3 py-1.5 rounded-full <?php echo $statusClass; ?> text-xs font-semibold">
                                        <?php echo ucfirst($apt['status']); ?>
                                    </span>

                                </td>


                                <!-- Payment Status -->
                                <td class="px-6 py-4 text-center">

                                    <?php
                                    $paymentText = ($apt['paid'] == '1') ? 'Paid' : 'Not Paid';

                                    $paymentClass = ($apt['paid'] == '1')
                                        ? 'bg-green-100 text-green-700 border border-green-200'
                                        : 'bg-red-100 text-red-700 border border-red-200';
                                    ?>

                                    <span class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full <?php echo $paymentClass; ?> text-xs font-semibold">

                                        <i class="fas <?php echo ($apt['paid'] == '1') ? 'fa-check-circle' : 'fa-times-circle'; ?>"></i>

                                        <?php echo $paymentText; ?>

                                    </span>

                                </td>


                                <!-- Appointment Actions -->
                                <?php if ($type !== 'Custom'): ?>

                                    <td class="px-6 py-4 text-center">

                                        <div class="flex items-center justify-center gap-2">

                                            <?php if (strtolower($apt['status']) == 'pending' || strtolower($apt['status']) == 'booked') : ?>

                                                <a
                                                    href="accept_appointment.php?id=<?php echo $apt['appointment_id']; ?>&type=<?php echo urlencode($type); ?>"
                                                    class="inline-flex items-center gap-1 bg-green-500 hover:bg-green-600 text-white font-semibold py-2 px-3 rounded-lg text-xs transition shadow-sm"
                                                >
                                                    <i class="fas fa-check"></i>
                                                    Accept
                                                </a>

                                                <a
                                                    href="cancel_appointment.php?id=<?php echo $apt['appointment_id']; ?>&type=<?php echo urlencode($type); ?>"
                                                    class="inline-flex items-center gap-1 bg-red-500 hover:bg-red-600 text-white font-semibold py-2 px-3 rounded-lg text-xs transition shadow-sm"
                                                >
                                                    <i class="fas fa-times"></i>
                                                    Cancel
                                                </a>

                                            <?php elseif (strtolower($apt['status']) == 'accepted') : ?>

                                                <span class="inline-flex items-center gap-1 text-green-600 font-semibold text-xs">
                                                    <i class="fas fa-check-circle"></i>
                                                    Accepted
                                                </span>

                                                <a
                                                    href="cancel_appointment.php?id=<?php echo $apt['appointment_id']; ?>&type=<?php echo urlencode($type); ?>"
                                                    class="inline-flex items-center gap-1 bg-red-500 hover:bg-red-600 text-white font-semibold py-2 px-3 rounded-lg text-xs transition shadow-sm"
                                                >
                                                    <i class="fas fa-times"></i>
                                                    Cancel
                                                </a>

                                            <?php endif; ?>

                                        </div>

                                    </td>

                                <?php endif; ?>

                            </tr>

                        <?php endforeach; ?>

                    <?php else : ?>

                        <?php
                        $colspan = 8;

                        if ($type !== 'Custom') {
                            $colspan++;
                        }
                        ?>

                        <tr>
                            <td colspan="<?php echo $colspan; ?>" class="px-6 py-16 text-center">

                                <div class="flex flex-col items-center justify-center">

                                    <div class="w-16 h-16 rounded-2xl bg-blue-50 text-blue-400 flex items-center justify-center mb-4">
                                        <i class="fas fa-calendar-times text-2xl"></i>
                                    </div>

                                    <h3 class="text-base font-semibold text-gray-700">
                                        No Appointments Found
                                    </h3>

                                    <p class="text-sm text-gray-500 mt-2">
                                        There are no appointments available for this filter.
                                    </p>

                                </div>

                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>


<script>
    document.addEventListener('DOMContentLoaded', function () {

        const typeSelect = document.querySelector('#typeSelect');
        const dateInput = document.querySelector('#dateInput');

        if (typeSelect.value !== 'Custom') {
            dateInput.style.display = 'none';
        }

        typeSelect.addEventListener('change', function () {

            dateInput.style.display = (this.value === 'Custom') ? 'block' : 'none';

            if (this.value !== 'Custom') {
                dateInput.value = '';
            }

        });

    });
</script>
