<?php
declare(strict_types=1);

$timezone = 'Asia/Kuala_Lumpur';
date_default_timezone_set($timezone);

return [
    'timezone' => $timezone,
    'currency' => 'RM',
    'db_dsn' => '',
    'db_path' => __DIR__ . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'booth.accdb',
    'db_user' => '',
    'db_password' => '',
];