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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: gameindex.php');
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$item_id = isset($_POST['item_id']) ? (int)$_POST['item_id'] : 0;
$action = isset($_POST['action']) ? $_POST['action'] : 'add';
$return_to = isset($_POST['return_to']) ? $_POST['return_to'] : 'gamefavorites.php';

$allowed_returns = ['gameindex.php', 'gameitem.php', 'gamefavorites.php'];
if (!in_array($return_to, $allowed_returns, true)) {
    $return_to = 'gamefavorites.php';
}

if ($item_id > 0) {
    if ($action === 'remove') {
        $sql = "DELETE FROM favorites WHERE user_id = ? AND item_id = ?";
    } else {
        $sql = "INSERT IGNORE INTO favorites (user_id, item_id)
                SELECT ?, id FROM items WHERE id = ? AND is_removed = 0";
    }

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ii", $user_id, $item_id);
    mysqli_stmt_execute($stmt);
}

if ($return_to === 'gameitem.php') {
    header('Location: gameitem.php?id=' . $item_id);
} else {
    header('Location: ' . $return_to);
}
exit();
?>
