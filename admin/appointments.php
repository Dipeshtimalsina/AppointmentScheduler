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
    <h1 class="text-3xl font-bold text-teal-900 mb-8">Appointments</h1>

    <form method="POST" action="dashboard.php" class="bg-white p-6 rounded-lg shadow-md">
        <input type="hidden" name="section" value="appointments">
        <div class="flex flex-wrap md:flex-nowrap items-end gap-4">
            <div class="flex flex-col">
                <label for="typeSelect" class="text-gray-700 font-semibold mb-1">Filter By</label>
                <select name="type" id="typeSelect" class="p-3 border border-gray-300 rounded-md w-48">
                    <option value="Today" <?php echo $type === 'Today' ? 'selected' : ''; ?>>Today</option>
                    <option value="Future" <?php echo $type === 'Future' ? 'selected' : ''; ?>>Future</option>
                    <option value="Custom" <?php echo $type === 'Custom' ? 'selected' : ''; ?>>Custom Date</option>
                </select>
            </div>

            <div class="flex flex-col">
                <label for="dateInput" class="text-gray-700 font-semibold mb-1">Date</label>
                <input type="date" name="date" value="<?php echo htmlspecialchars($selected_date); ?>" id="dateInput" class="p-3 border border-gray-300 rounded-md w-48" <?php echo $type !== 'Custom' ? 'style="display:none;"' : ''; ?>>
            </div>

            <div class="flex flex-col">
                <button type="submit" name="filter" value="1" class="bg-teal-600 text-white py-3 px-6 rounded-md hover:bg-teal-700 mt-6">
                    <i class="fas fa-filter mr-2"></i> Filter
                </button>
            </div>

            <div class="flex flex-col">
                <button type="submit" name="reset" value="1" class="bg-gray-400 text-white py-3 px-6 rounded-md hover:bg-gray-500 mt-6">
                    <i class="fas fa-undo mr-2"></i> Reset
                </button>
            </div>
        </div>
    </form>

    <div class="overflow-x-auto bg-white rounded-lg shadow-md mt-8">
        <table class="min-w-full text-sm text-gray-700 whitespace-nowrap">
            <thead class="bg-gray-100 text-gray-600 uppercase text-xs">
                <tr>
                    <th class="px-6 py-3 text-center min-w-[100px]">Apt. No</th>
                    <th class="px-6 py-3 text-center min-w-[120px]">Apt. Date</th>
                    <th class="px-6 py-3 min-w-[200px]">Email</th>
                    <th class="px-6 py-3 min-w-[120px]">Phone</th>
                    <th class="px-6 py-3 min-w-[150px]">Procedure</th>
                    <th class="px-6 py-3 min-w-[120px]">Doctor</th>
                    <th class="px-6 py-3 text-center min-w-[100px]">Status</th>
                    <th class="px-6 py-3 text-center min-w-[100px]">Payment</th>
                    <?php if ($type !== 'Custom'): ?>
                        <th class="px-6 py-3 text-center min-w-[200px]">Action</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($appointments)) : ?>
                    <?php foreach ($appointments as $apt) : ?>
                        <tr class="border-t hover:bg-teal-50">
                            <td class="px-6 py-4 text-center"><?php echo $apt['appointment_id']; ?></td>
                            <td class="px-6 py-4 text-center"><?php echo $apt['appointment_date']; ?></td>
                            <td class="px-6 py-4"><?php echo $apt['email']; ?></td>
                            <td class="px-6 py-4"><?php echo $apt['phone']; ?></td>
                            <td class="px-6 py-4"><?php echo $apt['procedure_name']; ?></td>
                            <td class="px-6 py-4"><?php echo $apt['doctor']; ?></td>
                            <td class="px-6 py-4 text-center">
                                <?php
                                $statusClass = '';
                                switch (strtolower($apt['status'])) {
                                    case 'pending':
                                        $statusClass = 'bg-yellow-200 text-yellow-800';
                                        break;
                                    case 'accepted':
                                        $statusClass = 'bg-green-200 text-green-800';
                                        break;
                                    case 'completed':
                                        $statusClass = 'bg-blue-200 text-blue-800';
                                        break;
                                    default:
                                        $statusClass = 'bg-gray-200 text-gray-800';
                                }
                                ?>
                                <span class="px-2 py-1 rounded <?php echo $statusClass; ?> text-xs"><?php echo ucfirst($apt['status']); ?></span>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <?php
                                $paymentText = ($apt['paid'] == '1') ? 'Paid' : 'Not Paid';
                                $paymentClass = ($apt['paid'] == '1') ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700';
                                ?>
                                <span class="px-2 py-1 rounded <?php echo $paymentClass; ?> text-xs font-medium"><?php echo $paymentText; ?></span>
                            </td>
                            <?php if ($type !== 'Custom'): ?>
                                <td class="px-6 py-4 text-center space-y-1">
                                    <?php if (strtolower($apt['status']) == 'pending' || strtolower($apt['status']) == 'booked') : ?>
                                        <a href="accept_appointment.php?id=<?php echo $apt['appointment_id']; ?>&type=<?php echo urlencode($type); ?>" class="bg-green-500 hover:bg-green-700 text-white font-bold py-1 px-2 rounded text-xs">Accept</a>
                                        <a href="cancel_appointment.php?id=<?php echo $apt['appointment_id']; ?>&type=<?php echo urlencode($type); ?>" class="bg-red-500 hover:bg-red-700 text-white font-bold py-1 px-2 rounded text-xs">Cancel</a>
                                    <?php elseif (strtolower($apt['status']) == 'accepted') : ?>
                                        <span class="text-green-600">Accepted</span>
                                        <a href="cancel_appointment.php?id=<?php echo $apt['appointment_id']; ?>&type=<?php echo urlencode($type); ?>" class="bg-red-500 hover:bg-red-700 text-white font-bold py-1 px-2 rounded text-xs ml-2">Cancel</a>
                                    <?php endif; ?>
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
                    <tr><td colspan="<?php echo $colspan; ?>" class="px-6 py-4 text-center text-gray-500">No appointments found</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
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
