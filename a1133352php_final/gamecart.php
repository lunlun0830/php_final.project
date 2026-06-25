<?php
session_start();
include('gamedb.php');
include('gameadmin_helpers.php');

ensure_admin_schema($conn);

if (!isset($_SESSION['user_id'])) {
    header("Location: gamelogin.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];

if (isset($_GET['action']) && $_GET['action'] === 'delete') {
    $cart_id = (int)$_GET['id'];
    $delete_sql = "DELETE FROM cart WHERE id = ? AND user_id = ?";
    $delete_stmt = mysqli_prepare($conn, $delete_sql);
    mysqli_stmt_bind_param($delete_stmt, "ii", $cart_id, $user_id);
    mysqli_stmt_execute($delete_stmt);
    echo "<script>alert('商品已移出購物車'); location.href='gamecart.php';</script>";
    exit();
}

$sql = "SELECT cart.id AS cart_id, items.id AS item_id, items.title, items.price, items.seller, items.game_name, items.server_name, items.is_sold, items.is_removed
        FROM cart
        JOIN items ON cart.item_id = items.id
        WHERE cart.user_id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$total_price = 0;
?>

<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="arena-ui-v2.css">
    <title>我的購物車 | 2486 遊戲交易平台</title>
    <style>
        body { font-family: 'Microsoft JhengHei', sans-serif; background: #121212; color: #fff; margin: 0; padding: 20px; }
        .container { max-width: 850px; margin: auto; }
        h1 { color: #00d4ff; border-bottom: 2px solid #00d4ff; padding-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; background: #1e1e1e; margin-top: 20px; border-radius: 8px; overflow: hidden; }
        th { background: #333; color: #00d4ff; padding: 12px; text-align: left; }
        td { padding: 12px; border-bottom: 1px solid #333; }
        .price { color: #ff4500; font-weight: bold; }
        .btn-delete { color: #ff3333; text-decoration: none; font-weight: bold; }
        .checkout-box { background: #1e1e1e; padding: 20px; margin-top: 20px; border-radius: 8px; text-align: right; border: 1px solid #333; }
        .total { font-size: 22px; font-weight: bold; color: #ff4500; margin-bottom: 15px; }
        .btn-checkout { background: #00ff00; color: #000; border: none; padding: 12px 30px; font-size: 18px; font-weight: bold; border-radius: 5px; cursor: pointer; text-decoration: none; display: inline-block; }
        a.back-btn { color: #aaa; text-decoration: none; display: inline-block; margin-bottom: 15px; }
        .muted { color: #888; font-size: 13px; }
    </style>
</head>
<body>
<div class="container">
    <a href="gameindex.php" class="back-btn">回商品列表</a>
    <h1>我的購物車</h1>

    <table>
        <thead>
            <tr>
                <th>商品名稱</th>
                <th>賣家</th>
                <th>價格</th>
                <th>狀態</th>
                <th>操作</th>
            </tr>
        </thead>
        <tbody>
            <?php if (mysqli_num_rows($result) > 0): ?>
                <?php while ($row = mysqli_fetch_assoc($result)): ?>
                    <?php if ((int)$row['is_sold'] === 0 && (int)($row['is_removed'] ?? 0) === 0) $total_price += $row['price']; ?>
                    <tr>
                        <td>
                            <strong><a href="gameitem.php?id=<?php echo $row['item_id']; ?>" style="color:#fff;"><?php echo htmlspecialchars($row['title']); ?></a></strong>
                            <div class="muted"><?php echo htmlspecialchars($row['game_name'] ?? ''); ?> / <?php echo htmlspecialchars($row['server_name'] ?? ''); ?></div>
                        </td>
                        <td><?php echo htmlspecialchars($row['seller']); ?></td>
                        <td class="price">$<?php echo number_format($row['price']); ?></td>
                        <td>
                            <?php
                            if ((int)($row['is_removed'] ?? 0) === 1) {
                                echo '已下架';
                            } elseif ((int)$row['is_sold'] === 0) {
                                echo '可下單';
                            } else {
                                echo '已售出';
                            }
                            ?>
                        </td>
                        <td><a href="gamecart.php?action=delete&id=<?php echo $row['cart_id']; ?>" class="btn-delete" onclick="return confirm('確定要移出這個商品？');">移出</a></td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr><td colspan="5" align="center" style="padding: 50px; color: #888;">購物車目前是空的</td></tr>
            <?php endif; ?>
        </tbody>
    </table>

    <?php if ($total_price > 0): ?>
        <div class="checkout-box">
            <div class="total">總金額：$<?php echo number_format($total_price); ?></div>
            <a href="gamecheckout.php" class="btn-checkout" onclick="return confirm('確定要送出訂單？');">送出訂單</a>
        </div>
    <?php endif; ?>
</div>
</body>
</html>
