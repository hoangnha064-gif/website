<?php
/**
 * Cai dat CSDL Buoi 7 - tao bang coupons tren dung ket noi cua website.
 * Chay mot lan: http://localhost/websitethuongmai/setup_buoi7.php
 * Sau khi thanh cong, hay xoa file nay.
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/app/core/Database.php';

header('Content-Type: text/html; charset=utf-8');

try {
    $pdo = Database::getInstance();

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS coupons (
            id INT AUTO_INCREMENT PRIMARY KEY,
            code VARCHAR(50) NOT NULL UNIQUE,
            type ENUM('percent','fixed') NOT NULL,
            value DECIMAL(12,2) NOT NULL,
            min_order DECIMAL(12,2) NOT NULL DEFAULT 0,
            max_discount DECIMAL(12,2) NULL,
            start_date DATE NOT NULL,
            end_date DATE NOT NULL,
            usage_limit INT NOT NULL DEFAULT 0,
            used_count INT NOT NULL DEFAULT 0,
            status ENUM('active','inactive') NOT NULL DEFAULT 'active',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $samples = [
        ['SALE10', 'percent', 10, 200000, 50000, '2026-01-01', '2026-12-31', 0, 0, 'active'],
        ['GIAM50K', 'fixed', 50000, 300000, null, '2026-01-01', '2026-12-31', 100, 0, 'active'],
        ['HETHAN2025', 'percent', 20, 0, null, '2025-01-01', '2025-12-31', 0, 0, 'active'],
        ['HETLUOT', 'fixed', 20000, 0, null, '2026-01-01', '2026-12-31', 5, 5, 'active'],
    ];
    $stmt = $pdo->prepare("
        INSERT INTO coupons
        (code, type, value, min_order, max_discount, start_date, end_date, usage_limit, used_count, status)
        SELECT :code, :type, :value, :min_order, :max_discount, :start_date, :end_date, :usage_limit, :used_count, :status
        WHERE NOT EXISTS (SELECT 1 FROM coupons WHERE code = :check_code)
    ");
    foreach ($samples as $c) {
        $stmt->execute([
            'code' => $c[0], 'type' => $c[1], 'value' => $c[2],
            'min_order' => $c[3], 'max_discount' => $c[4],
            'start_date' => $c[5], 'end_date' => $c[6],
            'usage_limit' => $c[7], 'used_count' => $c[8],
            'status' => $c[9], 'check_code' => $c[0],
        ]);
    }

    $count = (int)$pdo->query('SELECT COUNT(*) FROM coupons')->fetchColumn();
    echo '<h2 style="color:green">CAI DAT BUOI 7 THANH CONG</h2>';
    echo '<p>Database: <b>' . htmlspecialchars(DB_NAME) . '</b></p>';
    echo '<p>MySQL host: <b>' . htmlspecialchars(DB_HOST) . '</b>, port: <b>' . (int)DB_PORT . '</b></p>';
    echo '<p>So ma khuyen mai hien co: <b>' . $count . '</b></p>';
    echo '<p>Bang coupons da san sang. Quay lai trang chu cua website.</p>';
    echo '<p><b>Hay xoa file setup_buoi7.php sau khi cai dat thanh cong.</b></p>';
} catch (Throwable $e) {
    http_response_code(500);
    echo '<h2 style="color:red">CAI DAT THAT BAI</h2>';
    echo '<pre>' . htmlspecialchars($e->getMessage()) . '</pre>';
    echo '<p>Kiem tra MySQL dang chay va thong so trong config/config.php.</p>';
}
