-- ============================================================
-- SQL
-- ============================================================
CREATE DATABASE IF NOT EXISTS qbank;
USE qbank;
CREATE TABLE IF NOT EXISTS books (
book_id VARCHAR(20) PRIMARY KEY,
title VARCHAR(200) NOT NULL,
author VARCHAR(150) NOT NULL,
category VARCHAR(50) NOT NULL
);
<?php
// =============== FILE: library.php ===============
$conn = new mysqli('localhost', 'root', '', 'qbank');
if ($conn->connect_error) die('DB error: ' . $conn->connect_error);
$msg = '';
$edit_row = null;
if (isset($_GET['delete'])) {
$stmt = $conn->prepare('DELETE FROM books WHERE book_id = ?');
$stmt->bind_param('s', $_GET['delete']);
$stmt->execute();
header('Location: library.php');
exit;
}
if (isset($_GET['edit'])) {
$stmt = $conn->prepare('SELECT * FROM books WHERE book_id = ?');
$stmt->bind_param('s', $_GET['edit']);
$stmt->execute();
$edit_row = $stmt->get_result()->fetch_assoc();
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
$id = trim($_POST['book_id']);
$title = trim($_POST['title']);
$auth = trim($_POST['author']);
$cat = trim($_POST['category']);
$mode = $_POST['mode'];
if ($id === '' || $title === '' || $auth === '' || $cat === '') {
$msg = '<div class="err">All fields are required.</div>';
} elseif ($mode === 'add') {
$chk = $conn->prepare('SELECT book_id FROM books WHERE book_id = ?');
$chk->bind_param('s', $id);
$chk->execute();
$chk->store_result();
if ($chk->num_rows > 0) {
$msg = '<div class="err">Book ID already exists.</div>';
} else {
$ins = $conn->prepare('INSERT INTO books VALUES (?, ?, ?, ?)');
$ins->bind_param('ssss', $id, $title, $auth, $cat);
$ins->execute();
$msg = '<div class="ok">Book added.</div>';
}
} else { // edit
$upd = $conn->prepare(
'UPDATE books SET title=?, author=?, category=? WHERE book_id=?'
);
$upd->bind_param('ssss', $title, $auth, $cat, $id);
$upd->execute();
$msg = '<div class="ok">Book updated.</div>';
}
}
$search = trim($_GET['q'] ?? '');
if ($search !== '') {
$like = '%' . $search . '%';
$stmt = $conn->prepare(
'SELECT * FROM books WHERE title LIKE ? OR author LIKE ? ORDER BY title'
);
$stmt->bind_param('ss', $like, $like);
$stmt->execute();
$rows = $stmt->get_result();
} else {
$rows = $conn->query('SELECT * FROM books ORDER BY title');
}
?>
<!DOCTYPE html>
<html><head><meta charset="UTF-8"><title>Library</title>
<style>
body{font-family:Arial;max-width:950px;margin:30px auto;padding:0 20px;}
h2,h3{color:#333;}
form.inline{display:flex;gap:8px;flex-wrap:wrap;align-items:center;
background:#f4f4f4;padding:15px;border-radius:6px;margin-bottom:15px;}
input{padding:8px;border:1px solid #ccc;border-radius:4px;}
button{padding:8px 14px;background:#4CAF50;color:#fff;border:none;border-radius:4px;cursor:pointer;}
table{width:100%;border-collapse:collapse;}
th,td{border:1px solid #ddd;padding:10px;text-align:left;}
th{background:#2196F3;color:#fff;}
tr:nth-child(even){background:#f9f9f9;}
.err{background:#f8d7da;color:#721c24;padding:10px;border-radius:4px;margin:10px 0;}
.ok{background:#d4edda;color:#155724;padding:10px;border-radius:4px;margin:10px 0;}
</style></head><body>
<h2>Library Book Tracking</h2>
<?php echo $msg; ?>
<h3><?php echo $edit_row ? 'Edit Book' : 'Add Book'; ?></h3>
<form method="POST" class="inline">
<input type="hidden" name="mode" value="<?php echo $edit_row ? 'edit' : 'add'; ?>">
<input type="text" name="book_id" placeholder="Book ID" required
value="<?php echo htmlspecialchars($edit_row['book_id'] ?? ''); ?>"
<?php echo $edit_row ? 'readonly' : ''; ?>>
<input type="text" name="title" placeholder="Title" required
value="<?php echo htmlspecialchars($edit_row['title'] ?? ''); ?>">
<input type="text" name="author" placeholder="Author" required
value="<?php echo htmlspecialchars($edit_row['author'] ?? ''); ?>">
<input type="text" name="category" placeholder="Category" required
value="<?php echo htmlspecialchars($edit_row['category'] ?? ''); ?>">
<button type="submit"><?php echo $edit_row ? 'Update' : 'Add'; ?></button>
<?php if ($edit_row) echo '<a href="library.php">Cancel</a>'; ?>
</form>
<form method="GET" class="inline">
<input type="text" name="q" placeholder="Search by title or author"
value="<?php echo htmlspecialchars($search); ?>">
<button type="submit">Search</button>
<?php if ($search) echo '<a href="library.php">Clear</a>'; ?>
</form>
<table>
<tr>
<tr><th>ID</th><th>Title</th><th>Author</th><th>Category</th><th>Actions</th></tr>
<?php while ($r = $rows->fetch_assoc()): ?>
<td><?php echo htmlspecialchars($r['book_id']); ?></td>
<td><?php echo htmlspecialchars($r['title']); ?></td>
<td><?php echo htmlspecialchars($r['author']); ?></td>
<td><?php echo htmlspecialchars($r['category']); ?></td>
<td>
<a href="?edit=<?php echo urlencode($r['book_id']); ?>">Edit</a> |
<a href="?delete=<?php echo urlencode($r['book_id']); ?>"
onclick="return confirm('Delete?');">Delete</a>
</td>
</tr>
<?php endwhile; ?>
</table>
</body></html>
<?php $conn->close(); ?>