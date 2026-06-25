<?php
session_start();
include('gamedb.php');
include('gamenotification_helpers.php');
include('gameadmin_helpers.php');
include('gameorder_helpers.php');

ensure_admin_schema($conn);
ensure_order_schema($conn);

if (!isset($_SESSION['user_id'])) {
    header("Location: gamelogin.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$username = $_SESSION['username'];

$sql = "SELECT cart.item_id
        FROM cart
        JOIN items ON cart.item_id = items.id
        WHERE cart.user_id = ? AND items.is_sold = 0 AND items.is_removed = 0";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$cart_items = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

if (!$cart_items) {
    echo "<script>alert('購物車沒有可結帳的商品'); location.href='gameindex.php';</script>";
    exit();
}

$created_orders = [];
mysqli_begin_transaction($conn);

try {
    foreach ($cart_items as $row) {
        $item_id = (int)$row['item_id'];
        $lock_sql = "SELECT title, price, seller
                     FROM items
                     WHERE id = ? AND is_sold = 0 AND is_removed = 0
                     FOR UPDATE";
        $lock_stmt = mysqli_prepare($conn, $lock_sql);
        mysqli_stmt_bind_param($lock_stmt, "i", $item_id);
        mysqli_stmt_execute($lock_stmt);
        $item = mysqli_fetch_assoc(mysqli_stmt_get_result($lock_stmt));

        if (!$item || $item['seller'] === $username) {
            continue;
        }

        $status = 'pending';
        $insert_sql = "INSERT INTO orders
                       (buyer_id, seller_name, item_id, item_title, price, status)
                       VALUES (?, ?, ?, ?, ?, ?)";
        $insert_stmt = mysqli_prepare($conn, $insert_sql);
        mysqli_stmt_bind_param(
            $insert_stmt,
            "isisis",
            $user_id,
            $item['seller'],
            $item_id,
            $item['title'],
            $item['price'],
            $status
        );
        if (!mysqli_stmt_execute($insert_stmt)) {
            throw new Exception('建立訂單失敗');
        }

        $sold_sql = "UPDATE items SET is_sold = 1 WHERE id = ? AND is_sold = 0";
        $sold_stmt = mysqli_prepare($conn, $sold_sql);
        mysqli_stmt_bind_param($sold_stmt, "i", $item_id);
        mysqli_stmt_execute($sold_stmt);
        if (mysqli_stmt_affected_rows($sold_stmt) !== 1) {
            throw new Exception('商品已被其他買家購買');
        }

        $created_orders[] = [
            'seller' => $item['seller'],
            'title' => $item['title']
        ];
    }

    if (!$created_orders) {
        throw new Exception('沒有可結帳的商品');
    }

    $clear_stmt = mysqli_prepare($conn, "DELETE FROM cart WHERE user_id = ?");
    mysqli_stmt_bind_param($clear_stmt, "i", $user_id);
    if (!mysqli_stmt_execute($clear_stmt)) {
        throw new Exception('清空購物車失敗');
    }

    mysqli_commit($conn);
} catch (Throwable $exception) {
    mysqli_rollback($conn);
    $message = htmlspecialchars($exception->getMessage(), ENT_QUOTES, 'UTF-8');
    echo "<script>alert('結帳失敗：{$message}'); location.href='gamecart.php';</script>";
    exit();
}

foreach ($created_orders as $order) {
    $seller_id = find_user_id_by_username($conn, $order['seller']);
    create_notification(
        $conn,
        $seller_id,
        'new_order',
        '收到新訂單',
        $username . ' 購買了「' . $order['title'] . '」，請前往銷售訂單查看。',
        'gamesellerorder.php'
    );
}

echo "<script>alert('訂單建立成功，請前往我的訂單付款'); location.href='gamemyorder.php';</script>";
?>
