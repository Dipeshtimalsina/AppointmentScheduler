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

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Today's Appointments</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const rows = document.querySelectorAll('tbody tr');

            rows.forEach(row => {
                const textarea = row.querySelector('textarea[name="comment"]');
                const form = row.querySelector('form[action="marked_completed.php"]');
                const commentInput = row.querySelector('input[name="comment"]');

                if (!textarea || !form || !commentInput) return;
                form.addEventListener('submit', function () {
                    const commentValue = textarea.value.trim();
                    commentInput.value = commentValue;
                });
            });
        });
    </script>
</head>
<body class="bg-gray-50 p-6">
    <div class="max-w-6xl mx-auto">
        <div class="bg-white rounded-lg shadow-md p-6">
            <?php
            if ($message) {
                echo '<p class="text-green-600">' . htmlspecialchars($message) . '</p>';
            }
            if (isset($_SESSION['success'])) {
                echo '<p class="text-green-600">' . htmlspecialchars($_SESSION['success']) . '</p>';
                unset($_SESSION['success']);
            }
            if (isset($_SESSION['error'])) {
                echo '<p class="text-red-600">' . htmlspecialchars($_SESSION['error']) . '</p>';
                unset($_SESSION['error']);
            }
            ?>

            <?php if ($result->num_rows === 0): ?>
                <p class="text-gray-600">No accepted appointments for today.</p>
            <?php else: ?>
                <div class="overflow-x-auto bg-white rounded-lg shadow-md">
                    <table class="min-w-full text-sm text-gray-700 whitespace-nowrap">
                        <thead class="bg-gray-100 text-gray-600 uppercase text-xs">
                            <tr>
                                <th class="px-6 py-3 text-left min-w-[150px]">Patient Name</th>
                                <th class="px-6 py-3 text-left min-w-[100px]">Time</th>
                                <th class="px-6 py-3 text-left min-w-[150px]">Procedure</th>
                                <th class="px-6 py-3 text-left min-w-[200px]">Comment</th>
                                <th class="px-6 py-3 text-left min-w-[150px]">Follow-Up Date</th>
                                <th class="px-6 py-3 text-left min-w-[120px]">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $result->fetch_assoc()): ?>
                                <tr class="border-t hover:bg-teal-50">
                                    <td class="px-6 py-4"><?= htmlspecialchars($row['patient_name']) ?></td>
                                    <td class="px-6 py-4"><?= htmlspecialchars($row['appointment_time']) ?></td>
                                    <td class="px-6 py-4"><?= htmlspecialchars($row['procedure_name']) ?></td>
                                    <td class="px-6 py-4">
                                        <textarea class="border rounded px-3 py-2 w-full text-sm focus:outline-none focus:ring-2 focus:ring-teal-500"name="comment"placeholder="Write comment..."
                                        form="completeForm<?= $row['appointment_id'] ?>"oninput="document.getElementById('hiddenComment<?= $row['appointment_id'] ?>').value = this.value"></textarea>
                                    </td>
                                    <td class="px-6 py-4">
                                        <input type="date" name="follow_up_date" class="border rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500" form="completeForm<?= $row['appointment_id'] ?>">
                                    </td>
                                    <td class="px-6 py-4">
                                        <form method="POST" action="marked_completed.php" id="completeForm<?= $row['appointment_id'] ?>">
                                            <input type="hidden" name="id" value="<?= $row['appointment_id'] ?>">
                                            <input type="hidden" name="user_id" value="<?= $row['user_id'] ?>">
                                            <input type="hidden" name="comment" id="hiddenComment<?= $row['appointment_id'] ?>" value="">
                                            <button type="submit" class="bg-green-500 hover:bg-green-700 text-white font-medium py-2 px-4 rounded text-sm">
                                             Mark Completed
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>

<?php
$stmt2->close();
$conn->close();
?>