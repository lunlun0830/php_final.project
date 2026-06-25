<?php
session_start();
include('gamedb.php');
include('gameadmin_helpers.php');
include('gamemarket_helpers.php');

ensure_admin_schema($conn);
ensure_market_schema($conn);

$item_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$current_username = isset($_SESSION['username']) ? $_SESSION['username'] : '';

if ($item_id <= 0) {
    echo "<script>alert('商品 ID 錯誤'); location.href='gameindex.php';</script>";
    exit();
}

$sql = "SELECT * FROM items WHERE id = ? AND is_removed = 0";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $item_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) === 0) {
    echo "<script>alert('找不到商品'); location.href='gameindex.php';</script>";
    exit();
}

$item = mysqli_fetch_assoc($result);
$is_sold = (int)$item['is_sold'] === 1;
$is_owner = isset($_SESSION['user_id']) && $item['seller'] === $current_username;
$favorite_ids = isset($_SESSION['user_id']) ? favorite_item_ids($conn, (int)$_SESSION['user_id']) : [];
$is_favorite = isset($favorite_ids[$item_id]);
$game_name = !empty($item['game_name']) ? $item['game_name'] : '未填寫';
$server_name = !empty($item['server_name']) ? $item['server_name'] : '未填寫';
$trade_method = !empty($item['trade_method']) ? $item['trade_method'] : '未填寫';
$description = !empty($item['description']) ? $item['description'] : '賣家尚未填寫商品說明。';
$created_at = !empty($item['created_at']) ? $item['created_at'] : '未記錄';
?>

<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="arena-ui-v2.css">
    <title><?php echo htmlspecialchars($item['title']); ?> | 2486 遊戲交易平台</title>
    <style>
        body { font-family: 'Microsoft JhengHei', sans-serif; background: #121212; color: #fff; margin: 0; padding: 20px; }
        .container { max-width: 900px; margin: auto; }
        .navbar { background: #1e1e1e; padding: 15px 20px; border-radius: 8px; display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #00ff00; margin-bottom: 20px; }
        .navbar .logo { font-size: 24px; font-weight: bold; color: #00ff00; text-decoration: none; }
        .navbar .menu a { color: #fff; text-decoration: none; margin-left: 15px; font-weight: bold; }
        .back-link { color: #aaa; text-decoration: none; display: inline-block; margin-bottom: 15px; }
        .detail-box { background: #1e1e1e; border: 1px solid #333; border-radius: 8px; padding: 24px; }
        .hero-image { width: 100%; max-height: 480px; object-fit: contain; display: block; background: #171717; border-radius: 6px; margin-bottom: 20px; }
        .tag { background: #333; color: #00ff00; font-size: 13px; padding: 4px 10px; border-radius: 12px; display: inline-block; }
        h1 { margin: 16px 0 12px; color: #fff; }
        .price { color: #ff4500; font-size: 32px; font-weight: bold; margin: 18px 0; }
        .info-grid { display: grid; grid-template-columns: 140px 1fr; gap: 12px; margin: 20px 0; }
        .info-label { color: #888; }
        .info-value { color: #fff; }
        .section-title { color: #00ff00; margin: 24px 0 10px; font-size: 18px; }
        .description-box { background: #171717; border: 1px solid #333; border-radius: 8px; padding: 16px; line-height: 1.8; white-space: pre-wrap; margin-top: 10px; }
        .status-on { color: #00ff00; font-weight: bold; }
        .status-off { color: #aaa; font-weight: bold; }
        .notice { background: #2a2a2a; border-left: 4px solid #00d4ff; padding: 14px; color: #ddd; line-height: 1.7; margin: 20px 0; }
        .actions { display: flex; gap: 12px; margin-top: 24px; flex-wrap: wrap; }
        .btn { border: none; padding: 12px 24px; font-weight: bold; border-radius: 5px; text-decoration: none; display: inline-block; cursor: pointer; }
        .btn-add { background: #00d4ff; color: #000; }
        .btn-login { background: #00ff00; color: #000; }
        .btn-disabled { background: #555; color: #aaa; cursor: not-allowed; }
        .btn-seller { background: #ffaa00; color: #000; }
        .btn-favorite { background: transparent; color: #ffcc00; border: 1px solid #ffcc00; }
        .btn-favorite.active { background: #ffcc00; color: #111; }
        .actions form { margin: 0; }
        .seller-link { color: #ffaa00; text-decoration: none; font-weight: bold; }
        .seller-link:hover { color: #ffcc00; }
    </style>
</head>
<body>
<div class="container">
    <div class="navbar">
        <a href="gameindex.php" class="logo"><span class="brand-code">2486</span><span class="brand-name">競技交易所</span></a>
        <div class="menu">
            <?php if (isset($_SESSION['user_id'])): ?>
                <span style="color: #aaa;">你好，<?php echo htmlspecialchars($_SESSION['username']); ?></span>
                <a href="gamecart.php" style="color: #00d4ff;">購物車</a>
                <a href="gamemyorder.php">我的訂單</a>
                <a href="gamesellerindex.php" style="color: #00ff00;">賣家中心</a>
                <a href="gamelogout.php" style="color: #ff3333;">登出</a>
            <?php else: ?>
                <a href="gamelogin.php">登入</a>
                <a href="gameregister.php" style="color: #00ff00;">註冊</a>
            <?php endif; ?>
        </div>
    </div>

    <a href="gameindex.php" class="back-link">回商品列表</a>

    <div class="detail-box item-command-panel">
        <div class="section-kicker">ITEM INTELLIGENCE // #<?php echo $item['id']; ?></div>
        <?php if (!empty($item['image_url'])): ?>
            <img class="hero-image" src="<?php echo htmlspecialchars($item['image_url']); ?>" alt="<?php echo htmlspecialchars($item['title']); ?>">
        <?php endif; ?>
        <span class="tag"><?php echo htmlspecialchars($item['category']); ?></span>
        <h1><?php echo htmlspecialchars($item['title']); ?></h1>
        <div class="price">$<?php echo number_format($item['price']); ?></div>

        <div class="info-grid">
            <div class="info-label">賣家</div>
            <div class="info-value"><a class="seller-link" href="gamesellerprofile.php?seller=<?php echo urlencode($item['seller']); ?>"><?php echo htmlspecialchars($item['seller']); ?></a></div>
            <div class="info-label">遊戲名稱</div>
            <div class="info-value"><?php echo htmlspecialchars($game_name); ?></div>
            <div class="info-label">伺服器</div>
            <div class="info-value"><?php echo htmlspecialchars($server_name); ?></div>
            <div class="info-label">交易方式</div>
            <div class="info-value"><?php echo htmlspecialchars($trade_method); ?></div>
            <div class="info-label">商品狀態</div>
            <div class="info-value"><?php echo $is_sold ? '<span class="status-off">已售出</span>' : '<span class="status-on">販售中</span>'; ?></div>
            <div class="info-label">上架時間</div>
            <div class="info-value"><?php echo htmlspecialchars($created_at); ?></div>
            <div class="info-label">商品編號</div>
            <div class="info-value">#<?php echo $item['id']; ?></div>
        </div>

        <div class="section-title">商品說明</div>
        <div class="description-box"><?php echo htmlspecialchars($description); ?></div>

        <div class="notice">交易前請確認商品內容、伺服器、交易方式與賣家說明。下單後可在「我的訂單」追蹤狀態。</div>

        <div class="actions">
            <?php if (isset($_SESSION['user_id'])): ?>
                <form action="gamefavorite.php" method="POST">
                    <input type="hidden" name="item_id" value="<?php echo $item_id; ?>">
                    <input type="hidden" name="action" value="<?php echo $is_favorite ? 'remove' : 'add'; ?>">
                    <input type="hidden" name="return_to" value="gameitem.php">
                    <button type="submit" class="btn btn-favorite <?php echo $is_favorite ? 'active' : ''; ?>"><?php echo $is_favorite ? '取消收藏' : '收藏商品'; ?></button>
                </form>
            <?php endif; ?>
            <?php if (!isset($_SESSION['user_id'])): ?>
                <a href="gamelogin.php" class="btn btn-login">登入後加入購物車</a>
            <?php elseif ($is_owner): ?>
                <a href="gamesellerindex.php" class="btn btn-seller">管理我的商品</a>
                <button class="btn btn-disabled" disabled>不能購買自己的商品</button>
            <?php elseif ($is_sold): ?>
                <button class="btn btn-disabled" disabled>商品已售出</button>
            <?php else: ?>
                <a href="gameaddtocart.php?id=<?php echo $item['id']; ?>" class="btn btn-add">加入購物車</a>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>
