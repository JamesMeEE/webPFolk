<?php
require_once 'config.php';
requireLogin();

$categories = $pdo->query("SELECT * FROM categories ORDER BY category_name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_code = $_POST['product_code'];
    $product_name = $_POST['product_name'];
    $category_id = $_POST['category_id'] ?: null;
    $price = $_POST['price'];
    $stock_quantity = $_POST['stock_quantity'];
    $min_stock = $_POST['min_stock'];
    $description = $_POST['description'];
    
    $stmt = $pdo->prepare("INSERT INTO products (product_code, product_name, category_id, price, stock_quantity, min_stock, description) 
                           VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$product_code, $product_name, $category_id, $price, $stock_quantity, $min_stock, $description]);
    
    $product_id = $pdo->lastInsertId();
    
    // บันทึก log
    logActivity($pdo, 'CREATE', "เพิ่มสินค้าใหม่: $product_code - $product_name", 'products', $product_id);
    
    header('Location: products.php?msg=added');
    exit;
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เพิ่มสินค้าใหม่</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1>➕ เพิ่มสินค้าใหม่</h1>
        </div>
        
        <div class="card" style="max-width: 800px; margin: 0 auto;">
            <form method="POST">
                <div class="form-group">
                    <label>รหัสสินค้า *</label>
                    <input type="text" name="product_code" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label>ชื่อสินค้า *</label>
                    <input type="text" name="product_name" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label>หมวดหมู่</label>
                    <select name="category_id" class="form-control">
                        <option value="">-- เลือกหมวดหมู่ --</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>">
                                <?php echo htmlspecialchars($cat['category_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>ราคา (บาท) *</label>
                    <input type="number" step="0.01" name="price" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label>จำนวนสต็อก *</label>
                    <input type="number" name="stock_quantity" class="form-control" value="0" required>
                </div>
                
                <div class="form-group">
                    <label>สต็อกขั้นต่ำ (แจ้งเตือน) *</label>
                    <input type="number" name="min_stock" class="form-control" value="10" required>
                </div>
                
                <div class="form-group">
                    <label>รายละเอียด</label>
                    <textarea name="description" class="form-control" rows="4"></textarea>
                </div>
                
                <div style="display: flex; gap: 10px;">
                    <button type="submit" class="btn btn-success">💾 บันทึก</button>
                    <a href="products.php" class="btn btn-warning">ยกเลิก</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
