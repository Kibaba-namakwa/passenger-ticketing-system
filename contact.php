<?php
require __DIR__ . '/config/db.php';
require __DIR__ . '/includes/header.php';

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sender_name = trim($_POST['sender_name'] ?? '');
    $sender_email = trim($_POST['sender_email'] ?? '');
    $sender_phone = trim($_POST['sender_phone'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if ($sender_name === '' || !filter_var($sender_email, FILTER_VALIDATE_EMAIL) || $subject === '' || $message === '') {
        $error = "Please complete all required fields with a valid email address.";
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO contact_messages (sender_name, sender_email, sender_phone, subject, message)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([$sender_name, $sender_email, $sender_phone, $subject, $message]);
        $success = "Thank you! Your message has been received. Our support team will get back to you shortly.";
    }
}
?>

<section class="hero" style="padding: 48px 20px;">
    <h1>Contact Us</h1>
    <p>Need help with a ticket, luggage inquiry, or group booking? Reach out to our team</p>
</section>

<main class="container">
    <?php if ($error !== ''): ?><div class="alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($success !== ''): ?><div class="alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

    <div class="two-col">
        <div class="card">
            <h3>Send Us a Message</h3>
            <form method="POST">
                <div class="form-group">
                    <label>Full Name *</label>
                    <input type="text" name="sender_name" value="<?= htmlspecialchars($userName) ?>" required>
                </div>

                <div class="form-group">
                    <label>Email Address *</label>
                    <input type="email" name="sender_email" required>
                </div>

                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="text" name="sender_phone" value="<?= htmlspecialchars($userPhone) ?>" placeholder="0712345678">
                </div>

                <div class="form-group">
                    <label>Subject *</label>
                    <input type="text" name="subject" placeholder="e.g. Ticket Reschedule / M-Pesa Inquiry" required>
                </div>

                <div class="form-group">
                    <label>Message *</label>
                    <textarea name="message" rows="4" required></textarea>
                </div>

                <button type="submit" class="btn-primary">Send Message</button>
            </form>
        </div>

        <div class="card">
            <h3>Booking Offices &amp; Support</h3>
            <p><strong>Customer Care Helpline:</strong><br>+254 700 123 456 / +254 711 987 654</p>
            <p><strong>Email Support:</strong><br>support@swiftcoach.co.ke</p>
            <p><strong>M-Pesa Paybill:</strong><br>Paybill: <code>400200</code> &bull; Account: <code>SWIFTCOACH</code></p>
            <hr style="border:none; border-top:1px solid #e2e8f0; margin:16px 0;">
            <h4>Main Terminals</h4>
            <ul style="line-height: 1.8; padding-left: 20px;">
                <li><strong>Kakamega Office:</strong> Canon Awori Street, Opp. Main Stage</li>
                <li><strong>Kitale Office:</strong> Kenyatta Street, Main Bus Terminal</li>
                <li><strong>Nairobi Office:</strong> Accra Road / River Road Junction</li>
                <li><strong>Mariakani Office:</strong> Mombasa–Nairobi Highway Stage</li>
                <li><strong>Mombasa Office:</strong> Mwembe Tayari Terminal</li>
            </ul>
        </div>
    </div>
</main>
</body>
</html>
