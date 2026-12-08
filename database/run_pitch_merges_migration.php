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

$createdByColumn = $pdo->query("SHOW COLUMNS FROM pitch_merges LIKE 'created_by'")->fetch();
if (!$createdByColumn) {
    $userIdColumn = $pdo->query("SHOW COLUMNS FROM users LIKE 'id'")->fetch();
    $userIdType = $userIdColumn['Type'] ?? '';
    if (!preg_match('/^int(?:\(\d+\))?(?: unsigned)?$/i', $userIdType)) {
        throw new RuntimeException('Unexpected users.id type.');
    }
    $pdo->exec(
        'ALTER TABLE pitch_merges
         ADD COLUMN created_by ' . $userIdType . ' NULL AFTER status'
    );
    echo "Added pitch_merges.created_by\n";
}

$creatorIndex = $pdo->query(
    "SHOW INDEX FROM pitch_merges WHERE Key_name = 'idx_pitch_merge_creator'"
)->fetch();
if (!$creatorIndex) {
    $pdo->exec('CREATE INDEX idx_pitch_merge_creator ON pitch_merges (created_by)');
    echo "Added pitch merge creator index\n";
}

$creatorConstraint = $pdo->query(
    "SELECT CONSTRAINT_NAME
     FROM information_schema.KEY_COLUMN_USAGE
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = 'pitch_merges'
       AND COLUMN_NAME = 'created_by'
       AND REFERENCED_TABLE_NAME = 'users'
     LIMIT 1"
)->fetch();
if (!$creatorConstraint) {
    $pdo->exec(
        'ALTER TABLE pitch_merges
         ADD CONSTRAINT fk_pitch_merge_creator FOREIGN KEY (created_by)
             REFERENCES users(id) ON DELETE SET NULL'
    );
    echo "Added pitch merge creator foreign key\n";
}

$pdo->exec(
    "CREATE TABLE IF NOT EXISTS pitch_merge_components (
        merge_id INT NOT NULL,
        pitch_id INT NOT NULL,
        court_number INT NOT NULL DEFAULT 1,
        PRIMARY KEY (merge_id, pitch_id, court_number),
        INDEX idx_pitch_merge_component_pitch (pitch_id),
        CONSTRAINT fk_pitch_merge_component_merge FOREIGN KEY (merge_id)
            REFERENCES pitch_merges(id) ON DELETE CASCADE,
        CONSTRAINT fk_pitch_merge_component_pitch FOREIGN KEY (pitch_id)
            REFERENCES pitches(id) ON DELETE RESTRICT
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
);

$componentCourtColumn = $pdo->query(
    "SHOW COLUMNS FROM pitch_merge_components LIKE 'court_number'"
)->fetch();
if (!$componentCourtColumn) {
    $pdo->exec(
        'ALTER TABLE pitch_merge_components
         ADD COLUMN court_number INT NOT NULL DEFAULT 1 AFTER pitch_id'
    );
    echo "Added pitch_merge_components.court_number\n";
}

$legacyMergeColumn = $pdo->query(
    "SHOW COLUMNS FROM pitch_merge_components LIKE 'pitch_merge_id'"
)->fetch();
if ($legacyMergeColumn && $legacyMergeColumn['Null'] === 'NO') {
    $legacyMergeColumnType = $legacyMergeColumn['Type'];
    if (!preg_match('/^int(?:\(\d+\))?(?: unsigned)?$/i', $legacyMergeColumnType)) {
        throw new RuntimeException('Unexpected pitch_merge_components.pitch_merge_id type.');
    }
    $pdo->exec(
        'ALTER TABLE pitch_merge_components
         MODIFY COLUMN pitch_merge_id ' . $legacyMergeColumnType . ' NULL'
    );
    echo "Made legacy pitch_merge_components.pitch_merge_id nullable\n";
}

$primaryIndexRows = $pdo->query(
    "SHOW INDEX FROM pitch_merge_components
     WHERE Key_name = 'PRIMARY'"
)->fetchAll(PDO::FETCH_ASSOC);
usort($primaryIndexRows, static function ($left, $right) {
    return (int)$left['Seq_in_index'] <=> (int)$right['Seq_in_index'];
});
$primaryColumns = array_column($primaryIndexRows, 'Column_name');
if ($primaryColumns !== ['merge_id', 'pitch_id', 'court_number']) {
    $componentIdColumn = $pdo->query(
        "SHOW COLUMNS FROM pitch_merge_components LIKE 'id'"
    )->fetch();
    if ($componentIdColumn && strpos($componentIdColumn['Extra'], 'auto_increment') !== false) {
        $componentUniqueIndex = $pdo->query(
            "SHOW INDEX FROM pitch_merge_components
             WHERE Non_unique = 0"
        )->fetchAll(PDO::FETCH_ASSOC);
        $uniqueColumnSets = [];
        foreach ($componentUniqueIndex as $indexRow) {
            $uniqueColumnSets[$indexRow['Key_name']][(int)$indexRow['Seq_in_index']] = $indexRow['Column_name'];
        }
        $hasComponentUniqueIndex = false;
        foreach ($uniqueColumnSets as $columns) {
            ksort($columns);
            if (array_values($columns) === ['merge_id', 'pitch_id', 'court_number']) {
                $hasComponentUniqueIndex = true;
                break;
            }
        }
        if (!$hasComponentUniqueIndex) {
            $pdo->exec(
                'ALTER TABLE pitch_merge_components
                 ADD UNIQUE KEY uq_pitch_merge_component_court (merge_id, pitch_id, court_number)'
            );
            echo "Added unique pitch merge component key\n";
        }
    } else {
        $pdo->exec(
            'ALTER TABLE pitch_merge_components
             DROP PRIMARY KEY,
             ADD PRIMARY KEY (merge_id, pitch_id, court_number)'
        );
        echo "Updated pitch_merge_components primary key\n";
    }
}

$lockColumns = $pdo->query("SHOW COLUMNS FROM pitch_locks LIKE 'pitch_merge_id'")->fetch();
if (!$lockColumns) {
    $mergeIdColumn = $pdo->query("SHOW COLUMNS FROM pitch_merges LIKE 'id'")->fetch();
    $mergeIdType = $mergeIdColumn['Type'] ?? '';
    if (!preg_match('/^int(?:\(\d+\))?(?: unsigned)?$/i', $mergeIdType)) {
        throw new RuntimeException('Unexpected pitch_merges.id type.');
    }
    $pdo->exec(
        'ALTER TABLE pitch_locks
         ADD COLUMN pitch_merge_id ' . $mergeIdType . ' NULL AFTER reason'
    );
    echo "Added pitch_locks.pitch_merge_id\n";
}

$lockMergeIndex = $pdo->query(
    "SHOW INDEX FROM pitch_locks WHERE Key_name = 'idx_pitch_lock_merge'"
)->fetch();
if (!$lockMergeIndex) {
    $pdo->exec('CREATE INDEX idx_pitch_lock_merge ON pitch_locks (pitch_merge_id)');
    echo "Added pitch_locks merge index\n";
}

$lockMergeConstraint = $pdo->query(
    "SELECT CONSTRAINT_NAME
     FROM information_schema.KEY_COLUMN_USAGE
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME = 'pitch_locks'
       AND COLUMN_NAME = 'pitch_merge_id'
       AND REFERENCED_TABLE_NAME = 'pitch_merges'
     LIMIT 1"
)->fetch();
if (!$lockMergeConstraint) {
    $pdo->exec(
        'ALTER TABLE pitch_locks
         ADD CONSTRAINT fk_pitch_lock_merge FOREIGN KEY (pitch_merge_id)
             REFERENCES pitch_merges(id) ON DELETE CASCADE'
    );
    echo "Added pitch_locks merge foreign key\n";
}

echo "Pitch merge migration completed.\n";
