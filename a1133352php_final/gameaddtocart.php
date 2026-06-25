<?php
session_start();
include('gamedb.php');
include('gameadmin_helpers.php');

ensure_admin_schema($conn);

if (!isset($_SESSION['user_id'])) {
    echo "<script>alert('請先登入會員'); location.href='gamelogin.php';</script>";
    exit();
}

$item_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$user_id = (int)$_SESSION['user_id'];
$username = $_SESSION['username'];

if ($item_id <= 0) {
    echo "<script>alert('商品 ID 錯誤'); location.href='gameindex.php';</script>";
    exit();
}

$item_sql = "SELECT * FROM items WHERE id = ? AND is_sold = 0 AND is_removed = 0";
$item_stmt = mysqli_prepare($conn, $item_sql);
mysqli_stmt_bind_param($item_stmt, "i", $item_id);
mysqli_stmt_execute($item_stmt);
$item_result = mysqli_stmt_get_result($item_stmt);

if (mysqli_num_rows($item_result) === 0) {
    echo "<script>alert('商品不存在或已售出'); location.href='gameindex.php';</script>";
    exit();
}

$item = mysqli_fetch_assoc($item_result);
if ($item['seller'] === $username) {
    echo "<script>alert('不能購買自己上架的商品'); location.href='gameitem.php?id={$item_id}';</script>";
    exit();
}

$check_sql = "SELECT id FROM cart WHERE user_id = ? AND item_id = ?";
$check_stmt = mysqli_prepare($conn, $check_sql);
mysqli_stmt_bind_param($check_stmt, "ii", $user_id, $item_id);
mysqli_stmt_execute($check_stmt);
$check_result = mysqli_stmt_get_result($check_stmt);

if (mysqli_num_rows($check_result) > 0) {
    echo "<script>alert('此商品已在購物車中'); location.href='gamecart.php';</script>";
    exit();
}

$insert_sql = "INSERT INTO cart (user_id, item_id) VALUES (?, ?)";
$insert_stmt = mysqli_prepare($conn, $insert_sql);
mysqli_stmt_bind_param($insert_stmt, "ii", $user_id, $item_id);

if (mysqli_stmt_execute($insert_stmt)) {
    echo "<script>alert('已加入購物車'); location.href='gamecart.php';</script>";
} else {
    echo "<script>alert('加入購物車失敗'); location.href='gameitem.php?id={$item_id}';</script>";
}
?>
