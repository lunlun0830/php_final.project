<?php
include('gamedb.php');
include('gameadmin_helpers.php');

ensure_admin_schema($conn);

if (isset($_POST['register'])) {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $role = isset($_POST['role']) && $_POST['role'] === 'seller' ? 'seller' : 'buyer';

    if ($username === '' || $password === '') {
        echo "<script>alert('請輸入帳號與密碼');</script>";
    } else {
        $check_sql = "SELECT id FROM users WHERE username = ?";
        $check_stmt = mysqli_prepare($conn, $check_sql);
        mysqli_stmt_bind_param($check_stmt, "s", $username);
        mysqli_stmt_execute($check_stmt);
        $check_result = mysqli_stmt_get_result($check_stmt);

        if (mysqli_num_rows($check_result) > 0) {
            echo "<script>alert('此帳號已被使用，請換一個帳號');</script>";
        } else {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $sql = "INSERT INTO users (username, password, role) VALUES (?, ?, ?)";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "sss", $username, $password_hash, $role);

            if (mysqli_stmt_execute($stmt)) {
                echo "<script>alert('註冊成功，請登入'); window.location.href = 'gamelogin.php';</script>";
                exit();
            } else {
                echo "<script>alert('註冊失敗，請確認 users 資料表有 role 欄位');</script>";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="arena-ui-v2.css">
    <title>2486 遊戲交易平台 | 註冊</title>
    <style>
        body { font-family: 'Microsoft JhengHei', sans-serif; background: #121212; color: #fff; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .register-box { background: #1e1e1e; padding: 40px; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,255,0,0.2); width: 350px; text-align: center; border: 1px solid #00ff00; }
        h2 { color: #00ff00; margin-bottom: 25px; }
        .input-group { margin-bottom: 20px; text-align: left; }
        label { display: block; margin-bottom: 5px; color: #aaa; }
        input, select { width: 100%; padding: 10px; background: #2a2a2a; border: 1px solid #444; border-radius: 5px; color: #fff; box-sizing: border-box; }
        input:focus, select:focus { border-color: #00ff00; outline: none; }
        .hint { color: #aaa; font-size: 13px; line-height: 1.6; margin-bottom: 20px; text-align: left; }
        .btn { width: 100%; padding: 12px; background: #00ff00; border: none; color: #000; font-weight: bold; border-radius: 5px; cursor: pointer; font-size: 16px; margin-top: 10px; }
        .btn:hover { background: #00cc00; }
        .links { margin-top: 20px; font-size: 14px; }
        .links a { color: #00d4ff; text-decoration: none; }
        .links a:hover { text-decoration: underline; }
    </style>
</head>
<body>
<div class="auth-stage register-stage">
    <section class="auth-visual">
        <div class="eyebrow">NEW PLAYER DEPLOYMENT</div>
        <div class="auth-mark">JOIN</div>
        <h1>建立你的競技身份</h1>
        <p>選擇買家或賣家角色，進入遊戲資源交易戰場。</p>
        <div class="auth-specs">
            <span>BUYER READY</span>
            <span>SELLER READY</span>
        </div>
    </section>
<div class="register-box">
    <div class="terminal-label">PLAYER REGISTRATION // 新兵部署</div>
    <h2>建立競技帳號</h2>
    <form action="gameregister.php" method="POST">
        <div class="input-group">
            <label>帳號</label>
            <input type="text" name="username" required placeholder="請輸入帳號">
        </div>

        <div class="input-group">
            <label>密碼</label>
            <input type="password" name="password" required placeholder="請輸入密碼">
        </div>

        <div class="input-group">
            <label>角色</label>
            <select name="role">
                <option value="buyer">買家</option>
                <option value="seller">賣家</option>
            </select>
        </div>

        <div class="hint">註冊後可以瀏覽商品、下單，也可以到賣家中心上架商品。</div>

        <button type="submit" name="register" class="btn">註冊</button>
    </form>

    <div class="links">
        已經有帳號？<a href="gamelogin.php">前往登入</a>
    </div>
</div>
</div>
</body>
</html>
