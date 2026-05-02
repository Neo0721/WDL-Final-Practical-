-- ============================================================
-- SQL
-- ============================================================
CREATE DATABASE IF NOT EXISTS qbank;
USE qbank;
CREATE TABLE IF NOT EXISTS movies (
id INT AUTO_INCREMENT PRIMARY KEY,
title VARCHAR(200) NOT NULL,
director VARCHAR(150) NOT NULL,
release_year SMALLINT NOT NULL,
genre VARCHAR(50) NOT NULL
);
<?php
// =============== FILE: movies.php ===============
$conn = new mysqli('localhost', 'root', '', 'qbank');
if ($conn->connect_error) die('DB error: ' . $conn->connect_error);
$msg = '';
$edit_row = null;
$genres_list = ['Action', 'Comedy', 'Drama', 'Horror', 'Sci-Fi', 'Romance', 'Thriller', 'Documentary'];
if (isset($_GET['delete'])) {
$stmt = $conn->prepare('DELETE FROM movies WHERE id = ?');
$stmt->bind_param('i', $_GET['delete']);
$stmt->execute();
header('Location: movies.php');
exit;
}
if (isset($_GET['edit'])) {
$stmt = $conn->prepare('SELECT * FROM movies WHERE id = ?');
$stmt->bind_param('i', $_GET['edit']);
$stmt->execute();
$edit_row = $stmt->get_result()->fetch_assoc();
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
$title = trim($_POST['title']);
$dir = trim($_POST['director']);
$year = (int)$_POST['release_year'];
$genre = $_POST['genre'];
$mode = $_POST['mode'];
if ($title === '' || $dir === '' || !in_array($genre, $genres_list)) {
$msg = '<div class="err">All fields required and genre must be valid.</div>';
} elseif ($year < 1900 || $year > 2025) {
$msg = '<div class="err">Release year must be between 1900 and 2025.</div>';
} elseif ($mode === 'add') {
$ins = $conn->prepare(
'INSERT INTO movies (title, director, release_year, genre) VALUES (?, ?, ?, ?)'
);
$ins->bind_param('ssis', $title, $dir, $year, $genre);
$ins->execute();
$msg = '<div class="ok">Movie added.</div>';
} else {
$id = (int)$_POST['id'];
$upd = $conn->prepare(
'UPDATE movies SET title=?, director=?, release_year=?, genre=? WHERE id=?'
);
$upd->bind_param('ssisi', $title, $dir, $year, $genre, $id);
$upd->execute();
$msg = '<div class="ok">Movie updated.</div>';
}
}
$filter = $_GET['filter'] ?? '';
if ($filter !== '' && in_array($filter, $genres_list)) {
$stmt = $conn->prepare('SELECT * FROM movies WHERE genre = ? ORDER BY release_year DESC');
$stmt->bind_param('s', $filter);
$stmt->execute();
$rows = $stmt->get_result();
} else {
$rows = $conn->query('SELECT * FROM movies ORDER BY release_year DESC');
}
?>
<!DOCTYPE html>
<html><head><meta charset="UTF-8"><title>Movies</title>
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
<h2>Movie Database Manager</h2>
<?php echo $msg; ?>
<h3><?php echo $edit_row ? 'Edit Movie' : 'Add Movie'; ?></h3>
<form method="POST" class="inline">
<input type="hidden" name="mode" value="<?php echo $edit_row ? 'edit' : 'add'; ?>">
<?php if ($edit_row): ?>
<input type="hidden" name="id" value="<?php echo $edit_row['id']; ?>">
<?php endif; ?>
<input type="text" name="title" placeholder="Title" required
value="<?php echo htmlspecialchars($edit_row['title'] ?? ''); ?>">
<input type="text" name="director" placeholder="Director" required
value="<?php echo htmlspecialchars($edit_row['director'] ?? ''); ?>">
<input type="number" name="release_year" placeholder="Year" min="1900" max="2025" required
value="<?php echo $edit_row['release_year'] ?? ''; ?>">
<select name="genre" required>
<option value="">-- Genre --</option>
<?php foreach ($genres_list as $g): ?>
<option <?php if (($edit_row['genre'] ?? '') === $g) echo 'selected'; ?>>
<?php echo $g; ?>
</option>
<?php endforeach; ?>
</select>
<button type="submit"><?php echo $edit_row ? 'Update' : 'Add'; ?></button>
<?php if ($edit_row) echo '<a href="movies.php">Cancel</a>'; ?>
</form>
<form method="GET" class="inline">
<label>Filter by genre:</label>
<select name="filter" onchange="this.form.submit()">
<option value="">All</option>
<?php foreach ($genres_list as $g): ?>
<option <?php if ($filter === $g) echo 'selected'; ?>><?php echo $g; ?></option>
<?php endforeach; ?>
</select>
</form>
<table>
    <tr><th>Title</th><th>Director</th><th>Year</th><th>Genre</th><th>Actions</th></tr>
<?php while ($r = $rows->fetch_assoc()): ?>
<tr>
<td><?php echo htmlspecialchars($r['title']); ?></td>
<td><?php echo htmlspecialchars($r['director']); ?></td>
<td><?php echo $r['release_year']; ?></td>
<td><?php echo htmlspecialchars($r['genre']); ?></td>
<td>
<a href="?edit=<?php echo $r['id']; ?>">Edit</a> |
<a href="?delete=<?php echo $r['id']; ?>"
onclick="return confirm('Delete?');">Delete</a>
</td>
</tr>
<?php endwhile; ?>
</table>
</body></html>
<?php $conn->close(); ?>