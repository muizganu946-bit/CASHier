<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'db.php';

function expense_categories(): array
{
    return ['Petrol', 'Parking', 'Food', 'Raw Materials', 'Packaging', 'Utilities', 'Other'];
}

function default_menu_image_path(): string
{
    return 'assets/img/item-placeholder.svg';
}

function empty_sales_payload(string $date): array
{
    return [
        'date' => $date,
        'summary' => [
            'total_sales' => 0.0,
            'cash_total' => 0.0,
            'cashless_total' => 0.0,
            'orders_count' => 0,
        ],
        'orders' => [],
    ];
}

function empty_expenses_payload(string $date): array
{
    return [
        'date' => $date,
        'summary' => [
            'total_expenses' => 0.0,
            'count' => 0,
        ],
        'salary' => [
            'total_salary' => 0.0,
            'work_entries' => 0,
        ],
        'expenses' => [],
    ];
}

function empty_employee_payload(string $date): array
{
    return [
        'date' => $date,
        'salary_for_selected_date' => 0.0,
        'employees' => [],
    ];
}

function empty_dashboard_payload(string $date, string $month): array
{
    return [
        'summary' => [
            'today_sales' => 0.0,
            'today_expenses' => 0.0,
            'today_salary_cost' => 0.0,
            'today_net_profit' => 0.0,
            'monthly_net_profit' => 0.0,
        ],
        'daily_chart' => [
            'labels' => [],
            'sales' => [],
            'expenses' => [],
            'salary' => [],
            'profits' => [],
        ],
        'monthly_chart' => [
            'labels' => [],
            'profits' => [],
        ],
        'date' => $date,
        'month' => $month,
    ];
}

function fetch_menu_items($connection): array
{
    $sql = 'SELECT [item_ID], [item], [price], [notes]
            FROM [Item]
            WHERE [price] > 0
            ORDER BY [item] ASC, [item_ID] ASC';

    $statement = @odbc_exec($connection, $sql);

    if ($statement === false) {
        throw new RuntimeException(
            'Failed to load menu items from [Item]. ODBC Error: ' . odbc_errormsg($connection)
        );
    }

    $rows = fetch_all_rows($statement);

    return array_map(
        static function (array $row): array {
            return [
    'id' => (int) $row['item_id'],
    'name' => trim((string) $row['item']),
    'price' => money_value($row['price']),
    'description' => trim((string) ($row['notes'] ?? '')),
    'image_path' => default_menu_image_path(),
    'category' => 'Menu',
];
        },
        $rows
    );
}

function fetch_orders_between($connection, string $start, string $end): array
{
    $rows = fetch_all_rows(
        execute_prepared(
            $connection,
            'SELECT [id], [order_number], [order_date], [payment_method], [total_amount], [cash_amount], [cashless_amount]
             FROM [sales_orders]
             WHERE [order_date] >= ? AND [order_date] < ?
             ORDER BY [order_date] DESC, [id] DESC',
            [$start, $end]
        )
    );

    return array_map(
        static function (array $row): array {
            return [
                'id' => (int) $row['id'],
                'order_number' => (string) $row['order_number'],
                'order_date' => normalized_datetime_string($row['order_date']),
                'payment_method' => (string) $row['payment_method'],
                'total_amount' => money_value($row['total_amount']),
                'cash_amount' => money_value($row['cash_amount']),
                'cashless_amount' => money_value($row['cashless_amount']),
            ];
        },
        $rows
    );
}

function fetch_expenses_between($connection, string $start, string $end): array
{
    $rows = fetch_all_rows(
        execute_prepared(
            $connection,
            'SELECT [id], [expense_date], [category], [amount], [notes]
             FROM [expenses]
             WHERE [expense_date] >= ? AND [expense_date] < ?
             ORDER BY [expense_date] DESC, [id] DESC',
            [$start, $end]
        )
    );

    return array_map(
        static function (array $row): array {
            return [
                'id' => (int) $row['id'],
                'expense_date' => normalized_datetime_string($row['expense_date']),
                'category' => (string) $row['category'],
                'amount' => money_value($row['amount']),
                'notes' => trim((string) ($row['notes'] ?? '')),
            ];
        },
        $rows
    );
}

function fetch_salary_rows_between($connection, string $start, string $end): array
{
    $rows = fetch_all_rows(
        execute_prepared(
            $connection,
            'SELECT a.[id], a.[employee_id], a.[work_date], a.[worked], a.[notes], e.[name], e.[daily_salary]
             FROM [employee_attendance] AS a
             INNER JOIN [employees] AS e ON a.[employee_id] = e.[id]
             WHERE a.[worked] = ? AND a.[work_date] >= ? AND a.[work_date] < ?
             ORDER BY a.[work_date] DESC, e.[name] ASC',
            [1, $start, $end]
        )
    );

    return array_map(
        static function (array $row): array {
            return [
                'id' => (int) $row['id'],
                'employee_id' => (int) $row['employee_id'],
                'name' => (string) $row['name'],
                'daily_salary' => money_value($row['daily_salary']),
                'work_date' => normalized_datetime_string($row['work_date']),
                'notes' => trim((string) ($row['notes'] ?? '')),
            ];
        },
        $rows
    );
}

function summarize_orders(array $orders): array
{
    $summary = [
        'total_sales' => 0.0,
        'cash_total' => 0.0,
        'cashless_total' => 0.0,
        'orders_count' => count($orders),
    ];

    foreach ($orders as $order) {
        $summary['total_sales'] += $order['total_amount'];
        $summary['cash_total'] += $order['cash_amount'];
        $summary['cashless_total'] += $order['cashless_amount'];
    }

    $summary['total_sales'] = money_value($summary['total_sales']);
    $summary['cash_total'] = money_value($summary['cash_total']);
    $summary['cashless_total'] = money_value($summary['cashless_total']);

    return $summary;
}

function summarize_expenses(array $expenses): array
{
    $total = 0.0;

    foreach ($expenses as $expense) {
        $total += $expense['amount'];
    }

    return [
        'total_expenses' => money_value($total),
        'count' => count($expenses),
    ];
}

function summarize_salary_rows(array $salaryRows): array
{
    $total = 0.0;

    foreach ($salaryRows as $row) {
        $total += $row['daily_salary'];
    }

    return [
        'total_salary' => money_value($total),
        'work_entries' => count($salaryRows),
    ];
}

function sales_payload_for_date($connection, string $date): array
{
    $date = normalize_date($date);
    $safeDate = str_replace("'", "''", $date);

    $sql = "
        SELECT [sales_ID], [Day], [cashless_payment], [cash_payment], [total_sales]
        FROM [Sales]
        WHERE Format([Day], 'yyyy-mm-dd') = '$safeDate'
        ORDER BY [sales_ID] DESC
    ";

    $statement = @odbc_exec($connection, $sql);

    if ($statement === false) {
        throw new RuntimeException(
            'Failed to load sales from [Sales]. SQL: ' . $sql . ' | ODBC Error: ' . odbc_errormsg($connection)
        );
    }

    $row = fetch_first_row($statement);

    if ($row === null) {
        return empty_sales_payload($date);
    }

    $cash = money_value($row['cash_payment'] ?? 0);
    $cashless = money_value($row['cashless_payment'] ?? 0);
    $total = money_value($row['total_sales'] ?? ($cash + $cashless));

    return [
        'date' => $date,
        'summary' => [
            'total_sales' => $total,
            'cash_total' => $cash,
            'cashless_total' => $cashless,
            'orders_count' => 1,
        ],
        'orders' => [
            [
                'order_number' => 'SALES-' . (int) $row['sales_id'],
                'order_date' => normalized_datetime_string($row['day']),
                'payment_method' => 'daily_total',
                'total_amount' => $total,
            ],
        ],
    ];
}

function expenses_payload_for_date($connection, string $date): array
{
    $date = normalize_date($date);
    $safeDate = str_replace("'", "''", $date);

    $sql = "
        SELECT 
            s.[sales_ID],
            s.[Day],
            e.[ID],
            e.[petrol_parking_food],
            e.[salary],
            e.[total_expenses]
        FROM [Sales] AS s
        LEFT JOIN [Expenses] AS e ON s.[sales_ID] = e.[sales_ID]
        WHERE Format(s.[Day], 'yyyy-mm-dd') = '$safeDate'
        ORDER BY s.[sales_ID] DESC
    ";

    $statement = @odbc_exec($connection, $sql);

    if ($statement === false) {
        throw new RuntimeException(
            'Failed to load Expenses for date. SQL: ' . $sql . ' | ODBC Error: ' . odbc_errormsg($connection)
        );
    }

    $row = fetch_first_row($statement);

    if ($row === null || ($row['id'] ?? null) === null) {
        return empty_expenses_payload($date);
    }

    $petrolParkingFood = money_value($row['petrol_parking_food'] ?? 0);
    $salary = money_value($row['salary'] ?? 0);
    $totalExpenses = money_value($row['total_expenses'] ?? ($petrolParkingFood + $salary));

    return [
        'date' => $date,
        'summary' => [
            'total_expenses' => $totalExpenses,
            'count' => 1,
        ],
        'salary' => [
            'total_salary' => $salary,
            'work_entries' => $salary > 0 ? 1 : 0,
        ],
        'expenses' => [
            [
                'category' => 'Daily Expenses',
                'amount' => $petrolParkingFood,
                'notes' => 'Petrol / parking / food / raw materials / packaging / other',
            ],
        ],
    ];
}

function employee_payload_for_date($connection, string $date): array
{
    $date = normalize_date($date);
    $safeDate = str_replace("'", "''", $date);

    $employeesSql = "
        SELECT 
            [id],
            [name],
            [daily_salary],
            [start_date],
            [employment_status]
        FROM [employees]
        ORDER BY [employment_status] ASC, [name] ASC
    ";

    $employeesStatement = @odbc_exec($connection, $employeesSql);

    if ($employeesStatement === false) {
        throw new RuntimeException(
            'Failed to load employees. SQL: ' . $employeesSql . ' | ODBC Error: ' . odbc_errormsg($connection)
        );
    }

    $employees = [];
    $salaryForSelectedDate = 0.0;

    while ($employeeRow = odbc_fetch_array($employeesStatement)) {
        $employeeRow = array_change_key_case($employeeRow, CASE_LOWER);

        $employeeId = (int) ($employeeRow['id'] ?? 0);
        $dailySalary = money_value($employeeRow['daily_salary'] ?? 0);

        $attendanceSql = "
            SELECT [id], [worked], [notes]
            FROM [employee_attendance]
            WHERE [employee_id] = $employeeId
            AND Format([work_date], 'yyyy-mm-dd') = '$safeDate'
        ";

        $attendanceStatement = @odbc_exec($connection, $attendanceSql);

        if ($attendanceStatement === false) {
            throw new RuntimeException(
                'Failed to load attendance. SQL: ' . $attendanceSql . ' | ODBC Error: ' . odbc_errormsg($connection)
            );
        }

        $attendanceRow = fetch_first_row($attendanceStatement);

        $worked = false;
        $attendanceNotes = '';

        if ($attendanceRow !== null) {
            $workedValue = $attendanceRow['worked'] ?? 0;

            $worked =
                (int) $workedValue === 1 ||
                $workedValue === true ||
                strtolower((string) $workedValue) === 'true';

            $attendanceNotes = trim((string) ($attendanceRow['notes'] ?? ''));
        }

        if ($worked) {
            $salaryForSelectedDate += $dailySalary;
        }

        $workdaysSql = "
            SELECT COUNT(*) AS [total_workdays]
            FROM [employee_attendance]
            WHERE [employee_id] = $employeeId
            AND [worked] = True
        ";

        $workdaysStatement = @odbc_exec($connection, $workdaysSql);

        if ($workdaysStatement === false) {
            throw new RuntimeException(
                'Failed to count workdays. SQL: ' . $workdaysSql . ' | ODBC Error: ' . odbc_errormsg($connection)
            );
        }

        $workdaysRow = fetch_first_row($workdaysStatement);
        $workdays = (int) ($workdaysRow['total_workdays'] ?? 0);

        $employees[] = [
            'id' => $employeeId,
            'name' => (string) ($employeeRow['name'] ?? ''),
            'daily_salary' => $dailySalary,
            'start_date' => date_key_from_value($employeeRow['start_date'] ?? $date),
            'status' => strtolower((string) ($employeeRow['employment_status'] ?? 'active')),
            'workdays' => $workdays,
            'total_salary' => money_value($dailySalary * $workdays),
            'worked_on_selected_date' => $worked,
            'attendance_notes' => $attendanceNotes,
        ];
    }

    return [
        'date' => $date,
        'salary_for_selected_date' => money_value($salaryForSelectedDate),
        'employees' => $employees,
    ];
}

function monthly_profit_summary($connection, string $month): array
{
    [$start, $end] = month_range($month);

    $sales = summarize_orders(fetch_orders_between($connection, $start, $end));
    $expenses = summarize_expenses(fetch_expenses_between($connection, $start, $end));
    $salary = summarize_salary_rows(fetch_salary_rows_between($connection, $start, $end));

    return [
        'month' => $month,
        'sales' => $sales['total_sales'],
        'expenses' => $expenses['total_expenses'],
        'salary' => $salary['total_salary'],
        'net_profit' => money_value($sales['total_sales'] - $expenses['total_expenses'] - $salary['total_salary']),
    ];
}

function build_daily_profit_chart($connection, string $anchorDate, int $days = 7): array
{
    $endDate = new DateTimeImmutable($anchorDate . ' 00:00:00');
    $startDate = $endDate->modify('-' . ($days - 1) . ' days');

    $rangeStart = $startDate->format('Y-m-d 00:00:00');
    $rangeEnd = $endDate->modify('+1 day')->format('Y-m-d 00:00:00');

    $orders = fetch_orders_between($connection, $rangeStart, $rangeEnd);
    $expenses = fetch_expenses_between($connection, $rangeStart, $rangeEnd);
    $salaryRows = fetch_salary_rows_between($connection, $rangeStart, $rangeEnd);

    $indexed = [];

    for ($i = 0; $i < $days; $i++) {
        $date = $startDate->modify('+' . $i . ' days')->format('Y-m-d');
        $indexed[$date] = [
            'label' => format_day_label($date),
            'sales' => 0.0,
            'expenses' => 0.0,
            'salary' => 0.0,
        ];
    }

    foreach ($orders as $order) {
        $key = date_key_from_value($order['order_date']);
        if (isset($indexed[$key])) {
            $indexed[$key]['sales'] += $order['total_amount'];
        }
    }

    foreach ($expenses as $expense) {
        $key = date_key_from_value($expense['expense_date']);
        if (isset($indexed[$key])) {
            $indexed[$key]['expenses'] += $expense['amount'];
        }
    }

    foreach ($salaryRows as $row) {
        $key = date_key_from_value($row['work_date']);
        if (isset($indexed[$key])) {
            $indexed[$key]['salary'] += $row['daily_salary'];
        }
    }

    $labels = [];
    $salesSeries = [];
    $expenseSeries = [];
    $salarySeries = [];
    $profitSeries = [];

    foreach ($indexed as $bucket) {
        $profit = $bucket['sales'] - $bucket['expenses'] - $bucket['salary'];

        $labels[] = $bucket['label'];
        $salesSeries[] = money_value($bucket['sales']);
        $expenseSeries[] = money_value($bucket['expenses']);
        $salarySeries[] = money_value($bucket['salary']);
        $profitSeries[] = money_value($profit);
    }

    return [
        'labels' => $labels,
        'sales' => $salesSeries,
        'expenses' => $expenseSeries,
        'salary' => $salarySeries,
        'profits' => $profitSeries,
    ];
}

function build_monthly_profit_chart($connection, string $anchorMonth, int $months = 6): array
{
    $endMonth = new DateTimeImmutable($anchorMonth . '-01 00:00:00');
    $startMonth = $endMonth->modify('-' . ($months - 1) . ' months');

    $rangeStart = $startMonth->format('Y-m-d 00:00:00');
    $rangeEnd = $endMonth->modify('+1 month')->format('Y-m-d 00:00:00');

    $orders = fetch_orders_between($connection, $rangeStart, $rangeEnd);
    $expenses = fetch_expenses_between($connection, $rangeStart, $rangeEnd);
    $salaryRows = fetch_salary_rows_between($connection, $rangeStart, $rangeEnd);

    $indexed = [];

    for ($i = 0; $i < $months; $i++) {
        $month = $startMonth->modify('+' . $i . ' months')->format('Y-m');
        $indexed[$month] = [
            'label' => format_month_label($month),
            'sales' => 0.0,
            'expenses' => 0.0,
            'salary' => 0.0,
        ];
    }

    foreach ($orders as $order) {
        $key = month_key_from_value($order['order_date']);
        if (isset($indexed[$key])) {
            $indexed[$key]['sales'] += $order['total_amount'];
        }
    }

    foreach ($expenses as $expense) {
        $key = month_key_from_value($expense['expense_date']);
        if (isset($indexed[$key])) {
            $indexed[$key]['expenses'] += $expense['amount'];
        }
    }

    foreach ($salaryRows as $row) {
        $key = month_key_from_value($row['work_date']);
        if (isset($indexed[$key])) {
            $indexed[$key]['salary'] += $row['daily_salary'];
        }
    }

    $labels = [];
    $profitSeries = [];

    foreach ($indexed as $bucket) {
        $labels[] = $bucket['label'];
        $profitSeries[] = money_value($bucket['sales'] - $bucket['expenses'] - $bucket['salary']);
    }

    return [
        'labels' => $labels,
        'profits' => $profitSeries,
    ];
}

function dashboard_payload($connection, ?string $anchorDate = null, ?string $anchorMonth = null): array
{
    $today = normalize_date($anchorDate);
    $currentMonth = normalize_month($anchorMonth);

    $safeToday = str_replace("'", "''", $today);
    $safeMonth = str_replace("'", "''", $currentMonth);

    /*
     * TODAY SUMMARY
     */
    $todaySql = "
        SELECT 
            s.[sales_ID],
            s.[Day],
            s.[total_sales],
            e.[petrol_parking_food],
            e.[salary],
            e.[total_expenses]
        FROM [Sales] AS s
        LEFT JOIN [Expenses] AS e ON s.[sales_ID] = e.[sales_ID]
        WHERE Format(s.[Day], 'yyyy-mm-dd') = '$safeToday'
        ORDER BY s.[sales_ID] DESC
    ";

    $todayStatement = @odbc_exec($connection, $todaySql);

    if ($todayStatement === false) {
        throw new RuntimeException(
            'Failed to load today dashboard. SQL: ' . $todaySql . ' | ODBC Error: ' . odbc_errormsg($connection)
        );
    }

    $todayRow = fetch_first_row($todayStatement);

    $todaySales = 0.0;
    $todayExpenses = 0.0;
    $todaySalary = 0.0;

    if ($todayRow !== null) {
        $todaySales = money_value($todayRow['total_sales'] ?? 0);
        $todayExpenses = money_value($todayRow['total_expenses'] ?? 0);
        $todaySalary = money_value($todayRow['salary'] ?? 0);
    }

    $todayNetProfit = money_value($todaySales - $todayExpenses);

    /*
     * MONTHLY SUMMARY
     */
    $monthSql = "
        SELECT 
            s.[sales_ID],
            s.[Day],
            s.[total_sales],
            e.[total_expenses]
        FROM [Sales] AS s
        LEFT JOIN [Expenses] AS e ON s.[sales_ID] = e.[sales_ID]
        WHERE Format(s.[Day], 'yyyy-mm') = '$safeMonth'
    ";

    $monthStatement = @odbc_exec($connection, $monthSql);

    if ($monthStatement === false) {
        throw new RuntimeException(
            'Failed to load monthly dashboard. SQL: ' . $monthSql . ' | ODBC Error: ' . odbc_errormsg($connection)
        );
    }

    $monthlySales = 0.0;
    $monthlyExpenses = 0.0;

    while ($row = odbc_fetch_array($monthStatement)) {
        $row = array_change_key_case($row, CASE_LOWER);
        $monthlySales += money_value($row['total_sales'] ?? 0);
        $monthlyExpenses += money_value($row['total_expenses'] ?? 0);
    }

    $monthlyNetProfit = money_value($monthlySales - $monthlyExpenses);

    return [
        'summary' => [
            'today_sales' => money_value($todaySales),
            'today_expenses' => money_value($todayExpenses),
            'today_salary_cost' => money_value($todaySalary),
            'today_net_profit' => money_value($todayNetProfit),
            'monthly_net_profit' => money_value($monthlyNetProfit),
        ],
        'daily_chart' => build_daily_profit_chart_from_existing_tables($connection, $today, 7),
        'monthly_chart' => build_monthly_profit_chart_from_existing_tables($connection, $currentMonth, 6),
        'date' => $today,
        'month' => $currentMonth,
    ];
}

function build_daily_profit_chart_from_existing_tables($connection, string $anchorDate, int $days = 7): array
{
    $endDate = new DateTimeImmutable($anchorDate . ' 00:00:00');
    $startDate = $endDate->modify('-' . ($days - 1) . ' days');

    $labels = [];
    $salesSeries = [];
    $expenseSeries = [];
    $salarySeries = [];
    $profitSeries = [];

    for ($i = 0; $i < $days; $i++) {
        $date = $startDate->modify('+' . $i . ' days')->format('Y-m-d');
        $safeDate = str_replace("'", "''", $date);

        $sql = "
            SELECT 
                s.[sales_ID],
                s.[Day],
                s.[total_sales],
                e.[salary],
                e.[total_expenses]
            FROM [Sales] AS s
            LEFT JOIN [Expenses] AS e ON s.[sales_ID] = e.[sales_ID]
            WHERE Format(s.[Day], 'yyyy-mm-dd') = '$safeDate'
            ORDER BY s.[sales_ID] DESC
        ";

        $statement = @odbc_exec($connection, $sql);

        if ($statement === false) {
            throw new RuntimeException(
                'Failed to load daily profit chart. SQL: ' . $sql . ' | ODBC Error: ' . odbc_errormsg($connection)
            );
        }

        $row = fetch_first_row($statement);

        $sales = 0.0;
        $expenses = 0.0;
        $salary = 0.0;

        if ($row !== null) {
            $sales = money_value($row['total_sales'] ?? 0);
            $expenses = money_value($row['total_expenses'] ?? 0);
            $salary = money_value($row['salary'] ?? 0);
        }

        $profit = money_value($sales - $expenses);

        $labels[] = format_day_label($date);
        $salesSeries[] = money_value($sales);
        $expenseSeries[] = money_value($expenses);
        $salarySeries[] = money_value($salary);
        $profitSeries[] = money_value($profit);
    }

    return [
        'labels' => $labels,
        'sales' => $salesSeries,
        'expenses' => $expenseSeries,
        'salary' => $salarySeries,
        'profits' => $profitSeries,
    ];
}

function build_monthly_profit_chart_from_existing_tables($connection, string $anchorMonth, int $months = 6): array
{
    $endMonth = new DateTimeImmutable($anchorMonth . '-01 00:00:00');
    $startMonth = $endMonth->modify('-' . ($months - 1) . ' months');

    $labels = [];
    $profitSeries = [];

    for ($i = 0; $i < $months; $i++) {
        $month = $startMonth->modify('+' . $i . ' months')->format('Y-m');
        $safeMonth = str_replace("'", "''", $month);

        $sql = "
            SELECT 
                s.[sales_ID],
                s.[Day],
                s.[total_sales],
                e.[total_expenses]
            FROM [Sales] AS s
            LEFT JOIN [Expenses] AS e ON s.[sales_ID] = e.[sales_ID]
            WHERE Format(s.[Day], 'yyyy-mm') = '$safeMonth'
        ";

        $statement = @odbc_exec($connection, $sql);

        if ($statement === false) {
            throw new RuntimeException(
                'Failed to load monthly profit chart. SQL: ' . $sql . ' | ODBC Error: ' . odbc_errormsg($connection)
            );
        }

        $monthlySales = 0.0;
        $monthlyExpenses = 0.0;

        while ($row = odbc_fetch_array($statement)) {
            $row = array_change_key_case($row, CASE_LOWER);

            $monthlySales += money_value($row['total_sales'] ?? 0);
            $monthlyExpenses += money_value($row['total_expenses'] ?? 0);
        }

        $labels[] = format_month_label($month);
        $profitSeries[] = money_value($monthlySales - $monthlyExpenses);
    }

    return [
        'labels' => $labels,
        'profits' => $profitSeries,
    ];
}

function bootstrap_payload($connection): array
{
    $today = today_date();
    $month = current_month_key();

    return [
        'today' => $today,
        'current_month' => $month,
        'menu_items' => fetch_menu_items($connection),
        'expense_categories' => expense_categories(),
        'sales' => sales_payload_for_date($connection, $today),
        'expenses' => expenses_payload_for_date($connection, $today),
        'employees' => employee_payload_for_date($connection, $today),
        'dashboard' => dashboard_payload($connection, $today, $month),
    ];
}

function create_order($connection, array $payload): array
{
    $items = $payload['items'] ?? [];
    $paymentMethod = strtolower(trim((string) ($payload['payment_method'] ?? '')));

    if (!in_array($paymentMethod, ['cash', 'cashless'], true)) {
        throw new InvalidArgumentException('Payment method must be cash or cashless.');
    }

    if (!is_array($items) || $items === []) {
        throw new InvalidArgumentException('Add at least one item before checkout.');
    }

    $menuItems = fetch_menu_items($connection);
    $menuIndex = [];

    foreach ($menuItems as $item) {
        $menuIndex[$item['id']] = $item;
    }

    $total = 0.0;

    foreach ($items as $item) {
        $itemId = (int) ($item['id'] ?? 0);
        $quantity = max(0, (int) ($item['quantity'] ?? 0));

        if ($itemId <= 0 || $quantity <= 0 || !isset($menuIndex[$itemId])) {
            throw new InvalidArgumentException('One or more order items are invalid.');
        }

        $menuItem = $menuIndex[$itemId];
        $total += money_value($menuItem['price'] * $quantity);
    }

    $total = money_value($total);

    if ($total <= 0) {
        throw new InvalidArgumentException('Order total must be greater than zero.');
    }

    $today = date('Y-m-d');
    $todayForAccess = date('Y-m-d 00:00:00');
    $safeToday = str_replace("'", "''", $today);

    return with_transaction(
        $connection,
        static function () use ($connection, $paymentMethod, $total, $today, $todayForAccess, $safeToday): array {
            $selectSql = "
                SELECT [sales_ID], [Day], [cashless_payment], [cash_payment], [total_sales]
                FROM [Sales]
                WHERE Format([Day], 'yyyy-mm-dd') = '$safeToday'
                ORDER BY [sales_ID] DESC
            ";

            $selectStatement = @odbc_exec($connection, $selectSql);

            if ($selectStatement === false) {
                throw new RuntimeException(
                    'Failed to find today sales row. SQL: ' . $selectSql . ' | ODBC Error: ' . odbc_errormsg($connection)
                );
            }

            $existing = fetch_first_row($selectStatement);

            if ($existing !== null) {
                $salesId = (int) $existing['sales_id'];

                $oldCashless = money_value($existing['cashless_payment'] ?? 0);
                $oldCash = money_value($existing['cash_payment'] ?? 0);

                $newCashless = $oldCashless;
                $newCash = $oldCash;

                if ($paymentMethod === 'cash') {
                    $newCash += $total;
                } else {
                    $newCashless += $total;
                }

                $newTotal = money_value($newCash + $newCashless);

                $updateSql = "
                    UPDATE [Sales]
                    SET 
                        [cashless_payment] = $newCashless,
                        [cash_payment] = $newCash,
                        [total_sales] = $newTotal
                    WHERE [sales_ID] = $salesId
                ";

                if (@odbc_exec($connection, $updateSql) === false) {
                    throw new RuntimeException(
                        'Failed to update Sales. SQL: ' . $updateSql . ' | ODBC Error: ' . odbc_errormsg($connection)
                    );
                }

                return [
                    'payment_method' => $paymentMethod,
                    'amount_paid' => $total,
                    'sales_id' => $salesId,
                    'cashless_payment' => money_value($newCashless),
                    'cash_payment' => money_value($newCash),
                    'total_sales' => $newTotal,
                ];
            }

            $cashlessAmount = $paymentMethod === 'cashless' ? $total : 0;
            $cashAmount = $paymentMethod === 'cash' ? $total : 0;
            $totalSales = money_value($cashlessAmount + $cashAmount);

            $insertSql = "
                INSERT INTO [Sales] ([Day], [cashless_payment], [cash_payment], [total_sales])
                VALUES (#$today#, $cashlessAmount, $cashAmount, $totalSales)
            ";

            if (@odbc_exec($connection, $insertSql) === false) {
                throw new RuntimeException(
                    'Failed to insert Sales. SQL: ' . $insertSql . ' | ODBC Error: ' . odbc_errormsg($connection)
                );
            }

            return [
                'payment_method' => $paymentMethod,
                'amount_paid' => $total,
                'sales_id' => last_insert_id($connection),
                'cashless_payment' => money_value($cashlessAmount),
                'cash_payment' => money_value($cashAmount),
                'total_sales' => $totalSales,
            ];
        }
    );
}

function create_expense($connection, array $payload): array
{
    $date = normalize_date($payload['date'] ?? null);
    $amount = money_value($payload['amount'] ?? 0);
    $notes = trim((string) ($payload['notes'] ?? ''));
    $category = trim((string) ($payload['category'] ?? ''));

    if ($amount <= 0) {
        throw new InvalidArgumentException('Expense amount must be greater than zero.');
    }

    $safeDate = str_replace("'", "''", $date);

    return with_transaction(
        $connection,
        static function () use ($connection, $date, $safeDate, $amount, $category, $notes): array {
            /*
             * 1. Cari Sales row untuk tarikh ini.
             * Kalau tiada, create Sales row kosong dulu sebab Expenses table perlukan sales_ID.
             */
            $salesSql = "
                SELECT [sales_ID], [Day], [cashless_payment], [cash_payment], [total_sales]
                FROM [Sales]
                WHERE Format([Day], 'yyyy-mm-dd') = '$safeDate'
                ORDER BY [sales_ID] DESC
            ";

            $salesStatement = @odbc_exec($connection, $salesSql);

            if ($salesStatement === false) {
                throw new RuntimeException(
                    'Failed to find Sales row for expense. SQL: ' . $salesSql . ' | ODBC Error: ' . odbc_errormsg($connection)
                );
            }

            $salesRow = fetch_first_row($salesStatement);

            if ($salesRow === null) {
                $insertSalesSql = "
                    INSERT INTO [Sales] ([Day], [cashless_payment], [cash_payment], [total_sales])
                    VALUES (#$date#, 0, 0, 0)
                ";

                if (@odbc_exec($connection, $insertSalesSql) === false) {
                    throw new RuntimeException(
                        'Failed to create Sales row for expense. SQL: ' . $insertSalesSql . ' | ODBC Error: ' . odbc_errormsg($connection)
                    );
                }

                $salesId = last_insert_id($connection);
            } else {
                $salesId = (int) $salesRow['sales_id'];
            }

            /*
             * 2. Cari Expenses row untuk sales_ID ini.
             * Kalau ada, tambah amount lama + amount baru.
             * Kalau tiada, create row baru.
             */
            $expenseSql = "
                SELECT [ID], [sales_ID], [petrol_parking_food], [salary], [total_expenses]
                FROM [Expenses]
                WHERE [sales_ID] = $salesId
            ";

            $expenseStatement = @odbc_exec($connection, $expenseSql);

            if ($expenseStatement === false) {
                throw new RuntimeException(
                    'Failed to find Expenses row. SQL: ' . $expenseSql . ' | ODBC Error: ' . odbc_errormsg($connection)
                );
            }

            $expenseRow = fetch_first_row($expenseStatement);

            if ($expenseRow !== null) {
                $expenseId = (int) $expenseRow['id'];

                $oldPetrolParkingFood = money_value($expenseRow['petrol_parking_food'] ?? 0);
                $oldSalary = money_value($expenseRow['salary'] ?? 0);

                $newPetrolParkingFood = money_value($oldPetrolParkingFood + $amount);
                $newTotalExpenses = money_value($newPetrolParkingFood + $oldSalary);

                $updateSql = "
                    UPDATE [Expenses]
                    SET 
                        [petrol_parking_food] = $newPetrolParkingFood,
                        [salary] = $oldSalary,
                        [total_expenses] = $newTotalExpenses
                    WHERE [ID] = $expenseId
                ";

                if (@odbc_exec($connection, $updateSql) === false) {
                    throw new RuntimeException(
                        'Failed to update Expenses. SQL: ' . $updateSql . ' | ODBC Error: ' . odbc_errormsg($connection)
                    );
                }

                return [
                    'id' => $expenseId,
                    'sales_id' => $salesId,
                    'category' => $category,
                    'amount' => $amount,
                    'notes' => $notes,
                    'petrol_parking_food' => $newPetrolParkingFood,
                    'salary' => $oldSalary,
                    'total_expenses' => $newTotalExpenses,
                ];
            }

            $newPetrolParkingFood = money_value($amount);
            $newSalary = 0.0;
            $newTotalExpenses = money_value($newPetrolParkingFood + $newSalary);

            $insertExpenseSql = "
                INSERT INTO [Expenses] ([sales_ID], [petrol_parking_food], [salary], [total_expenses])
                VALUES ($salesId, $newPetrolParkingFood, $newSalary, $newTotalExpenses)
            ";

            if (@odbc_exec($connection, $insertExpenseSql) === false) {
                throw new RuntimeException(
                    'Failed to insert Expenses. SQL: ' . $insertExpenseSql . ' | ODBC Error: ' . odbc_errormsg($connection)
                );
            }

            return [
                'id' => last_insert_id($connection),
                'sales_id' => $salesId,
                'category' => $category,
                'amount' => $amount,
                'notes' => $notes,
                'petrol_parking_food' => $newPetrolParkingFood,
                'salary' => $newSalary,
                'total_expenses' => $newTotalExpenses,
            ];
        }
    );
}

function create_employee($connection, array $payload): array
{
    $name = trim((string) ($payload['name'] ?? ''));
    $dailySalary = money_value($payload['daily_salary'] ?? 0);
    $startDate = normalize_date($payload['start_date'] ?? null);
    $status = strtolower(trim((string) ($payload['status'] ?? 'active')));

    if ($name === '') {
        throw new InvalidArgumentException('Employee name is required.');
    }

    if ($dailySalary <= 0) {
        throw new InvalidArgumentException('Daily salary must be greater than zero.');
    }

    if (!in_array($status, ['active', 'inactive'], true)) {
        throw new InvalidArgumentException('Employee status must be active or inactive.');
    }

    $safeName = str_replace("'", "''", $name);
    $safeStatus = str_replace("'", "''", $status);

    $sql = "
        INSERT INTO [employees] ([name], [daily_salary], [start_date], [employment_status])
        VALUES ('$safeName', $dailySalary, #$startDate#, '$safeStatus')
    ";

    if (@odbc_exec($connection, $sql) === false) {
        throw new RuntimeException(
            'Failed to insert employee. SQL: ' . $sql . ' | ODBC Error: ' . odbc_errormsg($connection)
        );
    }

    return [
        'id' => last_insert_id($connection),
        'name' => $name,
        'daily_salary' => $dailySalary,
        'start_date' => $startDate,
        'status' => $status,
    ];
}

function save_attendance($connection, array $payload): array
{
    $date = normalize_date($payload['date'] ?? null);
    $records = $payload['records'] ?? [];

    if (!is_array($records)) {
        throw new InvalidArgumentException('Attendance records are invalid.');
    }

    return with_transaction(
        $connection,
        static function () use ($connection, $date, $records): array {
            $safeDate = str_replace("'", "''", $date);

            foreach ($records as $record) {
                $employeeId = (int) ($record['employee_id'] ?? 0);
                $worked = !empty($record['worked']) ? 1 : 0;
                $notes = trim((string) ($record['notes'] ?? ''));
                $safeNotes = str_replace("'", "''", $notes);

                if ($employeeId <= 0) {
                    continue;
                }

                $checkSql = "
                    SELECT [id]
                    FROM [employee_attendance]
                    WHERE [employee_id] = $employeeId
                    AND Format([work_date], 'yyyy-mm-dd') = '$safeDate'
                ";

                $checkStatement = @odbc_exec($connection, $checkSql);

                if ($checkStatement === false) {
                    throw new RuntimeException(
                        'Failed to check attendance. SQL: ' . $checkSql . ' | ODBC Error: ' . odbc_errormsg($connection)
                    );
                }

                $existing = fetch_first_row($checkStatement);

                if ($existing !== null) {
                    $attendanceId = (int) $existing['id'];

                    $updateSql = "
                        UPDATE [employee_attendance]
                        SET [worked] = $worked, [notes] = '$safeNotes'
                        WHERE [id] = $attendanceId
                    ";

                    if (@odbc_exec($connection, $updateSql) === false) {
                        throw new RuntimeException(
                            'Failed to update attendance. SQL: ' . $updateSql . ' | ODBC Error: ' . odbc_errormsg($connection)
                        );
                    }
                } else {
                    $insertSql = "
                        INSERT INTO [employee_attendance] ([employee_id], [work_date], [worked], [notes])
                        VALUES ($employeeId, #$date#, $worked, '$safeNotes')
                    ";

                    if (@odbc_exec($connection, $insertSql) === false) {
                        throw new RuntimeException(
                            'Failed to insert attendance. SQL: ' . $insertSql . ' | ODBC Error: ' . odbc_errormsg($connection)
                        );
                    }
                }
            }

            update_salary_expense_for_date($connection, $date);

            return employee_payload_for_date($connection, $date);
        }
    );
}

function update_salary_expense_for_date($connection, string $date): void
{
    $safeDate = str_replace("'", "''", $date);

    $salarySql = "
        SELECT e.[daily_salary]
        FROM [employee_attendance] AS a
        INNER JOIN [employees] AS e ON a.[employee_id] = e.[id]
        WHERE Format(a.[work_date], 'yyyy-mm-dd') = '$safeDate'
        AND a.[worked] = True
    ";

    $salaryStatement = @odbc_exec($connection, $salarySql);

    if ($salaryStatement === false) {
        throw new RuntimeException(
            'Failed to calculate salary. SQL: ' . $salarySql . ' | ODBC Error: ' . odbc_errormsg($connection)
        );
    }

    $totalSalary = 0.0;

    while ($row = odbc_fetch_array($salaryStatement)) {
        $row = array_change_key_case($row, CASE_LOWER);
        $totalSalary += money_value($row['daily_salary'] ?? 0);
    }

    $salesSql = "
        SELECT [sales_ID]
        FROM [Sales]
        WHERE Format([Day], 'yyyy-mm-dd') = '$safeDate'
        ORDER BY [sales_ID] DESC
    ";

    $salesStatement = @odbc_exec($connection, $salesSql);

    if ($salesStatement === false) {
        throw new RuntimeException(
            'Failed to find Sales row for salary. SQL: ' . $salesSql . ' | ODBC Error: ' . odbc_errormsg($connection)
        );
    }

    $salesRow = fetch_first_row($salesStatement);

    if ($salesRow === null) {
        $insertSalesSql = "
            INSERT INTO [Sales] ([Day], [cashless_payment], [cash_payment], [total_sales])
            VALUES (#$date#, 0, 0, 0)
        ";

        if (@odbc_exec($connection, $insertSalesSql) === false) {
            throw new RuntimeException(
                'Failed to create Sales row for salary. SQL: ' . $insertSalesSql . ' | ODBC Error: ' . odbc_errormsg($connection)
            );
        }

        $salesId = last_insert_id($connection);
    } else {
        $salesId = (int) $salesRow['sales_id'];
    }

    $expenseSql = "
        SELECT [ID], [petrol_parking_food], [salary], [total_expenses]
        FROM [Expenses]
        WHERE [sales_ID] = $salesId
    ";

    $expenseStatement = @odbc_exec($connection, $expenseSql);

    if ($expenseStatement === false) {
        throw new RuntimeException(
            'Failed to find Expenses row for salary. SQL: ' . $expenseSql . ' | ODBC Error: ' . odbc_errormsg($connection)
        );
    }

    $expenseRow = fetch_first_row($expenseStatement);

    if ($expenseRow !== null) {
        $expenseId = (int) $expenseRow['id'];
        $petrolParkingFood = money_value($expenseRow['petrol_parking_food'] ?? 0);
        $newTotalExpenses = money_value($petrolParkingFood + $totalSalary);

        $updateSql = "
            UPDATE [Expenses]
            SET [salary] = $totalSalary,
                [total_expenses] = $newTotalExpenses
            WHERE [ID] = $expenseId
        ";

        if (@odbc_exec($connection, $updateSql) === false) {
            throw new RuntimeException(
                'Failed to update salary in Expenses. SQL: ' . $updateSql . ' | ODBC Error: ' . odbc_errormsg($connection)
            );
        }

        return;
    }

    $insertExpenseSql = "
        INSERT INTO [Expenses] ([sales_ID], [petrol_parking_food], [salary], [total_expenses])
        VALUES ($salesId, 0, $totalSalary, $totalSalary)
    ";

    if (@odbc_exec($connection, $insertExpenseSql) === false) {
        throw new RuntimeException(
            'Failed to insert salary into Expenses. SQL: ' . $insertExpenseSql . ' | ODBC Error: ' . odbc_errormsg($connection)
        );
    }
}
