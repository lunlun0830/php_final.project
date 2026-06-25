<?php
function ensure_order_schema($conn) {
    $sql = "SELECT DATA_TYPE, COLUMN_DEFAULT
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'orders'
              AND COLUMN_NAME = 'status'
            LIMIT 1";
    $result = mysqli_query($conn, $sql);
    $column = $result ? mysqli_fetch_assoc($result) : null;

    if ($column && $column['DATA_TYPE'] !== 'varchar') {
        mysqli_query(
            $conn,
            "ALTER TABLE orders
             MODIFY COLUMN status VARCHAR(20) NOT NULL DEFAULT 'pending'"
        );
    }

    mysqli_query(
        $conn,
        "UPDATE orders
         SET status = 'pending'
         WHERE status IS NULL OR TRIM(status) = ''"
    );

    $columns = [
        'delivery_content' => "TEXT DEFAULT NULL",
        'paid_at' => "DATETIME DEFAULT NULL",
        'delivered_at' => "DATETIME DEFAULT NULL",
        'completed_at' => "DATETIME DEFAULT NULL"
    ];

    foreach ($columns as $column_name => $definition) {
        $column_sql = "SELECT 1
                       FROM information_schema.COLUMNS
                       WHERE TABLE_SCHEMA = DATABASE()
                         AND TABLE_NAME = 'orders'
                         AND COLUMN_NAME = ?
                       LIMIT 1";
        $column_stmt = mysqli_prepare($conn, $column_sql);
        mysqli_stmt_bind_param($column_stmt, "s", $column_name);
        mysqli_stmt_execute($column_stmt);
        $column_result = mysqli_stmt_get_result($column_stmt);

        if (mysqli_num_rows($column_result) === 0) {
            mysqli_query($conn, "ALTER TABLE orders ADD COLUMN {$column_name} {$definition}");
        }
    }
}
?>
