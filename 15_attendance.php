-- ============================================================
-- SQL
-- ============================================================
CREATE DATABASE IF NOT EXISTS qbank;
USE qbank;
CREATE TABLE IF NOT EXISTS employees (
employee_id INT PRIMARY KEY,
name VARCHAR(100) NOT NULL
);
CREATE TABLE IF NOT EXISTS attendance (
id INT AUTO_INCREMENT PRIMARY KEY,
employee_id INT NOT NULL,
date DATE NOT NULL,
status ENUM('Present','Absent') NOT NULL,
UNIQUE KEY unique_emp_date (employee_id, date),
FOREIGN KEY (employee_id) REFERENCES employees(employee_id)
);
-- Sample employees so the system has data to work with
INSERT IGNORE INTO employees VALUES
(101, 'Alice'),
(102, 'Bob'),
(103, 'Charlie'),
(104, 'Diana');
<?php
// =============== FILE: attendance.php ===============
$conn = new mysqli('localhost', 'root', '', 'qbank');
if ($conn->connect_error) die('DB error: ' . $conn->connect_error);
$msg = '';
$today = date('Y-m-d');
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark'])) {
$eid = (int)$_POST['employee_id'];
$status = $_POST['status'];
if (!in_array($status, ['Present', 'Absent'])) {
$msg = '<div class="err">Invalid status.</div>';
} else {
// Check duplicate
$chk = $conn->prepare('SELECT id FROM attendance WHERE employee_id=? AND date=?');
$chk->bind_param('is', $eid, $today);
$chk->execute();
$chk->store_result();
if ($chk->num_rows > 0) {
$msg = '<div class="err">Attendance already marked for this employee today.</div>';
} else {
$ins = $conn->prepare(
'INSERT INTO attendance (employee_id, date, status) VALUES (?, ?, ?)'
);
$ins->bind_param('iss', $eid, $today, $status);
$ins->execute();
$msg = '<div class="ok">Attendance recorded.</div>';
}
}
}// Build report query with optional filters
$f_emp = $_GET['f_emp'] ?? '';
$f_date = $_GET['f_date'] ?? '';
$sql = 'SELECT a.id, a.employee_id, e.name, a.date, a.status
FROM attendance a JOIN employees e ON a.employee_id = e.employee_id WHERE 1=1';
$types = '';
$args = [];
if ($f_emp !== '') {
$sql .= ' AND a.employee_id = ?';
$types .= 'i';
$args[] = (int)$f_emp;
}
if ($f_date !== '') {
$sql .= ' AND a.date = ?';
$types .= 's';
$args[] = $f_date;
}
$sql .= ' ORDER BY a.date DESC, a.employee_id';
$stmt = $conn->prepare($sql);
if ($types !== '') $stmt->bind_param($types, ...$args);
$stmt->execute();
$rows = $stmt->get_result();
$emps = $conn->query('SELECT * FROM employees ORDER BY employee_id');
?>
<!DOCTYPE html>
<html><head><meta charset="UTF-8"><title>Attendance</title>
<style>
body{font-family:Arial;max-width:900px;margin:30px auto;padding:0 20px;}
h2,h3{color:#333;}
form.inline{display:flex;gap:8px;flex-wrap:wrap;align-items:center;
background:#f4f4f4;padding:15px;border-radius:6px;margin-bottom:15px;}
input,select{padding:8px;border:1px solid #ccc;border-radius:4px;}
button{padding:8px 14px;background:#4CAF50;color:#fff;border:none;border-radius:4px;cursor:pointer;}
table{width:100%;border-collapse:collapse;}
th,td{border:1px solid #ddd;padding:10px;text-align:left;}
th{background:#2196F3;color:#fff;}
.err{background:#f8d7da;color:#721c24;padding:10px;border-radius:4px;margin:10px 0;}
.ok{background:#d4edda;color:#155724;padding:10px;border-radius:4px;margin:10px 0;}
</style></head><body>
<h2>Employee Attendance (today is <?php echo $today; ?>)</h2>
<?php echo $msg; ?>
<h3>Mark Attendance</h3>
<form method="POST" class="inline">
<select name="employee_id" required>
<option value="">-- Select Employee --</option>
<?php while ($e = $emps->fetch_assoc()): ?>
<option value="<?php echo $e['employee_id']; ?>">
<?php echo $e['employee_id'] . ' - ' . htmlspecialchars($e['name']); ?>
</option>
<?php endwhile; ?>
</select>
<select name="status">
<option>Present</option><option>Absent</option>
</select>
<button type="submit" name="mark">Mark</button>
</form>
<h3>Attendance Report</h3>
<form method="GET" class="inline">
<input type="text" name="f_emp" placeholder="Employee ID"
value="<?php echo htmlspecialchars($f_emp); ?>">
<input type="date" name="f_date" value="<?php echo htmlspecialchars($f_date); ?>">
<button type="submit">Filter</button>
<?php if ($f_emp || $f_date) echo '<a href="attendance.php">Clear</a>'; ?>
</form>
<table>
<tr><th>ID</th><th>Employee ID</th><th>Name</th><th>Date</th><th>Status</th></tr>
<?php while ($r = $rows->fetch_assoc()): ?>
    <tr>
<td><?php echo $r['id']; ?></td>
<td><?php echo $r['employee_id']; ?></td>
<td><?php echo htmlspecialchars($r['name']); ?></td>
<td><?php echo $r['date']; ?></td>
<td><?php echo $r['status']; ?></td>
</tr>
<?php endwhile; ?>
</table>
</body></html>
<?php $conn->close(); ?>