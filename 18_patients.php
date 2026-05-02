-- ============================================================
-- SQL
-- ============================================================
CREATE DATABASE IF NOT EXISTS qbank;
USE qbank;
CREATE TABLE IF NOT EXISTS patients (
patient_id VARCHAR(20) PRIMARY KEY,
name VARCHAR(100) NOT NULL,
age INT NOT NULL,
gender ENUM('Male','Female','Other') NOT NULL,
address VARCHAR(255) NOT NULL
);
<?php
// =============== FILE: patients.php ===============
$conn = new mysqli('localhost', 'root', '', 'qbank');
if ($conn->connect_error) die('DB error: ' . $conn->connect_error);
$msg = '';
$genders = ['Male', 'Female', 'Other'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
$pid = trim($_POST['patient_id']);
$name = trim($_POST['name']);
$age = $_POST['age'];
$gender = $_POST['gender'];
$addr = trim($_POST['address']);
if ($pid === '' || $name === '' || $addr === '') {
$msg = '<div class="err">All fields are required.</div>';
} elseif (!is_numeric($age) || $age <= 0 || $age > 150) {
$msg = '<div class="err">Age must be a positive number.</div>';
} elseif (!in_array($gender, $genders)) {
$msg = '<div class="err">Gender must be Male, Female, or Other.</div>';
} else {
$chk = $conn->prepare('SELECT patient_id FROM patients WHERE patient_id = ?');
$chk->bind_param('s', $pid);
$chk->execute();
$chk->store_result();
if ($chk->num_rows > 0) {
$msg = '<div class="err">Patient ID already exists.</div>';
} else {
$ins = $conn->prepare('INSERT INTO patients VALUES (?, ?, ?, ?, ?)');
$ins->bind_param('ssiss', $pid, $name, $age, $gender, $addr);
$ins->execute();
$msg = '<div class="ok">Patient registered.</div>';
}
}
}
$search = trim($_GET['q'] ?? '');
if ($search !== '') {
$like = '%' . $search . '%';
$stmt = $conn->prepare(
'SELECT * FROM patients WHERE patient_id LIKE ? OR name LIKE ? ORDER BY name'
);
$stmt->bind_param('ss', $like, $like);
$stmt->execute();
$rows = $stmt->get_result();
} else {
$rows = $conn->query('SELECT * FROM patients ORDER BY name');
}
?>
<!DOCTYPE html>
<html><head><meta charset="UTF-8"><title>Patients</title>
<style>
body{font-family:Arial;max-width:950px;margin:30px auto;padding:0 20px;}
h2,h3{color:#333;}
form.inline{display:flex;gap:8px;flex-wrap:wrap;align-items:center;
background:#f4f4f4;padding:15px;border-radius:6px;margin-bottom:15px;}
input,select{padding:8px;border:1px solid #ccc;border-radius:4px;}
button{padding:8px 14px;background:#4CAF50;color:#fff;border:none;border-radius:4px;cursor:pointer;}
table{width:100%;border-collapse:collapse;}
th,td{border:1px solid #ddd;padding:10px;text-align:left;}
th{background:#2196F3;color:#fff;}
tr:nth-child(even){background:#f9f9f9;}
.err{background:#f8d7da;color:#721c24;padding:10px;border-radius:4px;margin:10px 0;}
.ok{background:#d4edda;color:#155724;padding:10px;border-radius:4px;margin:10px 0;}
</style></head><body>
<h2>Hospital Patient Registration</h2>
<?php echo $msg; ?>
<h3>Register New Patient</h3>
<form method="POST" class="inline">
<input type="text" name="patient_id" placeholder="Patient ID" required>
<input type="text" name="name" placeholder="Name" required>
<input type="number" name="age" placeholder="Age" min="1" max="150" required>
<select name="gender" required>
<option value="">-- Gender --</option>
<?php foreach ($genders as $g): ?>
<option><?php echo $g; ?></option>
<?php endforeach; ?>
</select>
<input type="text" name="address" placeholder="Address" required>
<button type="submit">Register</button>
</form>
<form method="GET" class="inline">
<input type="text" name="q" placeholder="Search by ID or Name"
value="<?php echo htmlspecialchars($search); ?>">
<button type="submit">Search</button>
<?php if ($search) echo '<a href="patients.php">Clear</a>'; ?>
</form>
<table>
    <tr><th>ID</th><th>Name</th><th>Age</th><th>Gender</th><th>Address</th></tr>
<?php while ($r = $rows->fetch_assoc()): ?>
    <tr>
        <td><?php echo htmlspecialchars($r['patient_id']); ?></td>
<td><?php echo htmlspecialchars($r['name']); ?></td>
<td><?php echo $r['age']; ?></td>
<td><?php echo $r['gender']; ?></td>
<td><?php echo htmlspecialchars($r['address']); ?></td>
</tr>
<?php endwhile; ?>
</table>
</body></html>
<?php $conn->close(); ?>