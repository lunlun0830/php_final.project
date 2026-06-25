# 2486 競技交易所

PHP 與 MySQL 製作的遊戲虛擬商品交易平台專題。

## 功能

- 商品搜尋、分類、價格與時間排序
- 買家購物車、訂單、付款、完成與評價流程
- 賣家商品與銷售訂單管理
- 賣家公開資料與平均評分
- 通知中心與訂單留言
- 商品收藏與圖片
- 管理員會員、商品與訂單後台
- 密碼雜湊、Prepared Statements 與權限檢查
- 電競競技場響應式介面

## 安裝

1. 建立 MySQL 資料庫。
2. 匯入 `database-schema.sql`。
3. 將 `gamedb.example.php` 複製為 `gamedb.php`。
4. 在 `gamedb.php` 填入資料庫 Host、User、Password 與 Database Name。
5. 將專案放入 PHP 網頁伺服器目錄。
6. 開啟 `index.php`。

## 管理員

先透過網站註冊帳號，再於資料庫將該帳號的 `users.role` 改為 `admin`。

## 展示網站

<http://a1133352php.mypressonline.com/>

## 注意

本專案為課程成果展示用途，不串接真實金流。
