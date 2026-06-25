<?php
function table_column_exists($conn, $table, $column) {
    $sql = "SELECT 1
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = ?
              AND COLUMN_NAME = ?
            LIMIT 1";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ss", $table, $column);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    return mysqli_num_rows($result) > 0;
}

function ensure_admin_schema($conn) {
    $password_sql = "SELECT CHARACTER_MAXIMUM_LENGTH
                     FROM information_schema.COLUMNS
                     WHERE TABLE_SCHEMA = DATABASE()
                       AND TABLE_NAME = 'users'
                       AND COLUMN_NAME = 'password'
                     LIMIT 1";
    $password_result = mysqli_query($conn, $password_sql);
    $password_column = $password_result ? mysqli_fetch_assoc($password_result) : null;
    if ($password_column && (int)$password_column['CHARACTER_MAXIMUM_LENGTH'] < 255) {
        mysqli_query($conn, "ALTER TABLE users MODIFY COLUMN password VARCHAR(255) NOT NULL");
    }

    if (!table_column_exists($conn, 'users', 'role')) {
        mysqli_query($conn, "ALTER TABLE users ADD COLUMN role VARCHAR(20) NOT NULL DEFAULT 'buyer'");
    } else {
        $role_sql = "SELECT DATA_TYPE, COLUMN_TYPE
                     FROM information_schema.COLUMNS
                     WHERE TABLE_SCHEMA = DATABASE()
                       AND TABLE_NAME = 'users'
                       AND COLUMN_NAME = 'role'
                     LIMIT 1";
        $role_result = mysqli_query($conn, $role_sql);
        $role_column = $role_result ? mysqli_fetch_assoc($role_result) : null;
        if ($role_column && $role_column['DATA_TYPE'] === 'enum' && stripos($role_column['COLUMN_TYPE'], "'admin'") === false) {
            mysqli_query($conn, "ALTER TABLE users MODIFY COLUMN role VARCHAR(20) NOT NULL DEFAULT 'buyer'");
        }
    }

    if (!table_column_exists($conn, 'users', 'is_suspended')) {
        mysqli_query($conn, "ALTER TABLE users ADD COLUMN is_suspended TINYINT(1) NOT NULL DEFAULT 0");
    }

    if (!table_column_exists($conn, 'items', 'is_removed')) {
        mysqli_query($conn, "ALTER TABLE items ADD COLUMN is_removed TINYINT(1) NOT NULL DEFAULT 0");
    }
}

function require_admin($conn) {
    ensure_admin_schema($conn);

    $admin_valid = false;
    if (isset($_SESSION['user_id'])) {
        $sql = "SELECT role, is_suspended FROM users WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($result);
        $admin_valid = $user
            && $user['role'] === 'admin'
            && (int)$user['is_suspended'] === 0;
    }

    if (!$admin_valid) {
        unset($_SESSION['user_role']);
        echo "<script>alert('需要管理員權限'); location.href='gameindex.php';</script>";
        exit();
    }

    $_SESSION['user_role'] = 'admin';
}
?>
