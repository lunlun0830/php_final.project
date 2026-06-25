<?php
session_start();
include('gamedb.php');
include('gameadmin_helpers.php');
include('gamemarket_helpers.php');

ensure_admin_schema($conn);
ensure_market_schema($conn);

if (!isset($_SESSION['user_id'])) {
    header('Location: gamelogin.php');
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$sql = "SELECT i.*, f.created_at AS favorited_at
        FROM favorites f
        INNER JOIN items i ON i.id = f.item_id
        WHERE f.user_id = ? AND i.is_removed = 0
        ORDER BY f.id DESC";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="arena-ui-v2.css">
    <title>我的收藏 | 2486 遊戲交易平台</title>
    <style>
        body { font-family: 'Microsoft JhengHei', sans-serif; background: #121212; color: #fff; margin: 0; padding: 20px; }
        .container { max-width: 1100px; margin: auto; }
        .header { display: flex; justify-content: space-between; align-items: center; gap: 16px; border-bottom: 2px solid #00ff00; padding-bottom: 14px; margin-bottom: 24px; }
        h1 { color: #00ff00; margin: 0; }
        .back { color: #aaa; text-decoration: none; }
        .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 20px; }
        .card { background: #1e1e1e; border: 1px solid #333; border-radius: 8px; overflow: hidden; }
        .image { width: 100%; aspect-ratio: 16 / 9; object-fit: cover; display: block; background: #292929; }
        .image-empty { aspect-ratio: 16 / 9; display: grid; place-items: center; color: #777; background: #292929; }
        .content { padding: 16px; }
        .tag { color: #00ff00; font-size: 13px; }
        h3 { margin: 8px 0; min-height: 48px; }
        h3 a { color: #fff; text-decoration: none; }
        .price { color: #ff6542; font-size: 21px; font-weight: bold; margin: 10px 0; }
        .meta { color: #aaa; font-size: 13px; margin: 5px 0; }
        .actions { display: grid; grid-template-columns: 1fr auto; gap: 8px; margin-top: 14px; }
        .detail, button { border: 0; border-radius: 4px; padding: 10px 12px; font-weight: bold; cursor: pointer; }
        .detail { background: #00d4ff; color: #000; text-align: center; text-decoration: none; }
        button { background: #3b3b3b; color: #ff7777; }
        form { margin: 0; }
        .empty { grid-column: 1 / -1; color: #888; text-align: center; padding: 70px 0; }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <h1>我的收藏</h1>
        <a href="gameindex.php" class="back">返回商品列表</a>
    </div>
    <div class="grid">
        <?php if (mysqli_num_rows($result) > 0): ?>
            <?php while ($item = mysqli_fetch_assoc($result)): ?>
                <article class="card">
                    <?php if (!empty($item['image_url'])): ?>
                        <img class="image" src="<?php echo htmlspecialchars($item['image_url']); ?>" alt="<?php echo htmlspecialchars($item['title']); ?>">
                    <?php else: ?>
                        <div class="image-empty">尚無商品圖片</div>
                    <?php endif; ?>
                    <div class="content">
                        <div class="tag"><?php echo htmlspecialchars($item['category']); ?></div>
                        <h3><a href="gameitem.php?id=<?php echo $item['id']; ?>"><?php echo htmlspecialchars($item['title']); ?></a></h3>
                        <div class="price">$<?php echo number_format($item['price']); ?></div>
                        <div class="meta">遊戲：<?php echo htmlspecialchars($item['game_name'] ?? '未填寫'); ?></div>
                        <div class="meta">賣家：<?php echo htmlspecialchars($item['seller']); ?></div>
                        <div class="actions">
                            <a class="detail" href="gameitem.php?id=<?php echo $item['id']; ?>">查看商品</a>
                            <form action="gamefavorite.php" method="POST">
                                <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                                <input type="hidden" name="action" value="remove">
                                <input type="hidden" name="return_to" value="gamefavorites.php">
                                <button type="submit">取消收藏</button>
                            </form>
                        </div>
                    </div>
                </article>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="empty">目前還沒有收藏商品。</div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
