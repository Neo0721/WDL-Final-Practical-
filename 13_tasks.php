-- ============================================================
-- SQL
-- ============================================================
CREATE DATABASE IF NOT EXISTS qbank;
USE qbank;
CREATE TABLE IF NOT EXISTS tasks (
id INT AUTO_INCREMENT PRIMARY KEY,
task_name VARCHAR(150) NOT NULL,
description TEXT,
due_date DATE NOT NULL,
status ENUM('pending','completed') DEFAULT 'pending',
created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
<?php
// =============== FILE: tasks.php ===============
$conn = new mysqli('localhost', 'root', '', 'qbank');
if ($conn->connect_error) die('DB error: ' . $conn->connect_error);
$msg = '';
if (isset($_GET['delete'])) {
$stmt = $conn->prepare('DELETE FROM tasks WHERE id = ?');
$stmt->bind_param('i', $_GET['delete']);
$stmt->execute();
header('Location: tasks.php');
exit;
}
if (isset($_GET['complete'])) {
$stmt = $conn->prepare("UPDATE tasks SET status='completed' WHERE id = ?");
$stmt->bind_param('i', $_GET['complete']);
$stmt->execute();
header('Location: tasks.php');
exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
$name = trim($_POST['task_name'] ?? '');
$desc = trim($_POST['description'] ?? '');
$due = $_POST['due_date'] ?? '';
if ($name === '' || $due === '') {
$msg = '<div class="err">Task name and due date are required.</div>';
} elseif (strtotime($due) < strtotime(date('Y-m-d'))) {
$msg = '<div class="err">Due date must be today or in the future.</div>';
} else {
$stmt = $conn->prepare(
'INSERT INTO tasks (task_name, description, due_date) VALUES (?, ?, ?)'
);
$stmt->bind_param('sss', $name, $desc, $due);
$stmt->execute();
$msg = '<div class="ok">Task added.</div>';
}
}
$pending = $conn->query("SELECT * FROM tasks WHERE status='pending' ORDER BY due_date");
$completed = $conn->query("SELECT * FROM tasks WHERE status='completed' ORDER BY due_date DESC");
?>
<!DOCTYPE html>
<html><head><meta charset="UTF-8"><title>Task Manager</title>
<style>
body{font-family:Arial;max-width:900px;margin:30px auto;padding:0 20px;}
h2,h3{color:#333;}
form{background:#f4f4f4;padding:15px;border-radius:6px;margin-bottom:20px;
display:flex;gap:8px;flex-wrap:wrap;align-items:center;}
input,textarea{padding:8px;border:1px solid #ccc;border-radius:4px;}
textarea{width:100%;}
button{padding:8px 14px;background:#4CAF50;color:#fff;border:none;border-radius:4px;cursor:pointer;}
.lists{display:flex;gap:20px;}
.lists>div{flex:1;background:#fafafa;padding:15px;border-radius:6px;}
.task{background:#fff;padding:10px;margin:6px 0;border-left:4px solid #2196F3;border-radius:4px;}
.task.done{border-left-color:#4CAF50;text-decoration:line-through;color:#666;}
.err{background:#f8d7da;color:#721c24;padding:10px;border-radius:4px;margin:10px 0;}
.ok{background:#d4edda;color:#155724;padding:10px;border-radius:4px;margin:10px 0;}
</style></head><body>
<h2>Task Manager</h2>
<?php echo $msg; ?>
<form method="POST">
<input type="text" name="task_name" placeholder="Task name" required>
<input type="date" name="due_date" required min="<?php echo date('Y-m-d'); ?>">
<textarea name="description" placeholder="Description (optional)" rows="2"></textarea>
<button type="submit">Add Task</button>
</form>
<div class="lists">
<div>
<h3>Pending Tasks</h3>
<?php while ($t = $pending->fetch_assoc()): ?>
<div class="task">
<strong><?php echo htmlspecialchars($t['task_name']); ?></strong>
(due <?php echo $t['due_date']; ?>)<br>
<small><?php echo nl2br(htmlspecialchars($t['description'])); ?></small><br>
<a href="?complete=<?php echo $t['id']; ?>">Mark complete</a> |
<a href="?delete=<?php echo $t['id']; ?>"
onclick="return confirm('Delete?');">Delete</a>
</div>
<?php endwhile; ?>
</div>
<div>
<h3>Completed Tasks</h3>
<?php while ($t = $completed->fetch_assoc()): ?>
<div class="task done">
<strong><?php echo htmlspecialchars($t['task_name']); ?></strong>
(was due <?php echo $t['due_date']; ?>)
<a href="?delete=<?php echo $t['id']; ?>"
onclick="return confirm('Delete?');" style="float:right;">Delete</a>
</div>
<?php endwhile; ?>
</div>
</div>
</body></html>
<?php $conn->close(); ?>