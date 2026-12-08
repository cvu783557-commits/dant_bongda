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

$tables = $pdo->query(
    "SELECT TABLE_NAME
     FROM information_schema.TABLES
     WHERE TABLE_SCHEMA = " . $pdo->quote($_ENV['DB_NAME']) . "
       AND TABLE_TYPE = 'BASE TABLE'"
)->fetchAll();

$repairedRows = 0;
foreach ($tables as $tableRow) {
    $table = str_replace('`', '``', $tableRow['TABLE_NAME']);

    $columns = $pdo->query(
        "SELECT COLUMN_NAME, DATA_TYPE
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = " . $pdo->quote($_ENV['DB_NAME']) . "
           AND TABLE_NAME = " . $pdo->quote($tableRow['TABLE_NAME']) . "
           AND DATA_TYPE IN ('char', 'varchar', 'text', 'tinytext', 'mediumtext', 'longtext')"
    )->fetchAll();

    foreach ($columns as $column) {
        $columnName = str_replace('`', '``', $column['COLUMN_NAME']);
        $sql = "UPDATE `{$table}`
                SET `{$columnName}` = CONVERT(CAST(CONVERT(`{$columnName}` USING latin1) AS BINARY) USING utf8mb4)
                WHERE `{$columnName}` IS NOT NULL
                  AND (`{$columnName}` LIKE '%Ã%'
                    OR `{$columnName}` LIKE '%Â%'
                    OR `{$columnName}` LIKE '%Ð%'
                    OR `{$columnName}` LIKE '%â%')";
        $statement = $pdo->prepare($sql);
        $statement->execute();
        $repairedRows += $statement->rowCount();
    }
}

echo "Da sua ma hoa {$repairedRows} gia tri trong co so du lieu.\n";
