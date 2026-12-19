<?php
require_once 'connectiondb.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$success_message = $_SESSION['success'] ?? '';
$error_message = $_SESSION['error'] ?? '';
unset($_SESSION['success']);
unset($_SESSION['error']);

$user_id = $_SESSION["user_id"];
$user_profile_query = "SELECT name, email, phone, gender FROM users WHERE id = ?";
$stmt = $conn->prepare($user_profile_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user_info = $result->fetch_assoc();
$stmt->close();
?>

<section class="w-full max-w-3xl mx-auto bg-white p-4 sm:p-6 lg:p-8 rounded-2xl shadow-sm border border-slate-200">
    <div class="mb-6 sm:mb-8">
        <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center mb-4">
            <i class="fa-solid fa-user-pen text-xl"></i>
        </div>
        <h2 class="text-xl sm:text-2xl font-bold text-slate-900">My Profile</h2>
        <p class="text-sm text-slate-500 mt-1">View and update your personal information.</p>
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

    <form method="POST" action="update_profile.php" id="profileForm" class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-5">
        <div class="min-w-0">
            <label for="profile-name" class="block text-sm font-medium text-slate-700 mb-1.5">Name</label>
            <input id="profile-name" type="text" name="name" value="<?= htmlspecialchars($user_info['name'] ?? '') ?>" class="w-full min-w-0 px-3.5 py-3 border border-slate-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500" autocomplete="name" required>
        </div>

        <div class="min-w-0">
            <label for="profile-email" class="block text-sm font-medium text-slate-700 mb-1.5">Email</label>
            <input id="profile-email" type="email" name="email" value="<?= htmlspecialchars($user_info['email'] ?? '') ?>" class="w-full min-w-0 px-3.5 py-3 border border-slate-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500" autocomplete="email" required>
        </div>

        <div class="min-w-0">
            <label for="profile-phone" class="block text-sm font-medium text-slate-700 mb-1.5">Phone</label>
            <input id="profile-phone" type="tel" name="phone" value="<?= htmlspecialchars($user_info['phone'] ?? '') ?>" class="w-full min-w-0 px-3.5 py-3 border border-slate-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500" autocomplete="tel" inputmode="numeric" required>
        </div>

        <div class="min-w-0">
            <label for="profile-gender" class="block text-sm font-medium text-slate-700 mb-1.5">Gender</label>
            <select id="profile-gender" name="gender" class="w-full min-w-0 px-3.5 py-3 border border-slate-300 rounded-xl bg-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500" required>
                <option value="Male" <?= ($user_info['gender'] ?? '') == 'Male' ? 'selected' : '' ?>>Male</option>
                <option value="Female" <?= ($user_info['gender'] ?? '') == 'Female' ? 'selected' : '' ?>>Female</option>
                <option value="Other" <?= ($user_info['gender'] ?? '') == 'Other' ? 'selected' : '' ?>>Other</option>
            </select>
        </div>

        <div class="sm:col-span-2 flex flex-col-reverse sm:flex-row sm:justify-end gap-3 pt-2">
            <button type="submit" class="w-full sm:w-auto inline-flex justify-center items-center gap-2 px-5 py-3 bg-blue-600 text-white rounded-xl text-sm font-semibold hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition">
                <i class="fa-solid fa-check"></i> Save Changes
            </button>
        </div>
    </form>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('profileForm');
            if (!form) return;

            const nameInput = form.querySelector('input[name="name"]');
            const emailInput = form.querySelector('input[name="email"]');
            const phoneInput = form.querySelector('input[name="phone"]');
            const genderSelect = form.querySelector('select[name="gender"]');

            form.addEventListener('submit', function(event) {
                let isValid = true;

                if (!nameInput.value.trim() || !/^[a-zA-Z\\s]+$/.test(nameInput.value.trim())) {
                    alert('Name must contain only letters and spaces.');
                    isValid = false;
                }

                if (!emailInput.value.trim() || !/^[^\\s@]+@[^\\s@]+\\.[^\\s@]+$/.test(emailInput.value.trim())) {
                    alert('Please enter a valid email address.');
                    isValid = false;
                }

                if (!phoneInput.value.trim() || !/^\\d{10}$/.test(phoneInput.value.trim())) {
                    alert('Phone number must be exactly 10 digits.');
                    isValid = false;
                }

                if (!genderSelect.value) {
                    alert('Please select a gender.');
                    isValid = false;
                }

                if (!isValid) event.preventDefault();
            });
        });
    </script>
</section>