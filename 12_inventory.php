-- ============================================================
-- SQL
-- ============================================================
CREATE DATABASE IF NOT EXISTS qbank;
USE qbank;
CREATE TABLE IF NOT EXISTS products (
product_id INT AUTO_INCREMENT PRIMARY KEY,
name VARCHAR(100) NOT NULL,
price DECIMAL(10,2) NOT NULL,
quantity INT NOT NULL
);
<?php
// =============== FILE: inventory.php ===============
$conn = new mysqli('localhost', 'root', '', 'qbank');
if ($conn->connect_error) die('DB error: ' . $conn->connect_error);
$msg = '';
// DELETE
if (isset($_GET['delete'])) {
$stmt = $conn->prepare('DELETE FROM products WHERE product_id = ?');
$stmt->bind_param('i', $_GET['delete']);
$stmt->execute();
header('Location: inventory.php');
exit;
}
// ADD
if (isset($_POST['add'])) {
$name = trim($_POST['name'] ?? '');
$price = $_POST['price'] ?? '';
$qty = $_POST['quantity'] ?? '';
if ($name === '' || !is_numeric($price) || $price <= 0 ||
!is_numeric($qty) || $qty < 0) {
$msg = '<div class="err">Name required; price must be > 0; quantity must be a non-negative number.</div>';
} else {
$stmt = $conn->prepare('INSERT INTO products (name, price, quantity) VALUES (?, ?, ?)');
$stmt->bind_param('sdi', $name, $price, $qty);
$stmt->execute();
$msg = '<div class="ok">Product added (ID = ' . $conn->insert_id . ').</div>';
}
}
// UPDATE STOCK
if (isset($_POST['update_stock'])) {
$id = (int)$_POST['product_id'];
$qty = $_POST['new_qty'];
if (!is_numeric($qty) || $qty < 0) {
$msg = '<div class="err">Quantity must be a non-negative number.</div>';
} else {
$stmt = $conn->prepare('UPDATE products SET quantity = ? WHERE product_id = ?');
$stmt->bind_param('ii', $qty, $id);
$stmt->execute();
$msg = '<div class="ok">Stock updated for product ID ' . $id . '.</div>';
}
}
$rows = $conn->query('SELECT * FROM products ORDER BY product_id');
?>
<!DOCTYPE html>
<html><head><meta charset="UTF-8"><title>Inventory</title>
<style>
body{font-family:Arial;max-width:900px;margin:30px auto;padding:0 20px;}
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
<h2>Product Inventory Management</h2>
<?php echo $msg; ?>
<h3>Add Product</h3>
<form method="POST" class="inline">
<input type="text" name="name" placeholder="Product Name" required>
<input type="number" step="0.01" name="price" placeholder="Price" required>
<input type="number" name="quantity" placeholder="Quantity" required>
<button type="submit" name="add">Add Product</button>
</form>
<h3>Current Stock</h3>
<table>
<tr><th>ID</th><th>Name</th><th>Price</th><th>Quantity</th><th>Update Stock</th><th>Action</th></tr>
<?php while ($r = $rows->fetch_assoc()): ?>
<tr>
<td><?php echo $r['product_id']; ?></td>
<td><?php echo htmlspecialchars($r['name']); ?></td>
<td>$<?php echo number_format($r['price'], 2); ?></td>
<td><?php echo $r['quantity']; ?></td>
<td>
<form method="POST" class="inline" style="margin:0;padding:0;background:none;">
<input type="hidden" name="product_id" value="<?php echo $r['product_id']; ?>">
<input type="number" name="new_qty" value="<?php echo $r['quantity']; ?>"
style="width:80px;">
<button type="submit" name="update_stock">Update</button>
</form>
</td>
<td>
<a href="?delete=<?php echo $r['product_id']; ?>"
onclick="return confirm('Delete this product?');">Delete</a>
</td>
</tr>
<?php endwhile; ?>
</table>
</body></html>
<?php $conn->close(); ?>