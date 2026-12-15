<?php
session_start();
require_once 'connectiondb.php';

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION["user_id"];
$user_query = "SELECT name FROM users WHERE id = ?";
$stmt = $conn->prepare($user_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user_result = $stmt->get_result();
$user = $user_result->fetch_assoc();
$user_name = $user ? htmlspecialchars($user["name"]) : "User";
$stmt->close();

$notif_stmt = $conn->prepare("SELECT COUNT(*) AS count FROM notifications WHERE user_id = ? AND is_read = 0");
$notif_stmt->bind_param("i", $user_id);
$notif_stmt->execute();
$notif_stmt->bind_result($notif_count);
$notif_stmt->fetch();
$notif_stmt->close();

$appt_q = "SELECT * FROM booked_appointments WHERE user_id = ?";
$stmt = $conn->prepare($appt_q);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$stmt->close();

$status_check_stmt = $conn->prepare("SELECT COUNT(*) AS active_count FROM booked_appointments WHERE user_id = ? AND status IN ('pending', 'accepted')");
$status_check_stmt->bind_param("i", $user_id);
$status_check_stmt->execute();
$status_check_stmt->bind_result($active_appointments_count);
$status_check_stmt->fetch();
$status_check_stmt->close();
$disable_book_button = ($active_appointments_count > 0);

$page = $_GET['page'] ?? 'appointments';
$view_appointment_id = $_GET['view'] ?? null;

$appointment = null;
if ($page === 'appointments' && $view_appointment_id) {
    $query = "SELECT * FROM booked_appointments WHERE id = ? AND user_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ii", $view_appointment_id, $user_id);
    $stmt->execute();
    $view_result = $stmt->get_result();
    $appointment = $view_result->fetch_assoc();
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Dashboard</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
  <style>
    .avatar-circle {
      width: 80px; height: 80px; border-radius: 50%;
      background: #4a5568; display:flex; align-items:center;
      justify-content:center; margin:0 auto 1rem;
    }
    .avatar-circle i { color:white; font-size:3rem; }
    .notif-dot {
      position: absolute;
      top: 6px;
      right: 8px;
      width: 10px;
      height: 10px;
      background-color: red;
      border-radius: 50%;
    }
  </style>
</head>
<body class="bg-gradient-to-br from-teal-50 to-white min-h-screen font-sans">
  <div class="flex min-h-screen">
    <aside class="w-64 bg-gray-800 text-white p-6 shadow-xl">
      <div class="text-center mb-6">
        <div class="avatar-circle"><i class="fas fa-user"></i></div>
        <h3 class="text-lg font-semibold"><?= $user_name ?></h3>
      </div>
      <ul class="space-y-4 relative">
        <li>
          <a href="dash.php?page=appointments"
             class="flex items-center px-4 py-2 rounded font-medium transition
                    <?= $page==='appointments' ? 'bg-teal-600' : 'hover:bg-gray-700' ?>">
            <i class="fas fa-home mr-3"></i> My Appointments
          </a>
        </li>
        <li>
          <a href="dash.php?page=my_profile"
             class="flex items-center px-4 py-2 rounded font-medium transition
                    <?= $page==='my_profile' ? 'bg-teal-600' : 'hover:bg-gray-700' ?>">
            <i class="fas fa-user mr-3"></i> My Profile
          </a>
        </li>
        <li>
          <a href="dash.php?page=change_password"
             class="flex items-center px-4 py-2 rounded font-medium transition
                    <?= $page==='change_password' ? 'bg-teal-600' : 'hover:bg-gray-700' ?>">
            <i class="fas fa-lock mr-3"></i> Change Password
          </a>
        </li>
        <li class="relative">
          <a href="dash.php?page=notifications"
             class="flex items-center px-4 py-2 rounded font-medium transition
                    <?= $page==='notifications' ? 'bg-teal-600' : 'hover:bg-gray-700' ?>">
            <i class="fas fa-bell mr-3"></i> Notifications
            <?php if ($notif_count > 0): ?>
              <span class="notif-dot"></span>
            <?php endif; ?>
          </a>
        </li>
        <li class="pt-6">
          <a href="index.php" onclick="return confirm('Are you sure you want to log out?')"
             class="block px-4 py-2 bg-teal-600 hover:bg-teal-700 rounded-lg font-semibold text-center transition">
            Log Out
          </a>
        </li>
      </ul>
    </aside>

    <main class="flex-1 p-8">
      <?php if ($page === 'appointments'): ?>
        <?php if ($view_appointment_id && $appointment): ?>

          <div class="container mx-auto p-6 bg-white rounded-lg shadow-lg">
            <h2 class="text-3xl font-bold text-teal-900 mb-6">Appointment Details</h2>

            <div class="mb-4">
              <strong class="text-lg text-gray-700">Doctor:</strong>
              <p class="text-gray-700"><?= htmlspecialchars($appointment["doctor"]) ?></p>
            </div>
            <div class="mb-4">
              <strong class="text-lg text-gray-700">Procedure:</strong>
              <p class="text-gray-700"><?= isset($appointment["procedure_name"]) ? htmlspecialchars($appointment["procedure_name"]) : "Not available" ?></p>
            </div>
            <div class="mb-4">
              <strong class="text-lg text-gray-700">Date:</strong>
              <p class="text-gray-700"><?= htmlspecialchars($appointment["appointment_date"]) ?></p>
            </div>
            <div class="mb-4">
              <strong class="text-lg text-gray-700">Time:</strong>
              <p class="text-gray-700"><?= htmlspecialchars($appointment["appointment_time"]) ?></p>
            </div>
            <div class="mb-4">
              <strong class="text-lg text-gray-700">Status:</strong>
              <p class="text-gray-700"><?= htmlspecialchars($appointment["status"]) ?></p>
            </div>
            <div class="mb-6">
              <strong class="text-lg text-gray-700">Payment Status:</strong>
              <p class="text-gray-700">
                <?php if ($appointment['paid'] == 1): ?>
                  <span class="px-2 py-1 text-xs bg-green-100 text-green-800 rounded-full">Paid</span>
                <?php else: ?>
                  <span class="px-2 py-1 text-xs bg-red-100 text-red-800 rounded-full">Unpaid</span>
                <?php endif; ?>
              </p>
            </div>

            <div class="flex space-x-4">
              <a href="dash.php?page=appointments" class="mt-4 inline-block px-6 py-2 bg-teal-600 text-white rounded-lg hover:bg-teal-700 transition">Back to Appointments</a>
            </div>
          </div>
        <?php elseif ($view_appointment_id): ?>

          <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-4 rounded">
            Appointment not found!
          </div>
          <a href="dash.php?page=appointments" class="inline-block px-6 py-2 bg-teal-600 text-white rounded-lg hover:bg-teal-700 transition">Back to Appointments</a>
        <?php else: ?>
          <!-- Appointment List -->
          <div class="flex justify-between items-center mb-6">
            <h2 class="text-2xl font-bold text-teal-900">My Appointments</h2>
            <a href="appoint.php" class="<?= $disable_book_button ? 'cursor-not-allowed opacity-50' : '' ?> px-4 py-2 bg-teal-600 text-white rounded hover:bg-teal-700 transition"
               <?= $disable_book_button ? 'disabled' : '' ?>>
              Book New Appointment
            </a>
          </div>
          <div class="overflow-x-auto">
            <table class="w-full text-sm text-left border border-gray-200 rounded-lg shadow bg-white">
              <thead class="bg-gray-100 text-gray-700 uppercase text-xs">
                <tr>
                  <th class="p-4 border">Apt. No.</th>
                  <th class="p-4 border">Date</th>
                  <th class="p-4 border">Time</th>
                  <th class="p-4 border">Status</th>
                  <th class="p-4 border">Payment</th>
                  <th class="p-4 border">Action</th>
                </tr>
              </thead>
              <tbody class="text-gray-800">
                <?php while ($row = $result->fetch_assoc()): ?>
                  <tr class="hover:bg-teal-50 transition">
                    <td class="p-4 border"><?= htmlspecialchars($row['id']) ?></td>
                    <td class="p-4 border"><?= htmlspecialchars($row['appointment_date']) ?></td>
                    <td class="p-4 border"><?= date('g:i A', strtotime($row['appointment_time'])) ?></td>
                    <td class="p-4 border">
                      <?php
                        $status = $row['status'];
                        $colors = [
                          'canceled'  => 'bg-red-100 text-red-700',
                          'completed' => 'bg-green-100 text-green-700',
                          'accepted'  => 'bg-blue-100 text-blue-700',
                          'pending'   => 'bg-yellow-100 text-yellow-700',
                        ];
                        $cls = $colors[$status] ?? 'bg-gray-100 text-gray-700';
                      ?>
                      <span class="px-3 py-1 rounded-full text-xs font-semibold <?= $cls ?>">
                        <?= ucfirst(htmlspecialchars($status)) ?>
                      </span>
                    </td>
                    <td class="p-4 border">
                      <?php if ($row['paid'] == 1): ?>
                        <span class="px-2 py-1 text-xs bg-green-100 text-green-800 rounded-full">Paid</span>
                      <?php else: ?>
                        <span class="px-2 py-1 text-xs bg-red-100 text-red-800 rounded-full">Unpaid</span>
                      <?php endif; ?>
                    </td>
                    <td class="p-4 border space-x-2">
                      <a href="dash.php?page=appointments&view=<?= $row['id'] ?>"
                         class="px-3 py-1 bg-green-500 text-white text-xs rounded hover:bg-green-600 transition">
                        View
                      </a>
                      <?php if (!in_array($status, ['canceled','completed'])): ?>
                        <button onclick="if(confirm('Cancel this appointment?')) location='cancel_appointment.php?id=<?= $row['id'] ?>'"
                                class="px-3 py-1 bg-red-500 text-white text-xs rounded hover:bg-red-600 transition">
                          Cancel
                        </button>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endwhile; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>

      <?php elseif ($page === 'my_profile'): ?>
        <?php require 'profile.php'; ?>

      <?php elseif ($page === 'change_password'): ?>
        <?php require 'change_password.php'; ?>

      <?php elseif ($page === 'notifications'): ?>
        <h2 class="text-2xl font-bold mb-6 text-teal-900">Notifications</h2>
        <div class="space-y-4">
          <?php
          $update_stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
          if ($update_stmt === false) {
              die("Prepare failed: " . $conn->error);
          }
          $update_stmt->bind_param("i", $user_id);
          $update_stmt->execute();
          $update_stmt->close();

          $read_stmt = $conn->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC");
          $read_stmt->bind_param("i", $user_id);
          $read_stmt->execute();
          $read_result = $read_stmt->get_result();
          while ($notif = $read_result->fetch_assoc()):
            $badge = $notif['is_read'] ? 'bg-gray-100' : 'bg-red-100';
          ?>
            <div class="p-4 rounded shadow <?= $badge ?>">
              <p class="text-sm text-gray-800"><?= $notif['message'] ?></p>
              <p class="text-xs text-gray-500 mt-1"><?= date('M d, Y h:i A', strtotime($notif['created_at'])) ?></p>
            </div>
          <?php endwhile; $read_stmt->close(); ?>
        </div>
      <?php endif; ?>
    </main>
  </div>
</body>
</html>
