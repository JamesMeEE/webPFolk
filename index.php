<?php
require_once 'config.php';
requireLogin();

// ดึงสถิติ
$stats = [];

// จำนวนสินค้าทั้งหมด
$stmt = $pdo->query("SELECT COUNT(*) as total FROM products");
$stats['total_products'] = $stmt->fetch()['total'];

// จำนวนสินค้าใกล้หมด
$stmt = $pdo->query("SELECT COUNT(*) as total FROM products WHERE stock_quantity <= min_stock");
$stats['low_stock'] = $stmt->fetch()['total'];

// ยอด OC ทั้งหมด
$stmt = $pdo->query("SELECT SUM(oc_quantity) as total FROM products");
$stats['total_oc'] = $stmt->fetch()['total'] ?? 0;

// ยอด BO ทั้งหมด
$stmt = $pdo->query("SELECT SUM(bo_quantity) as total FROM products");
$stats['total_bo'] = $stmt->fetch()['total'] ?? 0;

// รายการสินค้าที่มี OC สูงสุด
$stmt = $pdo->query("
    SELECT product_code, product_name, oc_quantity 
    FROM products 
    WHERE oc_quantity > 0
    ORDER BY oc_quantity DESC 
    LIMIT 5
");
$top_oc = $stmt->fetchAll();

// รายการสินค้าใกล้หมด
$stmt = $pdo->query("
    SELECT product_code, product_name, stock_quantity, min_stock 
    FROM products 
    WHERE stock_quantity <= min_stock
    ORDER BY stock_quantity ASC 
    LIMIT 5
");
$low_stock_products = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>หน้าหลัก - ระบบจัดการอะไหล่รถยนต์</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1>📊 ภาพรวมระบบ</h1>
            <p>ยินดีต้อนรับ, <?php echo htmlspecialchars($_SESSION['full_name']); ?></p>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card blue">
                <div class="stat-icon">📦</div>
                <div class="stat-info">
                    <h3><?php echo number_format($stats['total_products']); ?></h3>
                    <p>สินค้าทั้งหมด</p>
                </div>
            </div>
            
            <div class="stat-card orange">
                <div class="stat-icon">⚠️</div>
                <div class="stat-info">
                    <h3><?php echo number_format($stats['low_stock']); ?></h3>
                    <p>สินค้าใกล้หมด</p>
                </div>
            </div>
            
            <div class="stat-card green">
                <div class="stat-icon">📋</div>
                <div class="stat-info">
                    <h3><?php echo number_format($stats['total_oc']); ?></h3>
                    <p>ยอดสั่ง OC ทั้งหมด</p>
                </div>
            </div>
            
            <div class="stat-card red">
                <div class="stat-icon">📦</div>
                <div class="stat-info">
                    <h3><?php echo number_format($stats['total_bo']); ?></h3>
                    <p>Back Order ทั้งหมด</p>
                </div>
            </div>
        </div>
        
        <div class="content-grid">
            <div class="card">
                <h2>🏆 สินค้าที่มี OC สูงสุด</h2>
                <table class="simple-table">
                    <thead>
                        <tr>
                            <th>รหัสสินค้า</th>
                            <th>ชื่อสินค้า</th>
                            <th style="text-align: right;">ยอด OC</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($top_oc) > 0): ?>
                            <?php foreach ($top_oc as $product): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($product['product_code']); ?></td>
                                    <td><?php echo htmlspecialchars($product['product_name']); ?></td>
                                    <td style="text-align: right;">
                                        <span class="badge badge-info"><?php echo number_format($product['oc_quantity']); ?> ชิ้น</span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" style="text-align: center; color: #999;">ยังไม่มีข้อมูล</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="card">
                <h2>⚠️ สินค้าใกล้หมด</h2>
                <table class="simple-table">
                    <thead>
                        <tr>
                            <th>รหัสสินค้า</th>
                            <th>ชื่อสินค้า</th>
                            <th style="text-align: right;">สต็อกคงเหลือ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($low_stock_products) > 0): ?>
                            <?php foreach ($low_stock_products as $product): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($product['product_code']); ?></td>
                                    <td><?php echo htmlspecialchars($product['product_name']); ?></td>
                                    <td style="text-align: right;">
                                        <span class="badge badge-danger"><?php echo number_format($product['stock_quantity']); ?> ชิ้น</span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" style="text-align: center; color: #999;">ไม่มีสินค้าใกล้หมด</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <div class="quick-links">
            <h2>🔗 เมนูด่วน</h2>
            <div class="links-grid">
                <a href="products.php" class="link-card">
                    <span class="link-icon">📦</span>
                    <span>จัดการสินค้า</span>
                </a>
                <a href="categories.php" class="link-card">
                    <span class="link-icon">📚</span>
                    <span>จัดการ Catalog</span>
                </a>
                <?php if (isAdmin()): ?>
                <a href="back_orders.php" class="link-card">
                    <span class="link-icon">📋</span>
                    <span>Back Order</span>
                </a>
                <a href="activity_logs.php" class="link-card">
                    <span class="link-icon">📜</span>
                    <span>ประวัติการใช้งาน</span>
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
