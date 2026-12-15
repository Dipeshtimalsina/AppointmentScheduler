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

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Patients List</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .gradient-bg {
            background-image: linear-gradient(to bottom right, #f0fdfa, #ffffff);
        }
        .filter-group {
            display: flex;
            flex-wrap: wrap;
            gap: 1.5rem;
            align-items: flex-end;
            margin-bottom: 2rem;
        }
        .filter-group > div {
            display: flex;
            flex-direction: column;
            min-width: 200px;
        }
        .table-header {
            background-color: #f3f4f6;
            color: #6b7280;
            text-transform: uppercase;
            font-size: 0.75rem;
            font-weight: 600;
            padding: 0.75rem 1.5rem;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }
        .table-row-hover:hover {
            background-color: #e0f2f2;
        }
    </style>
</head>
<body class="min-h-screen gradient-bg p-8">
<div class="max-w-6xl mx-auto">
    <h1 class="text-3xl font-bold text-teal-900 mb-8 text-center">Patients List</h1>

    <div class="bg-white p-6 rounded-lg shadow-md mb-8">
        <form method="POST" class="filter-group">
            <div>
                <label for="doctorSelect">Filter by Doctor</label>
                <select name="doctor" id="doctorSelect" class="p-3 border border-gray-300 rounded-md w-full">
                    <option value="">Select a doctor</option>
                    <?php foreach ($doctors as $doctor): ?>
                        <option value="<?= htmlspecialchars($doctor) ?>" <?= ($selected_doctor === $doctor) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($doctor) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <button type="submit" class="bg-teal-600 text-white py-3 px-6 rounded-md hover:bg-teal-700">
                    <i class="fas fa-filter mr-2"></i> Filter
                </button>
            </div>
        </form>
    </div>

    <div class="bg-white p-6 rounded-lg shadow-md">
        <?php if ($filter_applied): ?>
            <h2 class="text-2xl font-semibold text-teal-700 mb-4">
                Patients under: <span class="text-teal-600"><?= htmlspecialchars($selected_doctor) ?></span>
            </h2>

            <?php if (!empty($patients)): ?>
                <div class="overflow-x-auto">
                    <table class="min-w-full">
                        <thead class="bg-gray-100">
                        <tr>
                            <th class="table-header">Patient Name</th>
                            <th class="table-header">Email</th>
                            <th class="table-header">Phone</th>
                            <th class="table-header">Doctor Comments</th>
                            <th class="table-header">Follow-up Dates</th>
                        </tr>
                        </thead>
                        <tbody class="text-gray-700 text-base">
                        <?php foreach ($patients as $patient): ?>
                            <tr class="border-t border-gray-200 table-row-hover">
                                <td class="px-6 py-4"><?= htmlspecialchars($patient['name']) ?></td>
                                <td class="px-6 py-4"><?= htmlspecialchars($patient['email']) ?></td>
                                <td class="px-6 py-4"><?= htmlspecialchars($patient['phone']) ?></td>
                                <td class="px-6 py-4 max-w-xs break-words"><?= $patient['doctor_comments'] ?: 'N/A' ?></td>
                                <td class="px-6 py-4 max-w-xs break-words"><?= $patient['follow_up_dates'] ?: 'N/A' ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="bg-yellow-100 border-l-4 border-yellow-500 text-yellow-700 p-4 rounded-md">
                    <p>No patients found for <strong><?= htmlspecialchars($selected_doctor) ?></strong>.</p>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="bg-blue-100 border-l-4 border-blue-500 text-blue-700 p-4 rounded-md">
                <p>Please select a doctor to view their patients.</p>
            </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
