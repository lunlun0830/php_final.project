<?php
session_start();
include('gamedb.php');
include('gamenotification_helpers.php');

if (!isset($_SESSION['user_id'])) {
    header("Location: gamelogin.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];
ensure_notifications_table($conn);

if (isset($_POST['mark_all_read'])) {
    $sql = "UPDATE notifications SET is_read = 1 WHERE user_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    echo "<script>location.href='gamenotifications.php';</script>";
    exit();
}

if (isset($_GET['read'])) {
    $notification_id = (int)$_GET['read'];
    $sql = "UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ii", $notification_id, $user_id);
    mysqli_stmt_execute($stmt);
}

$sql = "SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 80";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$unread_count = unread_notification_count($conn, $user_id);
?>

<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="arena-ui-v2.css">
    <title>通知中心 | 2486 遊戲交易平台</title>
    <style>
        body { font-family: 'Microsoft JhengHei', sans-serif; background: #121212; color: #fff; margin: 0; padding: 20px; }
        .container { max-width: 920px; margin: auto; }
        .navbar { background: #1e1e1e; padding: 15px 20px; border-radius: 8px; display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #00ff00; margin-bottom: 20px; }
        .navbar .logo { font-size: 24px; font-weight: bold; color: #00ff00; text-decoration: none; }
        .navbar .menu a { color: #fff; text-decoration: none; margin-left: 15px; font-weight: bold; }
        .header { display: flex; justify-content: space-between; gap: 12px; align-items: center; border-bottom: 2px solid #ffcc00; padding-bottom: 12px; margin-bottom: 18px; }
        h1 { color: #ffcc00; margin: 0; }
        .btn-read { background: #ffcc00; color: #000; border: none; padding: 9px 16px; font-weight: bold; border-radius: 4px; cursor: pointer; }
        .notice-card { background: #1e1e1e; border: 1px solid #333; border-radius: 8px; padding: 16px; margin-bottom: 12px; }
        .notice-card.unread { border-color: #ffcc00; background: #241f12; }
        .notice-top { display: flex; justify-content: space-between; gap: 12px; color: #888; font-size: 13px; margin-bottom: 8px; }
        .notice-title { color: #fff; font-size: 18px; font-weight: bold; margin-bottom: 8px; }
        .notice-message { color: #ddd; line-height: 1.7; }
        .notice-actions { margin-top: 12px; display: flex; gap: 12px; flex-wrap: wrap; }
        .notice-actions a { color: #00d4ff; text-decoration: none; font-weight: bold; }
        .badge { background: #ff3333; color: #fff; border-radius: 10px; font-size: 12px; padding: 2px 8px; }
        .empty { background: #1e1e1e; border: 1px dashed #444; color: #888; text-align: center; padding: 48px; border-radius: 8px; }
    </style>
</head>
<body>
<div class="container">
    <div class="navbar">
        <a href="gameindex.php" class="logo">2486 遊戲交易平台</a>
        <div class="menu">
            <a href="gameindex.php">商品列表</a>
            <a href="gamecart.php" style="color: #00d4ff;">購物車</a>
            <a href="gamemyorder.php">我的訂單</a>
            <a href="gamesellerindex.php" style="color: #00ff00;">賣家中心</a>
        </div>
    </div>

    <div class="header">
        <h1>通知中心 <?php if ($unread_count > 0): ?><span class="badge"><?php echo $unread_count; ?> 未讀</span><?php endif; ?></h1>
        <?php if ($unread_count > 0): ?>
            <form action="gamenotifications.php" method="POST">
                <button type="submit" name="mark_all_read" class="btn-read">全部標記已讀</button>
            </form>
        <?php endif; ?>
    </div>

    <?php if (mysqli_num_rows($result) > 0): ?>
        <?php while ($row = mysqli_fetch_assoc($result)): ?>
            <div class="notice-card <?php echo ((int)$row['is_read'] === 0) ? 'unread' : ''; ?>">
                <div class="notice-top">
                    <span><?php echo htmlspecialchars($row['type']); ?></span>
                    <span><?php echo htmlspecialchars($row['created_at']); ?></span>
                </div>
                <div class="notice-title"><?php echo htmlspecialchars($row['title']); ?></div>
                <div class="notice-message"><?php echo htmlspecialchars($row['message']); ?></div>
                <div class="notice-actions">
                    <?php if (!empty($row['link'])): ?>
                        <a href="<?php echo htmlspecialchars($row['link']); ?>">前往查看</a>
                    <?php endif; ?>
                    <?php if ((int)$row['is_read'] === 0): ?>
                        <a href="gamenotifications.php?read=<?php echo $row['id']; ?>">標記已讀</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="empty">目前沒有通知</div>
    <?php endif; ?>
</div>
</body>
</html>
