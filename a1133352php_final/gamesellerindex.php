<?php
session_start();
include('gamedb.php');
include('gameadmin_helpers.php');
include('gamemarket_helpers.php');

ensure_admin_schema($conn);
ensure_market_schema($conn);

if (!isset($_SESSION['user_id'])) {
    header("Location: gamelogin.php");
    exit();
}

$seller_name = $_SESSION['username'];
$edit_item = null;

if (isset($_POST['save_item'])) {
    $title = trim($_POST['title']);
    $category = trim($_POST['category']);
    $game_name = trim($_POST['game_name']);
    $server_name = trim($_POST['server_name']);
    $trade_method = trim($_POST['trade_method']);
    $description = trim($_POST['description']);
    $image_url = trim($_POST['image_url'] ?? '');
    $price = (int)$_POST['price'];

    if ($title === '' || $category === '' || $game_name === '' || $server_name === '' || $trade_method === '' || $description === '' || $price <= 0) {
        echo "<script>alert('請完整填寫商品資料');</script>";
    } elseif (!valid_image_url($image_url)) {
        echo "<script>alert('圖片網址必須是有效的 http 或 https 網址');</script>";
    } elseif (!empty($_POST['item_id'])) {
        $item_id = (int)$_POST['item_id'];
        $update_sql = "UPDATE items
                       SET title = ?, category = ?, game_name = ?, server_name = ?, trade_method = ?, description = ?, image_url = ?, price = ?
                       WHERE id = ? AND seller = ? AND is_sold = 0 AND is_removed = 0";
        $stmt = mysqli_prepare($conn, $update_sql);
        mysqli_stmt_bind_param($stmt, "sssssssiis", $title, $category, $game_name, $server_name, $trade_method, $description, $image_url, $price, $item_id, $seller_name);
        mysqli_stmt_execute($stmt);
        echo "<script>alert('商品已更新'); location.href='gamesellerindex.php';</script>";
        exit();
    } else {
        $insert_sql = "INSERT INTO items (seller, title, category, game_name, server_name, trade_method, description, image_url, price, is_sold)
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0)";
        $stmt = mysqli_prepare($conn, $insert_sql);
        mysqli_stmt_bind_param($stmt, "ssssssssi", $seller_name, $title, $category, $game_name, $server_name, $trade_method, $description, $image_url, $price);

        if (mysqli_stmt_execute($stmt)) {
            echo "<script>alert('商品上架成功'); location.href='gamesellerindex.php';</script>";
            exit();
        } else {
            echo "<script>alert('商品上架失敗，請確認 items 資料表欄位是否已更新');</script>";
        }
    }
}

if (isset($_GET['action'])) {
    $action = $_GET['action'];
    $item_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

    if ($action === 'delete' && $item_id > 0) {
        $delete_sql = "DELETE FROM items WHERE id = ? AND seller = ? AND is_sold = 0 AND is_removed = 0";
        $stmt = mysqli_prepare($conn, $delete_sql);
        mysqli_stmt_bind_param($stmt, "is", $item_id, $seller_name);
        mysqli_stmt_execute($stmt);
        echo "<script>alert('商品已刪除'); location.href='gamesellerindex.php';</script>";
        exit();
    }

    if ($action === 'edit' && $item_id > 0) {
        $edit_sql = "SELECT * FROM items WHERE id = ? AND seller = ? AND is_sold = 0 AND is_removed = 0";
        $stmt = mysqli_prepare($conn, $edit_sql);
        mysqli_stmt_bind_param($stmt, "is", $item_id, $seller_name);
        mysqli_stmt_execute($stmt);
        $edit_result = mysqli_stmt_get_result($stmt);
        $edit_item = mysqli_fetch_assoc($edit_result);
    }
}

$sql = "SELECT * FROM items WHERE seller = ? ORDER BY id DESC";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "s", $seller_name);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="arena-ui-v2.css">
    <title>賣家中心 | 2486 遊戲交易平台</title>
    <style>
        body { font-family: 'Microsoft JhengHei', sans-serif; background: #121212; color: #fff; margin: 0; padding: 20px; }
        .container { max-width: 1000px; margin: auto; }
        .header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #00ff00; padding-bottom: 10px; margin-bottom: 20px; }
        h1 { color: #00ff00; margin: 0; }
        .btn-order { background: #ffaa00; color: #000; padding: 10px 20px; font-weight: bold; text-decoration: none; border-radius: 5px; }
        .upload-box { background: #1e1e1e; padding: 20px; border-radius: 8px; border: 1px solid #333; margin-bottom: 30px; }
        .upload-box h3 { margin-top: 0; color: #00ff00; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; color: #aaa; }
        .form-group input, .form-group select, .form-group textarea { background: #2a2a2a; border: 1px solid #444; padding: 10px; color: #fff; width: 100%; border-radius: 4px; box-sizing: border-box; }
        .form-group textarea { min-height: 120px; resize: vertical; line-height: 1.6; }
        .row { display: flex; gap: 20px; }
        .row > div { flex: 1; }
        .btn-submit { background: #00ff00; color: #000; border: none; padding: 10px 20px; font-weight: bold; border-radius: 4px; cursor: pointer; width: 100%; font-size: 16px; }
        table { width: 100%; border-collapse: collapse; background: #1e1e1e; border-radius: 8px; overflow: hidden; }
        th { background: #333; color: #00ff00; padding: 12px; text-align: left; }
        td { padding: 12px; border-bottom: 1px solid #333; vertical-align: top; }
        .price { color: #ff4500; font-weight: bold; }
        .status-badge { padding: 2px 6px; border-radius: 4px; font-size: 12px; font-weight: bold; }
        .status-on { background: #00ff00; color: #000; }
        .status-off { background: #555; color: #aaa; }
        .status-removed { background: #ff3333; color: #fff; }
        .btn-link { color: #00d4ff; text-decoration: none; font-weight: bold; margin-right: 8px; }
        .btn-delete { color: #ff3333; text-decoration: none; font-weight: bold; }
        .muted { color: #888; font-size: 13px; }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <h1>賣家中心</h1>
        <div>
            <a href="gamesellerorder.php" class="btn-order">銷售訂單</a>
            <a href="gameindex.php" style="color: #aaa; text-decoration: none; margin-left: 15px;">回首頁</a>
        </div>
    </div>

    <div class="upload-box">
        <h3><?php echo $edit_item ? '編輯商品' : '上架新商品'; ?></h3>
        <form action="gamesellerindex.php" method="POST">
            <?php if ($edit_item): ?>
                <input type="hidden" name="item_id" value="<?php echo $edit_item['id']; ?>">
            <?php endif; ?>
            <div class="form-group">
                <label>商品名稱</label>
                <input type="text" name="title" required value="<?php echo htmlspecialchars($edit_item['title'] ?? ''); ?>" placeholder="例：高等帳號、稀有道具、遊戲幣">
            </div>
            <div class="row">
                <div class="form-group">
                    <label>遊戲名稱</label>
                    <input type="text" name="game_name" required value="<?php echo htmlspecialchars($edit_item['game_name'] ?? ''); ?>" placeholder="例：楓之谷、原神、天堂M">
                </div>
                <div class="form-group">
                    <label>伺服器</label>
                    <input type="text" name="server_name" required value="<?php echo htmlspecialchars($edit_item['server_name'] ?? ''); ?>" placeholder="例：愛麗西亞、亞服、國際服">
                </div>
            </div>
            <div class="form-group">
                <label>交易方式</label>
                <input type="text" name="trade_method" required value="<?php echo htmlspecialchars($edit_item['trade_method'] ?? ''); ?>" placeholder="例：站內訊息約時間、遊戲內面交">
            </div>
            <div class="form-group">
                <label>商品說明</label>
                <textarea name="description" required placeholder="請描述商品內容、注意事項、交付方式"><?php echo htmlspecialchars($edit_item['description'] ?? ''); ?></textarea>
            </div>
            <div class="form-group">
                <label>商品圖片網址（選填）</label>
                <input type="url" name="image_url" value="<?php echo htmlspecialchars($edit_item['image_url'] ?? ''); ?>" placeholder="https://example.com/product.jpg">
            </div>
            <div class="row">
                <div class="form-group">
                    <label>分類</label>
                    <select name="category" required>
                        <?php foreach (['遊戲帳號', '遊戲幣', '遊戲道具', '代練服務'] as $category): ?>
                            <option value="<?php echo $category; ?>" <?php if (($edit_item['category'] ?? '') === $category) echo 'selected'; ?>><?php echo $category; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>價格 (TWD)</label>
                    <input type="number" name="price" min="1" required value="<?php echo htmlspecialchars($edit_item['price'] ?? ''); ?>" placeholder="請輸入價格">
                </div>
            </div>
            <button type="submit" name="save_item" class="btn-submit"><?php echo $edit_item ? '儲存修改' : '確認上架'; ?></button>
        </form>
    </div>

    <h2>我的上架清單</h2>
    <table>
        <thead>
            <tr>
                <th>商品</th>
                <th>遊戲 / 伺服器</th>
                <th>分類</th>
                <th>價格</th>
                <th>狀態</th>
                <th>操作</th>
            </tr>
        </thead>
        <tbody>
            <?php if (mysqli_num_rows($result) > 0): ?>
                <?php while ($row = mysqli_fetch_assoc($result)): ?>
                    <tr>
                        <td>
                            <strong><?php echo htmlspecialchars($row['title']); ?></strong>
                            <div class="muted">#<?php echo $row['id']; ?>　<?php echo htmlspecialchars($row['created_at'] ?? ''); ?></div>
                        </td>
                        <td>
                            <?php echo htmlspecialchars($row['game_name'] ?? '未填寫'); ?><br>
                            <span class="muted"><?php echo htmlspecialchars($row['server_name'] ?? '未填寫'); ?></span>
                        </td>
                        <td><?php echo htmlspecialchars($row['category']); ?></td>
                        <td class="price">$<?php echo number_format($row['price']); ?></td>
                        <td>
                            <?php if ((int)($row['is_removed'] ?? 0) === 1): ?>
                                <span class="status-badge status-removed">管理員下架</span>
                            <?php elseif ($row['is_sold'] == 0): ?>
                                <span class="status-badge status-on">販售中</span>
                            <?php else: ?>
                                <span class="status-badge status-off">已售出</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="gameitem.php?id=<?php echo $row['id']; ?>" class="btn-link">查看</a>
                            <?php if ((int)($row['is_removed'] ?? 0) === 1): ?>
                                <span class="muted">已由管理員下架</span>
                            <?php elseif ($row['is_sold'] == 0): ?>
                                <a href="gamesellerindex.php?action=edit&id=<?php echo $row['id']; ?>" class="btn-link">編輯</a>
                                <a href="gamesellerindex.php?action=delete&id=<?php echo $row['id']; ?>" class="btn-delete" onclick="return confirm('確定要刪除這個商品？');">刪除</a>
                            <?php else: ?>
                                <span class="muted">不可編輯</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="6" align="center" style="padding: 40px; color: #888;">目前尚未上架商品</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
</body>
</html>
