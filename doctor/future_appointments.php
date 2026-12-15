<?php
session_start();

// Ensure the database connection path is correct relative to this file
require_once '../patients/connectiondb.php';

if (!isset($_SESSION['doctor_id'])) {
    http_response_code(403);
    exit('Unauthorized');
}

$doctor_id = $_SESSION['doctor_id'];

// Get doctor's full name from doctors_info
$stmt = $conn->prepare("SELECT doctor_name FROM doctors_info WHERE doctor_id = ?");
$stmt->bind_param("i", $doctor_id);
$stmt->execute();
$res = $stmt->get_result();
$row = $res->fetch_assoc();
$doctor_name = $row['doctor_name'] ?? '';
$stmt->close();

// Get today’s date in YYYY-MM-DD
$today = date('Y-m-d');

// Use DATE(appointment_date) to match date portion only
// Select appointments with appointment_date greater than today
$sql = "
    SELECT b.id AS appointment_id, u.name AS patient_name, b.appointment_date, b.appointment_time, b.procedure_name, b.status
    FROM booked_appointments b
    JOIN users u ON b.user_id = u.id
    WHERE (b.doctor = ? OR b.doctor = ?) AND DATE(b.appointment_date) > ?
    ORDER BY b.appointment_date ASC, b.appointment_time ASC
";

// Prepare the statement
if (!($stmt2 = $conn->prepare($sql))) {
    echo "Prepare failed: (" . $conn->errno . ") " . $conn->error;
    exit;
}

// Bind parameters
if (!$stmt2->bind_param("sss", $doctor_name, $doctor_id, $today)) {
    echo "Binding parameters failed: (" . $stmt2->errno . ") " . $stmt2->error;
    exit;
}

// Execute the statement
if (!$stmt2->execute()) {
    echo "Execute failed: (" . $stmt2->errno . ") " . $stmt2->error;
    exit;
}

$result = $stmt2->get_result();

// Check if get_result was successful
if ($result === false) {
    echo "Get result failed: (" . $stmt2->errno . ") " . $stmt2->error;
    exit;
}

?>
<?php
if ($result->num_rows === 0) {
    echo "<p class='text-gray-600'>No future appointments found.</p>";
} else {
    echo "<table class='w-full table-auto border border-gray-300 bg-white rounded-md shadow'>";
    echo "<thead><tr class='bg-gray-100 text-left'>
                <th class='px-4 py-2 border'>Patient Name</th>
                <th class='px-4 py-2 border'>Date</th>
                <th class='px-4 py-2 border'>Time</th>
                <th class='px-4 py-2 border'>Procedure</th>
                <th class='px-4 py-2 border'>Status</th>
              </tr></thead><tbody>";

    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td class='px-4 py-2 border'>{$row['patient_name']}</td>";
        echo "<td class='px-4 py-2 border'>" . htmlspecialchars($row['appointment_date']) . "</td>";
        echo "<td class='px-4 py-2 border'>{$row['appointment_time']}</td>";
        echo "<td class='px-4 py-2 border'>{$row['procedure_name']}</td>";
        echo "<td class='px-4 py-2 border'>" . htmlspecialchars(ucfirst($row['status'])) . "</td>";
        echo "</tr>";
    }

    echo "</tbody></table>";
}
$stmt2->close();
$conn->close();
?>