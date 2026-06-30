<?php
require_once 'config/db.php';

// Generate correct password hash
$password = "123456";
$hashed = password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);

// Update admin password
$stmt = $conn->prepare("UPDATE users SET password = ? WHERE username = 'admin'");
if (!$stmt) {
    die("Prepare failed: " . $conn->error);
}

$stmt->bind_param("s", $hashed);

if ($stmt->execute()) {
    echo "✅ Admin password reset successfully!\n";
    echo "Username: admin\n";
    echo "Password: 123456\n\n";
    echo "Login now with these credentials.\n";
} else {
    echo "❌ Failed to reset password: " . $stmt->error;
}

$stmt->close();
$conn->close();
?>