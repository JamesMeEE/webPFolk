<?php
require_once 'config.php';
requireLogin();

// ตรวจสอบว่าเป็น admin หรือไม่
if (!isAdmin()) {
    header('Location: index.php');
    exit;
}

// ดึงข้อมูล back orders
$status_filter = $_GET['status'] ?? '';

$sql = "SELECT bo.*, p.product_code, p.product_name 
        FROM back_orders bo 
        JOIN products p ON bo.product_id = p.id 
        WHERE 1=1";
if ($status_filter) {
    $sql .= " AND bo.status = ?";
}
$sql .= " ORDER BY bo.order_date DESC";

$stmt = $pdo->prepare($sql);
if ($status_filter) {
    $stmt->execute([$status_filter]);
} else {
    $stmt->execute();
}
$back_orders = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Back Order</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1>📦 สินค้าค้างส่ง (Back Order)</h1>
            <p>รายการสินค้าที่รอเข้าสต็อกเพื่อส่งให้ลูกค้า</p>
        </div>
        
        <div class="card">
            <div class="toolbar">
                <input type="text" id="searchBox" placeholder="🔍 ค้นหารหัสสินค้า, ชื่อสินค้า, หรือลูกค้า..." style="min-width: 350px; padding: 10px 15px; border: 2px solid #e0e0e0; border-radius: 6px;">
                <select id="statusFilter" class="form-control" style="width: 250px;">
                    <option value="">ทุกสถานะ</option>
                    <option value="waiting">รอสินค้า</option>
                    <option value="processing">กำลังดำเนินการ</option>
                    <option value="completed">เสร็จสิ้น</option>
                </select>
            </div>
            
            <table class="data-table">
                <thead>
                    <tr>
                        <th>รหัสสินค้า</th>
                        <th>ชื่อสินค้า</th>
                        <th style="text-align: center;">จำนวน</th>
                        <th>ชื่อลูกค้า</th>
                        <th>วันที่สั่ง</th>
                        <th>วันที่คาดว่าจะได้</th>
                        <th style="text-align: center;">สถานะ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($back_orders) > 0): ?>
                        <?php foreach ($back_orders as $bo): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($bo['product_code']); ?></strong></td>
                                <td><?php echo htmlspecialchars($bo['product_name']); ?></td>
                                <td style="text-align: center;"><?php echo number_format($bo['quantity']); ?></td>
                                <td><?php echo htmlspecialchars($bo['customer_name']); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($bo['order_date'])); ?></td>
                                <td><?php echo $bo['expected_date'] ? date('d/m/Y', strtotime($bo['expected_date'])) : '-'; ?></td>
                                <td style="text-align: center;">
                                    <?php
                                        $badge_class = [
                                            'waiting' => 'badge-warning',
                                            'processing' => 'badge-info',
                                            'completed' => 'badge-success'
                                        ];
                                        $status_text = [
                                            'waiting' => 'รอสินค้า',
                                            'processing' => 'กำลังดำเนินการ',
                                            'completed' => 'เสร็จสิ้น'
                                        ];
                                    ?>
                                    <span class="badge <?php echo $badge_class[$bo['status']]; ?>">
                                        <?php echo $status_text[$bo['status']]; ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" style="text-align: center; color: #999; padding: 40px;">
                                ไม่มีสินค้าค้างส่ง
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <script>
        // Dynamic Search and Filter
        const searchBox = document.getElementById('searchBox');
        const statusFilter = document.getElementById('statusFilter');
        const tableRows = document.querySelectorAll('.data-table tbody tr');
        
        function filterTable() {
            const searchTerm = searchBox.value.toLowerCase();
            const statusValue = statusFilter.value;
            let visibleCount = 0;
            
            tableRows.forEach(row => {
                if (row.cells.length === 1) return; // Skip "no data" row
                
                const productCode = row.cells[0]?.textContent.toLowerCase() || '';
                const productName = row.cells[1]?.textContent.toLowerCase() || '';
                const customerName = row.cells[3]?.textContent.toLowerCase() || '';
                const statusBadge = row.cells[6]?.querySelector('.badge');
                
                let statusMatch = true;
                if (statusValue && statusBadge) {
                    const badgeClasses = statusBadge.className;
                    statusMatch = badgeClasses.includes(`badge-${statusValue === 'waiting' ? 'warning' : statusValue === 'processing' ? 'info' : 'success'}`);
                }
                
                const searchMatch = !searchTerm || 
                    productCode.includes(searchTerm) || 
                    productName.includes(searchTerm) || 
                    customerName.includes(searchTerm);
                
                if (searchMatch && statusMatch) {
                    row.style.display = '';
                    visibleCount++;
                } else {
                    row.style.display = 'none';
                }
            });
        }
        
        searchBox.addEventListener('input', filterTable);
        statusFilter.addEventListener('change', filterTable);
    </script>
</body>
</html>
