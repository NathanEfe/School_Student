<?php
session_start();

if (!isset($_SESSION["student_id"])) {
    header("Location: login/login.php");
    exit;
}

include 'db_connect.php';

$PAYSTACK_SECRET_KEY = 'sk_test_5a9208112cff3be44b348b15a20ff7b840217960';

$ADMIN_EMAIL = 'me@gmail.com';

$student_id = $_SESSION['student_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(400);
    echo "Invalid request method.";
    exit;
}

$item = $_POST['item'] ?? '';
$amount_raw = $_POST['amount'] ?? '';
$session_selected = $_POST['session'] ?? null;
$term_selected = $_POST['term'] ?? null;

// Validate amount 
$amount = filter_var($amount_raw, FILTER_VALIDATE_FLOAT);
if ($amount === false || $amount <= 0) {
    http_response_code(400);
    echo "Invalid amount.";
    exit;
}

// Convert to kobo
$amount_in_kobo = (int) round($amount * 100) + 100000; // adding 1000 Naira for bank charges

//fetch student's email
$student_email = null;
$tryQueries = [
    "SELECT email FROM jss2_students_records WHERE student_id = ? LIMIT 1",
];

foreach ($tryQueries as $q) {
    if ($stmt = $conn->prepare($q)) {
        $stmt->bind_param('s', $student_id);
        $stmt->execute();
        $stmt->bind_result($emailFromDb);
        if ($stmt->fetch()) {
            $student_email = $emailFromDb;
            $stmt->close();
            break;
        }
        $stmt->close();
    }
}

// Go to admin email if student email does not exist
if (empty($student_email)) {
    $student_email = $ADMIN_EMAIL;
}

// Generate reference
$reference = uniqid('txn_' . $student_id . '_');

// Build callback URL dynamically (so it works on hosting or local)
$proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'];
$basePath = rtrim(dirname($_SERVER['REQUEST_URI']), '/\\');
$callback_url = $proto . '://' . $host . $basePath . '/paystack_callback.php';


$insert_sql = "INSERT INTO student_payments (student_id, item, amount, session, term, reference, status, created_at) VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())";
if ($ins = $conn->prepare($insert_sql)) {
    $ins->bind_param('ssdsss', $student_id, $item, $amount, $session_selected, $term_selected, $reference);
    if (!$ins->execute()) {
        http_response_code(500);
        echo "Failed to record payment attempt. Please try again later.";
        $ins->close();
        $conn->close();
        exit;
    }
    $ins->close();
} else {
    http_response_code(500);
    echo "Server error (db prepare failed).";
    $conn->close();
    exit;
}

// Paystack Payload
$payload = [
    'email' => $student_email,
    'amount' => $amount_in_kobo,
    'reference' => $reference,
    'callback_url' => $callback_url,
    'split_code' => "SPL_Omy5WAxXjW",

    'metadata' => [
        'student_id' => $student_id,
        'item' => $item,
        'session' => $session_selected,
        'term' => $term_selected,
    ],
];

$jsonPayload = json_encode($payload);

// --------------------  Paystack Initialize API --------------------
$ch = curl_init('https://api.paystack.co/transaction/initialize');
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonPayload);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Authorization: Bearer {$PAYSTACK_SECRET_KEY}",
    "Content-Type: application/json",
    "Cache-Control: no-cache",
]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);

$result = curl_exec($ch);

if (curl_errno($ch)) {
    // update DB record status to 'failed' with error
    $curlErr = curl_error($ch);
    $upd = $conn->prepare("UPDATE student_payments SET status = 'failed', error_message = ? WHERE reference = ? LIMIT 1");
    if ($upd) {
        $upd->bind_param('ss', $curlErr, $reference);
        $upd->execute();
        $upd->close();
    }
    curl_close($ch);
    echo "Payment initialization failed (network error): " . htmlspecialchars($curlErr);
    $conn->close();
    exit;
}

curl_close($ch);

$response = json_decode($result, true);

if (!is_array($response)) {
    $upd = $conn->prepare("UPDATE student_payments SET status = 'failed', error_message = ? WHERE reference = ? LIMIT 1");
    $msg = "Invalid response from payment gateway";
    if ($upd) {
        $upd->bind_param('ss', $msg, $reference);
        $upd->execute();
        $upd->close();
    }
    echo "Payment initialization failed: invalid response from gateway.";
    $conn->close();
    exit;
}

if (isset($response['status']) && $response['status'] === true && !empty($response['data']['authorization_url'])) {
    $authorization_url = $response['data']['authorization_url'];
    header('Location: ' . $authorization_url);
    exit;
} else {
    $errMsg = $response['message'] ?? 'Unknown error from payment gateway';
    // store the JSON response for debugging
    $respJson = json_encode($response);
    $upd = $conn->prepare("UPDATE student_payments SET status = 'failed', error_message = ?, gateway_response = ? WHERE reference = ? LIMIT 1");
    if ($upd) {
        $upd->bind_param('sss', $errMsg, $respJson, $reference);
        $upd->execute();
        $upd->close();
    }

    echo "Payment initialization failed: " . htmlspecialchars($errMsg) . "<br><pre>" . htmlspecialchars($respJson) . "</pre>";
    $conn->close();
    exit;
}
