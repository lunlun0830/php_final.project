<?php
session_start();
include('gamedb.php');
include('gamenotification_helpers.php');
include('gameadmin_helpers.php');
include('gamemarket_helpers.php');

ensure_admin_schema($conn);
ensure_market_schema($conn);

$cat_filter = isset($_GET['category']) ? trim($_GET['category']) : '';
$keyword = isset($_GET['keyword']) ? trim($_GET['keyword']) : '';
$min_p = isset($_GET['min_price']) ? trim($_GET['min_price']) : '';
$max_p = isset($_GET['max_price']) ? trim($_GET['max_price']) : '';
$sort = isset($_GET['sort']) ? trim($_GET['sort']) : 'newest';
$current_username = isset($_SESSION['username']) ? $_SESSION['username'] : '';
$unread_count = isset($_SESSION['user_id']) ? unread_notification_count($conn, (int)$_SESSION['user_id']) : 0;
$favorite_ids = isset($_SESSION['user_id']) ? favorite_item_ids($conn, (int)$_SESSION['user_id']) : [];

$sort_options = [
    'newest' => '最新上架',
    'price_asc' => '價格低到高',
    'price_desc' => '價格高到低',
    'title_asc' => '商品名稱 A-Z'
];

if (!array_key_exists($sort, $sort_options)) {
    $sort = 'newest';
}

$sql = "SELECT * FROM items WHERE is_sold = 0 AND is_removed = 0";
$types = "";
$params = [];

if ($cat_filter !== '') {
    $sql .= " AND category = ?";
    $types .= "s";
    $params[] = $cat_filter;
}

if ($keyword !== '') {
    $sql .= " AND (title LIKE ? OR game_name LIKE ? OR description LIKE ?)";
    $types .= "sss";
    $like_keyword = "%{$keyword}%";
    $params[] = $like_keyword;
    $params[] = $like_keyword;
    $params[] = $like_keyword;
}

if ($min_p !== '') {
    $sql .= " AND price >= ?";
    $types .= "i";
    $params[] = (int)$min_p;
}

if ($max_p !== '') {
    $sql .= " AND price <= ?";
    $types .= "i";
    $params[] = (int)$max_p;
}

switch ($sort) {
    case 'price_asc':
        $sql .= " ORDER BY price ASC, id DESC";
        break;
    case 'price_desc':
        $sql .= " ORDER BY price DESC, id DESC";
        break;
    case 'title_asc':
        $sql .= " ORDER BY title ASC, id DESC";
        break;
    case 'newest':
    default:
        $sql .= " ORDER BY id DESC";
        break;
}

$stmt = mysqli_prepare($conn, $sql);
if ($types !== '') {
    $bind_params = [];
    $bind_params[] = $types;
    foreach ($params as $key => $value) {
        $bind_params[] = &$params[$key];
    }
    call_user_func_array([$stmt, 'bind_param'], $bind_params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="arena-ui-v2.css">
    <title>2486 遊戲交易平台 | 商品列表</title>
    <style>
        body { font-family: 'Microsoft JhengHei', sans-serif; background: #121212; color: #fff; margin: 0; padding: 20px; }
        .navbar { background: #1e1e1e; padding: 15px 20px; border-radius: 8px; display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #00ff00; margin-bottom: 20px; }
        .navbar .logo { font-size: 24px; font-weight: bold; color: #00ff00; text-decoration: none; }
        .navbar .menu a { color: #fff; text-decoration: none; margin-left: 15px; font-weight: bold; }
        .navbar .menu a:hover { color: #00ff00; }
        .notify-link { color: #ffcc00 !important; }
        .notify-badge { background: #ff3333; color: #fff; border-radius: 10px; font-size: 11px; padding: 1px 6px; margin-left: 4px; }
        .search-section { background: #1e1e1e; padding: 20px; border-radius: 8px; border: 1px solid #333; margin-bottom: 20px; }
        .search-form { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; }
        .search-form input, .search-form select { background: #2a2a2a; border: 1px solid #444; padding: 8px 12px; color: #fff; border-radius: 4px; }
        .btn-search { background: #00ff00; color: #000; border: none; padding: 8px 20px; font-weight: bold; border-radius: 4px; cursor: pointer; }
        .btn-clear { color: #aaa; text-decoration: none; font-size: 14px; }
        .list-header { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; margin: 8px 0 16px; }
        .item-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 20px; }
        .item-card { background: #1e1e1e; border: 1px solid #333; border-radius: 8px; padding: 15px; transition: 0.3s; }
        .item-image { width: 100%; aspect-ratio: 16 / 9; object-fit: cover; display: block; border-radius: 5px; background: #292929; margin-bottom: 12px; }
        .item-image-empty { aspect-ratio: 16 / 9; display: grid; place-items: center; border-radius: 5px; color: #777; background: #292929; margin-bottom: 12px; }
        .item-card:hover { border-color: #00ff00; transform: translateY(-3px); }
        .item-card h3 { margin: 10px 0; font-size: 18px; min-height: 48px; }
        .item-card h3 a { color: #fff; text-decoration: none; }
        .item-card h3 a:hover { color: #00ff00; }
        .tag { background: #333; color: #00ff00; font-size: 12px; padding: 3px 8px; border-radius: 12px; display: inline-block; }
        .price { color: #ff4500; font-size: 20px; font-weight: bold; margin: 10px 0; }
        .meta { font-size: 13px; color: #aaa; margin: 5px 0; }
        .seller-link { color: #ffaa00; text-decoration: none; font-weight: bold; }
        .seller-link:hover { color: #ffcc00; }
        .btn-detail, .btn-add, .btn-disabled { border: none; padding: 9px 12px; font-weight: bold; border-radius: 4px; width: 100%; text-decoration: none; display: block; box-sizing: border-box; text-align: center; margin-top: 8px; }
        .btn-detail { background: #333; color: #fff; border: 1px solid #555; }
        .btn-detail:hover { border-color: #00ff00; color: #00ff00; }
        .btn-add { background: #00d4ff; color: #000; }
        .btn-disabled { background: #555; color: #aaa; cursor: not-allowed; }
        .favorite-form { margin: 8px 0 0; }
        .btn-favorite { width: 100%; border: 1px solid #ffcc00; background: transparent; color: #ffcc00; padding: 9px 12px; border-radius: 4px; font-weight: bold; cursor: pointer; }
        .btn-favorite.active { background: #ffcc00; color: #111; }
    </style>
</head>
<body>
<main class="site-shell">
<div class="navbar">
    <a href="gameindex.php" class="logo"><span class="brand-code">2486</span><span class="brand-name">競技交易所</span></a>
    <div class="menu">
        <?php if (isset($_SESSION['user_id'])): ?>
            <a href="gamenotifications.php" class="notify-link">通知<?php if ($unread_count > 0): ?><span class="notify-badge"><?php echo $unread_count; ?></span><?php endif; ?></a>
            <a href="gamefavorites.php" style="color: #ffcc00;">我的收藏</a>
            <span style="color: #aaa;">你好，<?php echo htmlspecialchars($_SESSION['username']); ?></span>
            <a href="gamecart.php" style="color: #00d4ff;">購物車</a>
            <a href="gamemyorder.php">我的訂單</a>
            <a href="gamesellerindex.php" style="color: #00ff00;">賣家中心</a>
            <a href="gamesellerorder.php" style="color: #ffaa00;">銷售訂單</a>
            <?php if (($_SESSION['user_role'] ?? '') === 'admin'): ?>
                <a href="gameadmin.php" style="color: #ff7777;">管理員後台</a>
            <?php endif; ?>
            <a href="gamelogout.php" style="color: #ff3333;">登出</a>
        <?php else: ?>
            <a href="gamelogin.php">登入</a>
            <a href="gameregister.php" style="color: #00ff00;">註冊</a>
        <?php endif; ?>
    </div>
</div>

<section class="arena-hero">
    <div class="arena-copy">
        <div class="eyebrow">COMPETITIVE DIGITAL MARKET // ONLINE</div>
        <h1>裝備你的下一場勝利</h1>
        <p>遊戲帳號、虛擬道具、點數與代練服務。從可信賣家快速找到你的競技資源。</p>
        <div class="arena-status">
            <span><b>LIVE</b> 即時商品</span>
            <span><b>SAFE</b> 訂單追蹤</span>
            <span><b>RATED</b> 賣家評價</span>
        </div>
    </div>
</section>

<div class="search-section">
    <div class="section-kicker">MARKET SCAN</div>
    <form action="gameindex.php" method="GET" class="search-form">
        <select name="category">
            <option value="">全部分類</option>
            <?php foreach (['遊戲帳號', '遊戲幣', '遊戲道具', '代練服務'] as $category): ?>
                <option value="<?php echo $category; ?>" <?php if ($cat_filter === $category) echo 'selected'; ?>><?php echo $category; ?></option>
            <?php endforeach; ?>
        </select>
        <input type="text" name="keyword" placeholder="搜尋商品、遊戲或說明" value="<?php echo htmlspecialchars($keyword); ?>">
        <input type="number" name="min_price" placeholder="最低價" value="<?php echo htmlspecialchars($min_p); ?>" style="width: 100px;">
        <input type="number" name="max_price" placeholder="最高價" value="<?php echo htmlspecialchars($max_p); ?>" style="width: 100px;">
        <select name="sort">
            <?php foreach ($sort_options as $value => $label): ?>
                <option value="<?php echo $value; ?>" <?php if ($sort === $value) echo 'selected'; ?>><?php echo $label; ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn-search">搜尋</button>
        <?php if ($cat_filter || $keyword || $min_p || $max_p || $sort !== 'newest'): ?>
            <a href="gameindex.php" class="btn-clear">清除條件</a>
        <?php endif; ?>
    </form>
</div>

<div class="list-header">
    <div>
        <div class="section-kicker">ACTIVE LOADOUTS</div>
        <h2 style="margin: 0;">競技商品清單</h2>
    </div>
    <div class="sort-readout">SORT // <?php echo htmlspecialchars($sort_options[$sort]); ?></div>
</div>

<div class="item-grid">
    <?php if (mysqli_num_rows($result) > 0): ?>
        <?php while ($row = mysqli_fetch_assoc($result)): ?>
            <div class="item-card">
                <?php if (!empty($row['image_url'])): ?>
                    <img class="item-image" src="<?php echo htmlspecialchars($row['image_url']); ?>" alt="<?php echo htmlspecialchars($row['title']); ?>">
                <?php else: ?>
                    <div class="item-image-empty">尚無商品圖片</div>
                <?php endif; ?>
                <span class="tag"><?php echo htmlspecialchars($row['category']); ?></span>
                <h3><a href="gameitem.php?id=<?php echo $row['id']; ?>"><?php echo htmlspecialchars($row['title']); ?></a></h3>
                <div class="price">$<?php echo number_format($row['price']); ?></div>
                <div class="meta">遊戲：<?php echo htmlspecialchars($row['game_name'] ?? '未填寫'); ?></div>
                <div class="meta">伺服器：<?php echo htmlspecialchars($row['server_name'] ?? '未填寫'); ?></div>
                <div class="meta">賣家：<a class="seller-link" href="gamesellerprofile.php?seller=<?php echo urlencode($row['seller']); ?>"><?php echo htmlspecialchars($row['seller']); ?></a></div>
                <a href="gameitem.php?id=<?php echo $row['id']; ?>" class="btn-detail">查看詳細</a>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <?php $is_favorite = isset($favorite_ids[(int)$row['id']]); ?>
                    <form class="favorite-form" action="gamefavorite.php" method="POST">
                        <input type="hidden" name="item_id" value="<?php echo $row['id']; ?>">
                        <input type="hidden" name="action" value="<?php echo $is_favorite ? 'remove' : 'add'; ?>">
                        <input type="hidden" name="return_to" value="gameindex.php">
                        <button class="btn-favorite <?php echo $is_favorite ? 'active' : ''; ?>" type="submit"><?php echo $is_favorite ? '取消收藏' : '收藏商品'; ?></button>
                    </form>
                <?php endif; ?>
                <?php if (!isset($_SESSION['user_id'])): ?>
                    <a href="gamelogin.php" class="btn-add">登入後加入購物車</a>
                <?php elseif ($row['seller'] === $current_username): ?>
                    <span class="btn-disabled">自己的商品</span>
                <?php else: ?>
                    <a href="gameaddtocart.php?id=<?php echo $row['id']; ?>" class="btn-add">加入購物車</a>
                <?php endif; ?>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="market-empty">
            <div class="market-empty-code">NO SIGNAL</div>
            <h3>目前沒有符合條件的競技商品</h3>
            <p>調整搜尋條件，或前往賣家中心建立第一筆上架商品。</p>
            <div class="market-empty-actions">
                <a href="gameindex.php" class="btn-detail">清除搜尋條件</a>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="gamesellerindex.php" class="btn-add">前往賣家中心</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>
</main>
</body>
</html>
