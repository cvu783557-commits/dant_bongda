<?php

require __DIR__ . '/../vendor/autoload.php';

use Dotenv\Dotenv;

Dotenv::createImmutable(__DIR__ . '/..')->load();

$pdo = new PDO(
    'mysql:host=' . $_ENV['DB_HOST'] . ';port=' . $_ENV['DB_PORT']
        . ';dbname=' . $_ENV['DB_NAME'] . ';charset=utf8mb4',
    $_ENV['DB_USERNAME'],
    $_ENV['DB_PASSWORD'],
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]
);

$reservedUserColumn = $pdo->query("SHOW COLUMNS FROM pitch_merges LIKE 'reserved_for_user_id'")->fetch();
if (!$reservedUserColumn) {
    $pdo->exec(
        'ALTER TABLE pitch_merges
         ADD COLUMN reserved_for_user_id INT NULL AFTER created_by'
    );
    echo "Added pitch_merges.reserved_for_user_id\n";
}

$reservedUserIndex = $pdo->query("SHOW INDEX FROM pitch_merges WHERE Key_name = 'idx_pitch_merge_reserved_user'")->fetch();
if (!$reservedUserIndex) {
    $pdo->exec('CREATE INDEX idx_pitch_merge_reserved_user ON pitch_merges (reserved_for_user_id)');
}

$reservedUserConstraint = $pdo->query(
    "SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
     WHERE CONSTRAINT_SCHEMA = DATABASE()
       AND TABLE_NAME = 'pitch_merges'
       AND CONSTRAINT_NAME = 'fk_pitch_merge_reserved_user'"
)->fetchColumn();
if (!(int)$reservedUserConstraint) {
    $pdo->exec(
        'ALTER TABLE pitch_merges
         ADD CONSTRAINT fk_pitch_merge_reserved_user FOREIGN KEY (reserved_for_user_id)
         REFERENCES users(id) ON DELETE SET NULL'
    );
}

$pdo->exec(
    "CREATE TABLE IF NOT EXISTS pitch_merge_requests (
        id INT PRIMARY KEY AUTO_INCREMENT,
        user_id INT NOT NULL,
        customer_name VARCHAR(100) NOT NULL,
        customer_phone VARCHAR(20) NOT NULL,
        customer_email VARCHAR(100) NULL,
        merge_date DATE NOT NULL,
        start_time TIME NOT NULL,
        end_time TIME NOT NULL,
        note VARCHAR(500) NULL,
        status ENUM('pending','matched','cancelled') NOT NULL DEFAULT 'pending',
        pitch_merge_id INT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_pitch_merge_request_user (user_id, created_at),
        INDEX idx_pitch_merge_request_status (status, merge_date),
        CONSTRAINT fk_pitch_merge_request_user FOREIGN KEY (user_id)
            REFERENCES users(id) ON DELETE CASCADE,
        CONSTRAINT fk_pitch_merge_request_merge FOREIGN KEY (pitch_merge_id)
            REFERENCES pitch_merges(id) ON DELETE SET NULL,
        CONSTRAINT chk_pitch_merge_request_time CHECK (start_time < end_time)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
);

echo "Pitch merge requests migration completed.\n";
