<?php
require __DIR__ . '/config/db.php';
require __DIR__ . '/includes/header.php';

$cities = ['KAKAMEGA', 'KITALE', 'MARIAKANI', 'NAIROBI', 'MOMBASA', 'KISUMU', 'ELDORET'];
$upcoming = $pdo->query("
    SELECT s.*, (s.total_seats - COUNT(b.id)) AS available_seats
    FROM schedules s
    LEFT JOIN bookings b ON s.id = b.schedule_id AND b.status = 'Confirmed'
    WHERE s.travel_date >= CURDATE()
    GROUP BY s.id
    ORDER BY s.travel_date ASC, s.departure_time ASC
    LIMIT 6
")->fetchAll(PDO::FETCH_ASSOC);
?>

<section class="hero">
    <h1>Book Your Next Coach Ticket</h1>
    <p>Fast, comfortable intercity travel with instant seat selection &amp; M-Pesa checkout</p>
</section>

<div class="search-wrapper">
    <div class="search-card">
        <form action="search_coach.php" method="GET" id="coachSearchForm">
            <div class="trip-options">
                <label><input type="radio" name="trip_type" value="One Way" checked> One Way</label>
                <label><input type="radio" name="trip_type" value="Round Trip"> Round Trip</label>
            </div>

            <div class="search-grid">
                <div class="field-box">
                    <label>From</label>
                    <select name="origin" id="origin" required>
                        <?php foreach ($cities as $city): ?>
                            <option value="<?= $city ?>" <?= $city === 'KAKAMEGA' ? 'selected' : '' ?>><?= $city ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field-box">
                    <label>To</label>
                    <select name="destination" id="destination" required>
                        <?php foreach ($cities as $city): ?>
                            <option value="<?= $city ?>" <?= $city === 'KITALE' ? 'selected' : '' ?>><?= $city ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field-box">
                    <label>
                        <span>Travel Date</span>
                        <span class="quick-dates">
                            <span id="setToday">Today</span>
                            <span id="setTomorrow">Tom</span>
                        </span>
                    </label>
                    <input type="date" name="travel_date" id="travel_date" value="<?= date('Y-m-d') ?>" required>
                </div>

                <button type="submit" class="btn-search">SEARCH COACH</button>
            </div>
        </form>
    </div>
</div>

<main class="container">
    <section id="amenities">
        <h2 class="section-title">Amenities</h2>
        <p class="section-sub">Recognized and trusted across Kenya</p>

        <div class="amenities-grid">
            <div class="amenity-card">
                <div class="amenity-badge mpesa">LIPA NA M-PESA</div>
                <div>Lipa na M-Pesa</div>
            </div>
            <div class="amenity-card">
                <div class="amenity-badge">Power Outlets</div>
                <div>Charging Ports</div>
            </div>
            <div class="amenity-card">
                <div class="amenity-badge">Extra Legroom</div>
                <div>Reclining Seats</div>
            </div>
            <div class="amenity-card">
                <div class="amenity-badge">VIP Seating</div>
                <div>Executive Coach</div>
            </div>
        </div>
    </section>

    <section>
        <h2 class="section-title">Featured Departures</h2>
        <p class="section-sub">Quick-pick a scheduled route below</p>
        <?php foreach ($upcoming as $row): ?>
            <div class="card coach-row">
                <div>
                    <strong><?= htmlspecialchars($row['origin']) ?> &rarr; <?= htmlspecialchars($row['destination']) ?></strong>
                    <span class="badge-class"><?= htmlspecialchars($row['coach_class']) ?></span><br>
                    <small><?= htmlspecialchars($row['coach_name']) ?> | Date: <?= htmlspecialchars($row['travel_date']) ?> | Departs: <?= htmlspecialchars($row['departure_time']) ?> | Seats Left: <strong><?= (int)$row['available_seats'] ?></strong></small>
                </div>
                <div style="display:flex; align-items:center; gap:16px;">
                    <span class="fare-tag">KES <?= number_format((float)$row['fare'], 0) ?></span>
                    <?php if ((int)$row['available_seats'] > 0): ?>
                        <a href="select_seat.php?schedule_id=<?= (int)$row['id'] ?>" class="btn-primary">Select Seat</a>
                    <?php else: ?>
                        <span>Sold Out</span>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </section>
</main>

<script src="js/script.js"></script>
</body>
</html>
