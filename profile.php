<?php
require_once 'config/auth.php';
include 'includes/header.php';

$user_id = $_SESSION['user_id'];
$user = $conn->query("SELECT * FROM users WHERE id = $user_id")->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $full_name = trim($_POST['full_name']);
        $phone = trim($_POST['phone']);

        $stmt = $conn->prepare("UPDATE users SET full_name = ?, phone = ? WHERE id = ?");
        $stmt->bind_param("ssi", $full_name, $phone, $user_id);
        if ($stmt->execute()) {
            $_SESSION['full_name'] = $full_name;
            $success = "Profile updated successfully.";
            $user = $conn->query("SELECT * FROM users WHERE id = $user_id")->fetch_assoc();
        } else {
            $error = "Failed to update profile.";
        }
    } elseif (isset($_POST['change_password'])) {
        $old = $_POST['old_password'];
        $new = $_POST['new_password'];
        $confirm = $_POST['confirm_password'];

        if ($new !== $confirm) {
            $error = "New passwords do not match.";
        } elseif (password_verify($old, $user['password'])) {
            $hashed = password_hash($new, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->bind_param("si", $hashed, $user_id);
            if ($stmt->execute()) {
                $success = "Password changed successfully.";
            } else {
                $error = "Failed to change password.";
            }
        } else {
            $error = "Incorrect old password.";
        }
    }
}
?>

<div class="hero-box">
    <div>
        <h1>Account Settings</h1>
        <p>Manage your personal information and security preferences.</p>
    </div>
</div>

<?php if (isset($success)): ?><div class="alert success" style="margin-bottom: 24px;"><i data-lucide="check-circle"></i> <?php echo $success; ?></div><?php endif; ?>
<?php if (isset($error)): ?><div class="alert error" style="margin-bottom: 24px;"><i data-lucide="alert-circle"></i> <?php echo $error; ?></div><?php endif; ?>

<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 32px;">
    <div>
        <form method="POST" class="form-box">
            <h2 style="margin-bottom: 20px;">Profile Information</h2>
            <label>Full Name</label>
            <input type="text" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
            
            <label>Username (Read-only)</label>
            <input type="text" value="<?php echo htmlspecialchars($user['username']); ?>" disabled style="background: #e2e8f0; cursor: not-allowed;">
            
            <label>Phone Number</label>
            <input type="text" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>">
            
            <button type="submit" name="update_profile" style="background: var(--accent);"><i data-lucide="user"></i> Update Profile</button>
        </form>
    </div>

    <div>
        <form method="POST" class="form-box">
            <h2 style="margin-bottom: 20px;">Change Password</h2>
            <label>Old Password</label>
            <input type="password" name="old_password" required>
            
            <label>New Password</label>
            <input type="password" name="new_password" required>
            
            <label>Confirm New Password</label>
            <input type="password" name="confirm_password" required>
            
            <button type="submit" name="change_password"><i data-lucide="lock"></i> Change Password</button>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
