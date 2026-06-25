<?php
function ensure_market_schema($conn) {
    mysqli_query(
        $conn,
        "CREATE TABLE IF NOT EXISTS favorites (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            item_id INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_favorite (user_id, item_id),
            INDEX idx_favorite_user (user_id),
            INDEX idx_favorite_item (item_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $sql = "SELECT 1
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'items'
              AND COLUMN_NAME = ?
            LIMIT 1";
    $stmt = mysqli_prepare($conn, $sql);
    $column = 'image_url';
    mysqli_stmt_bind_param($stmt, "s", $column);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) === 0) {
        mysqli_query($conn, "ALTER TABLE items ADD COLUMN image_url VARCHAR(1000) NULL");
    }
}

function favorite_item_ids($conn, $user_id) {
    $ids = [];
    $sql = "SELECT item_id FROM favorites WHERE user_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    while ($row = mysqli_fetch_assoc($result)) {
        $ids[(int)$row['item_id']] = true;
    }

    return $ids;
}

function valid_image_url($url) {
    if ($url === '') {
        return true;
    }

    if (strlen($url) > 1000 || filter_var($url, FILTER_VALIDATE_URL) === false) {
        return false;
    }

    $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
    return $scheme === 'http' || $scheme === 'https';
}
?>
