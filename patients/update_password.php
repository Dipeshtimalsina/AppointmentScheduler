<?php
session_start();
require_once 'connectiondb.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$current = $_POST['current_password'] ?? '';
$new     = $_POST['new_password'] ?? '';
$confirm = $_POST['confirm_password'] ?? '';

if ($new !== $confirm) {
    $_SESSION['error'] = "New passwords do not match.";
    header("Location: dash.php?page=change_password");
    exit();
}

$stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($hash);
$stmt->fetch();
$stmt->close();

if ($hash === null) {
    $_SESSION['error'] = "User not found or password not set.";
    header("Location: dash.php?page=change_password");
    exit();
}

if (!password_verify($current, $hash)) {
    $_SESSION['error'] = "Current password is incorrect.";
    header("Location: dash.php?page=change_password");
    exit();
}

$new_hash = password_hash($new, PASSWORD_DEFAULT);
$upd = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
$upd->bind_param("si", $new_hash, $user_id);
if ($upd->execute()) {
    $_SESSION['success'] = "Password updated successfully.";

    error_log("Success message set: " . $_SESSION['success']); // Log to server error log
} else {
    $_SESSION['error'] = "Failed to update password: " . $conn->error;
}
$upd->close();

header("Location: dash.php?page=change_password");
exit();
?>