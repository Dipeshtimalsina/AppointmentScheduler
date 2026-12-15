<?php
// eSewa Payment Failure Handler
session_start();

// Enable error reporting (optional, remove in production)
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Log failure details for debugging
file_put_contents('esewa_failures.log', date('Y-m-d H:i:s') . " - Payment failed: " . print_r($_POST, true), FILE_APPEND);

// Optionally, you can clear any reserved session data related to the payment
// For example, if you stored appointment info, you might want to keep or clear it depending on your flow

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Payment Failed - Miracle Skin Clinic</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #fff6f6;
            color: #b00020;
            max-width: 600px;
            margin: 40px auto;
            padding: 20px;
            border: 1px solid #f5c6cb;
            border-radius: 8px;
        }
        h2 {
            color: #d32f2f;
        }
        .info {
            background: #f8d7da;
            padding: 15px;
            border-radius: 6px;
            margin: 15px 0;
            border: 1px solid #f5c6cb;
        }
        a.retry-btn {
            display: inline-block;
            margin-top: 20px;
            padding: 10px 18px;
            background: #d32f2f;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            font-weight: bold;
            transition: background 0.3s ease;
        }
        a.retry-btn:hover {
            background: #a52828;
        }
    </style>
</head>
<body>
    <h2>Payment Failed</h2>

    <div class="info">
        <?php if (!empty($_POST['transaction_uuid'])): ?>
            <p><strong>Transaction ID:</strong> <?= htmlspecialchars($_POST['transaction_uuid']) ?></p>
        <?php endif; ?>

        <?php if (!empty($_POST['failure_message'])): ?>
            <p><strong>Reason:</strong> <?= htmlspecialchars($_POST['failure_message']) ?></p>
        <?php else: ?>
            <p>Your payment could not be processed at this time. Please try again.</p>
        <?php endif; ?>
    </div>

    <a href="../patients/appoint.php" class="retry-btn">Try Payment Again</a>
</body>
</html>
