<?php
session_start();
require_once 'connectiondb.php';

if (!isset($_SESSION['user_id'])) { 
    http_response_code(403);
    exit('Unauthorized');
}

$appointment_id = intval($_GET['id'] ?? 0);

if ($appointment_id > 0) {
    $stmt = $conn->prepare("SELECT comment FROM comments WHERE appointment_id = ? ORDER BY created_at DESC LIMIT 1");
    $stmt->bind_param("i", $appointment_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $comment = $row['comment'] ?? 'No comment available.';
    $stmt->close();
} else {
    $comment = 'Invalid appointment ID.';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Comments</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 p-6">
    <div class="max-w-4xl mx-auto">
        <h1 class="text-2xl font-bold text-gray-800 mb-6">Doctor's Comment</h1>
        <div class="bg-white rounded-lg shadow-md p-6">
            <p class="text-gray-700"><?= htmlspecialchars($comment) ?></p>
            <a href="dash.php?page=notifications" class="mt-4 inline-block bg-teal-500 hover:bg-teal-700 text-white font-medium py-2 px-4 rounded text-sm">Back to Notifications</a>
        </div>
    </div>
</body>
</html>

<?php
$conn->close();
?>