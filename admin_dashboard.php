<?php
require __DIR__ . '/includes/auth.php';
requireAdmin();
require __DIR__ . '/config/db.php';

$cities = ['KAKAMEGA', 'KITALE', 'MARIAKANI', 'NAIROBI', 'MOMBASA', 'KISUMU', 'ELDORET'];
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_schedule') {
        $coach_name = trim($_POST['coach_name'] ?? '');
        $coach_class = ($_POST['coach_class'] ?? 'Standard') === 'VIP' ? 'VIP' : 'Standard';
        $origin = strtoupper(trim($_POST['origin'] ?? ''));
        $destination = strtoupper(trim($_POST['destination'] ?? ''));
        $travel_date = trim($_POST['travel_date'] ?? '');
        $departure_time = trim($_POST['departure_time'] ?? '');
        $fare = filter_input(INPUT_POST, 'fare', FILTER_VALIDATE_FLOAT);
        $total_seats = filter_input(INPUT_POST, 'total_seats', FILTER_VALIDATE_INT) ?: 32;

        if ($coach_name === '' || $origin === '' || $destination === '' || $travel_date === '' || $departure_time === '' || !$fare || $fare <= 0) {
            $error = "Please fill all schedule fields with a valid fare.";
        } elseif ($origin === $destination) {
            $error = "Origin and destination cannot be the same town.";
        } elseif ($total_seats < 1 || $total_seats > 80) {
            $error = "Total seats must be between 1 and 80.";
        } else {
            $ins = $pdo->prepare("
                INSERT INTO schedules (coach_name, coach_class, origin, destination, travel_date, departure_time, fare, total_seats)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $ins->execute([
                $coach_name,
                $coach_class,
                $origin,
                $destination,
                $travel_date,
                $departure_time,
                $fare,
                $total_seats
            ]);
            $success = "New coach schedule added successfully.";
        }
    } elseif ($action === 'delete_schedule') {
        $scheduleId = filter_input(INPUT_POST, 'schedule_id', FILTER_VALIDATE_INT);
        if ($scheduleId) {
            $del = $pdo->prepare("DELETE FROM schedules WHERE id = ?");
            $del->execute([$scheduleId]);
            $success = "Schedule removed.";
        }
    } elseif ($action === 'update_booking_status') {
        $bookingId = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);
        $newStatus = $_POST['status'] ?? '';

        if ($bookingId && in_array($newStatus, ['Confirmed', 'Cancelled'], true)) {
            if ($newStatus === 'Confirmed') {
                $bStmt = $pdo->prepare("SELECT schedule_id, seat_number FROM bookings WHERE id = ?");
                $bStmt->execute([$bookingId]);
                $bRow = $bStmt->fetch(PDO::FETCH_ASSOC);

                if ($bRow) {
                    $conflict = $pdo->prepare("
                        SELECT id FROM bookings
                        WHERE schedule_id = ? AND seat_number = ? AND status = 'Confirmed' AND id != ?
                    ");
                    $conflict->execute([$bRow['schedule_id'], $bRow['seat_number'], $bookingId]);
                    if ($conflict->fetch()) {
                        $error = "Cannot confirm: Seat #{$bRow['seat_number']} is already confirmed for another passenger on this schedule.";
                    }
                }
            }

            if ($error === '') {
                $upd = $pdo->prepare("UPDATE bookings SET status = ? WHERE id = ?");
                $upd->execute([$newStatus, $bookingId]);
                $success = "Booking #{$bookingId} marked as {$newStatus}.";
            }
        }
    }
}

$stats = $pdo->query("
    SELECT
        (SELECT COUNT(*) FROM schedules) AS total_schedules,
        (SELECT COUNT(*) FROM bookings WHERE status = 'Confirmed') AS confirmed_bookings,
        (SELECT COUNT(*) FROM bookings WHERE status = 'Cancelled') AS cancelled_bookings,
        (SELECT COALESCE(SUM(s.fare), 0)
         FROM bookings b
         JOIN schedules s ON b.schedule_id = s.id
         WHERE b.status = 'Confirmed') AS confirmed_revenue,
        (SELECT COUNT(*) FROM contact_messages) AS total_messages
")->fetch(PDO::FETCH_ASSOC);

$schedules = $pdo->query("
    SELECT s.*,
           COUNT(b.id) AS confirmed_count
    FROM schedules s
    LEFT JOIN bookings b ON s.id = b.schedule_id AND b.status = 'Confirmed'
    GROUP BY s.id
    ORDER BY s.travel_date ASC, s.departure_time ASC
")->fetchAll(PDO::FETCH_ASSOC);

$bookings = $pdo->query("
    SELECT b.*,
           s.coach_name, s.coach_class, s.origin, s.destination, s.travel_date, s.departure_time, s.fare
    FROM bookings b
    JOIN schedules s ON b.schedule_id = s.id
    ORDER BY b.created_at DESC
    LIMIT 100
")->fetchAll(PDO::FETCH_ASSOC);

$messages = $pdo->query("
    SELECT * FROM contact_messages
    ORDER BY created_at DESC
    LIMIT 50
")->fetchAll(PDO::FETCH_ASSOC);

require __DIR__ . '/includes/header.php';
?>

<section class="hero" style="padding: 40px 20px;">
    <h1>Admin Control Dashboard</h1>
    <p>Manage coach schedules, verify M-Pesa bookings, monitor routes, and review passenger messages</p>
</section>

<main class="container">
    <?php if ($error !== ''): ?><div class="alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($success !== ''): ?><div class="alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

    <div class="amenities-grid" style="margin-bottom: 24px;">
        <div class="amenity-card">
            <div class="amenity-badge">CONFIRMED TICKETS</div>
            <div class="fare-tag"><?= (int)($stats['confirmed_bookings'] ?? 0) ?></div>
            <small style="color:#64748b;">Cancelled: <?= (int)($stats['cancelled_bookings'] ?? 0) ?></small>
        </div>
        <div class="amenity-card">
            <div class="amenity-badge mpesa">CONFIRMED REVENUE</div>
            <div class="fare-tag">KES <?= number_format((float)($stats['confirmed_revenue'] ?? 0), 0) ?></div>
            <small style="color:#64748b;">Based on active bookings</small>
        </div>
        <div class="amenity-card">
            <div class="amenity-badge">ACTIVE SCHEDULES</div>
            <div class="fare-tag"><?= (int)($stats['total_schedules'] ?? 0) ?></div>
            <small style="color:#64748b;">Across all routes</small>
        </div>
        <div class="amenity-card">
            <div class="amenity-badge">SUPPORT MESSAGES</div>
            <div class="fare-tag"><?= (int)($stats['total_messages'] ?? 0) ?></div>
            <small style="color:#64748b;">From Contact Us form</small>
        </div>
    </div>

    <div class="card">
        <h2 class="section-title">Add New Coach Schedule</h2>
        <p class="section-sub">Create departures including routes to or from KITALE</p>

        <form method="POST">
            <input type="hidden" name="action" value="add_schedule">
            <div class="two-col">
                <div class="form-group">
                    <label>Coach Name *</label>
                    <input type="text" name="coach_name" placeholder="e.g. SwiftCoach Kitale Express" required>
                </div>

                <div class="form-group">
                    <label>Coach Class *</label>
                    <select name="coach_class">
                        <option value="Standard">Standard</option>
                        <option value="VIP">VIP</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Origin Town *</label>
                    <select name="origin" required>
                        <?php foreach ($cities as $city): ?>
                            <option value="<?= $city ?>" <?= $city === 'KAKAMEGA' ? 'selected' : '' ?>><?= $city ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Destination Town *</label>
                    <select name="destination" required>
                        <?php foreach ($cities as $city): ?>
                            <option value="<?= $city ?>" <?= $city === 'KITALE' ? 'selected' : '' ?>><?= $city ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Travel Date *</label>
                    <input type="date" name="travel_date" value="<?= date('Y-m-d') ?>" required>
                </div>

                <div class="form-group">
                    <label>Departure Time *</label>
                    <input type="text" name="departure_time" placeholder="e.g. 08:30 AM or 08:00 PM" required>
                </div>

                <div class="form-group">
                    <label>Fare (KES) *</label>
                    <input type="number" step="0.01" min="1" name="fare" placeholder="1800" required>
                </div>

                <div class="form-group">
                    <label>Total Seats *</label>
                    <input type="number" min="1" max="80" name="total_seats" value="32" required>
                </div>
            </div>

            <button type="submit" class="btn-primary">Publish Schedule</button>
        </form>
    </div>

    <div class="card">
        <h2 class="section-title">Scheduled Coaches</h2>
        <p class="section-sub">Monitor seat occupancy and remove outdated departures</p>
        <div style="overflow-x:auto;">
            <table>
                <tr>
                    <th>ID</th>
                    <th>Coach</th>
                    <th>Class</th>
                    <th>Route</th>
                    <th>Date &amp; Time</th>
                    <th>Fare</th>
                    <th>Seats Booked</th>
                    <th>Action</th>
                </tr>
                <?php foreach ($schedules as $s): ?>
                <tr>
                    <td>#<?= (int)$s['id'] ?></td>
                    <td><strong><?= htmlspecialchars($s['coach_name']) ?></strong></td>
                    <td><span class="badge-class"><?= htmlspecialchars($s['coach_class']) ?></span></td>
                    <td><?= htmlspecialchars($s['origin']) ?> &rarr; <?= htmlspecialchars($s['destination']) ?></td>
                    <td><?= htmlspecialchars($s['travel_date']) ?> (<?= htmlspecialchars($s['departure_time']) ?>)</td>
                    <td>KES <?= number_format((float)$s['fare'], 0) ?></td>
                    <td><?= (int)$s['confirmed_count'] ?> / <?= (int)$s['total_seats'] ?></td>
                    <td>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="action" value="delete_schedule">
                            <input type="hidden" name="schedule_id" value="<?= (int)$s['id'] ?>">
                            <button type="submit" class="btn-danger" onclick="return confirm('Delete this schedule and its bookings?');">Delete</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </div>

    <div class="card">
        <h2 class="section-title">Passenger Bookings &amp; M-Pesa Verification</h2>
        <p class="section-sub">Inspect M-Pesa codes, view uploaded receipts, and confirm or cancel tickets</p>
        <div style="overflow-x:auto;">
            <table>
                <tr>
                    <th>Ticket</th>
                    <th>Passenger</th>
                    <th>Route &amp; Date</th>
                    <th>Seat</th>
                    <th>Payment / M-Pesa</th>
                    <th>Receipt</th>
                    <th>Status</th>
                    <th>Manage</th>
                </tr>
                <?php foreach ($bookings as $b): ?>
                <tr>
                    <td>
                        <strong><?= htmlspecialchars($b['ticket_code']) ?></strong><br>
                        <small><a href="print_ticket.php?ticket_code=<?= urlencode($b['ticket_code']) ?>">Print View</a></small>
                    </td>
                    <td>
                        <?= htmlspecialchars($b['passenger_name']) ?><br>
                        <small><?= htmlspecialchars($b['passenger_phone']) ?></small>
                    </td>
                    <td>
                        <?= htmlspecialchars($b['origin']) ?> &rarr; <?= htmlspecialchars($b['destination']) ?><br>
                        <small><?= htmlspecialchars($b['travel_date']) ?> (<?= htmlspecialchars($b['departure_time']) ?>)</small>
                    </td>
                    <td><strong>#<?= (int)$b['seat_number'] ?></strong></td>
                    <td>
                        <?= htmlspecialchars($b['payment_method']) ?><br>
                        <small>Code: <strong><?= htmlspecialchars($b['mpesa_code'] ?? '—') ?></strong></small>
                    </td>
                    <td>
                        <?php if (!empty($b['receipt_path'])): ?>
                            <a href="<?= htmlspecialchars($b['receipt_path']) ?>" target="_blank">View Receipt</a>
                        <?php else: ?>
                            <span>—</span>
                        <?php endif; ?>
                    </td>
                    <td><span class="badge-class"><?= htmlspecialchars($b['status']) ?></span></td>
                    <td>
                        <form method="POST" style="display:flex; gap:6px; align-items:center;">
                            <input type="hidden" name="action" value="update_booking_status">
                            <input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
                            <?php if ($b['status'] !== 'Confirmed'): ?>
                                <button type="submit" name="status" value="Confirmed" class="btn-primary" style="padding:6px 12px; font-size:0.85rem;">Confirm</button>
                            <?php endif; ?>
                            <?php if ($b['status'] !== 'Cancelled'): ?>
                                <button type="submit" name="status" value="Cancelled" class="btn-danger">Cancel</button>
                            <?php endif; ?>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </div>

    <div class="card">
        <h2 class="section-title">Passenger Contact Messages</h2>
        <p class="section-sub">Recent inquiries submitted via Contact Us</p>
        <?php if (empty($messages)): ?>
            <p>No messages yet.</p>
        <?php else: ?>
            <div style="overflow-x:auto;">
                <table>
                    <tr>
                        <th>Sender</th>
                        <th>Subject</th>
                        <th>Message</th>
                        <th>Received</th>
                    </tr>
                    <?php foreach ($messages as $m): ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars($m['sender_name']) ?></strong><br>
                            <small><?= htmlspecialchars($m['sender_email']) ?><?= !empty($m['sender_phone']) ? ' | ' . htmlspecialchars($m['sender_phone']) : '' ?></small>
                        </td>
                        <td><?= htmlspecialchars($m['subject']) ?></td>
                        <td><?= nl2br(htmlspecialchars($m['message'])) ?></td>
                        <td><small><?= htmlspecialchars($m['created_at']) ?></small></td>
                    </tr>
                    <?php endforeach; ?>
                </table>
            </div>
        <?php endif; ?>
    </div>
</main>
</body>
</html>
