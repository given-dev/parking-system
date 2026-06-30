<?php
require_once 'config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name']);
    $username = trim($_POST['username']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $phone = trim($_POST['phone']);
    $role = $_POST['role'] ?? 'attendant'; // Default to attendant, let admin change if needed

    $stmt = $conn->prepare("INSERT INTO users (full_name, username, password, phone, role, status, facility_id) VALUES (?, ?, ?, ?, ?, 'pending', NULL)");
    $stmt->bind_param("sssss", $full_name, $username, $password, $phone, $role);

    if ($stmt->execute()) {
        $success = "Registration successful! Your account is pending administrator approval.";
    } else {
        $error = "Registration failed. Username might already be taken.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ParkingSys - Register</title>
    <link rel="stylesheet" href="assets/style.css">
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="auth-body">
    <div class="login-box">
        <div class="login-brand">
            <div class="logo-chip"><i data-lucide="parking-circle"></i></div>
            <h2>Create Account</h2>
            <p>Join the digital parking control team</p>
        </div>

        <?php if (isset($success)): ?>
            <div class="alert success" style="margin-bottom: 24px; padding: 12px; font-size: 0.9rem; text-align: center;">
                <i data-lucide="check-circle" size="18"></i> <?php echo $success; ?>
            </div>
            <div style="text-align: center; margin-top: 24px;">
                <a href="login.php" class="btn light">Return to Login</a>
            </div>
        <?php else: ?>

            <?php if (isset($error)): ?>
                <div class="alert error" style="margin-bottom: 24px; padding: 12px; font-size: 0.9rem; text-align: center;">
                    <i data-lucide="alert-circle" size="18"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div style="position: relative; margin-bottom: 20px;">
                    <label style="margin-top:0;">Full Name</label>
                    <input type="text" name="full_name" placeholder="John Doe" required>
                </div>

                <div style="position: relative; margin-bottom: 20px;">
                    <label style="margin-top:0;">Username</label>
                    <input type="text" name="username" placeholder="e.g. john.doe" required>
                </div>
                
                <div style="position: relative; margin-bottom: 20px;">
                    <label style="margin-top:0;">Phone Number</label>
                    <input type="text" name="phone" placeholder="Contact number" required>
                </div>

                <div style="position: relative; margin-bottom: 24px;">
                    <label style="margin-top:0;">Password</label>
                    <input type="password" name="password" placeholder="••••••••" required>
                </div>

                <div style="position: relative; margin-bottom: 24px;">
                    <label style="margin-top:0;">Requested Role</label>
                    <select name="role" required>
                        <option value="attendant">Parking Attendant</option>
                        <option value="admin">Facility Admin</option>
                    </select>
                    <small style="color: var(--text-muted); font-size: 0.8rem; display: block; margin-top: 4px;">Role is subject to approval.</small>
                </div>

                <button type="submit">Submit Request</button>
            </form>

            <p style="margin-top: 24px; font-size: 0.9rem; text-align: center;">
                Already have an account? <a href="login.php" style="color: var(--primary); font-weight: 600; text-decoration: none;">Log in</a>
            </p>
        <?php endif; ?>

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
