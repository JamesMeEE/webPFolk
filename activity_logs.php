<?php
require_once 'config.php';
requireLogin();

// ตรวจสอบว่าเป็น admin หรือไม่
if (!isAdmin()) {
    header('Location: index.php');
    exit;
}

// ดึงข้อมูล activity logs
$filter_user = $_GET['user_id'] ?? '';
$filter_action = $_GET['action_type'] ?? '';
$filter_date = $_GET['date'] ?? '';

$sql = "SELECT * FROM activity_logs WHERE 1=1";
$params = [];

if ($filter_user) {
    $sql .= " AND user_id = ?";
    $params[] = $filter_user;
}
if ($filter_action) {
    $sql .= " AND action_type = ?";
    $params[] = $filter_action;
}
if ($filter_date) {
    $sql .= " AND DATE(created_at) = ?";
    $params[] = $filter_date;
}

$sql .= " ORDER BY created_at DESC LIMIT 500";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll();

// ดึงรายชื่อผู้ใช้
$users = $pdo->query("SELECT id, username, full_name FROM users ORDER BY full_name")->fetchAll();

// สถิติ
$today_logs = $pdo->query("SELECT COUNT(*) as total FROM activity_logs WHERE DATE(created_at) = CURDATE()")->fetch()['total'];
$total_logs = $pdo->query("SELECT COUNT(*) as total FROM activity_logs")->fetch()['total'];
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ประวัติการใช้งาน</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .log-detail {
            font-size: 13px;
            color: #666;
        }
        .action-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
        }
        .action-LOGIN { background: #d1ecf1; color: #0c5460; }
        .action-LOGOUT { background: #f8d7da; color: #721c24; }
        .action-CREATE { background: #d4edda; color: #155724; }
        .action-UPDATE { background: #fff3cd; color: #856404; }
        .action-DELETE { background: #f8d7da; color: #721c24; }
        .action-VIEW { background: #e7e7e7; color: #383d41; }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>
    
    <div class="container">
        <div class="page-header">
            <h1>📜 ประวัติการใช้งานระบบ</h1>
            <p>บันทึกการกระทำทั้งหมดในระบบ</p>
        </div>
        
        <div class="stats-grid" style="margin-bottom: 30px;">
            <div class="stat-card blue">
                <div class="stat-icon">📊</div>
                <div class="stat-info">
                    <h3><?php echo number_format($total_logs); ?></h3>
                    <p>ประวัติทั้งหมด</p>
                </div>
            </div>
            
            <div class="stat-card green">
                <div class="stat-icon">📅</div>
                <div class="stat-info">
                    <h3><?php echo number_format($today_logs); ?></h3>
                    <p>ประวัติวันนี้</p>
                </div>
            </div>
        </div>
        
        <div class="card">
            <div class="toolbar">
                <form method="GET" style="display: flex; gap: 10px; flex-wrap: wrap;">
                    <select name="user_id" class="form-control" style="width: 200px;">
                        <option value="">ทุกผู้ใช้</option>
                        <?php foreach ($users as $user): ?>
                            <option value="<?php echo $user['id']; ?>" 
                                <?php echo $filter_user == $user['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($user['full_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    
                    <select name="action_type" class="form-control" style="width: 150px;">
                        <option value="">ทุกประเภท</option>
                        <option value="LOGIN" <?php echo $filter_action == 'LOGIN' ? 'selected' : ''; ?>>เข้าสู่ระบบ</option>
                        <option value="LOGOUT" <?php echo $filter_action == 'LOGOUT' ? 'selected' : ''; ?>>ออกจากระบบ</option>
                        <option value="CREATE" <?php echo $filter_action == 'CREATE' ? 'selected' : ''; ?>>สร้าง</option>
                        <option value="UPDATE" <?php echo $filter_action == 'UPDATE' ? 'selected' : ''; ?>>แก้ไข</option>
                        <option value="DELETE" <?php echo $filter_action == 'DELETE' ? 'selected' : ''; ?>>ลบ</option>
                        <option value="VIEW" <?php echo $filter_action == 'VIEW' ? 'selected' : ''; ?>>ดู</option>
                    </select>
                    
                    <input type="date" name="date" class="form-control" style="width: 180px;" 
                           value="<?php echo htmlspecialchars($filter_date); ?>">
                    
                    <button type="submit" class="btn btn-primary">กรอง</button>
                    <?php if ($filter_user || $filter_action || $filter_date): ?>
                        <a href="activity_logs.php" class="btn btn-warning">ล้างตัวกรอง</a>
                    <?php endif; ?>
                </form>
            </div>
            
            <table class="data-table">
                <thead>
                    <tr>
                        <th style="width: 180px;">วันเวลา</th>
                        <th style="width: 150px;">ผู้ใช้</th>
                        <th style="width: 100px;">การกระทำ</th>
                        <th>รายละเอียด</th>
                        <th style="width: 120px;">IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($logs) > 0): ?>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td><?php echo date('d/m/Y H:i:s', strtotime($log['created_at'])); ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($log['full_name']); ?></strong><br>
                                    <span style="font-size: 12px; color: #999;">
                                        @<?php echo htmlspecialchars($log['username']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="action-badge action-<?php echo $log['action_type']; ?>">
                                        <?php echo $log['action_type']; ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="log-detail">
                                        <?php echo htmlspecialchars($log['action_detail']); ?>
                                        <?php if ($log['table_name']): ?>
                                            <br><small style="color: #999;">
                                                ตาราง: <?php echo htmlspecialchars($log['table_name']); ?>
                                                <?php if ($log['record_id']): ?>
                                                    | ID: <?php echo $log['record_id']; ?>
                                                <?php endif; ?>
                                            </small>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td style="font-size: 12px; color: #666;">
                                    <?php echo htmlspecialchars($log['ip_address']); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" style="text-align: center; color: #999; padding: 40px;">
                                ไม่พบประวัติการใช้งาน
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
            
            <?php if (count($logs) >= 500): ?>
                <div style="padding: 15px; text-align: center; color: #666; background: #f8f9fa; margin-top: 10px; border-radius: 6px;">
                    ⚠️ แสดงเฉพาะ 500 รายการล่าสุด กรุณาใช้ตัวกรองเพื่อค้นหาที่เจาะจงมากขึ้น
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
