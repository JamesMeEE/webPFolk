<?php
require_once 'config.php';
requireLogin();

// เพิ่ม/แก้ไขหมวดหมู่
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category_name = $_POST['category_name'];
    $description = $_POST['description'];
    
    if (isset($_POST['id']) && $_POST['id']) {
        // แก้ไข
        $stmt = $pdo->prepare("UPDATE categories SET category_name=?, description=? WHERE id=?");
        $stmt->execute([$category_name, $description, $_POST['id']]);
        $msg = 'updated';
    } else {
        // เพิ่มใหม่
        $stmt = $pdo->prepare("INSERT INTO categories (category_name, description) VALUES (?, ?)");
        $stmt->execute([$category_name, $description]);
        $msg = 'added';
    }
    header("Location: categories.php?msg=$msg");
    exit;
}

// ลบหมวดหมู่
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
    $stmt->execute([$id]);
    header('Location: categories.php?msg=deleted');
    exit;
}

// ดึงข้อมูลหมวดหมู่
$categories = $pdo->query("SELECT c.*, COUNT(p.id) as product_count 
                           FROM categories c 
                           LEFT JOIN products p ON c.id = p.category_id 
                           GROUP BY c.id 
                           ORDER BY c.category_name")->fetchAll();

// สำหรับแก้ไข
$edit_category = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $edit_category = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการ Catalog</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1>📚 จัดการหมวดหมู่สินค้า (Catalog)</h1>
        </div>
        
        <?php if (isset($_GET['msg'])): ?>
            <div class="alert alert-success">
                <?php 
                    if ($_GET['msg'] == 'added') echo '✅ เพิ่มหมวดหมู่สำเร็จ';
                    if ($_GET['msg'] == 'updated') echo '✅ แก้ไขหมวดหมู่สำเร็จ';
                    if ($_GET['msg'] == 'deleted') echo '✅ ลบหมวดหมู่สำเร็จ';
                ?>
            </div>
        <?php endif; ?>
        
        <div class="content-grid">
            <div class="card">
                <h2><?php echo $edit_category ? '✏️ แก้ไขหมวดหมู่' : '➕ เพิ่มหมวดหมู่ใหม่'; ?></h2>
                <form method="POST">
                    <?php if ($edit_category): ?>
                        <input type="hidden" name="id" value="<?php echo $edit_category['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="form-group">
                        <label>ชื่อหมวดหมู่ *</label>
                        <input type="text" name="category_name" class="form-control" 
                               value="<?php echo htmlspecialchars($edit_category['category_name'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>รายละเอียด</label>
                        <textarea name="description" class="form-control" rows="3"><?php echo htmlspecialchars($edit_category['description'] ?? ''); ?></textarea>
                    </div>
                    
                    <div style="display: flex; gap: 10px;">
                        <button type="submit" class="btn btn-success">💾 บันทึก</button>
                        <?php if ($edit_category): ?>
                            <a href="categories.php" class="btn btn-warning">ยกเลิก</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
            
            <div class="card">
                <h2>📋 รายการหมวดหมู่</h2>
                <table class="simple-table">
                    <thead>
                        <tr>
                            <th>ชื่อหมวดหมู่</th>
                            <th>รายละเอียด</th>
                            <th style="text-align: center;">จำนวนสินค้า</th>
                            <th style="text-align: center;">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($categories) > 0): ?>
                            <?php foreach ($categories as $cat): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($cat['category_name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($cat['description'] ?? '-'); ?></td>
                                    <td style="text-align: center;">
                                        <span class="badge badge-info"><?php echo $cat['product_count']; ?> รายการ</span>
                                    </td>
                                    <td style="text-align: center;">
                                        <div class="actions">
                                            <a href="categories.php?edit=<?php echo $cat['id']; ?>" 
                                               class="btn btn-primary btn-sm">แก้ไข</a>
                                            <?php if ($cat['product_count'] == 0): ?>
                                                <a href="categories.php?delete=<?php echo $cat['id']; ?>" 
                                                   class="btn btn-danger btn-sm"
                                                   onclick="return confirm('ยืนยันการลบหมวดหมู่นี้?')">ลบ</a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" style="text-align: center; color: #999; padding: 40px;">
                                    ยังไม่มีหมวดหมู่
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
