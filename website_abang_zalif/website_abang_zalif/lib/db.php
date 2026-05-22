<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'helpers.php';

function db_connection()
{
    static $connection = null;
    static $initialized = false;

    if ($connection !== null) {
        if (!$initialized) {
            //ensure_schema($connection);
            $initialized = true;
        }

        return $connection;
    }

    $config = app_config();

    if ($config['db_dsn'] !== '') {
        $dsn = 'DSN=' . $config['db_dsn'] . ';';
    } else {
        if (!file_exists($config['db_path'])) {
            throw new RuntimeException(
                'Access database file not found at ' . $config['db_path'] .
                '. Create a blank .accdb file there or set ACCESS_ODBC_DSN in the environment.'
            );
        }

        $dsn = 'Driver={Microsoft Access Driver (*.mdb, *.accdb)};Dbq=' . $config['db_path'] . ';';
    }

    $connection = @odbc_connect($dsn, $config['db_user'], $config['db_password']);

    if ($connection === false) {
        throw new RuntimeException(
            'Unable to connect to Microsoft Access over ODBC. Confirm the Access Database Engine driver is installed and the DSN/path is correct.'
        );
    }

    //ensure_schema($connection);
    $initialized = true;

    return $connection;
}

function execute_prepared($connection, string $sql, array $params = [])
{
    $statement = @odbc_prepare($connection, $sql);

    if ($statement === false) {
        throw new RuntimeException('Failed to prepare query: ' . $sql);
    }

    $normalizedParams = array_map(
        static function ($value) {
            if (is_bool($value)) {
                return $value ? 1 : 0;
            }

            return $value;
        },
        array_values($params)
    );

    if (@odbc_execute($statement, $normalizedParams) === false) {
        throw new RuntimeException('Failed to execute query.');
    }

    return $statement;
}

function fetch_all_rows($statement): array
{
    $rows = [];

    while ($row = odbc_fetch_array($statement)) {
        $rows[] = array_change_key_case($row, CASE_LOWER);
    }

    return $rows;
}

function fetch_first_row($statement): ?array
{
    if ($statement === false || $statement === null) {
        return null;
    }

    $row = odbc_fetch_array($statement);

    if ($row === false) {
        return null;
    }

    return array_change_key_case($row, CASE_LOWER);
}

function fetch_scalar_value($connection, string $sql, array $params = [], ?string $field = null, $default = 0)
{
    $row = fetch_first_row(execute_prepared($connection, $sql, $params));

    if ($row === null) {
        return $default;
    }

    if ($field !== null) {
        return $row[strtolower($field)] ?? $default;
    }

    $values = array_values($row);

    return $values[0] ?? $default;
}

function table_exists($connection, string $tableName): bool
{
    $result = @odbc_exec($connection, 'SELECT COUNT(*) AS total FROM [' . $tableName . ']');

    return $result !== false;
}

function last_insert_id($connection): int
{
    $statement = @odbc_exec($connection, 'SELECT @@IDENTITY AS new_id');
    $row = fetch_first_row($statement);

    if ($row === null) {
        throw new RuntimeException('Unable to read last inserted ID.');
    }

    return (int) ($row['new_id'] ?? 0);
}

function with_transaction($connection, callable $callback)
{
    odbc_autocommit($connection, false);

    try {
        $result = $callback();
        odbc_commit($connection);

        return $result;
    } catch (Throwable $exception) {
        odbc_rollback($connection);
        throw $exception;
    } finally {
        odbc_autocommit($connection, true);
    }
}

function ensure_schema($connection): void
{
    // Phase 1 uses the existing Access schema as-is.
    // Do not create or alter tables automatically.
    return;
}

function seed_default_menu($connection): void
{
    // Phase 1 uses the existing Item table only.
    // Do not insert default menu rows automatically.
    return;
}
