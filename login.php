<?php
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/config/db.php';

if ($isLoggedIn) {
    header("Location: " . (($userRole === 'admin') ? "admin_dashboard.php" : "index.php"));
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'login';

    if ($action === 'register') {
        $full_name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($full_name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $phone === '' || strlen($password) < 6) {
            $error = "Please fill all fields (password at least 6 characters).";
        } else {
            $exists = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $exists->execute([$email]);
            if ($exists->fetch()) {
                $error = "An account with this email already exists.";
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $ins = $pdo->prepare("INSERT INTO users (full_name, email, phone, password_hash, role) VALUES (?, ?, ?, ?, 'passenger')");
                $ins->execute([$full_name, $email, $phone, $hash]);
                $success = "Account created! You can now log in.";
            }
        }
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['user_phone'] = $user['phone'];
            $_SESSION['user_role'] = $user['role'];

            header("Location: " . ($user['role'] === 'admin' ? "admin_dashboard.php" : "index.php"));
            exit;
        } else {
            $error = "Invalid email or password.";
        }
    }
}

require __DIR__ . '/includes/header.php';
?>

<main class="container">
    <h2 class="section-title">My Account</h2>
    <p class="section-sub">Log in or create a passenger account to manage your bookings</p>

    <?php if ($error !== ''): ?><div class="alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($success !== ''): ?><div class="alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

    <div class="two-col">
        <div class="card">
            <h3>Passenger / Admin Login</h3>
            <form method="POST">
                <input type="hidden" name="action" value="login">
                <div class="form-group">
                    <label>Email:</label>
                    <input type="email" name="email" required>
                </div>
                <div class="form-group">
                    <label>Password:</label>
                    <input type="password" name="password" required>
                </div>
                <button type="submit" class="btn-primary">Log In</button>
            </form>
        </div>

        <div class="card">
            <h3>Create Passenger Account</h3>
            <form method="POST">
                <input type="hidden" name="action" value="register">
                <div class="form-group">
                    <label>Full Name:</label>
                    <input type="text" name="full_name" required>
                </div>
                <div class="form-group">
                    <label>Email:</label>
                    <input type="email" name="email" required>
                </div>
                <div class="form-group">
                    <label>Phone Number:</label>
                    <input type="text" name="phone" placeholder="0712345678" required>
                </div>
                <div class="form-group">
                    <label>Password (min 6 chars):</label>
                    <input type="password" name="password" required>
                </div>
                <button type="submit" class="btn-primary">Register</button>
            </form>
        </div>
    </div>
</main>
</body>
</html>
