# Night Market Cashier and Profit Tracker

PHP cashier, expenses, employee salary, and profit tracking system for a food booth owner. The app uses Microsoft Access through ODBC, Chart.js for profit charts, and a single mobile-friendly dashboard.

## Included features

- Cashier menu with food images, quantity controls, cart subtotal, clear cart, and cash or QR/cashless payment buttons.
- Daily sales section with total sales, cash total, cashless total, order count, and date filter.
- Expenses section with date, category, amount, notes, and salary separated from other expenses.
- Profit dashboard with daily and monthly bar charts plus summary cards for today and this month.
- Employee section with attendance tracking and salary automatically calculated from worked days.

## Project files

- `index.php`: main dashboard UI
- `api.php`: JSON API for cashier, sales, expenses, employees, and dashboard data
- `setup.php`: connection check and setup reminder page
- `config.php`: Access/ODBC configuration
- `lib/`: shared PHP helpers, schema bootstrapping, and repository logic
- `assets/`: CSS, JavaScript, and local menu artwork
- `database/schema_access.sql`: Access-compatible schema reference

## Setup

1. Install PHP with the ODBC extension enabled.
2. Install the Microsoft Access Database Engine ODBC driver.
3. Create a blank Access file at `database/night_market_booth.accdb`.
4. If the OLE DB provider is available on the machine, you can try `powershell -ExecutionPolicy Bypass -File database/create_access_db.ps1`.
5. Update `config.php` or set environment variables if you want to use a DSN instead of a direct file path.
6. Start PHP and open the app:

```powershell
php -S localhost:8000
```

Then open:

- `http://localhost:8000/index.php`
- `http://localhost:8000/setup.php` if you need to confirm the Access connection

## Environment variables

- `ACCESS_ODBC_DSN`
- `ACCESS_DB_PATH`
- `ACCESS_DB_USER`
- `ACCESS_DB_PASSWORD`
- `APP_TIMEZONE`

## Notes

- The app auto-creates tables on first successful connection.
- Default menu items are seeded automatically when `menu_items` is empty.
- Checkout inserts sales using prepared statements and stores cash and cashless totals separately.
