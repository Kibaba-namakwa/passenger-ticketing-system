<?php
require __DIR__ . '/config/db.php';
require __DIR__ . '/includes/header.php';

$origin = strtoupper(trim($_GET['origin'] ?? 'KAKAMEGA'));
$destination = strtoupper(trim($_GET['destination'] ?? 'KITALE'));
$travel_date = trim($_GET['travel_date'] ?? date('Y-m-d'));
$trip_type = trim($_GET['trip_type'] ?? 'One Way');

$stmt = $pdo->prepare("
    SELECT s.*,
           (s.total_seats - COUNT(b.id)) AS available_seats
    FROM schedules s
    LEFT JOIN bookings b ON s.id = b.schedule_id AND b.status = 'Confirmed'
    WHERE s.origin = ? AND s.destination = ? AND s.travel_date = ?
    GROUP BY s.id
    ORDER BY s.departure_time ASC
");
$stmt->execute([$origin, $destination, $travel_date]);
$coaches = $stmt->fetchAll(PDO::FETCH_ASSOC);

$alternatives = [];
if (empty($coaches)) {
    $altStmt = $pdo->prepare("
        SELECT s.*,
               (s.total_seats - COUNT(b.id)) AS available_seats
        FROM schedules s
        LEFT JOIN bookings b ON s.id = b.schedule_id AND b.status = 'Confirmed'
        WHERE s.origin = ? AND s.destination = ? AND s.travel_date >= CURDATE()
        GROUP BY s.id
        ORDER BY s.travel_date ASC, s.departure_time ASC
        LIMIT 6
    ");
    $altStmt->execute([$origin, $destination]);
    $alternatives = $altStmt->fetchAll(PDO::FETCH_ASSOC);
}

$otherRoutes = [];
if (empty($coaches) && empty($alternatives)) {
    $otherStmt = $pdo->query("
        SELECT s.*,
               (s.total_seats - COUNT(b.id)) AS available_seats
        FROM schedules s
        LEFT JOIN bookings b ON s.id = b.schedule_id AND b.status = 'Confirmed'
        WHERE s.travel_date >= CURDATE()
        GROUP BY s.id
        ORDER BY s.travel_date ASC, s.departure_time ASC
        LIMIT 6
    ");
    $otherRoutes = $otherStmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<main class="container">
    <p><a href="index.php">&larr; Modify Search</a></p>
    <h2 class="section-title"><?= htmlspecialchars($origin) ?> &rarr; <?= htmlspecialchars($destination) ?></h2>
    <p class="section-sub">Travel Date: <strong><?= htmlspecialchars($travel_date) ?></strong> | Trip: <?= htmlspecialchars($trip_type) ?></p>

    <?php if (!empty($coaches)): ?>
        <?php foreach ($coaches as $coach): ?>
            <div class="card coach-row">
                <div>
                    <strong><?= htmlspecialchars($coach['coach_name']) ?></strong>
                    <span class="badge-class"><?= htmlspecialchars($coach['coach_class']) ?></span><br>
                    <small>Departure: <?= htmlspecialchars($coach['departure_time']) ?> | Available Seats: <strong><?= (int)$coach['available_seats'] ?></strong> / <?= (int)$coach['total_seats'] ?></small>
                </div>
                <div style="display:flex; align-items:center; gap:16px;">
                    <span class="fare-tag">KES <?= number_format((float)$coach['fare'], 0) ?></span>
                    <?php if ((int)$coach['available_seats'] > 0): ?>
                        <a href="select_seat.php?schedule_id=<?= (int)$coach['id'] ?>&trip_type=<?= urlencode($trip_type) ?>" class="btn-primary">Choose Seat</a>
                    <?php else: ?>
                        <span>Sold Out</span>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="card">
            <p>No coaches scheduled for <strong><?= htmlspecialchars($travel_date) ?></strong> on <strong><?= htmlspecialchars($origin) ?> &rarr; <?= htmlspecialchars($destination) ?></strong>.</p>
            <?php if (!empty($alternatives)): ?>
                <p style="margin-bottom:0;">Showing the next available departures on this route:</p>
            <?php elseif (!empty($otherRoutes)): ?>
                <p style="margin-bottom:0;">Showing other active departures currently open for booking:</p>
            <?php else: ?>
                <p><a href="index.php" class="btn-primary">Back to Home</a></p>
            <?php endif; ?>
        </div>

        <?php foreach ($alternatives as $coach): ?>
            <div class="card coach-row">
                <div>
                    <strong><?= htmlspecialchars($coach['coach_name']) ?></strong>
                    <span class="badge-class"><?= htmlspecialchars($coach['coach_class']) ?></span><br>
                    <small>Date: <strong><?= htmlspecialchars($coach['travel_date']) ?></strong> | Departure: <?= htmlspecialchars($coach['departure_time']) ?> | Available Seats: <strong><?= (int)$coach['available_seats'] ?></strong> / <?= (int)$coach['total_seats'] ?></small>
                </div>
                <div style="display:flex; align-items:center; gap:16px;">
                    <span class="fare-tag">KES <?= number_format((float)$coach['fare'], 0) ?></span>
                    <?php if ((int)$coach['available_seats'] > 0): ?>
                        <a href="select_seat.php?schedule_id=<?= (int)$coach['id'] ?>&trip_type=<?= urlencode($trip_type) ?>" class="btn-primary">Choose Seat</a>
                    <?php else: ?>
                        <span>Sold Out</span>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>

        <?php foreach ($otherRoutes as $coach): ?>
            <div class="card coach-row">
                <div>
                    <strong><?= htmlspecialchars($coach['origin']) ?> &rarr; <?= htmlspecialchars($coach['destination']) ?></strong>
                    <span class="badge-class"><?= htmlspecialchars($coach['coach_class']) ?></span><br>
                    <small><?= htmlspecialchars($coach['coach_name']) ?> | Date: <strong><?= htmlspecialchars($coach['travel_date']) ?></strong> | Departure: <?= htmlspecialchars($coach['departure_time']) ?> | Seats: <strong><?= (int)$coach['available_seats'] ?></strong> / <?= (int)$coach['total_seats'] ?></small>
                </div>
                <div style="display:flex; align-items:center; gap:16px;">
                    <span class="fare-tag">KES <?= number_format((float)$coach['fare'], 0) ?></span>
                    <?php if ((int)$coach['available_seats'] > 0): ?>
                        <a href="select_seat.php?schedule_id=<?= (int)$coach['id'] ?>&trip_type=<?= urlencode($trip_type) ?>" class="btn-primary">Choose Seat</a>
                    <?php else: ?>
                        <span>Sold Out</span>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</main>
</body>
</html>
