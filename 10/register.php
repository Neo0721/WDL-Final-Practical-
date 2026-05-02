
-- ============================================================
-- SQL: Run this once in phpMyAdmin BEFORE using the PHP file
-- ============================================================
CREATE DATABASE IF NOT EXISTS qbank;
USE qbank;
CREATE TABLE IF NOT EXISTS users (
id INT AUTO_INCREMENT PRIMARY KEY,
name VARCHAR(100) NOT NULL,
email VARCHAR(150) NOT NULL UNIQUE,
password VARCHAR(255) NOT NULL,
phone VARCHAR(15) NOT NULL,
created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

<?php
// =============== FILE: register.php ===============
$errors = [];
$name = $email = $phone = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$phone = trim($_POST['phone'] ?? '');
// Validation
if ($name === '') if (!filter_var($email, FILTER_VALIDATE_EMAIL)) if (strlen($password) < 6) if (!preg_match('/^[0-9]{10}$/', $phone)) if (empty($errors)) {
$conn = new mysqli('localhost', 'root', '', 'qbank');
if ($conn->connect_error) die('DB connection failed: ' . $conn->connect_error);
// Check duplicate email
$stmt = $conn->prepare('SELECT id FROM users WHERE email = ?');
$stmt->bind_param('s', $email);
$stmt->execute();
$stmt->store_result();
if ($stmt->num_rows > 0) {
$errors[] = 'Email is already registered.';
} else {
$hashed = password_hash($password, PASSWORD_DEFAULT);
$ins = $conn->prepare(
'INSERT INTO users (name, email, password, phone) VALUES (?, ?, ?, ?)'
);
$ins->bind_param('ssss', $name, $email, $hashed, $phone);
if ($ins->execute()) {
header('Location: welcome.php?name=' . urlencode($name));
exit;
} else {
$errors[] = 'Registration failed: ' . $conn->error;
}
$ins->close();
$errors[] = 'Name is required.';
$errors[] = 'Invalid email format.';
$errors[] = 'Password must be at least 6 characters.';
$errors[] = 'Phone must be exactly 10 digits.';
}
Question Bank Solutions | Page 22
$stmt->close();
$conn->close();
}
}
?>
<!DOCTYPE html>
<html><head><meta charset="UTF-8"><title>Register</title>
<style>
body{font-family:Arial;max-width:420px;margin:50px auto;padding:20px;background:#f7f7f7;}
h2{color:#333;}
input{width:100%;padding:10px;margin:6px 0 12px;box-sizing:border-box;
border:1px solid #ccc;border-radius:4px;}
button{padding:12px 20px;background:#4CAF50;color:#fff;border:none;border-radius:4px;cursor:pointer;}
.err{background:#f8d7da;color:#721c24;padding:10px;border-radius:4px;margin-bottom:12px;}
</style></head><body>
<h2>User Registration</h2>
<?php if (!empty($errors)): ?>
<div class="err"><?php foreach ($errors as $e) echo htmlspecialchars($e) . '<br>'; ?></div>
<?php endif; ?>
<form method="POST">
<label>Name</label>
<input type="text" name="name" value="<?php echo htmlspecialchars($name); ?>">
<label>Email</label>
<input type="email" name="email" value="<?php echo htmlspecialchars($email); ?>">
<label>Password</label>
<input type="password" name="password">
<label>Phone (10 digits)</label>
<input type="text" name="phone" value="<?php echo htmlspecialchars($phone); ?>">
<button type="submit">Register</button>
</form>
</body></html>