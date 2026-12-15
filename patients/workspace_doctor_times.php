<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

date_default_timezone_set('Asia/Kathmandu');

include("connectiondb.php");

if (!isset($conn) || $conn->connect_error) {
    echo '<p class="text-red-500">Error: Database connection failed.</p>';
    exit;
}

$doctor_name = isset($_GET['doctor_name']) ? trim($conn->real_escape_string($_GET['doctor_name'])) : '';
$appointment_date = isset($_GET['date']) ? trim($conn->real_escape_string($_GET['date'])) : '';

if (empty($doctor_name) || empty($appointment_date)) {
    echo '<p class="text-red-500">Valid Doctor Name and Date are required</p>';
    exit;
}

try {
    error_log("Fetching slots for doctor: $doctor_name on date: $appointment_date");

    $stmt_doctor = $conn->prepare("SELECT doctor_id, start_time, end_time FROM doctors_info WHERE doctor_name LIKE ?");
    if (!$stmt_doctor) {
        throw new Exception("Prepare failed: " . $conn->error);
    }

    $search_name = "%$doctor_name%";
    $stmt_doctor->bind_param("s", $search_name);
    $stmt_doctor->execute();
    $result_doctor = $stmt_doctor->get_result();

    if ($result_doctor->num_rows === 0) {
        echo '<p class="text-red-500">Doctor not found. Please check the name.</p>';
        exit;
    }

    $doctor_row = $result_doctor->fetch_assoc();
    $doctor_id = $doctor_row['doctor_id'];
    $startTime = $doctor_row['start_time'];
    $endTime = $doctor_row['end_time'];

    if (empty($startTime) || empty($endTime)) {
        throw new Exception("Doctor has no working hours configured.");
    }

    $bookedSlots = [];
    $stmt_booked = $conn->prepare("SELECT TIME_FORMAT(appointment_time, '%h:%i %p') as formatted_time
                                     FROM booked_appointments
                                     WHERE doctor = ? AND appointment_date = ? AND status != 'canceled'");
    if ($stmt_booked) {
        $stmt_booked->bind_param("ss", $doctor_name, $appointment_date);
        $stmt_booked->execute();
        $result_booked = $stmt_booked->get_result();

        while ($row = $result_booked->fetch_assoc()) {
            $bookedSlots[] = $row['formatted_time'];
        }
        $stmt_booked->close();
    } else {
        error_log("Booked slots query error: " . $conn->error);
    }

    $disabledSlots = [];
    $stmt_disabled = $conn->prepare("SELECT TIME_FORMAT(slot_time, '%h:%i %p') as formatted_time
                                     FROM doctor_slots
                                     WHERE doctor_id = ? AND slot_date = ? AND is_active = 0");
    if ($stmt_disabled) {
        $stmt_disabled->bind_param("is", $doctor_id, $appointment_date);
        $stmt_disabled->execute();
        $result_disabled = $stmt_disabled->get_result();

        while ($row = $result_disabled->fetch_assoc()) {
            $disabledSlots[] = $row['formatted_time'];
        }
        $stmt_disabled->close();
    } else {
        error_log("Disabled slots query error: " . $conn->error);
    }

    $output = '';
    $current = strtotime($startTime);
    $end = strtotime($endTime);

    if ($current === false || $end === false) {
        throw new Exception("Invalid time format in database.");
    }

    $today = date('Y-m-d');
    $isToday = ($appointment_date === $today);
    
    $now = new DateTime(); 
    error_log("Current server time (for comparison): " . $now->format('Y-m-d H:i:s'));

    while ($current <= $end) {
        $slotDateTime = new DateTime($appointment_date . ' ' . date('H:i', $current));

        $timeFormat = $slotDateTime->format('h:i A'); 
        $time24Format = $slotDateTime->format('H:i'); 

        $isBooked = in_array($timeFormat, $bookedSlots);
        $isDisabledByAdmin = in_array($timeFormat, $disabledSlots); 
        $isPast = $slotDateTime < $now; 

        $isDisabled = $isBooked || $isPast || $isDisabledByAdmin;

        error_log("Slot: " . $slotDateTime->format('Y-m-d H:i:s') . 
                  ", Is Booked: " . ($isBooked ? 'Yes' : 'No') . 
                  ", Is Past: " . ($isPast ? 'Yes' : 'No') . 
                  ", Is Disabled by Admin: " . ($isDisabledByAdmin ? 'Yes' : 'No') . 
                  ", Is Disabled: " . ($isDisabled ? 'Yes' : 'No'));

        $output .= sprintf(
            '<button type="button" class="px-3 py-2 %s text-white rounded-md text-sm transition m-1" %s onclick="%s">%s</button>',
            $isDisabled ? 'bg-gray-400 cursor-not-allowed' : 'bg-teal-700 hover:bg-teal-800',
            $isDisabled ? 'disabled' : '',
            !$isDisabled ? "selectTime('".$timeFormat."')" : '',
            $timeFormat
        );

        $current = strtotime('+15 minutes', $current);
    }

    echo $output;

    $stmt_doctor->close();

} catch (Exception $e) {
    error_log("Error in workspace_doctor_times.php: " . $e->getMessage());
    echo '<p class="text-red-500">Error: ' . htmlspecialchars($e->getMessage()) . '</p>';
}

$conn->close();
?>