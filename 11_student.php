-- ============================================================
-- SQL: run once in phpMyAdmin
-- ============================================================
CREATE DATABASE IF NOT EXISTS qbank;
USE qbank;
CREATE TABLE IF NOT EXISTS students (
roll_no INT PRIMARY KEY,
name VARCHAR(100) NOT NULL,
class VARCHAR(50) NOT NULL,
marks DECIMAL(5,2) NOT NULL
);
<?php
// =============== FILE: students.php ===============
$conn = new mysqli('localhost', 'root', '', 'qbank');
if ($conn->connect_error) die('DB error: ' . $conn->connect_error);
$msg = '';
$edit_row = null;
// ----------- DELETE -----------
if (isset($_GET['delete'])) {
$del = $conn->prepare('DELETE FROM students WHERE roll_no = ?');
$del->bind_param('i', $_GET['delete']);
$del->execute();
header('Location: students.php');
exit;
}
// ----------- LOAD ROW FOR EDIT -----------
if (isset($_GET['edit'])) {
$stmt = $conn->prepare('SELECT * FROM students WHERE roll_no = ?');
$stmt->bind_param('i', $_GET['edit']);
$stmt->execute();
$edit_row = $stmt->get_result()->fetch_assoc();
}
// ----------- ADD or UPDATE -----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
$roll = (int)($_POST['roll_no'] ?? 0);
$name = trim($_POST['name'] ?? '');
$class = trim($_POST['class'] ?? '');
$marks = $_POST['marks'] ?? '';
$mode = $_POST['mode'] ?? 'add';
if ($roll <= 0 || $name === '' || $class === '' || !is_numeric($marks)) {
$msg = '<div class="err">All fields required; marks must be numeric; Roll No must be positive.</div>';
} else {
if ($mode === 'add') {
$chk = $conn->prepare('SELECT roll_no FROM students WHERE roll_no = ?');
$chk->bind_param('i', $roll);
$chk->execute();
$chk->store_result();
if ($chk->num_rows > 0) {
$msg = '<div class="err">Roll No already exists.</div>';
} else {
$ins = $conn->prepare('INSERT INTO students VALUES (?, ?, ?, ?)');
$ins->bind_param('issd', $roll, $name, $class, $marks);
$ins->execute();
$msg = '<div class="ok">Student added.</div>';
}
} else {
$upd = $conn->prepare('UPDATE students SET name=?, class=?, marks=? WHERE roll_no=?');
$upd->bind_param('ssdi', $name, $class, $marks, $roll);
$upd->execute();
$msg = '<div class="ok">Student updated.</div>';
}
}
}
// ----------- SEARCH -----------
$search = trim($_GET['q'] ?? '');
if ($search !== '') {
$like = '%' . $search . '%';
$stmt = $conn->prepare('SELECT * FROM students WHERE name LIKE ? OR roll_no = ? ORDER BY roll_no');
$rollSearch = is_numeric($search) ? (int)$search : 0;
$stmt->bind_param('si', $like, $rollSearch);
$stmt->execute();
$rows = $stmt->get_result();
} else {
$rows = $conn->query('SELECT * FROM students ORDER BY roll_no');
}
?>
<!DOCTYPE html>
<html><head><meta charset="UTF-8"><title>Student Records</title>
<style>
body{font-family:Arial;max-width:900px;margin:30px auto;padding:0 20px;}
h2{color:#333;}
form.inline{display:flex;gap:8px;flex-wrap:wrap;align-items:center;
background:#f4f4f4;padding:15px;border-radius:6px;margin-bottom:15px;}
input{padding:8px;border:1px solid #ccc;border-radius:4px;}
button{padding:8px 14px;background:#4CAF50;color:#fff;border:none;border-radius:4px;cursor:pointer;}
table{width:100%;border-collapse:collapse;margin-top:10px;}
th,td{border:1px solid #ddd;padding:10px;text-align:left;}
th{background:#2196F3;color:#fff;}
tr:nth-child(even){background:#f9f9f9;}
.err{background:#f8d7da;color:#721c24;padding:10px;border-radius:4px;margin:10px 0;}
.ok{background:#d4edda;color:#155724;padding:10px;border-radius:4px;margin:10px 0;}
a.act{margin:0 5px;text-decoration:none;}
</style></head><body>
<h2>Student Record Management</h2>
<?php echo $msg; ?>
<h3><?php echo $edit_row ? 'Edit Student' : 'Add Student'; ?></h3>
<form method="POST" class="inline">
<input type="hidden" name="mode" value="<?php echo $edit_row ? 'edit' : 'add'; ?>">
<input type="number" name="roll_no" placeholder="Roll No" required
value="<?php echo $edit_row['roll_no'] ?? ''; ?>"
<?php echo $edit_row ? 'readonly' : ''; ?>>
<input type="text" name="name" placeholder="Name" required
value="<?php echo htmlspecialchars($edit_row['name'] ?? ''); ?>">
<input type="text" name="class" placeholder="Class" required
value="<?php echo htmlspecialchars($edit_row['class'] ?? ''); ?>">
<input type="number" step="0.01" name="marks" placeholder="Marks" required
value="<?php echo $edit_row['marks'] ?? ''; ?>">
<button type="submit"><?php echo $edit_row ? 'Update' : 'Add'; ?></button>
<?php if ($edit_row) echo '<a href="students.php">Cancel</a>'; ?>
</form>
<form method="GET" class="inline">
<input type="text" name="q" placeholder="Search by name or roll no"
value="<?php echo htmlspecialchars($search); ?>">
<button type="submit">Search</button>
<?php if ($search) echo '<a href="students.php">Clear</a>'; ?>
</form>
<table>
<tr>
<tr><th>Roll No</th><th>Name</th><th>Class</th><th>Marks</th><th>Actions</th></tr>
<?php while ($r = $rows->fetch_assoc()): ?>
<td><?php echo $r['roll_no']; ?></td>
<td><?php echo htmlspecialchars($r['name']); ?></td>
<td><?php echo htmlspecialchars($r['class']); ?></td>
<td><?php echo $r['marks']; ?></td>
<td>
<a class="act" href="?edit=<?php echo $r['roll_no']; ?>">Edit</a> |
<a class="act" href="?delete=<?php echo $r['roll_no']; ?>"
onclick="return confirm('Delete this student?');">Delete</a>
</td>
</tr>
<?php endwhile; ?>
</table>
</body></html>
<?php $conn->close(); ?>