<?php
declare(strict_types=1);

function app_config(): array
{
    static $config = null;

    if ($config === null) {
        $config = require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config.php';
    }

    return $config;
}

function today_date(): string
{
    return (new DateTimeImmutable('now'))->format('Y-m-d');
}

function current_month_key(): string
{
    return (new DateTimeImmutable('now'))->format('Y-m');
}

function normalize_date(?string $value): string
{
    $value = trim((string) $value);

    if ($value === '') {
        return today_date();
    }

    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

    if (!$date || $date->format('Y-m-d') !== $value) {
        throw new InvalidArgumentException('Invalid date format. Use YYYY-MM-DD.');
    }

    return $date->format('Y-m-d');
}

function normalize_month(?string $value): string
{
    $value = trim((string) $value);

    if ($value === '') {
        return current_month_key();
    }

    $date = DateTimeImmutable::createFromFormat('!Y-m', $value);

    if (!$date || $date->format('Y-m') !== $value) {
        throw new InvalidArgumentException('Invalid month format. Use YYYY-MM.');
    }

    return $date->format('Y-m');
}

function day_range(string $date): array
{
    $start = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $date . ' 00:00:00');

    if (!$start) {
        throw new InvalidArgumentException('Unable to build daily date range.');
    }

    $end = $start->modify('+1 day');

    return [$start->format('Y-m-d H:i:s'), $end->format('Y-m-d H:i:s')];
}

function month_range(string $month): array
{
    $start = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $month . '-01 00:00:00');

    if (!$start) {
        throw new InvalidArgumentException('Unable to build monthly date range.');
    }

    $end = $start->modify('+1 month');

    return [$start->format('Y-m-d H:i:s'), $end->format('Y-m-d H:i:s')];
}

function money_value($value): float
{
    return round((float) $value, 2);
}

function bool_to_int($value): int
{
    if (is_bool($value)) {
        return $value ? 1 : 0;
    }

    if (is_numeric($value)) {
        return ((float) $value) !== 0.0 ? 1 : 0;
    }

    return filter_var($value, FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
}

function normalized_datetime_string($value): string
{
    $raw = trim((string) $value);

    if ($raw === '') {
        return '';
    }

    $timestamp = strtotime($raw);

    if ($timestamp === false) {
        return $raw;
    }

    return date('Y-m-d H:i:s', $timestamp);
}

function date_key_from_value($value): string
{
    $normalized = normalized_datetime_string($value);

    return substr($normalized, 0, 10);
}

function month_key_from_value($value): string
{
    $normalized = normalized_datetime_string($value);

    return substr($normalized, 0, 7);
}

function format_day_label(string $date): string
{
    return (new DateTimeImmutable($date))->format('d M');
}

function format_month_label(string $month): string
{
    return (new DateTimeImmutable($month . '-01'))->format('M Y');
}

function generate_order_number(): string
{
    return 'BOOTH-' . date('Ymd-His') . '-' . str_pad((string) random_int(1, 999), 3, '0', STR_PAD_LEFT);
}

function request_json(): array
{
    $raw = file_get_contents('php://input');

    if ($raw === false || trim($raw) === '') {
        return [];
    }

    $decoded = json_decode($raw, true);

    if (!is_array($decoded)) {
        throw new InvalidArgumentException('Invalid JSON payload.');
    }

    return $decoded;
}

function require_http_method(string $method): void
{
    if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') !== strtoupper($method)) {
        throw new RuntimeException('Invalid HTTP method for this endpoint.');
    }
}

function json_response(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
