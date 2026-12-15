<?php
require_once 'connectiondb.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$success_message = $_SESSION['success'] ?? '';
$error_message = $_SESSION['error'] ?? '';
unset($_SESSION['success']);
unset($_SESSION['error']);
?>

<div class="max-w-3xl mx-auto bg-white p-6 rounded-lg shadow border">
    <h2 class="text-2xl font-bold text-teal-900 mb-6">Change Password</h2>

    <?php if ($error_message): ?>
        <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-4 rounded">
            <?= htmlspecialchars($error_message) ?>
        </div>
    <?php endif; ?>

    <?php if ($success_message): ?>
        <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-4 rounded">
            <?= htmlspecialchars($success_message) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="update_password.php" class="grid grid-cols-1 gap-4">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Current Password</label>
            <input
                type="password"
                name="current_password"
                required
                class="w-full p-2 border rounded focus:outline-none focus:ring-2 focus:ring-teal-500"
                placeholder="Enter your current password"
            >
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">New Password</label>
            <input
                type="password"
                name="new_password"
                required
                class="w-full p-2 border rounded focus:outline-none focus:ring-2 focus:ring-teal-500"
                placeholder="Enter a new password"
            >
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Confirm New Password</label>
            <input
                type="password"
                name="confirm_password"
                required
                class="w-full p-2 border rounded focus:outline-none focus:ring-2 focus:ring-teal-500"
                placeholder="Re-enter the new password"
            >
        </div>
        <div class="text-right mt-4">
            <button
                type="submit"
                class="px-4 py-2 bg-teal-600 text-white rounded hover:bg-teal-700 transition"
            >
                Update Password
            </button>
        </div>
    </form>
</div>