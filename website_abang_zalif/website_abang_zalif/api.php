<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'lib' . DIRECTORY_SEPARATOR . 'repository.php';

try {
    $connection = db_connection();
    $action = strtolower(trim((string) ($_GET['action'] ?? 'bootstrap')));

    switch ($action) {
        case 'bootstrap':
            json_response([
                'success' => true,
                'data' => bootstrap_payload($connection),
            ]);

        case 'sales':
            json_response([
                'success' => true,
                'data' => sales_payload_for_date($connection, normalize_date($_GET['date'] ?? null)),
            ]);

        case 'expenses':
            json_response([
                'success' => true,
                'data' => expenses_payload_for_date($connection, normalize_date($_GET['date'] ?? null)),
            ]);

        case 'employees':
            json_response([
                'success' => true,
                'data' => employee_payload_for_date($connection, normalize_date($_GET['date'] ?? null)),
            ]);

        case 'dashboard':
            json_response([
                'success' => true,
                'data' => dashboard_payload(
                    $connection,
                    normalize_date($_GET['date'] ?? null),
                    normalize_month($_GET['month'] ?? null)
                ),
            ]);

        case 'checkout':
    require_http_method('POST');

    $payload = json_decode(file_get_contents('php://input'), true);

    if (!is_array($payload)) {
        json_response([
            'success' => false,
            'message' => 'Invalid checkout payload.',
        ], 400);
    }

    $result = create_order($connection, $payload);

    json_response([
        'success' => true,
        'data' => $result,
    ]);

        case 'expense-store':
    require_http_method('POST');

    $payload = json_decode(file_get_contents('php://input'), true);

    if (!is_array($payload)) {
        json_response([
            'success' => false,
            'message' => 'Invalid expense payload.',
        ], 400);
    }

    $result = create_expense($connection, $payload);

    json_response([
        'success' => true,
        'data' => $result,
    ]);

        case 'employee-store':
    require_http_method('POST');

    $payload = json_decode(file_get_contents('php://input'), true);

    if (!is_array($payload)) {
        json_response([
            'success' => false,
            'message' => 'Invalid employee payload.',
        ], 400);
    }

    $result = create_employee($connection, $payload);

    json_response([
        'success' => true,
        'data' => $result,
    ]);

case 'attendance-save':
    require_http_method('POST');

    $payload = json_decode(file_get_contents('php://input'), true);

    if (!is_array($payload)) {
        json_response([
            'success' => false,
            'message' => 'Invalid attendance payload.',
        ], 400);
    }

    $result = save_attendance($connection, $payload);

    json_response([
        'success' => true,
        'data' => $result,
    ]);

        default:
            json_response([
                'success' => false,
                'message' => 'Unknown API action.',
            ], 404);
    }
} catch (InvalidArgumentException $exception) {
    json_response([
        'success' => false,
        'message' => $exception->getMessage(),
    ], 422);
} catch (Throwable $exception) {
    json_response([
        'success' => false,
        'message' => $exception->getMessage(),
    ], 500);
}
