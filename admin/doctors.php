<?php
include('../patients/connectiondb.php');

$errors = [];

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

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_doctor'])) {
    $doctor_name = trim($_POST['doctor_name'] ?? '');
    $qualification = trim($_POST['qualification'] ?? '');
    $start_time = $_POST['start_time'] ?? '';
    $end_time = $_POST['end_time'] ?? '';
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($doctor_name)) {
        $errors['doctor_name'] = "Doctor name cannot be empty.";
    } elseif (!preg_match("/^[a-zA-Z\s.]+$/", $doctor_name)) {
        $errors['doctor_name'] = "Doctor name must contain only letters, spaces, or periods.";
    }

    if (empty($qualification)) {
        $errors['qualification'] = "Qualification cannot be empty.";
    } elseif (!preg_match("/^[a-zA-Z\s,.]+$/", $qualification)) {
        $errors['qualification'] = "Qualification must contain only letters, spaces, commas, or periods.";
    }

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

    if (empty($password)) {
        $errors['password'] = "Password cannot be empty.";
    } elseif (strlen($password) < 8) {
        $errors['password'] = "Password must be at least 8 characters long.";
    }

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
$doctorQuery = "SELECT * FROM doctors_info";
$doctorResult = mysqli_query($conn, $doctorQuery);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Doctors</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 p-6">
<div class="bg-white p-6 rounded-lg shadow-md">
  <h2 class="text-2xl font-semibold mb-4">Manage Doctors</h2>

  <?php if (!empty($errors)): ?>
    <div class="mb-4">
      <?php foreach ($errors as $field => $message): ?>
        <p class="text-red-600"><?= htmlspecialchars($message) ?></p>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <form action="dashboard.php?section=doctors" method="POST" class="mb-6">
    <div class="space-y-4">
      <div class="flex flex-col">
        <label for="doctor_name" class="text-gray-700">Doctor Name</label>
        <input type="text" id="doctor_name" name="doctor_name" value="<?= isset($doctor_name) ? htmlspecialchars($doctor_name) : '' ?>" class="px-4 py-2 border rounded-lg w-full" placeholder="Enter doctor's name">
      </div>
      <div class="flex flex-col">
        <label for="qualification" class="text-gray-700">Qualification</label>
        <input type="text" id="qualification" name="qualification" value="<?= isset($qualification) ? htmlspecialchars($qualification) : '' ?>" class="px-4 py-2 border rounded-lg w-full" placeholder="Enter doctor's qualifications">
      </div>
      <div class="flex flex-col">
        <label for="start_time" class="text-gray-700">Start Time</label>
        <input type="time" id="start_time" name="start_time" value="<?= isset($start_time) ? htmlspecialchars($start_time) : '' ?>" class="px-4 py-2 border rounded-lg w-full">
      </div>
      <div class="flex flex-col">
        <label for="end_time" class="text-gray-700">End Time</label>
        <input type="time" id="end_time" name="end_time" value="<?= isset($end_time) ? htmlspecialchars($end_time) : '' ?>" class="px-4 py-2 border rounded-lg w-full">
      </div>
      <div class="flex flex-col">
        <label for="username" class="text-gray-700">Username</label>
        <input type="text" id="username" name="username" value="<?= isset($username) ? htmlspecialchars($username) : '' ?>" class="px-4 py-2 border rounded-lg w-full" placeholder="Enter doctor's username">
      </div>
      <div class="flex flex-col">
        <label for="password" class="text-gray-700">Password</label>
        <input type="password" id="password" name="password" class="px-4 py-2 border rounded-lg w-full" placeholder="Enter doctor's password">
      </div>
      <button type="submit" name="add_doctor" class="bg-black text-white py-2 px-6 rounded-lg">Add Doctor</button>
    </div>
  </form>

  <h3 class="text-xl font-semibold mb-4">Current Doctors</h3>
  <table class="min-w-full table-auto">
    <thead>
      <tr class="bg-gray-100">
        <th class="px-4 py-2 text-left">Doctor Name</th>
        <th class="px-4 py-2 text-left">Qualification</th>
        <th class="px-4 py-2 text-left">Working Hours</th>
        <th class="px-4 py-2 text-left">Status</th>
        <th class="px-4 py-2 text-left">Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php while ($doctor = mysqli_fetch_assoc($doctorResult)): ?>
        <tr>
          <td class="px-4 py-2"><?= htmlspecialchars($doctor['doctor_name']) ?></td>
          <td class="px-4 py-2"><?= htmlspecialchars($doctor['qualification']) ?></td>
          <td class="px-4 py-2"><?= $doctor['start_time'] ?> - <?= $doctor['end_time'] ?></td>
          <td class="px-4 py-2">
            <?= $doctor['is_disabled'] ? '<span class="text-red-500">Disabled</span>' : '<span class="text-green-500">Enabled</span>' ?>
          </td>
          <td class="px-4 py-2">
            <form action="dashboard.php?section=doctors" method="POST" class="inline-block">
              <input type="hidden" name="doctor_id" value="<?= $doctor['doctor_id'] ?>">
              <?php if ($doctor['is_disabled']): ?>
                <button type="submit" name="enable_doctor" class="text-green-600 hover:text-green-800">Enable</button>
              <?php else: ?>
                <button type="submit" name="disable_doctor" class="text-red-600 hover:text-red-800">Disable</button>
              <?php endif; ?>
            </form>
          </td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>
</body>
</html>