<?php
require_once 'config.php';
requireLogin();

// จัดการ OC Transaction
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_oc') {
    $product_id = $_POST['product_id'];
    $quantity = $_POST['quantity'];
    $price = $_POST['price'];
    $delivery_date = $_POST['delivery_date'] ?: null;
    
    // บันทึก transaction
    $stmt = $pdo->prepare("INSERT INTO oc_transactions (product_id, quantity, price, delivery_date, created_by) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$product_id, $quantity, $price, $delivery_date, $_SESSION['user_id']]);
    
    // อัพเดทยอด OC
    $stmt = $pdo->prepare("UPDATE products SET oc_quantity = oc_quantity + ? WHERE id = ?");
    $stmt->execute([$quantity, $product_id]);
    
    // Log
    $stmt = $pdo->prepare("SELECT product_code, product_name FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();
    logActivity($pdo, 'CREATE', "เพิ่ม OC: {$product['product_code']} - {$product['product_name']} จำนวน {$quantity} ชิ้น", 'oc_transactions', $pdo->lastInsertId());
    
    echo json_encode(['success' => true]);
    exit;
}

// จัดการ Invoice Transaction
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_invoice') {
    $product_id = $_POST['product_id'];
    $quantity = $_POST['quantity'];
    $price = $_POST['price'];
    
    // ดึงข้อมูลสินค้า
    $stmt = $pdo->prepare("SELECT oc_quantity, bo_quantity FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch();
    
    // คำนวณ
    $remaining = ($product['oc_quantity'] + $product['bo_quantity']) - $quantity;
    $new_bo = max(0, $remaining);
    
    // บันทึก transaction
    $stmt = $pdo->prepare("INSERT INTO invoice_transactions (product_id, quantity, price, created_by) VALUES (?, ?, ?, ?)");
    $stmt->execute([$product_id, $quantity, $price, $_SESSION['user_id']]);
    
    // อัพเดทสินค้า
    $stmt = $pdo->prepare("UPDATE products SET stock_quantity = stock_quantity + ?, oc_quantity = 0, bo_quantity = ? WHERE id = ?");
    $stmt->execute([$quantity, $new_bo, $product_id]);
    
    // Log
    $stmt = $pdo->prepare("SELECT product_code, product_name FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    $prod = $stmt->fetch();
    logActivity($pdo, 'CREATE', "เพิ่ม Invoice: {$prod['product_code']} - {$prod['product_name']} จำนวน {$quantity} ชิ้น", 'invoice_transactions', $pdo->lastInsertId());
    
    echo json_encode(['success' => true]);
    exit;
}

// ลบสินค้า
if (isset($_GET['delete']) && isAdmin()) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("SELECT product_code, product_name FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $product = $stmt->fetch();
    
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    $stmt->execute([$id]);
    
    if ($product) {
        logActivity($pdo, 'DELETE', "ลบสินค้า: {$product['product_code']} - {$product['product_name']}", 'products', $id);
    }
    
    header('Location: products.php?msg=deleted');
    exit;
}

// ดึงข้อมูลสินค้า
$search = $_GET['search'] ?? '';
$category_filter = $_GET['category'] ?? '';

$sql = "SELECT p.*, c.category_name FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE 1=1";

if ($search) {
    $sql .= " AND (p.product_code LIKE ? OR p.product_name LIKE ?)";
}
if ($category_filter) {
    $sql .= " AND p.category_id = ?";
}
$sql .= " ORDER BY p.id DESC";

$stmt = $pdo->prepare($sql);
$params = [];
if ($search) {
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}
if ($category_filter) {
    $params[] = $category_filter;
}
$stmt->execute($params);
$products = $stmt->fetchAll();

// ดึงหมวดหมู่
$categories = $pdo->query("SELECT * FROM categories ORDER BY category_name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการสินค้า</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .mode-selector {
            display: inline-flex;
            gap: 10px;
            background: #f0f0f0;
            padding: 5px;
            border-radius: 8px;
        }
        .mode-btn {
            padding: 8px 16px;
            border: none;
            background: transparent;
            cursor: pointer;
            border-radius: 5px;
            font-weight: 500;
            transition: all 0.3s;
        }
        .mode-btn.active {
            background: #1e3c72;
            color: white;
        }
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
        }
        .modal-content {
            background: white;
            margin: 10% auto;
            padding: 30px;
            border-radius: 12px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.3);
        }
        .modal-header {
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 20px;
            color: #1e3c72;
        }
        .modal-info {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .modal-info p {
            margin: 5px 0;
        }
        .modal-close {
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            color: #999;
        }
        .modal-close:hover {
            color: #333;
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1>📦 จัดการสินค้า/อะไหล่</h1>
        </div>
        
        <?php if (isset($_GET['msg'])): ?>
            <div class="alert alert-success">
                <?php 
                    if ($_GET['msg'] == 'added') echo '✅ เพิ่มสินค้าสำเร็จ';
                    if ($_GET['msg'] == 'updated') echo '✅ แก้ไขสินค้าสำเร็จ';
                    if ($_GET['msg'] == 'deleted') echo '✅ ลบสินค้าสำเร็จ';
                ?>
            </div>
        <?php endif; ?>
        
        <div class="card">
            <div class="toolbar">
                <div class="search-box">
                    <input type="text" id="searchBox" placeholder="🔍 ค้นหารหัส หรือชื่อสินค้า..." style="min-width: 300px;">
                    <select id="categoryFilter" class="form-control" style="width: 200px;">
                        <option value="">ทุกหมวดหมู่</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>">
                                <?php echo htmlspecialchars($cat['category_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div style="display: flex; gap: 15px; align-items: center;">
                    <div class="mode-selector">
                        <button class="mode-btn active" data-mode="oc" onclick="setMode('oc')">โหมด: เพิ่ม OC</button>
                        <button class="mode-btn" data-mode="invoice" onclick="setMode('invoice')">โหมด: เพิ่ม Invoice</button>
                    </div>
                    <a href="product_add.php" class="btn btn-success">+ เพิ่มสินค้าใหม่</a>
                </div>
            </div>
            
            <table class="data-table">
                <thead>
                    <tr>
                        <th>รหัสสินค้า</th>
                        <th>ชื่อสินค้า</th>
                        <th>สต็อก</th>
                        <th>ยอดสั่ง (OC)</th>
                        <th>Back Order (BO)</th>
                        <th>จัดการ</th>
                    </tr>
                </thead>
                <tbody id="tableBody">
                    <?php if (count($products) > 0): ?>
                        <?php foreach ($products as $product): ?>
                            <tr data-product-id="<?php echo $product['id']; ?>"
                                data-product-code="<?php echo htmlspecialchars($product['product_code']); ?>"
                                data-product-name="<?php echo htmlspecialchars($product['product_name']); ?>">
                                <td><strong><?php echo htmlspecialchars($product['product_code']); ?></strong></td>
                                <td><?php echo htmlspecialchars($product['product_name']); ?></td>
                                <td style="text-align: center;">
                                    <strong><?php echo number_format($product['stock_quantity']); ?></strong>
                                </td>
                                <td style="text-align: center;">
                                    <span class="badge <?php echo $product['oc_quantity'] > 0 ? 'badge-info' : 'badge-secondary'; ?>">
                                        <?php echo number_format($product['oc_quantity']); ?>
                                    </span>
                                </td>
                                <td style="text-align: center;">
                                    <span class="badge <?php echo $product['bo_quantity'] > 0 ? 'badge-warning' : 'badge-secondary'; ?>">
                                        <?php echo number_format($product['bo_quantity']); ?>
                                    </span>
                                </td>
                                <td style="text-align: center;">
                                    <div class="actions">
                                        <a href="product_edit.php?id=<?php echo $product['id']; ?>" 
                                           class="btn btn-primary btn-sm">แก้ไข</a>
                                        <button class="btn btn-success btn-sm action-btn" 
                                                onclick="openModal(<?php echo $product['id']; ?>, '<?php echo htmlspecialchars($product['product_code']); ?>', '<?php echo htmlspecialchars($product['product_name']); ?>')">
                                            <span class="action-text">เพิ่ม OC</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" style="text-align: center; color: #999; padding: 40px;">
                                ไม่พบข้อมูลสินค้า
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Modal -->
    <div id="actionModal" class="modal">
        <div class="modal-content">
            <span class="modal-close" onclick="closeModal()">&times;</span>
            <div class="modal-header" id="modalTitle">เพิ่ม OC</div>
            <div class="modal-info">
                <p><strong>รหัสสินค้า:</strong> <span id="modalProductCode"></span></p>
                <p><strong>ชื่อสินค้า:</strong> <span id="modalProductName"></span></p>
            </div>
            <form id="actionForm" onsubmit="submitAction(event)">
                <input type="hidden" id="modalProductId">
                <input type="hidden" id="modalAction">
                
                <div class="form-group">
                    <label>จำนวน (ชิ้น) *</label>
                    <input type="number" id="modalQuantity" class="form-control" min="1" required autofocus>
                </div>
                
                <div class="form-group">
                    <label>ราคาต่อชิ้น (บาท) *</label>
                    <input type="number" id="modalPrice" class="form-control" step="0.01" min="0" required>
                </div>
                
                <div class="form-group" id="deliveryDateGroup">
                    <label>วันที่ส่งของ</label>
                    <input type="date" id="modalDeliveryDate" class="form-control">
                </div>
                
                <div style="display: flex; gap: 10px; margin-top: 20px;">
                    <button type="submit" class="btn btn-success">✓ ยืนยัน</button>
                    <button type="button" class="btn btn-warning" onclick="closeModal()">ยกเลิก</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        let currentMode = 'oc';
        
        // ตั้งค่าโหมด
        function setMode(mode) {
            currentMode = mode;
            document.querySelectorAll('.mode-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            document.querySelector(`[data-mode="${mode}"]`).classList.add('active');
            
            // เปลี่ยนข้อความปุ่ม
            document.querySelectorAll('.action-text').forEach(span => {
                span.textContent = mode === 'oc' ? 'เพิ่ม OC' : 'เพิ่ม Invoice';
            });
        }
        
        // เปิด Modal
        function openModal(productId, productCode, productName) {
            document.getElementById('modalProductId').value = productId;
            document.getElementById('modalProductCode').textContent = productCode;
            document.getElementById('modalProductName').textContent = productName;
            document.getElementById('modalAction').value = currentMode === 'oc' ? 'add_oc' : 'add_invoice';
            document.getElementById('modalTitle').textContent = currentMode === 'oc' ? 'เพิ่ม OC' : 'เพิ่ม Invoice';
            
            // แสดง/ซ่อนวันที่ส่งของ
            document.getElementById('deliveryDateGroup').style.display = currentMode === 'oc' ? 'block' : 'none';
            
            // รีเซ็ตฟอร์ม
            document.getElementById('actionForm').reset();
            
            document.getElementById('actionModal').style.display = 'block';
            document.getElementById('modalQuantity').focus();
        }
        
        // ปิด Modal
        function closeModal() {
            document.getElementById('actionModal').style.display = 'none';
        }
        
        // ส่งข้อมูล
        async function submitAction(e) {
            e.preventDefault();
            
            const formData = new FormData();
            formData.append('action', document.getElementById('modalAction').value);
            formData.append('product_id', document.getElementById('modalProductId').value);
            formData.append('quantity', document.getElementById('modalQuantity').value);
            formData.append('price', document.getElementById('modalPrice').value);
            if (currentMode === 'oc') {
                formData.append('delivery_date', document.getElementById('modalDeliveryDate').value);
            }
            
            try {
                const response = await fetch('products.php', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();
                
                if (result.success) {
                    closeModal();
                    location.reload();
                }
            } catch (error) {
                alert('เกิดข้อผิดพลาด: ' + error);
            }
        }
        
        // กด Enter เพื่อส่ง
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && document.getElementById('actionModal').style.display === 'block') {
                e.preventDefault();
                document.getElementById('actionForm').dispatchEvent(new Event('submit'));
            }
        });
        
        // Dynamic Search
        const searchBox = document.getElementById('searchBox');
        const categoryFilter = document.getElementById('categoryFilter');
        const tableRows = document.querySelectorAll('.data-table tbody tr');
        
        function filterTable() {
            const searchTerm = searchBox.value.toLowerCase();
            const categoryId = categoryFilter.value;
            let visibleCount = 0;
            
            tableRows.forEach(row => {
                const productCode = row.cells[0]?.textContent.toLowerCase() || '';
                const productName = row.cells[1]?.textContent.toLowerCase() || '';
                const categoryCell = row.cells[2]?.textContent || '';
                const categoryMatch = !categoryId || categoryCell.includes(categoryFilter.options[categoryFilter.selectedIndex].text);
                const searchMatch = !searchTerm || productCode.includes(searchTerm) || productName.includes(searchTerm);
                
                if (searchMatch && categoryMatch) {
                    row.style.display = '';
                    visibleCount++;
                } else {
                    row.style.display = 'none';
                }
            });
        }
        
        searchBox.addEventListener('input', filterTable);
        categoryFilter.addEventListener('change', filterTable);
        
        // ปิด modal เมื่อคลิกข้างนอก
        window.onclick = function(event) {
            const modal = document.getElementById('actionModal');
            if (event.target == modal) {
                closeModal();
            }
        }
    </script>
</body>
</html>
