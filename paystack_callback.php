<?php
session_start();

include 'assets/inc/header.php';
include 'db_connect.php';

$PAYSTACK_SECRET_KEY = getenv('PAYSTACK_SECRET_KEY') ?: 'sk_test_5a9208112cff3be44b348b15a20ff7b840217960';

/*Print Card and Redirect */
function show_card_and_redirect($title, $message_html, $type = 'primary', $redirect = null, $delay_ms = 3000) {
    echo 
    "<div class='container mt-4'>
        <div class='card'>
            <div class='card-header bg-{$type} text-white'>
            {$title}
            </div>
                <div class='card-body'>
                {$message_html}
                </div>
        </div>
    </div>";
    if ($redirect) {
        // Use JS to redirect to avoid header already sent error in PHP
        $safeUrl = htmlspecialchars($redirect, ENT_QUOTES);
        echo "<script>
        setTimeout(function(){
         window.location.href = '{$safeUrl}';
        }, {$delay_ms});
        </script>";
    }
}

// Validate reference
if (!isset($_GET['reference']) || empty($_GET['reference'])) {
    show_card_and_redirect('Payment Verification', '<p class="text-danger">Transaction reference not provided.</p>', 'danger', 'payments.php', 4000);
    include 'assets/inc/footer.php';
    exit;
}

$reference = $_GET['reference'];

$verifyUrl = "https://api.paystack.co/transaction/verify/" . urlencode($reference);

//  Paystack verify endpoint
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $verifyUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Authorization: Bearer {$PAYSTACK_SECRET_KEY}",
    "Cache-Control: no-cache",
]);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);

$curlResponse = curl_exec($ch);

if (curl_errno($ch)) {
    $curlErr = curl_error($ch);
    curl_close($ch);
    show_card_and_redirect('Network Error', '<p class="text-danger">Network error verifying payment: ' . htmlspecialchars($curlErr) . '</p>', 'danger', 'payments.php', 5000);
    include 'assets/inc/footer.php';
    exit;
}
curl_close($ch);

// get response
$payload = json_decode($curlResponse, true);
if (!is_array($payload)) {
    show_card_and_redirect('Payment Verification', '<p class="text-danger">Invalid response from payment gateway.</p>', 'danger', 'payments.php', 4000);
    include 'assets/inc/footer.php';
    exit;
}

// Validate payload
if (!isset($payload['status']) || $payload['status'] !== true || !isset($payload['data'])) {
    // Optionally update pending row with the full gateway response
    $errMsg = $payload['message'] ?? 'Unknown gateway response';
    $respJson = json_encode($payload);
    if ($upd = $conn->prepare("UPDATE student_payments SET status = 'failed', gateway_response = ? WHERE reference = ? LIMIT 1")) {
        $upd->bind_param('ss', $respJson, $reference);
        $upd->execute();
        $upd->close();
    }
    show_card_and_redirect('Payment Verification Failed', '<p class="text-danger">' . htmlspecialchars($errMsg) . '</p>', 'danger', 'payments.php', 4000);
    include 'assets/inc/footer.php';
    exit;
}

// Extract useful fields from response
$data = $payload['data'];
$gateway_status = $data['status'] ?? null; 
$amount_paid = isset($data['amount']) ? ($data['amount'] / 100 - 1000) : 0; // convert kobo to naira and remove bank charges
$customer_email = $data['customer']['email'] ?? null;
$gateway_response = $data['gateway_response'] ?? null;
$paystack_reference = $data['reference'] ?? $reference;

// Metadata (sent at initialization)
$metadata = $data['metadata'] ?? [];
$meta_student_id = $metadata['student_id'] ?? null;
$meta_item = $metadata['item'] ?? null;
$meta_session = $metadata['session'] ?? null;
$meta_term = $metadata['term'] ?? null;

// Prefer logged-in student id or metadata
$student_id = $_SESSION['student_id'] ?? $meta_student_id ?? null;
$item = $meta_item ?? 'unknown';
$session_val = $meta_session ?? '';
$term_val = $meta_term ?? '';

// Determine if a payment record for this reference already exists
$exists = false;
$existing_status = null;
if ($check = $conn->prepare("SELECT status FROM student_payments WHERE reference = ? LIMIT 1")) {
    $check->bind_param('s', $paystack_reference);
    $check->execute();
    $check->store_result();
    if ($check->num_rows > 0) {
        $exists = true;
        $check->bind_result($existing_status);
        $check->fetch();
    }
    $check->close();
}

// success
if ($gateway_status === 'success') {

    if ($exists && $existing_status === 'success') {
        $msg = '<h3>Payment Already Confirmed</h3>';
        $msg .= '<p>Reference: ' . htmlspecialchars($paystack_reference) . '</p>';
        $msg .= '<p>Amount: ₦' . number_format($amount_paid, 2) . '</p>';
        show_card_and_redirect('Payment Status', $msg, 'primary', 'payment_history.php', 3500);
        include 'assets/inc/footer.php';
        exit;
    }

    // Update existing record as success
    if ($exists) {
        $updateSql = "UPDATE student_payments SET status = 'success', email = ?, amount = ?, session = ?, term = ?, gateway_response = ?, created_at = NOW() WHERE reference = ? LIMIT 1";
        if ($upd = $conn->prepare($updateSql)) {
            $respJson = json_encode($payload);
            $upd->bind_param('sdssss', $customer_email, $amount_paid, $session_val, $term_val, $respJson, $paystack_reference);
            $upd->execute();
            $upd->close();
        }
    } else {
        // Insert new record
        $insertSql = "INSERT INTO student_payments (student_id, item, reference, email, amount, session, term, status, gateway_response, created_at, paid_at) VALUES (?, ?, ?, ?, ?, ?, ?, 'success', ?, NOW(), NOW())";
        if ($ins = $conn->prepare($insertSql)) {
            $respJson = json_encode($payload);
            $ins->bind_param('ssssdssss', $student_id, $item, $paystack_reference, $customer_email, $amount_paid, $session_val, $term_val, $respJson);
            $ins->execute();
            $ins->close();
        }
    }

    // Show success card and redirect
    $msg = '<h3>Payment Successful</h3>';
    $msg .= '<p>Reference: ' . htmlspecialchars($paystack_reference) . '</p>';
    $msg .= '<p>Amount Paid: ₦' . number_format($amount_paid, 2) . '</p>';
    $msg .= '<p>Status: ' . htmlspecialchars($gateway_response) . '</p>';
    show_card_and_redirect('Payment Status', $msg, 'primary', 'payment_history.php', 3000);
    include 'assets/inc/footer.php';
    $conn->close();
    exit;
}

// Otherwise payment failed 
$errMsg = $data['gateway_response'] ?? ($payload['message'] ?? 'Payment not successful');

// Update record
$respJson = json_encode($payload);
if ($exists) {
    if ($upd = $conn->prepare("UPDATE student_payments SET status = 'failed', gateway_response = ?, paid_at = NOW() WHERE reference = ? LIMIT 1")) {
        $upd->bind_param('ss', $respJson, $paystack_reference);
        $upd->execute();
        $upd->close();
    }
} else {
    if ($ins = $conn->prepare("INSERT INTO student_payments (student_id, item, reference, email, amount, session, term, status, gateway_response, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, 'failed', ?, NOW())")) {
        $ins->bind_param('ssssdssss', $student_id, $item, $paystack_reference, $customer_email, $amount_paid, $session_val, $term_val, $respJson);
        $ins->execute();
        $ins->close();
    }
}

// Show failure
$msg = '<h3>Payment Not Successful</h3>';
$msg .= '<p>Reference: ' . htmlspecialchars($paystack_reference) . '</p>';
$msg .= '<p>Message: ' . htmlspecialchars($errMsg) . '</p>';
show_card_and_redirect('Payment Status', $msg, 'danger', 'payments.php', 4000);

$conn->close();
include 'assets/inc/footer.php';
exit;
?>
