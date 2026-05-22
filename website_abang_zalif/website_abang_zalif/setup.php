<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'lib' . DIRECTORY_SEPARATOR . 'repository.php';

$status = [
    'ok' => false,
    'message' => '',
];

try {
    $connection = db_connection();
    $payload = bootstrap_payload($connection);
    $status['ok'] = true;
    $status['message'] = 'Database connection succeeded. The existing [Item] table is readable and ' . count($payload['menu_items']) . ' menu items are available.';
} catch (Throwable $exception) {
    $status['message'] = $exception->getMessage();
}

$config = app_config();
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup Check</title>
    <style>
        body {
            margin: 0;
            padding: 32px;
            font-family: "Segoe UI", sans-serif;
            background: #fff8f1;
            color: #2f2119;
        }

        .card {
            max-width: 760px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 24px;
            padding: 28px;
            box-shadow: 0 20px 40px rgba(80, 39, 14, 0.12);
        }

        .badge {
            display: inline-flex;
            padding: 8px 14px;
            border-radius: 999px;
            font-weight: 700;
            font-size: 14px;
            margin-bottom: 16px;
            background: <?= $status['ok'] ? "'#d6f5dc'" : "'#ffe2dc'" ?>;
            color: <?= $status['ok'] ? "'#166534'" : "'#9a3412'" ?>;
        }

        code {
            background: #f6eee4;
            padding: 2px 6px;
            border-radius: 8px;
        }

        ul {
            padding-left: 20px;
        }

        a {
            color: #b45309;
        }
    </style>
</head>
<body>
    <div class="card">
        <div class="badge"><?= $status['ok'] ? 'Connection Ready' : 'Setup Needed' ?></div>
        <h1>Night Market Booth Setup</h1>
        <p><?= h($status['message']) ?></p>
        <p>Configured database file path: <code><?= h($config['db_path']) ?></code></p>
        <ul>
            <li>Point <code>config.php</code> or your DSN to the Access file that already contains the <code>Item</code> table.</li>
            <li>Make sure the Microsoft Access Database Engine ODBC driver is installed on the same machine as PHP.</li>
            <li>Open <a href="index.php">index.php</a> after setup to verify the existing <code>Item</code> rows appear in the cashier menu.</li>
        </ul>
    </div>
</body>
</html>
