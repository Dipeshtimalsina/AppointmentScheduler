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

<div class="max-w-3xl mx-auto bg-white p-6 rounded-lg shadow border">
    <h2 class="text-2xl font-bold text-teal-900 mb-6">My Profile</h2>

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

    <form method="POST" action="update_profile.php" id="profileForm" class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Name</label>
            <input type="text" name="name" value="<?= htmlspecialchars($user_info['name'] ?? '') ?>" class="w-full p-2 border rounded focus:outline-none focus:ring-2 focus:ring-teal-500" required>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
            <input type="email" name="email" value="<?= htmlspecialchars($user_info['email'] ?? '') ?>" class="w-full p-2 border rounded focus:outline-none focus:ring-2 focus:ring-teal-500" required>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Phone</label>
            <input type="text" name="phone" value="<?= htmlspecialchars($user_info['phone'] ?? '') ?>" class="w-full p-2 border rounded focus:outline-none focus:ring-2 focus:ring-teal-500" required>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Gender</label>
            <select name="gender" class="w-full p-2 border rounded focus:outline-none focus:ring-2 focus:ring-teal-500" required>
                <option value="Male" <?= $user_info['gender'] == 'Male' ? 'selected' : '' ?>>Male</option>
                <option value="Female" <?= $user_info['gender'] == 'Female' ? 'selected' : '' ?>>Female</option>
                <option value="Other" <?= $user_info['gender'] == 'Other' ? 'selected' : '' ?>>Other</option>
            </select>
        </div>

        <div class="col-span-2 text-right mt-4">
            <button type="submit" class="px-4 py-2 bg-teal-600 text-white rounded hover:bg-teal-700 transition">Update Profile</button>
        </div>
    </form>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('profileForm');
            const nameInput = form.querySelector('input[name="name"]');
            const emailInput = form.querySelector('input[name="email"]');
            const phoneInput = form.querySelector('input[name="phone"]');
            const genderSelect = form.querySelector('select[name="gender"]');

            form.addEventListener('submit', function(event) {
                let isValid = true;

                if (!nameInput.value.trim() || !/^[a-zA-Z\s]+$/.test(nameInput.value.trim())) {
                    alert('Name must contain only letters and spaces.');
                    isValid = false;
                }

                if (!emailInput.value.trim() || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailInput.value.trim())) {
                    alert('Please enter a valid email address.');
                    isValid = false;
                }

                if (!phoneInput.value.trim() || !/^\d{10}$/.test(phoneInput.value.trim())) {
                    alert('Phone number must be exactly 10 digits.');
                    isValid = false;
                }

                if (!genderSelect.value) {
                    alert('Please select a gender.');
                    isValid = false;
                }

                if (!isValid) {
                    event.preventDefault(); 
                }
            });
        });
    </script>
</div>