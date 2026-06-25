<?php
session_start();
include('gamedb.php');
include('gameadmin_helpers.php');

require_admin($conn);

$tab = isset($_GET['tab']) ? $_GET['tab'] : 'dashboard';
$allowed_tabs = ['dashboard', 'users', 'items', 'orders'];
if (!in_array($tab, $allowed_tabs, true)) {
    $tab = 'dashboard';
}

if (isset($_POST['toggle_user'])) {
    $target_user_id = (int)$_POST['user_id'];
    $is_suspended = (int)$_POST['is_suspended'];

    if ($target_user_id !== (int)$_SESSION['user_id']) {
        $sql = "UPDATE users SET is_suspended = ? WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ii", $is_suspended, $target_user_id);
        mysqli_stmt_execute($stmt);
    }

    echo "<script>location.href='gameadmin.php?tab=users';</script>";
    exit();
}

if (isset($_POST['set_role'])) {
    $target_user_id = (int)$_POST['user_id'];
    $role = $_POST['role'];
    $allowed_roles = ['buyer', 'seller', 'admin'];

    if (in_array($role, $allowed_roles, true)) {
        $sql = "UPDATE users SET role = ? WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "si", $role, $target_user_id);
        mysqli_stmt_execute($stmt);
    }

    echo "<script>location.href='gameadmin.php?tab=users';</script>";
    exit();
}

if (isset($_POST['toggle_item'])) {
    $item_id = (int)$_POST['item_id'];
    $is_removed = (int)$_POST['is_removed'];

    $sql = "UPDATE items SET is_removed = ? WHERE id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ii", $is_removed, $item_id);
    mysqli_stmt_execute($stmt);

    echo "<script>location.href='gameadmin.php?tab=items';</script>";
    exit();
}

$stats = [
    'users' => 0,
    'items' => 0,
    'orders' => 0,
    'revenue' => 0,
];

$stats_result = mysqli_query($conn, "SELECT COUNT(*) AS total FROM users");
$stats['users'] = (int)(mysqli_fetch_assoc($stats_result)['total'] ?? 0);
$stats_result = mysqli_query($conn, "SELECT COUNT(*) AS total FROM items WHERE is_removed = 0");
$stats['items'] = (int)(mysqli_fetch_assoc($stats_result)['total'] ?? 0);
$stats_result = mysqli_query($conn, "SELECT COUNT(*) AS total FROM orders");
$stats['orders'] = (int)(mysqli_fetch_assoc($stats_result)['total'] ?? 0);
$stats_result = mysqli_query($conn, "SELECT SUM(price) AS total FROM orders WHERE status = 'completed'");
$stats['revenue'] = (int)(mysqli_fetch_assoc($stats_result)['total'] ?? 0);

$users_result = null;
$items_result = null;
$orders_result = null;

if ($tab === 'users') {
    $users_result = mysqli_query($conn, "SELECT id, username, role, is_suspended FROM users ORDER BY id DESC");
}

if ($tab === 'items') {
    $items_result = mysqli_query($conn, "SELECT * FROM items ORDER BY id DESC");
}

if ($tab === 'orders') {
    $orders_result = mysqli_query($conn, "SELECT o.*, u.username AS buyer_name FROM orders o LEFT JOIN users u ON o.buyer_id = u.id ORDER BY o.id DESC");
}
?>

<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="arena-ui-v2.css">
    <title>管理員後台 | 2486 遊戲交易平台</title>
    <style>
        body { font-family: 'Microsoft JhengHei', sans-serif; background: #121212; color: #fff; margin: 0; padding: 20px; }
        .container { max-width: 1180px; margin: auto; }
        .navbar { background: #1e1e1e; padding: 15px 20px; border-radius: 8px; display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #ff3333; margin-bottom: 20px; }
        .logo { color: #ff3333; font-size: 24px; font-weight: bold; text-decoration: none; }
        .menu a { color: #fff; text-decoration: none; margin-left: 15px; font-weight: bold; }
        h1 { color: #ff3333; margin: 0 0 18px; }
        .tabs { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 20px; }
        .tabs a { background: #1e1e1e; border: 1px solid #333; color: #fff; padding: 10px 16px; border-radius: 6px; text-decoration: none; font-weight: bold; }
        .tabs a.active { background: #ff3333; color: #fff; border-color: #ff3333; }
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; margin-bottom: 24px; }
        .stat-card { background: #1e1e1e; border: 1px solid #333; border-radius: 8px; padding: 18px; }
        .stat-label { color: #aaa; font-size: 13px; margin-bottom: 8px; }
        .stat-value { font-size: 30px; font-weight: bold; color: #fff; }
        table { width: 100%; border-collapse: collapse; background: #1e1e1e; border-radius: 8px; overflow: hidden; }
        th { background: #2a2a2a; color: #ff7777; padding: 12px; text-align: left; }
        td { border-bottom: 1px solid #333; padding: 12px; vertical-align: top; }
        .muted { color: #888; font-size: 13px; }
        .price { color: #ff4500; font-weight: bold; }
        .badge { display: inline-block; padding: 3px 8px; border-radius: 4px; font-size: 12px; font-weight: bold; background: #333; color: #fff; }
        .badge-ok { background: #00ff00; color: #000; }
        .badge-warn { background: #ffaa00; color: #000; }
        .badge-off { background: #555; color: #ddd; }
        .btn { border: none; padding: 7px 12px; border-radius: 4px; font-weight: bold; cursor: pointer; }
        .btn-danger { background: #ff3333; color: #fff; }
        .btn-restore { background: #00d4ff; color: #000; }
        select { background: #2a2a2a; border: 1px solid #444; color: #fff; padding: 7px; border-radius: 4px; }
        .inline-form { display: inline-block; margin: 3px 6px 3px 0; }
        .panel { background: #1e1e1e; border: 1px solid #333; border-radius: 8px; padding: 20px; line-height: 1.8; color: #ddd; }
    </style>
</head>
<body>
<div class="container">
    <div class="navbar">
        <a href="gameadmin.php" class="logo">管理員後台</a>
        <div class="menu">
            <a href="gameindex.php">回商品列表</a>
            <a href="gamelogout.php" style="color:#ff7777;">登出</a>
        </div>
    </div>

    <h1>系統管理</h1>

    <div class="tabs">
        <a href="gameadmin.php?tab=dashboard" class="<?php echo $tab === 'dashboard' ? 'active' : ''; ?>">總覽</a>
        <a href="gameadmin.php?tab=users" class="<?php echo $tab === 'users' ? 'active' : ''; ?>">會員管理</a>
        <a href="gameadmin.php?tab=items" class="<?php echo $tab === 'items' ? 'active' : ''; ?>">商品管理</a>
        <a href="gameadmin.php?tab=orders" class="<?php echo $tab === 'orders' ? 'active' : ''; ?>">訂單管理</a>
    </div>

    <?php if ($tab === 'dashboard'): ?>
        <div class="stats">
            <div class="stat-card"><div class="stat-label">會員數</div><div class="stat-value"><?php echo number_format($stats['users']); ?></div></div>
            <div class="stat-card"><div class="stat-label">有效商品</div><div class="stat-value"><?php echo number_format($stats['items']); ?></div></div>
            <div class="stat-card"><div class="stat-label">訂單數</div><div class="stat-value"><?php echo number_format($stats['orders']); ?></div></div>
            <div class="stat-card"><div class="stat-label">完成交易金額</div><div class="stat-value">$<?php echo number_format($stats['revenue']); ?></div></div>
        </div>
        <div class="panel">
            管理員可以查看會員、商品與訂單資料，並可停權會員或下架違規商品。若要建立管理員帳號，請先註冊一般帳號，再到資料庫將該會員的 role 改為 admin。
        </div>
    <?php elseif ($tab === 'users'): ?>
        <table>
            <thead><tr><th>ID</th><th>帳號</th><th>角色</th><th>狀態</th><th>操作</th></tr></thead>
            <tbody>
            <?php while ($user = mysqli_fetch_assoc($users_result)): ?>
                <tr>
                    <td>#<?php echo $user['id']; ?></td>
                    <td><?php echo htmlspecialchars($user['username']); ?></td>
                    <td>
                        <form action="gameadmin.php?tab=users" method="POST" class="inline-form">
                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                            <select name="role">
                                <?php foreach (['buyer' => '買家', 'seller' => '賣家', 'admin' => '管理員'] as $value => $label): ?>
                                    <option value="<?php echo $value; ?>" <?php if (($user['role'] ?? 'buyer') === $value) echo 'selected'; ?>><?php echo $label; ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" name="set_role" class="btn btn-restore">更新</button>
                        </form>
                    </td>
                    <td>
                        <?php if ((int)$user['is_suspended'] === 1): ?>
                            <span class="badge badge-off">已停權</span>
                        <?php else: ?>
                            <span class="badge badge-ok">正常</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ((int)$user['id'] === (int)$_SESSION['user_id']): ?>
                            <span class="muted">不能停權自己</span>
                        <?php elseif ((int)$user['is_suspended'] === 1): ?>
                            <form action="gameadmin.php?tab=users" method="POST" class="inline-form">
                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                <input type="hidden" name="is_suspended" value="0">
                                <button type="submit" name="toggle_user" class="btn btn-restore">恢復</button>
                            </form>
                        <?php else: ?>
                            <form action="gameadmin.php?tab=users" method="POST" class="inline-form">
                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                <input type="hidden" name="is_suspended" value="1">
                                <button type="submit" name="toggle_user" class="btn btn-danger" onclick="return confirm('確定停權此會員？');">停權</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    <?php elseif ($tab === 'items'): ?>
        <table>
            <thead><tr><th>ID</th><th>商品</th><th>賣家</th><th>價格</th><th>狀態</th><th>操作</th></tr></thead>
            <tbody>
            <?php while ($item = mysqli_fetch_assoc($items_result)): ?>
                <tr>
                    <td>#<?php echo $item['id']; ?></td>
                    <td>
                        <strong><?php echo htmlspecialchars($item['title']); ?></strong>
                        <div class="muted"><?php echo htmlspecialchars($item['category']); ?> / <?php echo htmlspecialchars($item['game_name'] ?? '未填寫'); ?></div>
                    </td>
                    <td><?php echo htmlspecialchars($item['seller']); ?></td>
                    <td class="price">$<?php echo number_format($item['price']); ?></td>
                    <td>
                        <?php if ((int)($item['is_removed'] ?? 0) === 1): ?>
                            <span class="badge badge-off">已下架</span>
                        <?php elseif ((int)$item['is_sold'] === 1): ?>
                            <span class="badge badge-warn">已售出</span>
                        <?php else: ?>
                            <span class="badge badge-ok">販售中</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ((int)($item['is_removed'] ?? 0) === 1): ?>
                            <form action="gameadmin.php?tab=items" method="POST" class="inline-form">
                                <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                                <input type="hidden" name="is_removed" value="0">
                                <button type="submit" name="toggle_item" class="btn btn-restore">恢復上架</button>
                            </form>
                        <?php else: ?>
                            <form action="gameadmin.php?tab=items" method="POST" class="inline-form">
                                <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                                <input type="hidden" name="is_removed" value="1">
                                <button type="submit" name="toggle_item" class="btn btn-danger" onclick="return confirm('確定下架此商品？');">下架</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    <?php elseif ($tab === 'orders'): ?>
        <table>
            <thead><tr><th>ID</th><th>商品</th><th>買家</th><th>賣家</th><th>金額</th><th>狀態</th><th>時間</th></tr></thead>
            <tbody>
            <?php while ($order = mysqli_fetch_assoc($orders_result)): ?>
                <tr>
                    <td>#<?php echo $order['id']; ?></td>
                    <td><?php echo htmlspecialchars($order['item_title']); ?></td>
                    <td><?php echo htmlspecialchars($order['buyer_name'] ?? ('ID ' . $order['buyer_id'])); ?></td>
                    <td><?php echo htmlspecialchars($order['seller_name']); ?></td>
                    <td class="price">$<?php echo number_format($order['price']); ?></td>
                    <td><span class="badge"><?php echo htmlspecialchars($order['status']); ?></span></td>
                    <td class="muted"><?php echo htmlspecialchars($order['created_at'] ?? ''); ?></td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
</body>
</html>
