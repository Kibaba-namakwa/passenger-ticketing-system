<?php
require __DIR__ . '/config/db.php';
require __DIR__ . '/includes/header.php';

$query = trim($_GET['ticket_code'] ?? '');
$ticket = null;

if ($query !== '') {
    $stmt = $pdo->prepare("
        SELECT b.*, s.coach_name, s.coach_class, s.origin, s.destination, s.travel_date, s.departure_time, s.fare
        FROM bookings b
        JOIN schedules s ON b.schedule_id = s.id
        WHERE b.ticket_code = ? OR b.passenger_phone = ?
        ORDER BY b.created_at DESC
        LIMIT 1
    ");
    $stmt->execute([$query, $query]);
    $ticket = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>

<main class="container">
    <div class="no-print">
        <h2 class="section-title">Print / Retrieve Ticket</h2>
        <p class="section-sub">Enter your Ticket Code (e.g., SWC-2026-12345) or Phone Number</p>

        <div class="card">
            <form action="print_ticket.php" method="GET" style="display:flex; gap:10px; flex-wrap:wrap;">
                <input type="text" name="ticket_code" value="<?= htmlspecialchars($query) ?>" placeholder="Ticket Code or Phone Number" style="padding:10px; border:1px solid #cbd5e1; border-radius:8px; min-width:260px;" required>
                <button type="submit" class="btn-primary">Find Ticket</button>
            </form>
        </div>
    </div>

    <?php if ($query !== '' && !$ticket): ?>
        <div class="alert-error">No ticket found matching "<?= htmlspecialchars($query) ?>".</div>
    <?php elseif ($ticket): ?>
        <div class="card" style="border-left: 6px solid #ea580c;">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap;">
                <div>
                    <small style="color:#64748b;">OFFICIAL E-TICKET</small>
                    <h2 style="margin:2px 0;"><?= htmlspecialchars($ticket['ticket_code']) ?></h2>
                </div>
                <span class="badge-class"><?= htmlspecialchars($ticket['status']) ?></span>
            </div>
            <hr style="border:none; border-top:1px dashed #cbd5e1; margin:14px 0;">
            <table>
                <tr>
                    <th>Passenger</th>
                    <td><?= htmlspecialchars($ticket['passenger_name']) ?> (<?= htmlspecialchars($ticket['passenger_phone']) ?>)</td>
                    <th>Seat No.</th>
                    <td><strong>#<?= (int)$ticket['seat_number'] ?></strong> (<?= htmlspecialchars($ticket['coach_class']) ?>)</td>
                </tr>
                <tr>
                    <th>Route</th>
                    <td><?= htmlspecialchars($ticket['origin']) ?> &rarr; <?= htmlspecialchars($ticket['destination']) ?></td>
                    <th>Trip Type</th>
                    <td><?= htmlspecialchars($ticket['trip_type']) ?></td>
                </tr>
                <tr>
                    <th>Coach</th>
                    <td><?= htmlspecialchars($ticket['coach_name']) ?></td>
                    <th>Departure</th>
                    <td><?= htmlspecialchars($ticket['travel_date']) ?> at <?= htmlspecialchars($ticket['departure_time']) ?></td>
                </tr>
                <tr>
                    <th>Payment</th>
                    <td>
                        <?= htmlspecialchars($ticket['payment_method']) ?>
                        <?php if (!empty($ticket['mpesa_code'])): ?>
                            <br><small>Ref: <strong><?= htmlspecialchars($ticket['mpesa_code']) ?></strong></small>
                        <?php endif; ?>
                    </td>
                    <th>Fare Paid</th>
                    <td><strong>KES <?= number_format((float)$ticket['fare'], 2) ?></strong></td>
                </tr>
            </table>

            <div class="no-print" style="margin-top:16px; display:flex; gap:12px; align-items:center; flex-wrap:wrap;">
                <button onclick="window.print()" class="btn-primary">Print Ticket</button>
                <?php if (!empty($ticket['receipt_path'])): ?>
                    <a href="<?= htmlspecialchars($ticket['receipt_path']) ?>" target="_blank" style="color:#ea580c; font-weight:600;">View Uploaded M-Pesa Receipt</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</main>
</body>
</html>
