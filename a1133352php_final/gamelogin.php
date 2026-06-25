<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

include('gamedb.php');
include('gameadmin_helpers.php');

ensure_admin_schema($conn);

if (isset($_POST['login'])) {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if ($username === '' || $password === '') {
        echo "<script>alert('請輸入帳號與密碼');</script>";
        exit();
    }

    $sql = "SELECT * FROM users WHERE username = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) > 0) {
        $user = mysqli_fetch_assoc($result);
        $stored_password = $user['password'];
        $password_is_hash = password_get_info($stored_password)['algo'] !== null;
        $password_valid = $password_is_hash
            ? password_verify($password, $stored_password)
            : hash_equals($stored_password, $password);

        if (!$password_valid) {
            echo "<script>alert('帳號或密碼錯誤');</script>";
            exit();
        }

        if (!$password_is_hash || password_needs_rehash($stored_password, PASSWORD_DEFAULT)) {
            $new_password_hash = password_hash($password, PASSWORD_DEFAULT);
            $update_sql = "UPDATE users SET password = ? WHERE id = ?";
            $update_stmt = mysqli_prepare($conn, $update_sql);
            mysqli_stmt_bind_param($update_stmt, "si", $new_password_hash, $user['id']);
            mysqli_stmt_execute($update_stmt);
        }

        if ((int)($user['is_suspended'] ?? 0) === 1) {
            echo "<script>alert('此帳號已被停權，請聯絡管理員');</script>";
            exit();
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['user_role'] = isset($user['role']) ? $user['role'] : 'buyer';

        echo "<script>alert('登入成功'); window.location.href = 'gameindex.php';</script>";
        exit();
    } else {
        echo "<script>alert('帳號或密碼錯誤');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="arena-ui-v2.css">
    <title>2486 遊戲交易平台 | 登入</title>
    <style>
        body { font-family: 'Microsoft JhengHei', sans-serif; background: #121212; color: #fff; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .login-box { background: #1e1e1e; padding: 40px; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,255,0,0.2); width: 350px; text-align: center; border: 1px solid #00ff00; }
        h2 { color: #00ff00; margin-bottom: 25px; }
        .input-group { margin-bottom: 20px; text-align: left; }
        label { display: block; margin-bottom: 5px; color: #aaa; }
        input { width: 100%; padding: 10px; background: #2a2a2a; border: 1px solid #444; border-radius: 5px; color: #fff; box-sizing: border-box; }
        input:focus { border-color: #00ff00; outline: none; }
        .btn { width: 100%; padding: 12px; background: #00ff00; border: none; color: #000; font-weight: bold; border-radius: 5px; cursor: pointer; font-size: 16px; margin-top: 10px; }
        .btn:hover { background: #00cc00; }
        .links { margin-top: 20px; font-size: 14px; }
        .links a { color: #00d4ff; text-decoration: none; }
        .links a:hover { text-decoration: underline; }
    </style>
</head>
<body>
<div class="auth-stage">
    <section class="auth-visual">
        <div class="eyebrow">SECURE PLAYER ACCESS</div>
        <div class="auth-mark">2486</div>
        <h1>重新進入競技市場</h1>
        <p>管理你的訂單、收藏、商品與交易通知。</p>
        <div class="auth-specs">
            <span>SESSION ENCRYPTED</span>
            <span>MARKET ONLINE</span>
        </div>
    </section>
<div class="login-box">
    <div class="terminal-label">PLAYER LOGIN // 驗證終端</div>
    <h2>登入競技帳號</h2>

    <form action="gamelogin.php" method="POST">
        <div class="input-group">
            <label>帳號</label>
            <input type="text" name="username" required placeholder="請輸入帳號">
        </div>

        <div class="input-group">
            <label>密碼</label>
            <input type="password" name="password" required placeholder="請輸入密碼">
        </div>

        <button type="submit" name="login" class="btn">登入</button>
    </form>

    <div class="links">
        還沒有帳號？<a href="gameregister.php">立即註冊</a>
    </div>
</div>
</div>
</body>
</html>
