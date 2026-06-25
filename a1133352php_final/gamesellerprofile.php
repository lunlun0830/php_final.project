<?php
session_start();
include('gamedb.php');
include('gameadmin_helpers.php');
include('gamemarket_helpers.php');

ensure_admin_schema($conn);
ensure_market_schema($conn);

$seller = isset($_GET['seller']) ? trim($_GET['seller']) : '';

if ($seller === '') {
    echo "<script>alert('找不到賣家帳號'); location.href='gameindex.php';</script>";
    exit();
}

$user_sql = "SELECT id, username FROM users WHERE username = ?";
$user_stmt = mysqli_prepare($conn, $user_sql);
mysqli_stmt_bind_param($user_stmt, "s", $seller);
mysqli_stmt_execute($user_stmt);
$user_result = mysqli_stmt_get_result($user_stmt);
$seller_user = mysqli_fetch_assoc($user_result);

if (!$seller_user) {
    echo "<script>alert('賣家不存在'); location.href='gameindex.php';</script>";
    exit();
}

$stats_sql = "SELECT COUNT(*) AS completed_count, AVG(rating) AS avg_rating
              FROM orders
              WHERE seller_name = ? AND status = 'completed' AND rating IS NOT NULL";
$stats_stmt = mysqli_prepare($conn, $stats_sql);
mysqli_stmt_bind_param($stats_stmt, "s", $seller);
mysqli_stmt_execute($stats_stmt);
$stats_result = mysqli_stmt_get_result($stats_stmt);
$stats = mysqli_fetch_assoc($stats_result);
$completed_count = (int)($stats['completed_count'] ?? 0);
$avg_rating = $stats['avg_rating'] !== null ? round((float)$stats['avg_rating'], 1) : 0;

$active_sql = "SELECT COUNT(*) AS active_count FROM items WHERE seller = ? AND is_sold = 0 AND is_removed = 0";
$active_stmt = mysqli_prepare($conn, $active_sql);
mysqli_stmt_bind_param($active_stmt, "s", $seller);
mysqli_stmt_execute($active_stmt);
$active_result = mysqli_stmt_get_result($active_stmt);
$active_row = mysqli_fetch_assoc($active_result);
$active_count = (int)($active_row['active_count'] ?? 0);

$items_sql = "SELECT * FROM items WHERE seller = ? AND is_sold = 0 AND is_removed = 0 ORDER BY id DESC";
$items_stmt = mysqli_prepare($conn, $items_sql);
mysqli_stmt_bind_param($items_stmt, "s", $seller);
mysqli_stmt_execute($items_stmt);
$items_result = mysqli_stmt_get_result($items_stmt);

$reviews_sql = "SELECT o.id, o.item_title, o.rating, o.comment, o.created_at, u.username AS buyer_name
                FROM orders o
                LEFT JOIN users u ON o.buyer_id = u.id
                WHERE o.seller_name = ?
                  AND o.status = 'completed'
                  AND o.rating IS NOT NULL
                  AND o.comment IS NOT NULL
                  AND o.comment <> ''
                ORDER BY o.id DESC
                LIMIT 12";
$reviews_stmt = mysqli_prepare($conn, $reviews_sql);
mysqli_stmt_bind_param($reviews_stmt, "s", $seller);
mysqli_stmt_execute($reviews_stmt);
$reviews_result = mysqli_stmt_get_result($reviews_stmt);

function seller_stars($rating) {
    $rating = (int)$rating;
    if ($rating < 0) {
        $rating = 0;
    }
    if ($rating > 5) {
        $rating = 5;
    }
    return str_repeat('★', $rating) . str_repeat('☆', 5 - $rating);
}
?>

<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="arena-ui-v2.css">
    <title><?php echo htmlspecialchars($seller); ?> 的賣家頁 | 2486 遊戲交易平台</title>
    <style>
        body { font-family: 'Microsoft JhengHei', sans-serif; background: #121212; color: #fff; margin: 0; padding: 20px; }
        .container { max-width: 1080px; margin: auto; }
        .navbar { background: #1e1e1e; padding: 15px 20px; border-radius: 8px; display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #00ff00; margin-bottom: 20px; }
        .navbar .logo { font-size: 24px; font-weight: bold; color: #00ff00; text-decoration: none; }
        .navbar .menu a { color: #fff; text-decoration: none; margin-left: 15px; font-weight: bold; }
        .navbar .menu a:hover { color: #00ff00; }
        .back-link { color: #aaa; text-decoration: none; display: inline-block; margin-bottom: 15px; }
        .profile-header { background: #1e1e1e; border: 1px solid #333; border-radius: 8px; padding: 24px; margin-bottom: 22px; }
        .profile-title { display: flex; justify-content: space-between; align-items: flex-start; gap: 18px; flex-wrap: wrap; }
        h1 { margin: 0; color: #fff; }
        .seller-name { color: #00ff00; }
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 14px; margin-top: 20px; }
        .stat-card { background: #171717; border: 1px solid #333; border-radius: 8px; padding: 16px; }
        .stat-label { color: #888; font-size: 13px; margin-bottom: 8px; }
        .stat-value { font-size: 26px; font-weight: bold; color: #fff; }
        .stars { color: #ffcc00; letter-spacing: 1px; }
        .section-title { color: #00ff00; border-bottom: 1px solid #333; padding-bottom: 10px; margin: 28px 0 16px; }
        .item-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 20px; }
        .item-card, .review-card { background: #1e1e1e; border: 1px solid #333; border-radius: 8px; padding: 16px; }
        .item-image { width: 100%; aspect-ratio: 16 / 9; object-fit: cover; display: block; border-radius: 5px; background: #292929; margin-bottom: 12px; }
        .item-image-empty { aspect-ratio: 16 / 9; display: grid; place-items: center; border-radius: 5px; color: #777; background: #292929; margin-bottom: 12px; }
        .item-card:hover { border-color: #00ff00; }
        .tag { background: #333; color: #00ff00; font-size: 12px; padding: 3px 8px; border-radius: 12px; display: inline-block; }
        .item-card h3 { min-height: 48px; margin: 10px 0; font-size: 18px; }
        .item-card h3 a { color: #fff; text-decoration: none; }
        .item-card h3 a:hover { color: #00ff00; }
        .price { color: #ff4500; font-size: 20px; font-weight: bold; margin: 10px 0; }
        .meta { font-size: 13px; color: #aaa; margin: 5px 0; }
        .btn-detail { background: #00d4ff; color: #000; border: none; padding: 9px 12px; font-weight: bold; border-radius: 4px; width: 100%; text-decoration: none; display: block; box-sizing: border-box; text-align: center; margin-top: 12px; }
        .review-list { display: grid; gap: 14px; }
        .review-top { display: flex; justify-content: space-between; gap: 12px; flex-wrap: wrap; color: #aaa; font-size: 13px; margin-bottom: 8px; }
        .review-title { color: #fff; font-weight: bold; margin-bottom: 8px; }
        .review-comment { color: #ddd; line-height: 1.7; white-space: pre-wrap; }
        .empty { background: #1e1e1e; border: 1px dashed #444; color: #888; text-align: center; padding: 36px; border-radius: 8px; }
    </style>
</head>
<body>
<div class="container">
    <div class="navbar">
        <a href="gameindex.php" class="logo">2486 遊戲交易平台</a>
        <div class="menu">
            <?php if (isset($_SESSION['user_id'])): ?>
                <span style="color: #aaa;">歡迎，<?php echo htmlspecialchars($_SESSION['username']); ?></span>
                <a href="gamecart.php" style="color: #00d4ff;">購物車</a>
                <a href="gamemyorder.php">我的訂單</a>
                <a href="gamesellerindex.php" style="color: #00ff00;">賣家中心</a>
                <a href="gamesellerorder.php" style="color: #ffaa00;">銷售訂單</a>
                <a href="gamelogout.php" style="color: #ff3333;">登出</a>
            <?php else: ?>
                <a href="gamelogin.php">登入</a>
                <a href="gameregister.php" style="color: #00ff00;">註冊</a>
            <?php endif; ?>
        </div>
    </div>

    <a href="gameindex.php" class="back-link">返回商品列表</a>

    <div class="profile-header">
        <div class="profile-title">
            <div>
                <h1><span class="seller-name"><?php echo htmlspecialchars($seller); ?></span> 的賣家公開頁</h1>
                <p style="color:#aaa; margin: 10px 0 0;">查看賣家的上架商品、交易紀錄與買家評價。</p>
            </div>
            <div class="stars" style="font-size: 22px;">
                <?php echo $avg_rating > 0 ? seller_stars((int)round($avg_rating)) : '尚無評分'; ?>
            </div>
        </div>

        <div class="stats">
            <div class="stat-card">
                <div class="stat-label">平均評分</div>
                <div class="stat-value"><?php echo $avg_rating > 0 ? $avg_rating . ' / 5' : '尚無'; ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">完成交易數</div>
                <div class="stat-value"><?php echo number_format($completed_count); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">目前上架商品</div>
                <div class="stat-value"><?php echo number_format($active_count); ?></div>
            </div>
        </div>
    </div>

    <h2 class="section-title">賣家商品</h2>
    <div class="item-grid">
        <?php if (mysqli_num_rows($items_result) > 0): ?>
            <?php while ($item = mysqli_fetch_assoc($items_result)): ?>
                <div class="item-card">
                    <?php if (!empty($item['image_url'])): ?>
                        <img class="item-image" src="<?php echo htmlspecialchars($item['image_url']); ?>" alt="<?php echo htmlspecialchars($item['title']); ?>">
                    <?php else: ?>
                        <div class="item-image-empty">尚無商品圖片</div>
                    <?php endif; ?>
                    <span class="tag"><?php echo htmlspecialchars($item['category']); ?></span>
                    <h3><a href="gameitem.php?id=<?php echo $item['id']; ?>"><?php echo htmlspecialchars($item['title']); ?></a></h3>
                    <div class="price">$<?php echo number_format($item['price']); ?></div>
                    <div class="meta">遊戲：<?php echo htmlspecialchars($item['game_name'] ?? '未填寫'); ?></div>
                    <div class="meta">伺服器：<?php echo htmlspecialchars($item['server_name'] ?? '未填寫'); ?></div>
                    <a href="gameitem.php?id=<?php echo $item['id']; ?>" class="btn-detail">查看詳細</a>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="empty" style="grid-column: 1/-1;">這位賣家目前沒有上架中的商品</div>
        <?php endif; ?>
    </div>

    <h2 class="section-title">評價留言</h2>
    <div class="review-list">
        <?php if (mysqli_num_rows($reviews_result) > 0): ?>
            <?php while ($review = mysqli_fetch_assoc($reviews_result)): ?>
                <div class="review-card">
                    <div class="review-top">
                        <span><?php echo htmlspecialchars($review['buyer_name'] ?? '買家'); ?> 評價</span>
                        <span><?php echo htmlspecialchars($review['created_at'] ?? ''); ?></span>
                    </div>
                    <div class="review-title">
                        <span class="stars"><?php echo seller_stars($review['rating']); ?></span>
                        <?php echo htmlspecialchars($review['item_title']); ?>
                    </div>
                    <div class="review-comment"><?php echo htmlspecialchars($review['comment']); ?></div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="empty">目前還沒有買家留下評價</div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
