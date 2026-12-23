<?php
require __DIR__ . '/config/db.php';
require __DIR__ . '/includes/header.php';

$schedule_id = filter_input(INPUT_GET, 'schedule_id', FILTER_VALIDATE_INT);
$trip_type = $_GET['trip_type'] ?? 'One Way';

if (!$schedule_id) {
    header("Location: index.php");
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM schedules WHERE id = ?");
$stmt->execute([$schedule_id]);
$schedule = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$schedule) {
    die("Coach schedule not found.");
}

$bookedStmt = $pdo->prepare("SELECT seat_number FROM bookings WHERE schedule_id = ? AND status = 'Confirmed'");
$bookedStmt->execute([$schedule_id]);
$bookedSeats = $bookedStmt->fetchAll(PDO::FETCH_COLUMN);
$bookedSeats = array_map('intval', $bookedSeats);
?>

<main class="container">
    <p><a href="index.php">&larr; Back to Home</a></p>
    <h2 class="section-title">Select Your Seat</h2>
    <p class="section-sub">
        <?= htmlspecialchars($schedule['coach_name']) ?> (<?= htmlspecialchars($schedule['coach_class']) ?>) &bull;
        <?= htmlspecialchars($schedule['origin']) ?> &rarr; <?= htmlspecialchars($schedule['destination']) ?> &bull;
        <?= htmlspecialchars($schedule['travel_date']) ?> at <?= htmlspecialchars($schedule['departure_time']) ?>
    </p>

    <div class="card">
        <form action="book_ticket.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="schedule_id" value="<?= (int)$schedule['id'] ?>">
            <input type="hidden" name="trip_type" value="<?= htmlspecialchars($trip_type) ?>">

            <label><strong>1. Pick an Available Seat (Green = Selected, Grey = Booked):</strong></label>
            <div class="seat-grid">
                <?php for ($s = 1; $s <= (int)$schedule['total_seats']; $s++): ?>
                    <?php if (in_array($s, $bookedSeats, true)): ?>
                        <div class="seat-booked" title="Already Booked"><?= $s ?></div>
                    <?php else: ?>
                        <label class="seat-item">
                            <input type="radio" name="seat_number" value="<?= $s ?>" required>
                            <span class="seat-box"><?= $s ?></span>
                        </label>
                    <?php endif; ?>
                <?php endfor; ?>
            </div>

            <div class="form-group">
                <label>2. Passenger Full Name:</label>
                <input type="text" name="passenger_name" value="<?= htmlspecialchars($userName) ?>" required>
            </div>

            <div class="form-group">
                <label>3. Passenger Phone (M-Pesa / SMS Ticket):</label>
                <input type="text" name="passenger_phone" value="<?= htmlspecialchars($userPhone) ?>" placeholder="e.g. 0712345678" required>
            </div>

            <div class="form-group">
                <label>4. Payment Method:</label>
                <select name="payment_method" id="payment_method">
                    <option value="Lipa na M-Pesa">Lipa na M-Pesa</option>
                    <option value="Card / Bank">Card / Bank</option>
                    <option value="Cash at Terminal">Cash at Terminal</option>
                </select>
            </div>

            <div class="mpesa-box" id="mpesaSection">
                <h4>Lipa na M-Pesa Instructions</h4>
                <p>1. Go to <strong>M-Pesa &rarr; Lipa na M-Pesa &rarr; Paybill</strong></p>
                <p>2. Business No: <strong>400200</strong> | Account No: <strong>SWIFTCOACH</strong></p>
                <p>3. Amount: <strong>KES <?= number_format((float)$schedule['fare'], 2) ?></strong></p>

                <div class="form-group" style="margin-top:12px;">
                    <label>M-Pesa Transaction Code *</label>
                    <input type="text" name="mpesa_code" id="mpesa_code" placeholder="e.g. QGH7X92KLP" maxlength="20" style="text-transform:uppercase;">
                </div>

                <div class="form-group" style="margin-bottom:0;">
                    <label>Upload M-Pesa Receipt / Screenshot (Optional - JPG, PNG, PDF)</label>
                    <input type="file" name="mpesa_receipt" accept=".jpg,.jpeg,.png,.pdf">
                </div>
            </div>

            <p><strong>Total Fare: KES <?= number_format((float)$schedule['fare'], 2) ?></strong></p>
            <button type="submit" class="btn-primary">Confirm &amp; Generate Ticket</button>
        </form>
    </div>
</main>

<script src="js/script.js"></script>
</body>
</html>
