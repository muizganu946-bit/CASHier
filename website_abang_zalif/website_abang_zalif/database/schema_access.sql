CREATE TABLE [menu_items] (
    [id] COUNTER PRIMARY KEY,
    [name] TEXT(100) NOT NULL,
    [price] CURRENCY NOT NULL,
    [image_path] TEXT(255),
    [category] TEXT(50),
    [is_active] YESNO NOT NULL
);

CREATE TABLE [sales_orders] (
    [id] COUNTER PRIMARY KEY,
    [order_number] TEXT(50) NOT NULL,
    [order_date] DATETIME NOT NULL,
    [payment_method] TEXT(20) NOT NULL,
    [total_amount] CURRENCY NOT NULL,
    [cash_amount] CURRENCY NOT NULL,
    [cashless_amount] CURRENCY NOT NULL
);

CREATE TABLE [sales_order_items] (
    [id] COUNTER PRIMARY KEY,
    [order_id] LONG NOT NULL,
    [menu_item_id] LONG NOT NULL,
    [item_name] TEXT(100) NOT NULL,
    [unit_price] CURRENCY NOT NULL,
    [quantity] INTEGER NOT NULL,
    [subtotal] CURRENCY NOT NULL
);

CREATE TABLE [expenses] (
    [id] COUNTER PRIMARY KEY,
    [expense_date] DATETIME NOT NULL,
    [category] TEXT(50) NOT NULL,
    [amount] CURRENCY NOT NULL,
    [notes] MEMO
);

CREATE TABLE [employees] (
    [id] COUNTER PRIMARY KEY,
    [name] TEXT(100) NOT NULL,
    [daily_salary] CURRENCY NOT NULL,
    [start_date] DATETIME NOT NULL,
    [employment_status] TEXT(20) NOT NULL
);

CREATE TABLE [employee_attendance] (
    [id] COUNTER PRIMARY KEY,
    [employee_id] LONG NOT NULL,
    [work_date] DATETIME NOT NULL,
    [worked] YESNO NOT NULL,
    [notes] MEMO
);

CREATE UNIQUE INDEX [idx_sales_orders_order_number] ON [sales_orders] ([order_number]);
CREATE UNIQUE INDEX [idx_employee_attendance_date] ON [employee_attendance] ([employee_id], [work_date]);
