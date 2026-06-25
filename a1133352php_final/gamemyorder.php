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

$user_id = (int)$_SESSION['user_id'];

function status_text($status) {
    $map = [
        'pending' => '待付款',
        'paid' => '已付款，等待賣家交付',
        'delivered' => '賣家已交付',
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
        $order_sql = "SELECT seller_name FROM orders WHERE id = ? AND buyer_id = ?";
        $order_stmt = mysqli_prepare($conn, $order_sql);
        mysqli_stmt_bind_param($order_stmt, "ii", $order_id, $user_id);
        mysqli_stmt_execute($order_stmt);
        $order_result = mysqli_stmt_get_result($order_stmt);

        if ($order = mysqli_fetch_assoc($order_result)) {
            $seller_sql = "SELECT id FROM users WHERE username = ?";
            $seller_stmt = mysqli_prepare($conn, $seller_sql);
            mysqli_stmt_bind_param($seller_stmt, "s", $order['seller_name']);
            mysqli_stmt_execute($seller_stmt);
            $seller_result = mysqli_stmt_get_result($seller_stmt);
            $seller = mysqli_fetch_assoc($seller_result);
            $receiver_id = $seller ? (int)$seller['id'] : 0;

            $insert_sql = "INSERT INTO messages (order_id, sender_id, receiver_id, message) VALUES (?, ?, ?, ?)";
            $insert_stmt = mysqli_prepare($conn, $insert_sql);
            mysqli_stmt_bind_param($insert_stmt, "iiis", $order_id, $user_id, $receiver_id, $message);
            mysqli_stmt_execute($insert_stmt);

            create_notification(
                $conn,
                $receiver_id,
                'buyer_message',
                '買家留言',
                $_SESSION['username'] . ' 在訂單 #' . $order_id . ' 留了新訊息。',
                'gamesellerorder.php'
            );
        }
    }

    echo "<script>location.href='gamemyorder.php';</script>";
    exit();
}

if (isset($_POST['pay_order'])) {
    $order_id = (int)$_POST['order_id'];
    $order_sql = "SELECT seller_name, item_title FROM orders WHERE id = ? AND buyer_id = ? AND status = 'pending'";
    $order_stmt = mysqli_prepare($conn, $order_sql);
    mysqli_stmt_bind_param($order_stmt, "ii", $order_id, $user_id);
    mysqli_stmt_execute($order_stmt);
    $order_result = mysqli_stmt_get_result($order_stmt);
    $order = mysqli_fetch_assoc($order_result);

    $update_sql = "UPDATE orders
                   SET status = 'paid', paid_at = NOW()
                   WHERE id = ? AND buyer_id = ? AND status = 'pending'";
    $stmt = mysqli_prepare($conn, $update_sql);
    mysqli_stmt_bind_param($stmt, "ii", $order_id, $user_id);
    mysqli_stmt_execute($stmt);

    if ($order && mysqli_stmt_affected_rows($stmt) > 0) {
        $seller_id = find_user_id_by_username($conn, $order['seller_name']);
        create_notification(
            $conn,
            $seller_id,
            'payment_completed',
            '買家已付款',
            $_SESSION['username'] . ' 已完成「' . $order['item_title'] . '」付款，請準備交付。',
            'gamesellerorder.php'
        );
    }

    echo "<script>alert('付款成功，請等待賣家交付'); location.href='gamemyorder.php';</script>";
    exit();
}

if (isset($_POST['cancel_order'])) {
    $order_id = (int)$_POST['order_id'];
    $find_sql = "SELECT item_id FROM orders WHERE id = ? AND buyer_id = ? AND status = 'pending'";
    $stmt = mysqli_prepare($conn, $find_sql);
    mysqli_stmt_bind_param($stmt, "ii", $order_id, $user_id);
    mysqli_stmt_execute($stmt);
    $find_result = mysqli_stmt_get_result($stmt);

    if ($order = mysqli_fetch_assoc($find_result)) {
        $update_sql = "UPDATE orders SET status = 'cancelled' WHERE id = ? AND buyer_id = ?";
        $update_stmt = mysqli_prepare($conn, $update_sql);
        mysqli_stmt_bind_param($update_stmt, "ii", $order_id, $user_id);
        mysqli_stmt_execute($update_stmt);

        if (!empty($order['item_id'])) {
            $item_id = (int)$order['item_id'];
            $item_sql = "UPDATE items SET is_sold = 0 WHERE id = ?";
            $item_stmt = mysqli_prepare($conn, $item_sql);
            mysqli_stmt_bind_param($item_stmt, "i", $item_id);
            mysqli_stmt_execute($item_stmt);
        }
    }

    echo "<script>alert('訂單已取消'); location.href='gamemyorder.php';</script>";
    exit();
}

if (isset($_POST['complete_order'])) {
    $order_id = (int)$_POST['order_id'];
    $rating = (int)$_POST['rating'];
    $comment = trim($_POST['comment']);

    if ($rating < 1 || $rating > 5) {
        $rating = 5;
    }

    $order_sql = "SELECT seller_name, item_title FROM orders WHERE id = ? AND buyer_id = ? AND status = 'delivered'";
    $order_stmt = mysqli_prepare($conn, $order_sql);
    mysqli_stmt_bind_param($order_stmt, "ii", $order_id, $user_id);
    mysqli_stmt_execute($order_stmt);
    $order_result = mysqli_stmt_get_result($order_stmt);
    $order = mysqli_fetch_assoc($order_result);

    $update_sql = "UPDATE orders
                   SET status = 'completed', rating = ?, comment = ?, completed_at = NOW()
                   WHERE id = ? AND buyer_id = ? AND status = 'delivered'";
    $stmt = mysqli_prepare($conn, $update_sql);
    mysqli_stmt_bind_param($stmt, "isii", $rating, $comment, $order_id, $user_id);

    if (mysqli_stmt_execute($stmt)) {
        if ($order && mysqli_stmt_affected_rows($stmt) > 0) {
            $seller_id = find_user_id_by_username($conn, $order['seller_name']);
            create_notification(
                $conn,
                $seller_id,
                'order_completed',
                '訂單已完成',
                $_SESSION['username'] . ' 已完成「' . $order['item_title'] . '」並留下評價。',
                'gamesellerorder.php'
            );
        }
        echo "<script>alert('訂單已完成，感謝你的評價'); location.href='gamemyorder.php';</script>";
        exit();
    }
}

$sql = "SELECT * FROM orders WHERE buyer_id = ? ORDER BY id DESC";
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
    <title>我的訂單 | 2486 遊戲交易平台</title>
    <style>
        body { font-family: 'Microsoft JhengHei', sans-serif; background: #121212; color: #fff; margin: 0; padding: 20px; }
        .container { max-width: 940px; margin: auto; }
        h1 { color: #00d4ff; border-bottom: 2px solid #00d4ff; padding-bottom: 10px; }
        .order-card { background: #1e1e1e; border: 1px solid #333; padding: 20px; margin-top: 15px; border-radius: 8px; }
        .order-header { display: flex; justify-content: space-between; border-bottom: 1px solid #333; padding-bottom: 10px; margin-bottom: 10px; font-size: 14px; color: #888; }
        .order-title { font-size: 18px; font-weight: bold; color: #fff; }
        .price { color: #ff4500; font-size: 18px; font-weight: bold; margin: 5px 0; }
        .status-badge { padding: 4px 9px; border-radius: 4px; font-weight: bold; font-size: 12px; background: #333; color: #fff; }
        .status-pending { background: #ffaa00; color: #000; }
        .status-paid { background: #00d4ff; color: #000; }
        .status-delivered { background: #9cff57; color: #000; }
        .status-completed { background: #00ff00; color: #000; }
        .status-cancelled { background: #555; color: #ddd; }
        .panel { background: #2a2a2a; padding: 15px; margin-top: 15px; border-radius: 6px; }
        .panel select, .panel textarea { background: #1a1a1a; border: 1px solid #444; color: #fff; padding: 8px; width: 100%; border-radius: 4px; box-sizing: border-box; }
        .btn-submit, .btn-pay, .btn-cancel, .btn-message { border: none; padding: 8px 18px; font-weight: bold; border-radius: 4px; cursor: pointer; margin-top: 10px; margin-right: 8px; }
        .btn-submit { background: #00ff00; color: #000; }
        .btn-pay, .btn-message { background: #00d4ff; color: #000; }
        .btn-cancel { background: #444; color: #fff; }
        .messages { border-top: 1px dashed #444; margin-top: 16px; padding-top: 14px; }
        .message { background: #171717; border: 1px solid #333; border-radius: 6px; padding: 10px; margin-bottom: 8px; }
        .message.mine { border-color: #00d4ff; }
        .message-meta { color: #888; font-size: 12px; margin-bottom: 6px; }
        .timeline { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; margin: 16px 0; }
        .timeline-step { padding: 9px; border-top: 3px solid #444; color: #777; font-size: 12px; }
        .timeline-step.active { border-color: #00d4ff; color: #fff; }
        .timeline-step time { display: block; margin-top: 4px; color: #888; font-size: 11px; }
        .delivery-box { margin-top: 14px; padding: 14px; border: 1px solid #9cff57; border-radius: 6px; background: #151c14; }
        .delivery-box pre { margin: 8px 0 0; color: #fff; font: inherit; white-space: pre-wrap; word-break: break-word; }
        a.back-btn { color: #aaa; text-decoration: none; display: inline-block; margin-bottom: 15px; }
        @media (max-width: 700px) { .timeline { grid-template-columns: 1fr 1fr; } }
    </style>
</head>
<body>
<div class="container">
    <a href="gameindex.php" class="back-btn">回商品列表</a>
    <div class="page-command-head">
        <div class="section-kicker">MISSION CONTROL // TRANSACTIONS</div>
        <h1>交易任務中心</h1>
        <p>依序完成付款、賣家交付與買家確認，結束每一筆交易任務。</p>
    </div>

    <?php if (mysqli_num_rows($result) > 0): ?>
        <?php while ($row = mysqli_fetch_assoc($result)): ?>
            <div class="order-card">
                <div class="order-header">
                    <span>訂單編號：#<?php echo $row['id']; ?></span>
                    <span>建立時間：<?php echo htmlspecialchars($row['created_at'] ?? ''); ?></span>
                </div>
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 16px;">
                    <div>
                        <div class="order-title"><?php echo htmlspecialchars($row['item_title']); ?></div>
                        <div class="price">$<?php echo number_format($row['price']); ?></div>
                        <div style="font-size: 14px; color: #aaa;">賣家：<?php echo htmlspecialchars($row['seller_name']); ?></div>
                    </div>
                    <div>
                        <span class="status-badge status-<?php echo htmlspecialchars($row['status']); ?>"><?php echo status_text($row['status']); ?></span>
                    </div>
                </div>

                <?php
                $status_rank = ['pending' => 1, 'paid' => 2, 'delivered' => 3, 'completed' => 4];
                $rank = $status_rank[$row['status']] ?? 0;
                ?>
                <div class="timeline">
                    <div class="timeline-step <?php echo $rank >= 1 ? 'active' : ''; ?>">建立訂單<time><?php echo htmlspecialchars($row['created_at'] ?? ''); ?></time></div>
                    <div class="timeline-step <?php echo $rank >= 2 ? 'active' : ''; ?>">確認付款<time><?php echo htmlspecialchars($row['paid_at'] ?? '尚未付款'); ?></time></div>
                    <div class="timeline-step <?php echo $rank >= 3 ? 'active' : ''; ?>">賣家交付<time><?php echo htmlspecialchars($row['delivered_at'] ?? '尚未交付'); ?></time></div>
                    <div class="timeline-step <?php echo $rank >= 4 ? 'active' : ''; ?>">交易完成<time><?php echo htmlspecialchars($row['completed_at'] ?? '尚未完成'); ?></time></div>
                </div>

                <?php if (in_array($row['status'], ['delivered', 'completed'], true) && !empty($row['delivery_content'])): ?>
                    <div class="delivery-box">
                        <strong>賣家交付內容</strong>
                        <pre><?php echo htmlspecialchars($row['delivery_content']); ?></pre>
                    </div>
                <?php endif; ?>

                <?php if ($row['status'] === 'pending'): ?>
                    <div class="panel">
                        <form action="gamemyorder.php" method="POST" style="display:inline;">
                            <input type="hidden" name="order_id" value="<?php echo $row['id']; ?>">
                            <button type="submit" name="pay_order" class="btn-pay" onclick="return confirm('確認模擬付款？');">確認付款</button>
                        </form>
                        <form action="gamemyorder.php" method="POST" style="display:inline;">
                            <input type="hidden" name="order_id" value="<?php echo $row['id']; ?>">
                            <button type="submit" name="cancel_order" class="btn-cancel" onclick="return confirm('確定取消訂單？商品會重新上架。');">取消訂單</button>
                        </form>
                    </div>
                <?php elseif ($row['status'] === 'delivered'): ?>
                    <div class="panel">
                        <form action="gamemyorder.php" method="POST">
                            <input type="hidden" name="order_id" value="<?php echo $row['id']; ?>">
                            <label>評價星數</label>
                            <select name="rating" style="width: auto; margin: 8px 0 10px;">
                                <option value="5">5 星 - 非常滿意</option>
                                <option value="4">4 星 - 滿意</option>
                                <option value="3">3 星 - 普通</option>
                                <option value="2">2 星 - 不滿意</option>
                                <option value="1">1 星 - 非常不滿意</option>
                            </select>
                            <label>評價內容</label>
                            <textarea name="comment" rows="2" placeholder="請輸入評價" required></textarea>
                            <button type="submit" name="complete_order" class="btn-submit" onclick="return confirm('確認完成訂單並送出評價？');">確認完成</button>
                        </form>
                    </div>
                <?php elseif ($row['status'] === 'completed'): ?>
                    <?php
                    $rating = max(1, min(5, (int)$row['rating']));
                    $review_comment = trim((string)($row['comment'] ?? ''));
                    if ($review_comment === '' || in_array($review_comment, ['0', '0.0'], true)) {
                        $review_comment = '未留下文字評價';
                    }
                    ?>
                    <div style="margin-top: 15px; padding-top: 10px; border-top: 1px dashed #444; font-size: 14px; color: #ffcc00;">
                        評價：<?php echo str_repeat('★', $rating); ?>
                        <span style="color: #888; font-style: italic; margin-left: 10px;">"<?php echo htmlspecialchars($review_comment); ?>"</span>
                    </div>
                <?php endif; ?>

                <div class="messages">
                    <strong>訂單留言</strong>
                    <?php $messages = get_order_messages($conn, (int)$row['id']); ?>
                    <?php if (mysqli_num_rows($messages) > 0): ?>
                        <?php while ($message = mysqli_fetch_assoc($messages)): ?>
                            <div class="message <?php echo ((int)$message['sender_id'] === $user_id) ? 'mine' : ''; ?>">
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

                    <?php if (in_array($row['status'], ['pending', 'paid', 'delivered'], true)): ?>
                        <form action="gamemyorder.php" method="POST" class="panel">
                            <input type="hidden" name="order_id" value="<?php echo $row['id']; ?>">
                            <textarea name="message" rows="2" placeholder="輸入給賣家的留言" required></textarea>
                            <button type="submit" name="send_message" class="btn-message">送出留言</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p style="color: #888; text-align: center; padding: 50px 0;">目前沒有訂單</p>
    <?php endif; ?>
</div>
</body>
</html>
