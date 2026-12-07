<?php
/**
 * Database access with PDO. Every query uses prepared statements,
 * which protects against SQL injection.
 */

function db(): PDO
{
    static $pdo = null;
    global $config;

    if ($pdo === null) {
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        if ($config['db_driver'] === 'sqlite') {
            $pdo = new PDO('sqlite:' . $config['sqlite_path'], null, null, $options);
            $pdo->exec('PRAGMA foreign_keys = ON');
        } else {
            $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                $config['db_host'], $config['db_port'], $config['db_name']);
            $pdo = new PDO($dsn, $config['db_user'], $config['db_pass'], $options);
        }
    }
    return $pdo;
}

/** Run a query and return the statement. */
function q(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

/** First row or null. */
function row(string $sql, array $params = []): ?array
{
    $result = q($sql, $params)->fetch();
    return $result === false ? null : $result;
}

/** All rows. */
function rows(string $sql, array $params = []): array
{
    return q($sql, $params)->fetchAll();
}

/** Single value from the first column of the first row. */
function value(string $sql, array $params = [])
{
    $result = q($sql, $params)->fetchColumn();
    return $result === false ? null : $result;
}

/** Insert a row and return its new id. */
function insert(string $table, array $data): int
{
    $columns = implode(', ', array_keys($data));
    $holders = implode(', ', array_fill(0, count($data), '?'));
    q("INSERT INTO $table ($columns) VALUES ($holders)", array_values($data));
    return (int) db()->lastInsertId();
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

/** Run the schema file that matches the current driver. */
function install_schema(): void
{
    global $config;
    $file = __DIR__ . '/../database/schema_' . $config['db_driver'] . '.sql';
    // Drop "--" comment lines first, then run each statement separately
    $sql = preg_replace('/^\s*--.*$/m', '', file_get_contents($file));
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) {
        db()->exec($statement);
    }
}
