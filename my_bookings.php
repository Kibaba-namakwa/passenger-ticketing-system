<?php
require __DIR__ . '/includes/auth.php';
requireLogin();
require __DIR__ . '/config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_id'])) {
    $cancelId = filter_input(INPUT_POST, 'cancel_id', FILTER_VALIDATE_INT);
    if ($cancelId) {
        $upd = $pdo->prepare("UPDATE bookings SET status = 'Cancelled' WHERE id = ? AND user_id = ?");
        $upd->execute([$cancelId, $userId]);
    }
}

$stmt = $pdo->prepare("
    SELECT b.*, s.coach_name, s.origin, s.destination, s.travel_date, s.departure_time, s.fare
    FROM bookings b
    JOIN schedules s ON b.schedule_id = s.id
    WHERE b.user_id = ?
    ORDER BY b.created_at DESC
");
$stmt->execute([$userId]);
$myBookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

require __DIR__ . '/includes/header.php';
?>

<main class="container">
    <h2 class="section-title">My Bookings</h2>
    <p class="section-sub">View, print, or cancel your reserved coach tickets</p>

    <?php if (empty($myBookings)): ?>
        <div class="card">
            <p>You haven't booked any tickets while logged in yet.</p>
            <a href="index.php" class="btn-primary">Search Coaches</a>
        </div>
    <?php else: ?>
        <table>
            <tr>
                <th>Ticket Code</th>
                <th>Route</th>
                <th>Travel Date</th>
                <th>Seat</th>
                <th>M-Pesa Ref</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
            <?php foreach ($myBookings as $b): ?>
            <tr>
                <td><strong><?= htmlspecialchars($b['ticket_code']) ?></strong></td>
                <td><?= htmlspecialchars($b['origin']) ?> &rarr; <?= htmlspecialchars($b['destination']) ?></td>
                <td><?= htmlspecialchars($b['travel_date']) ?> (<?= htmlspecialchars($b['departure_time']) ?>)</td>
                <td>#<?= (int)$b['seat_number'] ?></td>
                <td><?= htmlspecialchars($b['mpesa_code'] ?? '—') ?></td>
                <td><?= htmlspecialchars($b['status']) ?></td>
                <td>
                    <a href="print_ticket.php?ticket_code=<?= urlencode($b['ticket_code']) ?>">View/Print</a>
                    <?php if ($b['status'] === 'Confirmed'): ?>
                        <form method="POST" style="display:inline; margin-left:8px;">
                            <input type="hidden" name="cancel_id" value="<?= (int)$b['id'] ?>">
                            <button type="submit" class="btn-danger" onclick="return confirm('Cancel this ticket?');">Cancel</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</main>
</body>
</html>
