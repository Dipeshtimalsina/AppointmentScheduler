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

<section class="w-full max-w-3xl mx-auto bg-white p-4 sm:p-6 lg:p-8 rounded-2xl shadow-sm border border-slate-200">
    <div class="mb-6 sm:mb-8">
        <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center mb-4">
            <i class="fa-solid fa-shield-halved text-xl"></i>
        </div>
        <h2 class="text-xl sm:text-2xl font-bold text-slate-900">Change Password</h2>
        <p class="text-sm text-slate-500 mt-1">Choose a strong password to keep your account secure.</p>
    </div>

    <?php if ($error_message): ?>
        <div role="alert" class="bg-red-50 border border-red-200 text-red-700 p-3 sm:p-4 mb-4 rounded-xl text-sm">
            <?= htmlspecialchars($error_message) ?>
        </div>
    <?php endif; ?>

    <?php if ($success_message): ?>
        <div role="status" class="bg-green-50 border border-green-200 text-green-700 p-3 sm:p-4 mb-4 rounded-xl text-sm">
            <?= htmlspecialchars($success_message) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="update_password.php" class="grid grid-cols-1 gap-4 sm:gap-5">
        <div>
            <label for="current-password" class="block text-sm font-medium text-slate-700 mb-1.5">Current Password</label>
            <input id="current-password" type="password" name="current_password" required autocomplete="current-password" class="w-full px-3.5 py-3 border border-slate-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500" placeholder="Enter your current password">
        </div>
        <div>
            <label for="new-password" class="block text-sm font-medium text-slate-700 mb-1.5">New Password</label>
            <input id="new-password" type="password" name="new_password" required autocomplete="new-password" class="w-full px-3.5 py-3 border border-slate-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500" placeholder="Enter a new password">
        </div>
        <div>
            <label for="confirm-password" class="block text-sm font-medium text-slate-700 mb-1.5">Confirm New Password</label>
            <input id="confirm-password" type="password" name="confirm_password" required autocomplete="new-password" class="w-full px-3.5 py-3 border border-slate-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500" placeholder="Re-enter your new password">
        </div>
        <div class="flex justify-end pt-2">
            <button type="submit" class="w-full sm:w-auto inline-flex justify-center items-center gap-2 px-5 py-3 bg-blue-600 text-white rounded-xl text-sm font-semibold hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition">
                <i class="fa-solid fa-key"></i> Update Password
            </button>
        </div>
    </form>
</section>