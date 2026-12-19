<?php
session_start();
require_once '../patients/connectiondb.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$admin_id = $_SESSION['admin_id'];

// Mark all notifications as read when the page is loaded
$update_stmt = $conn->prepare("UPDATE notifications SET is_read = 1 WHERE admin_id = ? AND is_read = 0");
$update_stmt->bind_param("i", $admin_id);
$update_stmt->execute();
$update_stmt->close();

// Fetch all notifications for the admin
$read_stmt = $conn->prepare("SELECT n.id, n.type, n.message, n.created_at, u.name AS user_name, d.name AS doctor_name 
                            FROM notifications n 
                            LEFT JOIN users u ON n.user_id = u.id 
                            LEFT JOIN doctors_info d ON n.doctor_id = d.doctor_id 
                            WHERE n.admin_id = ? 
                            ORDER BY n.created_at DESC");
$read_stmt->bind_param("i", $admin_id);
$read_stmt->execute();
$read_result = $read_stmt->get_result();
$notifications = $read_result->fetch_all(MYSQLI_ASSOC);
$read_stmt->close();

$notification_message = $_SESSION['notification_message'] ?? '';
$notification_message_type = $_SESSION['notification_message_type'] ?? '';
unset($_SESSION['notification_message']);
unset($_SESSION['notification_message_type']);
?>

<div class="container mx-auto w-full max-w-full p-3 sm:p-5 lg:p-6 bg-white rounded-xl shadow-sm border border-slate-200">
    <h2 class="text-2xl font-bold mb-5 text-slate-900">Notifications</h2>
    <?php if ($notification_message): ?>
        <div class="mb-4 p-3 rounded-md <?php echo $notification_message_type === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
            <?php echo htmlspecialchars($notification_message); ?>
        </div>
    <?php endif; ?>
    <div class="space-y-4">
        <?php if (empty($notifications)): ?>
            <div class="p-4 rounded shadow bg-gray-100 text-gray-800">No notifications found.</div>
        <?php else: ?>
            <?php foreach ($notifications as $notif): ?>
                <div class="p-4 rounded shadow <?php echo $notif['is_read'] ? 'bg-gray-100' : 'bg-red-100'; ?>">
                    <p class="text-sm text-gray-800"><?php echo htmlspecialchars($notif['message']); ?></p>
                    <p class="text-xs text-gray-500 mt-1"><?php echo date('M d, Y h:i A', strtotime($notif['created_at'])); ?></p>
                    <?php if (isset($notif['user_name'])): ?>
                        <p class="text-xs text-gray-500">User: <?php echo htmlspecialchars($notif['user_name']); ?></p>
                    <?php endif; ?>
                    <?php if (isset($notif['doctor_name'])): ?>
                        <p class="text-xs text-gray-500">Doctor: <?php echo htmlspecialchars($notif['doctor_name']); ?></p>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>