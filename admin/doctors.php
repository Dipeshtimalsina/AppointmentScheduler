
<?php
include('../patients/connectiondb.php');

$errors = [];

// Enable Doctor
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['enable_doctor'])) {
    $doctor_id = intval($_POST['doctor_id']);

    $updateQuery = "UPDATE doctors_info SET is_disabled = 0 WHERE doctor_id = ?";
    $stmt = $conn->prepare($updateQuery);
    $stmt->bind_param("i", $doctor_id);
    $stmt->execute();
    $stmt->close();

    header("Location: dashboard.php?section=doctors");
    exit();
}

// Disable Doctor
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['disable_doctor'])) {
    $doctor_id = intval($_POST['doctor_id']);

    $updateQuery = "UPDATE doctors_info SET is_disabled = 1 WHERE doctor_id = ?";
    $stmt = $conn->prepare($updateQuery);
    $stmt->bind_param("i", $doctor_id);
    $stmt->execute();
    $stmt->close();

    header("Location: dashboard.php?section=doctors");
    exit();
}

// Add Doctor
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_doctor'])) {

    $doctor_name = trim($_POST['doctor_name'] ?? '');
    $qualification = trim($_POST['qualification'] ?? '');
    $start_time = $_POST['start_time'] ?? '';
    $end_time = $_POST['end_time'] ?? '';
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // Doctor name validation
    if (empty($doctor_name)) {
        $errors['doctor_name'] = "Doctor name cannot be empty.";
    } elseif (!preg_match("/^[a-zA-Z\s.]+$/", $doctor_name)) {
        $errors['doctor_name'] = "Doctor name must contain only letters, spaces, or periods.";
    }

    // Qualification validation
    if (empty($qualification)) {
        $errors['qualification'] = "Qualification cannot be empty.";
    } elseif (!preg_match("/^[a-zA-Z\s,.]+$/", $qualification)) {
        $errors['qualification'] = "Qualification must contain only letters, spaces, commas, or periods.";
    }

    // Working hours validation
    if (empty($start_time)) {
        $errors['start_time'] = "Start time cannot be empty.";
    }

    if (empty($end_time)) {
        $errors['end_time'] = "End time cannot be empty.";
    }

    if (!$errors && $start_time && $end_time) {
        $start = strtotime($start_time);
        $end = strtotime($end_time);

        if ($end <= $start) {
            $errors['end_time'] = "End time must be later than start time.";
        }
    }

    // Username validation
    if (empty($username)) {
        $errors['username'] = "Username cannot be empty.";
    } else {
        $checkUsernameQuery = "SELECT COUNT(*) FROM doctors WHERE username = ?";
        $stmt = $conn->prepare($checkUsernameQuery);
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $stmt->bind_result($count);
        $stmt->fetch();
        $stmt->close();

        if ($count > 0) {
            $errors['username'] = "Username already exists.";
        }
    }

    // Password validation
    if (empty($password)) {
        $errors['password'] = "Password cannot be empty.";
    } elseif (strlen($password) < 8) {
        $errors['password'] = "Password must be at least 8 characters long.";
    }

    // Insert doctor if validation succeeds
    if (empty($errors)) {

        $password_hashed = password_hash($password, PASSWORD_DEFAULT);

        $addDoctorQuery = "INSERT INTO doctors_info (doctor_name, qualification, start_time, end_time, is_disabled) VALUES (?, ?, ?, ?, 0)";

        $stmt = $conn->prepare($addDoctorQuery);
        $stmt->bind_param("ssss", $doctor_name, $qualification, $start_time, $end_time);

        if ($stmt->execute()) {

            $doctor_id = $stmt->insert_id;
            $stmt->close();

            $addLoginQuery = "INSERT INTO doctors (id, name, username, password) VALUES (?, ?, ?, ?)";

            $stmt = $conn->prepare($addLoginQuery);
            $stmt->bind_param("isss", $doctor_id, $doctor_name, $username, $password_hashed);

            if ($stmt->execute()) {
                $stmt->close();

                header("Location: dashboard.php?section=doctors");
                exit();

            } else {
                $errors['general'] = "Error adding login details: " . $stmt->error;
                $stmt->close();
            }

        } else {
            $errors['general'] = "Error adding doctor: " . $stmt->error;
            $stmt->close();
        }
    }
}

// Fetch current doctors
$doctorQuery = "SELECT * FROM doctors_info";
$doctorResult = mysqli_query($conn, $doctorQuery);
?>

<div id="doctors" class="section">

    <!-- Heading -->
    <div class="flex flex-wrap justify-between items-center gap-3 mb-7">
        <div>
            <h1 class="text-2xl md:text-3xl font-bold text-[#142d63]">
                Manage Doctors
            </h1>
            <p class="text-sm text-gray-500 mt-2">
                Add doctors and manage their accounts and availability.
            </p>
        </div>

        <div class="flex items-center gap-2 bg-blue-50 text-blue-700 px-4 py-2.5 rounded-xl text-sm font-medium">
            <i class="fas fa-user-md"></i>
            Doctor Management
        </div>
    </div>


    <!-- Error Messages -->
    <?php if (!empty($errors)): ?>

        <div class="mb-6 bg-red-50 border border-red-200 rounded-xl p-4">

            <div class="flex items-center gap-2 text-red-700 font-semibold mb-2">
                <i class="fas fa-exclamation-circle"></i>
                Please check the following:
            </div>

            <div class="space-y-1">

                <?php foreach ($errors as $field => $message): ?>

                    <p class="text-sm text-red-600">
                        <?php echo htmlspecialchars($message); ?>
                    </p>

                <?php endforeach; ?>

            </div>

        </div>

    <?php endif; ?>


    <!-- Add Doctor Form -->
    <div class="bg-white border border-gray-200 rounded-2xl shadow-sm p-5 md:p-7 mb-8">

        <div class="flex items-center gap-3 mb-6">

            <div class="w-11 h-11 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center">
                <i class="fas fa-user-plus text-lg"></i>
            </div>

            <div>
                <h2 class="text-lg font-bold text-[#142d63]">
                    Add New Doctor
                </h2>
                <p class="text-sm text-gray-500 mt-1">
                    Enter the doctor's professional and login details.
                </p>
            </div>

        </div>


        <form action="dashboard.php?section=doctors" method="POST">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                <!-- Doctor Name -->
                <div>
                    <label for="doctor_name" class="block text-sm font-semibold text-gray-700 mb-2">
                        Doctor Name
                    </label>

                    <div class="relative">
                        <i class="fas fa-user-md absolute left-4 top-1/2 -translate-y-1/2 text-gray-400"></i>

                        <input
                            type="text"
                            id="doctor_name"
                            name="doctor_name"
                            value="<?= isset($doctor_name) ? htmlspecialchars($doctor_name) : '' ?>"
                            class="w-full pl-11 pr-4 py-3 border border-gray-300 rounded-xl outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100 transition"
                            placeholder="Enter doctor's name"
                        >
                    </div>
                </div>


                <!-- Qualification -->
                <div>
                    <label for="qualification" class="block text-sm font-semibold text-gray-700 mb-2">
                        Qualification
                    </label>

                    <div class="relative">
                        <i class="fas fa-graduation-cap absolute left-4 top-1/2 -translate-y-1/2 text-gray-400"></i>

                        <input
                            type="text"
                            id="qualification"
                            name="qualification"
                            value="<?= isset($qualification) ? htmlspecialchars($qualification) : '' ?>"
                            class="w-full pl-11 pr-4 py-3 border border-gray-300 rounded-xl outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100 transition"
                            placeholder="e.g. MBBS, MD"
                        >
                    </div>
                </div>


                <!-- Start Time -->
                <div>
                    <label for="start_time" class="block text-sm font-semibold text-gray-700 mb-2">
                        Start Time
                    </label>

                    <div class="relative">
                        <i class="fas fa-clock absolute left-4 top-1/2 -translate-y-1/2 text-gray-400"></i>

                        <input
                            type="time"
                            id="start_time"
                            name="start_time"
                            value="<?= isset($start_time) ? htmlspecialchars($start_time) : '' ?>"
                            class="w-full pl-11 pr-4 py-3 border border-gray-300 rounded-xl outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100 transition"
                        >
                    </div>
                </div>


                <!-- End Time -->
                <div>
                    <label for="end_time" class="block text-sm font-semibold text-gray-700 mb-2">
                        End Time
                    </label>

                    <div class="relative">
                        <i class="fas fa-clock absolute left-4 top-1/2 -translate-y-1/2 text-gray-400"></i>

                        <input
                            type="time"
                            id="end_time"
                            name="end_time"
                            value="<?= isset($end_time) ? htmlspecialchars($end_time) : '' ?>"
                            class="w-full pl-11 pr-4 py-3 border border-gray-300 rounded-xl outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100 transition"
                        >
                    </div>
                </div>


                <!-- Username -->
                <div>
                    <label for="username" class="block text-sm font-semibold text-gray-700 mb-2">
                        Username
                    </label>

                    <div class="relative">
                        <i class="fas fa-at absolute left-4 top-1/2 -translate-y-1/2 text-gray-400"></i>

                        <input
                            type="text"
                            id="username"
                            name="username"
                            value="<?= isset($username) ? htmlspecialchars($username) : '' ?>"
                            class="w-full pl-11 pr-4 py-3 border border-gray-300 rounded-xl outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100 transition"
                            placeholder="Enter login username"
                        >
                    </div>
                </div>


                <!-- Password -->
                <div>
                    <label for="password" class="block text-sm font-semibold text-gray-700 mb-2">
                        Password
                    </label>

                    <div class="relative">
                        <i class="fas fa-lock absolute left-4 top-1/2 -translate-y-1/2 text-gray-400"></i>

                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="w-full pl-11 pr-4 py-3 border border-gray-300 rounded-xl outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-100 transition"
                            placeholder="Minimum 8 characters"
                        >
                    </div>
                </div>

            </div>


            <div class="mt-6 pt-5 border-t border-gray-100 flex justify-end">

                <button
                    type="submit"
                    name="add_doctor"
                    class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold py-3 px-7 rounded-xl transition shadow-sm"
                >
                    <i class="fas fa-plus"></i>
                    Add Doctor
                </button>

            </div>

        </form>

    </div>


    <!-- Current Doctors -->
    <div class="bg-white border border-gray-200 rounded-2xl shadow-sm overflow-hidden">

        <div class="flex flex-wrap justify-between items-center gap-3 p-5 border-b border-gray-100">

            <div>
                <h2 class="text-lg font-bold text-[#142d63]">
                    Current Doctors
                </h2>

                <p class="text-sm text-gray-500 mt-1">
                    View and manage registered doctors.
                </p>
            </div>

            <div class="bg-blue-50 text-blue-700 px-3 py-2 rounded-lg text-sm font-semibold">
                <i class="fas fa-users mr-1"></i>
                <?php echo mysqli_num_rows($doctorResult); ?> Doctors
            </div>

        </div>


        <div class="overflow-x-auto">

            <table class="min-w-full text-sm text-gray-700 whitespace-nowrap">

                <thead class="bg-[#142d63] text-white uppercase text-xs tracking-wide">

                    <tr>
                        <th class="px-6 py-4 text-left">Doctor Name</th>
                        <th class="px-6 py-4 text-left">Qualification</th>
                        <th class="px-6 py-4 text-left">Working Hours</th>
                        <th class="px-6 py-4 text-center">Status</th>
                        <th class="px-6 py-4 text-center">Actions</th>
                    </tr>

                </thead>


                <tbody class="divide-y divide-gray-100">

                    <?php if (mysqli_num_rows($doctorResult) > 0): ?>

                        <?php while ($doctor = mysqli_fetch_assoc($doctorResult)): ?>

                            <tr class="hover:bg-blue-50/60 transition">

                                <td class="px-6 py-4">

                                    <div class="flex items-center gap-3">

                                        <div class="w-10 h-10 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center">
                                            <i class="fas fa-user-md"></i>
                                        </div>

                                        <span class="font-semibold text-gray-800">
                                            <?= htmlspecialchars($doctor['doctor_name']) ?>
                                        </span>

                                    </div>

                                </td>


                                <td class="px-6 py-4 text-gray-600">
                                    <?= htmlspecialchars($doctor['qualification']) ?>
                                </td>


                                <td class="px-6 py-4 text-gray-600">

                                    <div class="flex items-center gap-2">
                                        <i class="fas fa-clock text-blue-400"></i>

                                        <?= htmlspecialchars($doctor['start_time']) ?>
                                        -
                                        <?= htmlspecialchars($doctor['end_time']) ?>
                                    </div>

                                </td>


                                <td class="px-6 py-4 text-center">

                                    <?php if ($doctor['is_disabled']): ?>

                                        <span class="inline-flex items-center gap-1.5 bg-red-100 text-red-700 border border-red-200 px-3 py-1.5 rounded-full text-xs font-semibold">
                                            <i class="fas fa-ban"></i>
                                            Disabled
                                        </span>

                                    <?php else: ?>

                                        <span class="inline-flex items-center gap-1.5 bg-green-100 text-green-700 border border-green-200 px-3 py-1.5 rounded-full text-xs font-semibold">
                                            <i class="fas fa-check-circle"></i>
                                            Enabled
                                        </span>

                                    <?php endif; ?>

                                </td>


                                <td class="px-6 py-4 text-center">

                                    <form action="dashboard.php?section=doctors" method="POST" class="inline-block">

                                        <input
                                            type="hidden"
                                            name="doctor_id"
                                            value="<?= $doctor['doctor_id'] ?>"
                                        >

                                        <?php if ($doctor['is_disabled']): ?>

                                            <button
                                                type="submit"
                                                name="enable_doctor"
                                                class="inline-flex items-center gap-2 bg-green-50 hover:bg-green-600 text-green-700 hover:text-white border border-green-200 px-4 py-2 rounded-lg text-xs font-semibold transition"
                                            >
                                                <i class="fas fa-toggle-on"></i>
                                                Enable
                                            </button>

                                        <?php else: ?>

                                            <button
                                                type="submit"
                                                name="disable_doctor"
                                                class="inline-flex items-center gap-2 bg-red-50 hover:bg-red-600 text-red-700 hover:text-white border border-red-200 px-4 py-2 rounded-lg text-xs font-semibold transition"
                                            >
                                                <i class="fas fa-toggle-off"></i>
                                                Disable
                                            </button>

                                        <?php endif; ?>

                                    </form>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="5" class="px-6 py-14 text-center">

                                <div class="flex flex-col items-center">

                                    <div class="w-16 h-16 rounded-2xl bg-blue-50 text-blue-400 flex items-center justify-center mb-4">
                                        <i class="fas fa-user-md text-2xl"></i>
                                    </div>

                                    <h3 class="font-semibold text-gray-700">
                                        No Doctors Found
                                    </h3>

                                    <p class="text-sm text-gray-500 mt-2">
                                        Add your first doctor using the form above.
                                    </p>

                                </div>

                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>
