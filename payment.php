<?php
session_start();

$_SESSION['doctor'] = $_POST['doctor'] ?? '';
$_SESSION['appointment_date'] = $_POST['appointment_date'] ?? '';
$_SESSION['appointment_time'] = $_POST['selected_time'] ?? '';
$_SESSION['procedure_name'] = $_POST['procedure'] ?? '';
$_SESSION['payment_method'] = $_POST['payment_method'] ?? '';
$_SESSION['amount'] = $_POST['amount'] ?? '';

function generateSignature($data, $secretKey) {
    $signatureData = "";
    foreach($data['signed_field_names'] as $field) {
        $signatureData .= $field . "=" . $data[$field] . ",";
    }
    $signatureData = rtrim($signatureData, ",");
    return base64_encode(hash_hmac('sha256', $signatureData, $secretKey, true));
}

$merchantId = "EPAYTEST";
$secretKey = "8gBm/:&EnhH.1/q";

$paymentData = [
    'amount' => '750',
    'tax_amount' => '0',
    'total_amount' => '750',
    'transaction_uuid' => 'TEST-' . uniqid(),
    'product_code' => 'EPAYTEST',
    'product_service_charge' => '0',
    'product_delivery_charge' => '0',
    'success_url' => 'http://localhost/project_appointment/success.php',
    'failure_url' => 'http://localhost/project_appointment/failure.php',
    'signed_field_names' => 'total_amount,transaction_uuid,product_code',
];

$paymentData['signature'] = generateSignature([
    'total_amount' => $paymentData['total_amount'],
    'transaction_uuid' => $paymentData['transaction_uuid'],
    'product_code' => $paymentData['product_code'],
    'signed_field_names' => explode(',', $paymentData['signed_field_names'])
], $secretKey);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Redirecting to eSewa...</title>
</head>
<body>
    <form id="esewaForm" action="https://rc-epay.esewa.com.np/api/epay/main/v2/form" method="POST">
        <input type="hidden" name="amount" value="<?= $paymentData['amount'] ?>">
        <input type="hidden" name="tax_amount" value="<?= $paymentData['tax_amount'] ?>">
        <input type="hidden" name="total_amount" value="<?= $paymentData['total_amount'] ?>">
        <input type="hidden" name="transaction_uuid" value="<?= $paymentData['transaction_uuid'] ?>">
        <input type="hidden" name="product_code" value="<?= $paymentData['product_code'] ?>">
        <input type="hidden" name="product_service_charge" value="<?= $paymentData['product_service_charge'] ?>">
        <input type="hidden" name="product_delivery_charge" value="<?= $paymentData['product_delivery_charge'] ?>">
        <input type="hidden" name="success_url" value="<?= $paymentData['success_url'] ?>">
        <input type="hidden" name="failure_url" value="<?= $paymentData['failure_url'] ?>">
        <input type="hidden" name="signed_field_names" value="<?= $paymentData['signed_field_names'] ?>">
        <input type="hidden" name="signature" value="<?= $paymentData['signature'] ?>">
    </form>

    <script>
        document.getElementById("esewaForm").submit();
    </script>
</body>
</html>
