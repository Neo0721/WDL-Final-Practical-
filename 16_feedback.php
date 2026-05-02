-- ============================================================
-- SQL
-- ============================================================
CREATE DATABASE IF NOT EXISTS qbank;
USE qbank;
CREATE TABLE IF NOT EXISTS feedback (
id INT AUTO_INCREMENT PRIMARY KEY,
name VARCHAR(100) NOT NULL,
email VARCHAR(150) NOT NULL,
message TEXT NOT NULL,
submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
<?php
// =============== FILE: feedback.php ===============
$conn = new mysqli('localhost', 'root', '', 'qbank');
if ($conn->connect_error) die('DB error: ' . $conn->connect_error);
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
$name = trim($_POST['name'] ?? '');
$em = trim($_POST['email'] ?? '');
$txt = trim($_POST['message'] ?? '');
if ($name === '' || !filter_var($em, FILTER_VALIDATE_EMAIL) || strlen($txt) < 20) {
$msg = '<div class="err">Name required, valid email required, message must be at least 20 characters.</div>';
} else {
$stmt = $conn->prepare('INSERT INTO feedback (name, email, message) VALUES (?, ?, ?)');
$stmt->bind_param('sss', $name, $em, $txt);
$stmt->execute();
$msg = '<div class="ok">Thanks! Your feedback has been recorded.</div>';
}
}
// PAGINATION
$per_page = 5;
$page = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $per_page;
$total = $conn->query('SELECT COUNT(*) AS c FROM feedback')->fetch_assoc()['c'];
$pages = max(1, (int)ceil($total / $per_page));
$rows = $conn->query("SELECT * FROM feedback ORDER BY submitted_at DESC LIMIT $per_page OFFSET $offset");
?>
<!DOCTYPE html>
<html><head><meta charset="UTF-8"><title>Feedback</title>
<style>
body{font-family:Arial;max-width:800px;margin:30px auto;padding:0 20px;}
h2,h3{color:#333;}
form{background:#f4f4f4;padding:15px;border-radius:6px;margin-bottom:20px;}
input,textarea{width:100%;padding:8px;margin:5px 0;border:1px solid #ccc;
border-radius:4px;box-sizing:border-box;}
button{padding:10px 20px;background:#4CAF50;color:#fff;border:none;
border-radius:4px;cursor:pointer;}
table{width:100%;border-collapse:collapse;}
th,td{border:1px solid #ddd;padding:10px;text-align:left;vertical-align:top;}
th{background:#2196F3;color:#fff;}
tr:nth-child(even){background:#f9f9f9;}
.err{background:#f8d7da;color:#721c24;padding:10px;border-radius:4px;margin:10px 0;}
.ok{background:#d4edda;color:#155724;padding:10px;border-radius:4px;margin:10px 0;}
.pager{margin-top:15px;text-align:center;}
.pager a,.pager span{display:inline-block;padding:6px 12px;margin:0 3px;
border:1px solid #ddd;border-radius:4px;text-decoration:none;color:#333;}
.pager .current{background:#2196F3;color:#fff;border-color:#2196F3;}
</style></head><body>
<h2>Submit Feedback</h2>
<?php echo $msg; ?>
<form method="POST">
<input type="text" name="name" placeholder="Your Name" required>
<input type="email" name="email" placeholder="Your Email" required>
<textarea name="message" rows="4" placeholder="Your feedback (min 20 chars)" required></textarea>
<button type="submit">Submit Feedback</button>
</form>
<h3>Submitted Feedback (<?php echo $total; ?>)</h3>
<table>
<tr>
</tr>
<?php endwhile; ?>
</table>
<tr><th>Name</th><th>Email</th><th>Message</th><th>When</th></tr>
<?php while ($r = $rows->fetch_assoc()): ?>
<td><?php echo htmlspecialchars($r['name']); ?></td>
<td><?php echo htmlspecialchars($r['email']); ?></td>
<td><?php echo nl2br(htmlspecialchars($r['message'])); ?></td>
<td><?php echo $r['submitted_at']; ?></td>
<div class="pager">
<?php for ($i = 1; $i <= $pages; $i++): ?>
<?php if ($i === $page): ?>
<span class="current"><?php echo $i; ?></span>
<?php else: ?>
<a href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
<?php endif; ?>
<?php endfor; ?>
</div>
</body></html>
<?php $conn->close(); ?>