<?php
session_start();
include('gamedb.php');
include('gamenotification_helpers.php');
include('gameorder_helpers.php');

ensure_order_schema($conn);

if (!isset($_SESSION['user_id'])) {
    header("Location: gamelogin.php");
    exit();
}

$seller_id = (int)$_SESSION['user_id'];
$seller_name = $_SESSION['username'];

function status_text($status) {
    $map = [
        'pending' => '待付款',
        'paid' => '已付款，待交付',
        'delivered' => '已交付',
        'completed' => '交易完成',
        'cancelled' => '已取消',
        'disputed' => '申訴中'
    ];
    return $map[$status] ?? $status;
}

function get_order_messages($conn, $order_id) {
    $sql = "SELECT m.*, u.username AS sender_name
            FROM messages m
            LEFT JOIN users u ON m.sender_id = u.id
            WHERE m.order_id = ?
            ORDER BY m.created_at ASC, m.id ASC";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $order_id);
    mysqli_stmt_execute($stmt);
    return mysqli_stmt_get_result($stmt);
}

if (isset($_POST['send_message'])) {
    $order_id = (int)$_POST['order_id'];
    $message = trim($_POST['message']);

    if ($message !== '') {
        $order_sql = "SELECT buyer_id FROM orders WHERE id = ? AND seller_name = ?";
        $order_stmt = mysqli_prepare($conn, $order_sql);
        mysqli_stmt_bind_param($order_stmt, "is", $order_id, $seller_name);
        mysqli_stmt_execute($order_stmt);
        $order_result = mysqli_stmt_get_result($order_stmt);

        if ($order = mysqli_fetch_assoc($order_result)) {
            $receiver_id = (int)$order['buyer_id'];
            $insert_sql = "INSERT INTO messages (order_id, sender_id, receiver_id, message) VALUES (?, ?, ?, ?)";
            $insert_stmt = mysqli_prepare($conn, $insert_sql);
            mysqli_stmt_bind_param($insert_stmt, "iiis", $order_id, $seller_id, $receiver_id, $message);
            mysqli_stmt_execute($insert_stmt);

            create_notification(
                $conn,
                $receiver_id,
                'seller_message',
                '賣家留言',
                $seller_name . ' 在訂單 #' . $order_id . ' 留了新訊息。',
                'gamemyorder.php'
            );
        }
    }

    echo "<script>location.href='gamesellerorder.php';</script>";
    exit();
}

if (isset($_POST['deliver_order'])) {
    $order_id = (int)$_POST['order_id'];
    $delivery_content = trim($_POST['delivery_content'] ?? '');

    if ($delivery_content === '') {
        echo "<script>alert('請填寫交付內容'); location.href='gamesellerorder.php';</script>";
        exit();
    }

    $order_sql = "SELECT buyer_id, item_title FROM orders WHERE id = ? AND seller_name = ? AND status = 'paid'";
    $order_stmt = mysqli_prepare($conn, $order_sql);
    mysqli_stmt_bind_param($order_stmt, "is", $order_id, $seller_name);
    mysqli_stmt_execute($order_stmt);
    $order_result = mysqli_stmt_get_result($order_stmt);
    $order = mysqli_fetch_assoc($order_result);

    $update_sql = "UPDATE orders
                   SET status = 'delivered', delivery_content = ?, delivered_at = NOW()
                   WHERE id = ? AND seller_name = ? AND status = 'paid'";
    $stmt = mysqli_prepare($conn, $update_sql);
    mysqli_stmt_bind_param($stmt, "sis", $delivery_content, $order_id, $seller_name);
    mysqli_stmt_execute($stmt);

    if ($order && mysqli_stmt_affected_rows($stmt) > 0) {
        create_notification(
            $conn,
            (int)$order['buyer_id'],
            'seller_delivered',
            '賣家已交付',
            $seller_name . ' 已交付「' . $order['item_title'] . '」，請確認商品並完成訂單。',
            'gamemyorder.php'
        );
    }

    echo "<script>alert('已標記為交付，等待買家確認完成'); location.href='gamesellerorder.php';</script>";
    exit();
}

if (isset($_POST['cancel_order'])) {
    $order_id = (int)$_POST['order_id'];
    $find_sql = "SELECT item_id FROM orders WHERE id = ? AND seller_name = ? AND status IN ('pending', 'paid')";
    $stmt = mysqli_prepare($conn, $find_sql);
    mysqli_stmt_bind_param($stmt, "is", $order_id, $seller_name);
    mysqli_stmt_execute($stmt);
    $find_result = mysqli_stmt_get_result($stmt);

    if ($order = mysqli_fetch_assoc($find_result)) {
        $update_sql = "UPDATE orders SET status = 'cancelled' WHERE id = ? AND seller_name = ?";
        $update_stmt = mysqli_prepare($conn, $update_sql);
        mysqli_stmt_bind_param($update_stmt, "is", $order_id, $seller_name);
        mysqli_stmt_execute($update_stmt);

        if (!empty($order['item_id'])) {
            $item_id = (int)$order['item_id'];
            $item_sql = "UPDATE items SET is_sold = 0 WHERE id = ?";
            $item_stmt = mysqli_prepare($conn, $item_sql);
            mysqli_stmt_bind_param($item_stmt, "i", $item_id);
            mysqli_stmt_execute($item_stmt);
        }
    }

    echo "<script>alert('訂單已取消，商品已恢復販售'); location.href='gamesellerorder.php';</script>";
    exit();
}

$sql = "SELECT o.*, u.username AS buyer_name
        FROM orders o
        LEFT JOIN users u ON o.buyer_id = u.id
        WHERE o.seller_name = ?
        ORDER BY o.id DESC";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "s", $seller_name);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$revenue_sql = "SELECT SUM(price) AS total_revenue FROM orders WHERE seller_name = ? AND status = 'completed'";
$revenue_stmt = mysqli_prepare($conn, $revenue_sql);
mysqli_stmt_bind_param($revenue_stmt, "s", $seller_name);
mysqli_stmt_execute($revenue_stmt);
$revenue_result = mysqli_stmt_get_result($revenue_stmt);
$revenue_row = mysqli_fetch_assoc($revenue_result);
$total_revenue = $revenue_row['total_revenue'] ? $revenue_row['total_revenue'] : 0;
?>

<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="arena-ui-v2.css">
    <title>銷售訂單 | 2486 遊戲交易平台</title>
    <style>
        body { font-family: 'Microsoft JhengHei', sans-serif; background: #121212; color: #fff; margin: 0; padding: 20px; }
        .container { max-width: 1040px; margin: auto; }
        h1 { color: #ffaa00; border-bottom: 2px solid #ffaa00; padding-bottom: 10px; }
        .revenue-box { background: #2a2a2a; border: 1px solid #ffaa00; padding: 20px; border-radius: 8px; margin-bottom: 20px; text-align: center; }
        .revenue-box h2 { margin: 0; color: #aaa; font-size: 18px; }
        .amount { font-size: 36px; font-weight: bold; color: #ff4500; margin-top: 10px; }
        .order-card { background: #1e1e1e; border: 1px solid #333; padding: 18px; border-radius: 8px; margin-top: 16px; }
        .order-top { display: grid; grid-template-columns: 1.2fr 0.7fr 0.8fr 1fr; gap: 14px; align-items: start; }
        .label { color: #888; font-size: 12px; margin-bottom: 5px; }
        .price { color: #ff4500; font-weight: bold; font-size: 18px; }
        .status-badge { padding: 4px 9px; border-radius: 4px; font-weight: bold; font-size: 12px; background: #333; color: #fff; display: inline-block; }
        .status-pending { background: #ffaa00; color: #000; }
        .status-paid { background: #00d4ff; color: #000; }
        .status-delivered { background: #9cff57; color: #000; }
        .status-completed { background: #00ff00; color: #000; }
        .status-cancelled { background: #555; color: #ddd; }
        .stars { color: #ffcc00; font-weight: bold; }
        .comment { font-style: italic; color: #aaa; font-size: 14px; }
        .btn-deliver, .btn-cancel, .btn-message { border: none; padding: 8px 12px; font-weight: bold; border-radius: 4px; cursor: pointer; margin: 4px 0; }
        .btn-deliver { background: #00ff00; color: #000; }
        .btn-cancel { background: #444; color: #fff; }
        .btn-message { background: #00d4ff; color: #000; }
        .messages { border-top: 1px dashed #444; margin-top: 16px; padding-top: 14px; }
        .message { background: #171717; border: 1px solid #333; border-radius: 6px; padding: 10px; margin-bottom: 8px; }
        .message.mine { border-color: #ffaa00; }
        .message-meta { color: #888; font-size: 12px; margin-bottom: 6px; }
        .message-form { background: #2a2a2a; padding: 15px; margin-top: 12px; border-radius: 6px; }
        .message-form textarea { background: #1a1a1a; border: 1px solid #444; color: #fff; padding: 8px; width: 100%; border-radius: 4px; box-sizing: border-box; }
        .delivery-form { margin-top: 12px; padding: 14px; border: 1px solid #00d4ff; border-radius: 6px; background: #171d20; }
        .delivery-form textarea { width: 100%; box-sizing: border-box; margin: 8px 0; padding: 9px; border: 1px solid #444; border-radius: 4px; background: #101214; color: #fff; }
        .timeline { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; margin: 16px 0; }
        .timeline-step { padding: 9px; border-top: 3px solid #444; color: #777; font-size: 12px; }
        .timeline-step.active { border-color: #ffaa00; color: #fff; }
        .timeline-step time { display: block; margin-top: 4px; color: #888; font-size: 11px; }
        .delivery-record { margin-top: 12px; padding: 12px; border-left: 3px solid #9cff57; background: #171717; white-space: pre-wrap; }
        a.back-btn { color: #aaa; text-decoration: none; display: inline-block; margin-bottom: 15px; }
        @media (max-width: 700px) { .timeline { grid-template-columns: 1fr 1fr; } }
    </style>
</head>
<body>
<div class="container">
    <a href="gamesellerindex.php" class="back-btn">回賣家中心</a>
    <h1>銷售訂單</h1>

    <div class="revenue-box">
        <h2>已完成交易收入</h2>
        <div class="amount">$<?php echo number_format($total_revenue); ?> TWD</div>
    </div>

    <?php if (mysqli_num_rows($result) > 0): ?>
        <?php while ($row = mysqli_fetch_assoc($result)): ?>
            <div class="order-card">
                <div class="order-top">
                    <div>
                        <div class="label">訂單 #<?php echo $row['id']; ?> ・ <?php echo htmlspecialchars($row['created_at'] ?? ''); ?></div>
                        <strong><?php echo htmlspecialchars($row['item_title']); ?></strong>
                    </div>
                    <div>
                        <div class="label">買家</div>
                        <?php echo htmlspecialchars($row['buyer_name'] ?? ('ID ' . $row['buyer_id'])); ?>
                    </div>
                    <div>
                        <div class="label">金額</div>
                        <div class="price">$<?php echo number_format($row['price']); ?></div>
                    </div>
                    <div>
                        <div class="label">狀態</div>
                        <span class="status-badge status-<?php echo htmlspecialchars($row['status']); ?>"><?php echo status_text($row['status']); ?></span>
                    </div>
                </div>

                <?php
                $status_rank = ['pending' => 1, 'paid' => 2, 'delivered' => 3, 'completed' => 4];
                $rank = $status_rank[$row['status']] ?? 0;
                ?>
                <div class="timeline">
                    <div class="timeline-step <?php echo $rank >= 1 ? 'active' : ''; ?>">建立訂單<time><?php echo htmlspecialchars($row['created_at'] ?? ''); ?></time></div>
                    <div class="timeline-step <?php echo $rank >= 2 ? 'active' : ''; ?>">買家付款<time><?php echo htmlspecialchars($row['paid_at'] ?? '尚未付款'); ?></time></div>
                    <div class="timeline-step <?php echo $rank >= 3 ? 'active' : ''; ?>">賣家交付<time><?php echo htmlspecialchars($row['delivered_at'] ?? '尚未交付'); ?></time></div>
                    <div class="timeline-step <?php echo $rank >= 4 ? 'active' : ''; ?>">交易完成<time><?php echo htmlspecialchars($row['completed_at'] ?? '尚未完成'); ?></time></div>
                </div>

                <?php if (!empty($row['delivery_content'])): ?>
                    <div class="delivery-record"><strong>交付內容</strong><br><?php echo htmlspecialchars($row['delivery_content']); ?></div>
                <?php endif; ?>

                <div style="margin-top: 12px;">
                    <?php if ($row['status'] === 'paid'): ?>
                        <form action="gamesellerorder.php" method="POST" class="delivery-form">
                            <input type="hidden" name="order_id" value="<?php echo $row['id']; ?>">
                            <label for="delivery-<?php echo $row['id']; ?>">交付內容</label>
                            <textarea id="delivery-<?php echo $row['id']; ?>" name="delivery_content" rows="3" placeholder="輸入序號、帳號資料或交付說明" required></textarea>
                            <button type="submit" name="deliver_order" class="btn-deliver" onclick="return confirm('確認送出交付內容？');">送出並標記已交付</button>
                        </form>
                        <form action="gamesellerorder.php" method="POST" style="display:inline;">
                            <input type="hidden" name="order_id" value="<?php echo $row['id']; ?>">
                            <button type="submit" name="cancel_order" class="btn-cancel" onclick="return confirm('確定取消訂單並恢復商品販售？');">取消訂單</button>
                        </form>
                    <?php elseif ($row['status'] === 'pending'): ?>
                        <span style="color: #888;">等待買家付款</span>
                        <form action="gamesellerorder.php" method="POST" style="display:inline;">
                            <input type="hidden" name="order_id" value="<?php echo $row['id']; ?>">
                            <button type="submit" name="cancel_order" class="btn-cancel" onclick="return confirm('確定取消訂單並恢復商品販售？');">取消訂單</button>
                        </form>
                    <?php elseif ($row['status'] === 'completed'): ?>
                        <div class="stars"><?php echo str_repeat('★', (int)$row['rating']); ?></div>
                        <div class="comment">"<?php echo htmlspecialchars($row['comment']); ?>"</div>
                    <?php endif; ?>
                </div>

                <div class="messages">
                    <strong>訂單留言</strong>
                    <?php $messages = get_order_messages($conn, (int)$row['id']); ?>
                    <?php if (mysqli_num_rows($messages) > 0): ?>
                        <?php while ($message = mysqli_fetch_assoc($messages)): ?>
                            <div class="message <?php echo ((int)$message['sender_id'] === $seller_id) ? 'mine' : ''; ?>">
                                <div class="message-meta">
                                    <?php echo htmlspecialchars($message['sender_name'] ?? '使用者'); ?>
                                    ・<?php echo htmlspecialchars($message['created_at']); ?>
                                </div>
                                <?php echo nl2br(htmlspecialchars($message['message'])); ?>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p style="color:#888; margin: 10px 0;">尚無留言</p>
                    <?php endif; ?>

                    <?php if ($row['status'] !== 'cancelled'): ?>
                        <form action="gamesellerorder.php" method="POST" class="message-form">
                            <input type="hidden" name="order_id" value="<?php echo $row['id']; ?>">
                            <textarea name="message" rows="2" placeholder="輸入給買家的留言" required></textarea>
                            <button type="submit" name="send_message" class="btn-message">送出留言</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p style="padding: 40px; color: #888; text-align: center;">目前沒有銷售訂單</p>
    <?php endif; ?>
</div>
</body>
</html>
