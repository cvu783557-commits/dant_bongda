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

$pitchColumns = $pdo->query("SHOW COLUMNS FROM pitches LIKE 'is_merged'")->fetch();
if (!$pitchColumns) {
    $pdo->exec('ALTER TABLE pitches ADD COLUMN is_merged TINYINT(1) NOT NULL DEFAULT 0 AFTER field_count');
    echo "Added pitches.is_merged\n";
}

$pdo->exec(
    "CREATE TABLE IF NOT EXISTS pitch_merges (
        id INT PRIMARY KEY AUTO_INCREMENT,
        merged_pitch_id INT NOT NULL,
        merge_date DATE NOT NULL,
        start_time TIME NOT NULL,
        end_time TIME NOT NULL,
        status ENUM('active','cancelled') NOT NULL DEFAULT 'active',
        created_by INT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_pitch_merge_virtual_pitch (merged_pitch_id),
        INDEX idx_pitch_merge_date_status (merge_date, status),
        CONSTRAINT fk_pitch_merge_virtual_pitch FOREIGN KEY (merged_pitch_id)
            REFERENCES pitches(id) ON DELETE CASCADE,
        CONSTRAINT fk_pitch_merge_creator FOREIGN KEY (created_by)
            REFERENCES users(id) ON DELETE SET NULL,
        CONSTRAINT chk_pitch_merge_time CHECK (start_time < end_time)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
);

$pdo->exec(
    "CREATE TABLE IF NOT EXISTS pitch_merge_components (
        merge_id INT NOT NULL,
        pitch_id INT NOT NULL,
        PRIMARY KEY (merge_id, pitch_id),
        INDEX idx_pitch_merge_component_pitch (pitch_id),
        CONSTRAINT fk_pitch_merge_component_merge FOREIGN KEY (merge_id)
            REFERENCES pitch_merges(id) ON DELETE CASCADE,
        CONSTRAINT fk_pitch_merge_component_pitch FOREIGN KEY (pitch_id)
            REFERENCES pitches(id) ON DELETE RESTRICT
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
);

$lockColumns = $pdo->query("SHOW COLUMNS FROM pitch_locks LIKE 'pitch_merge_id'")->fetch();
if (!$lockColumns) {
    $pdo->exec(
        'ALTER TABLE pitch_locks
         ADD COLUMN pitch_merge_id INT NULL AFTER reason,
         ADD INDEX idx_pitch_lock_merge (pitch_merge_id),
         ADD CONSTRAINT fk_pitch_lock_merge FOREIGN KEY (pitch_merge_id)
             REFERENCES pitch_merges(id) ON DELETE CASCADE'
    );
    echo "Added pitch_locks.pitch_merge_id\n";
}

echo "Pitch merge migration completed.\n";
