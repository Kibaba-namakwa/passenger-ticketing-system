<?php
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

$schedule_id = filter_input(INPUT_POST, 'schedule_id', FILTER_VALIDATE_INT);
$seat_number = filter_input(INPUT_POST, 'seat_number', FILTER_VALIDATE_INT);
$passenger_name = trim($_POST['passenger_name'] ?? '');
$passenger_phone = trim($_POST['passenger_phone'] ?? '');
$trip_type = ($_POST['trip_type'] ?? 'One Way') === 'Round Trip' ? 'Round Trip' : 'One Way';
$payment_method = trim($_POST['payment_method'] ?? 'Lipa na M-Pesa');
$mpesa_code = strtoupper(trim($_POST['mpesa_code'] ?? ''));

if (!$schedule_id || !$seat_number || $passenger_name === '' || $passenger_phone === '') {
    die("Please complete all passenger and seat details.");
}

if ($payment_method === 'Lipa na M-Pesa' && $mpesa_code === '') {
    die("Please enter your M-Pesa Transaction Code.");
}

// Handle optional M-Pesa receipt upload
$receipt_path = null;
if (isset($_FILES['mpesa_receipt']) && $_FILES['mpesa_receipt']['error'] === UPLOAD_ERR_OK) {
    $allowedExt = ['jpg', 'jpeg', 'png', 'pdf'];
    $origName = $_FILES['mpesa_receipt']['name'];
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

    if (!in_array($ext, $allowedExt, true)) {
        die("Invalid receipt file type. Only JPG, PNG, or PDF files are allowed.");
    }

    if ($_FILES['mpesa_receipt']['size'] > 3 * 1024 * 1024) {
        die("Receipt file is too large (max 3MB).");
    }

    $uploadDir = __DIR__ . '/uploads/receipts/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $safeFilename = 'receipt_' . time() . '_' . random_int(1000, 9999) . '.' . $ext;
    if (move_uploaded_file($_FILES['mpesa_receipt']['tmp_name'], $uploadDir . $safeFilename)) {
        $receipt_path = 'uploads/receipts/' . $safeFilename;
    }
}

// Verify seat is still free
$check = $pdo->prepare("SELECT id FROM bookings WHERE schedule_id = ? AND seat_number = ? AND status = 'Confirmed'");
$check->execute([$schedule_id, $seat_number]);
if ($check->fetch()) {
    die("Sorry, that seat was just booked by another passenger. Please go back and pick another seat.");
}

$ticket_code = "SWC-" . date('Y') . "-" . random_int(10000, 99999);

$insert = $pdo->prepare("
    INSERT INTO bookings (ticket_code, schedule_id, user_id, passenger_name, passenger_phone, seat_number, trip_type, payment_method, mpesa_code, receipt_path, status)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Confirmed')
");
$insert->execute([
    $ticket_code,
    $schedule_id,
    $userId,
    $passenger_name,
    $passenger_phone,
    $seat_number,
    $trip_type,
    $payment_method,
    $mpesa_code !== '' ? $mpesa_code : null,
    $receipt_path
]);

header("Location: print_ticket.php?ticket_code=" . urlencode($ticket_code));
exit;
