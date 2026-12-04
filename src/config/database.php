<?php
$host = getenv('DB_HOST') ?: 'db';
$port = getenv('DB_PORT') ?: '1433';
$database = getenv('DB_NAME') ?: 'ElearningDB';
$username = getenv('DB_USER') ?: 'sa';
$password = getenv('DB_PASSWORD');

try {
    if (!$password) {
        throw new Exception("Chua cau hinh DB_PASSWORD trong Docker.");
    }

    $dsn = "sqlsrv:Server=$host,$port;Database=$database;Encrypt=yes;TrustServerCertificate=yes";

    $conn = new PDO($dsn, $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

} catch (Throwable $e) {
    error_log("Database error: " . $e->getMessage());
    die("Không thể kết nối cơ sở dữ liệu. Kiểm tra cấu hình SQL Server.");
}
