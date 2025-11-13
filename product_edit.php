<?php
require_once 'config.php';
requireLogin();

$id = $_GET['id'] ?? 0;

$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    header('Location: products.php');
    exit;
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY category_name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_code = $_POST['product_code'];
    $product_name = $_POST['product_name'];
    $category_id = $_POST['category_id'] ?: null;
    $price = $_POST['price'];
    $stock_quantity = $_POST['stock_quantity'];
    $min_stock = $_POST['min_stock'];
    $description = $_POST['description'];
    
    $stmt = $pdo->prepare("UPDATE products SET product_code=?, product_name=?, category_id=?, price=?, stock_quantity=?, min_stock=?, description=? WHERE id=?");
    $stmt->execute([$product_code, $product_name, $category_id, $price, $stock_quantity, $min_stock, $description, $id]);
    
    // บันทึก log
    logActivity($pdo, 'UPDATE', "แก้ไขสินค้า: $product_code - $product_name", 'products', $id);
    
    header('Location: products.php?msg=updated');
    exit;
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>แก้ไขสินค้า</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1>✏️ แก้ไขสินค้า</h1>
        </div>
        
        <div class="card" style="max-width: 800px; margin: 0 auto;">
            <form method="POST">
                <div class="form-group">
                    <label>รหัสสินค้า *</label>
                    <input type="text" name="product_code" class="form-control" 
                           value="<?php echo htmlspecialchars($product['product_code']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label>ชื่อสินค้า *</label>
                    <input type="text" name="product_name" class="form-control" 
                           value="<?php echo htmlspecialchars($product['product_name']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label>หมวดหมู่</label>
                    <select name="category_id" class="form-control">
                        <option value="">-- เลือกหมวดหมู่ --</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>"
                                <?php echo $product['category_id'] == $cat['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['category_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>ราคา (บาท) *</label>
                    <input type="number" step="0.01" name="price" class="form-control" 
                           value="<?php echo $product['price']; ?>" required>
                </div>
                
                <div class="form-group">
                    <label>จำนวนสต็อก *</label>
                    <input type="number" name="stock_quantity" class="form-control" 
                           value="<?php echo $product['stock_quantity']; ?>" required>
                </div>
                
                <div class="form-group">
                    <label>สต็อกขั้นต่ำ (แจ้งเตือน) *</label>
                    <input type="number" name="min_stock" class="form-control" 
                           value="<?php echo $product['min_stock']; ?>" required>
                </div>
                
                <div class="form-group">
                    <label>รายละเอียด</label>
                    <textarea name="description" class="form-control" rows="4"><?php echo htmlspecialchars($product['description'] ?? ''); ?></textarea>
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
