<?php
require_once 'config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT id, full_name, username, password, role, status, facility_id FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();

        if ($user['status'] !== 'active') {
            $error = "User account is inactive.";
        } elseif (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['facility_id'] = $user['facility_id'];

            logAction($conn, $user['id'], "Logged into system");

            header("Location: dashboard.php");
            exit();
        } else {
            $error = "Invalid login details.";
        }
    } else {
        $error = "Invalid login details.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ParkingSys - Secure Login</title>
    <link rel="stylesheet" href="assets/style.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="auth-body">
    <div class="login-box">
        <div class="login-brand">
            <div class="logo-chip"><i data-lucide="parking-circle"></i></div>
            <h2>Welcome Back</h2>
            <p>Access the parking control dashboard</p>
        </div>

        <?php if (isset($error)): ?>
            <div class="alert error" style="margin-bottom: 24px; padding: 12px; font-size: 0.9rem; text-align: center;">
                <i data-lucide="alert-circle" size="18"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div style="position: relative; margin-bottom: 20px;">
                <label style="margin-top:0;">Username</label>
                <input type="text" name="username" placeholder="e.g. admin" required>
            </div>
            
            <div style="position: relative; margin-bottom: 24px;">
                <label style="margin-top:0;">Password</label>
                <input type="password" name="password" placeholder="••••••••" required>
            </div>

            <button type="submit">Sign In to Dashboard</button>
        </form>

        <p style="margin-top: 24px; font-size: 0.9rem; text-align: center;">
            Don't have an account? <a href="register.php" style="color: var(--primary); font-weight: 600; text-decoration: none;">Register here</a>
        </p>

        <p style="margin-top: 32px; font-size: 0.85rem; color: var(--text-muted); text-align: center;">
            Premium Digital Parking Solution <br>
            &copy; <?php echo date('Y'); ?> ParkingSys Business
        </p>
    </div>

    <script>
        lucide.createIcons();
    </script>
</body>
</html>