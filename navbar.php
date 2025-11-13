<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<nav class="navbar">
    <div class="nav-container">
        <div class="nav-logo">
            <a href="index.php">🚗 Auto Parts System</a>
        </div>
        <ul class="nav-menu">
            <li><a href="index.php" class="<?php echo $current_page == 'index.php' ? 'active' : ''; ?>">หน้าหลัก</a></li>
            <li><a href="products.php" class="<?php echo in_array($current_page, ['products.php', 'product_add.php', 'product_edit.php']) ? 'active' : ''; ?>">สินค้า</a></li>
            <li><a href="categories.php" class="<?php echo $current_page == 'categories.php' ? 'active' : ''; ?>">Catalog</a></li>
            <?php if (isAdmin()): ?>
                <li><a href="back_orders.php" class="<?php echo $current_page == 'back_orders.php' ? 'active' : ''; ?>">Back Order</a></li>
                <li><a href="activity_logs.php" class="<?php echo $current_page == 'activity_logs.php' ? 'active' : ''; ?>">ประวัติการใช้งาน</a></li>
            <?php endif; ?>
        </ul>
        <div class="nav-user">
            <span><?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
            <a href="logout.php" class="btn-logout">ออกจากระบบ</a>
        </div>
    </div>
</nav>
