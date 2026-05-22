<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'lib' . DIRECTORY_SEPARATOR . 'helpers.php';

$today = today_date();
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Night Market Cashier and Profit Tracker</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=131">
</head>
<body>
    <div class="page-shell">
        <header class="hero">
            <div class="hero-copy">
                <span class="eyebrow">Night Market Booth Manager</span>
                <h1>Cashier, sales, expenses, salary, and profit in one simple dashboard.</h1>
                <p>Built for fast booth operations: tap menu items, collect payment, record expenses, mark staff attendance, and monitor daily profit without switching tools.</p>
                <div class="hero-meta">
                    <span class="pill">Cash + QR tracking</span>
                    <span class="pill">Daily profit formula</span>
                    <span class="pill">Microsoft Access via ODBC</span>
                </div>
            </div>
        </header>

        <nav class="section-nav section-nav-floating" aria-label="Dashboard sections">
            <a href="#cashier" class="is-active" aria-current="page">Cashier</a>
            <a href="#sales">Daily Sales</a>
            <a href="#expenses">Expenses</a>
            <a href="#dashboard">Profit</a>
            <a href="#employees">Employees</a>
        </nav>

        <main class="content-stack">
            <section class="panel cashier-panel" id="cashier">
                <div class="panel-heading">
                    <div>
                        <span class="panel-tag">1. Menu / Cashier</span>
                        <h2>Tap items to build the current order</h2>
                    </div>
                    <div class="panel-heading-actions">
                        <div class="date-chip">
                            <span>Today</span>
                            <strong id="currentDateLabel"><?= h($today) ?></strong>
                        </div>
                        <button type="button" class="section-report-button" data-report-section="cashier">
                            Download Cashier Report
                        </button>
                    </div>
                </div>

                <div class="cashier-grid">
                    <div class="menu-area">
                        <div class="menu-toolbar">
                            <div>
                                <h3>Food Menu</h3>
                                <p>Loaded from the existing Microsoft Access <code>Item</code> table. Tap a card or the Add button to build the cart.</p>
                            </div>
                            <div class="category-list" id="categoryList"></div>
                        </div>
                        <div class="menu-grid" id="menuGrid"></div>
                    </div>

                    <aside class="cart-area">
                        <div class="cart-header">
                            <div>
                                <h3>Current Order</h3>
                                <p id="cartSummary">0 item</p>
                            </div>
                            <button type="button" class="ghost-button" id="clearCartButton">Clear Cart</button>
                        </div>

                        <div class="cart-list" id="cartList"></div>

                        <div class="cart-footer">
                            <div class="total-row">
                                <span>Total</span>
                                <strong id="cartTotal">RM0.00</strong>
                            </div>
                            <p class="formula-text">Payment will be saved into the Sales table.</p>
                            <div class="payment-actions">
                                <button type="button" class="pay-button cash" id="payCashButton">Pay by Cash</button>
                                <button type="button" class="pay-button cashless" id="payCashlessButton">Pay by QR / Cashless</button>
                            </div>
                        </div>
                    </aside>
                </div>
            </section>

            <section class="panel" id="sales">
                <div class="panel-heading">
                    <div>
                        <span class="panel-tag">2. Daily Sales</span>
                        <h2>Track sales totals by date</h2>
                    </div>
                    <div class="panel-heading-actions">
                        <label class="input-stack compact">
                            <span>Select Date</span>
                            <input type="date" id="salesDate" name="date" value="<?= h($today) ?>">
                        </label>
                        <button type="button" class="section-report-button" data-report-section="sales">
                            Download Sales Report
                        </button>
                    </div>
                </div>

                <div class="stat-grid">
                    <article class="stat-card">
                        <span>Total Sales</span>
                        <strong id="salesTotalCard">RM0.00</strong>
                    </article>
                    <article class="stat-card">
                        <span>Cash Payment</span>
                        <strong id="salesCashCard">RM0.00</strong>
                    </article>
                    <article class="stat-card">
                        <span>Cashless Payment</span>
                        <strong id="salesCashlessCard">RM0.00</strong>
                    </article>
                    <article class="stat-card">
                        <span>Orders</span>
                        <strong id="salesOrdersCard">0</strong>
                    </article>
                </div>

                <div class="table-card">
                    <div class="table-header">
                        <h3>Orders List</h3>
                        <p>Each completed payment is stored here.</p>
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Order No.</th>
                                    <th>Time</th>
                                    <th>Payment</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody id="salesTableBody"></tbody>
                        </table>
                    </div>
                </div>
            </section>

            <section class="panel" id="expenses">
                <div class="panel-heading">
                    <div>
                        <span class="panel-tag">3. Expenses</span>
                        <h2>Record daily booth expenses separately from salary</h2>
                    </div>
                    <div class="panel-heading-actions">
                        <label class="input-stack compact">
                            <span>Expense Date</span>
                            <input type="date" id="expenseDate" value="<?= h($today) ?>">
                        </label>
                        <button type="button" class="section-report-button" data-report-section="expenses">
                            Download Expenses Report
                        </button>
                    </div>
                </div>

                <div class="two-column">
                    <form class="form-card" id="expenseForm">
                        <div class="form-title">
                            <h3>Add Expense</h3>
                            <p>Use this for petrol, raw materials, parking, packaging, and other daily costs.</p>
                        </div>
                        <div class="form-grid">
                            <label class="input-stack">
                                <span>Date</span>
                                <input type="date" name="date" id="expenseFormDate" value="<?= h($today) ?>" required>
                            </label>
                            <label class="input-stack">
                                <span>Category</span>
                                <select name="category" id="expenseCategory" required></select>
                            </label>
                            <label class="input-stack">
                                <span>Amount (RM)</span>
                                <input type="number" name="amount" min="0" step="0.01" placeholder="0.00" required>
                            </label>
                            <label class="input-stack full">
                                <span>Notes</span>
                                <textarea name="notes" rows="3" placeholder="Optional notes"></textarea>
                            </label>
                        </div>
                        <button type="submit" class="primary-button">Save Expense</button>
                    </form>

                    <div class="stack-card">
                        <div class="mini-stats">
                            <article class="mini-stat">
                                <span>Daily Expenses</span>
                                <strong id="expenseTotalCard">RM0.00</strong>
                            </article>
                            <article class="mini-stat">
                                <span>Daily Salary</span>
                                <strong id="expenseSalaryCard">RM0.00</strong>
                            </article>
                        </div>

                        <div class="table-card compact">
                            <div class="table-header">
                                <h3>Expense List</h3>
                                <p>Filtered by selected date.</p>
                            </div>
                            <div class="table-wrap">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>Category</th>
                                            <th>Amount</th>
                                            <th>Notes</th>
                                        </tr>
                                    </thead>
                                    <tbody id="expensesTableBody"></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="panel" id="dashboard">
                <div class="panel-heading">
                    <div>
                        <span class="panel-tag">4. Profit Dashboard</span>
                        <h2>Watch daily and monthly net profit</h2>
                    </div>
                    <div class="panel-heading-actions">
                        <p class="formula-text">Daily profit = sales - expenses - salary</p>
                        <button type="button" class="section-report-button" data-report-section="dashboard">
                            Download Profit Report
                        </button>
                    </div>
                </div>

                <div class="stat-grid">
                    <article class="stat-card">
                        <span>Today Sales</span>
                        <strong id="todaySalesCard">RM0.00</strong>
                    </article>
                    <article class="stat-card">
                        <span>Today Expenses</span>
                        <strong id="todayExpensesCard">RM0.00</strong>
                    </article>
                    <article class="stat-card">
                        <span>Today Salary Cost</span>
                        <strong id="todaySalaryCard">RM0.00</strong>
                    </article>
                    <article class="stat-card accent">
                        <span>Today Net Profit</span>
                        <strong id="todayProfitCard">RM0.00</strong>
                    </article>
                    <article class="stat-card accent">
                        <span>Monthly Net Profit</span>
                        <strong id="monthlyProfitCard">RM0.00</strong>
                    </article>
                </div>

                <div class="chart-grid">
                    <div class="chart-card">
                        <div class="table-header">
                            <h3>Daily Profit Chart</h3>
                            <p>Last 7 days</p>
                        </div>
                        <canvas id="dailyProfitChart" height="240"></canvas>
                    </div>
                    <div class="chart-card">
                        <div class="table-header">
                            <h3>Monthly Profit Chart</h3>
                            <p>Last 6 months</p>
                        </div>
                        <canvas id="monthlyProfitChart" height="240"></canvas>
                    </div>
                </div>
            </section>

            <section class="panel" id="employees">
                <div class="panel-heading">
                    <div>
                        <span class="panel-tag">5. Employee Section</span>
                        <h2>Add staff and mark who worked each day</h2>
                    </div>
                    <div class="panel-heading-actions">
                        <label class="input-stack compact">
                            <span>Attendance Date</span>
                            <input type="date" id="attendanceDate" value="<?= h($today) ?>">
                        </label>
                        <button type="button" class="section-report-button" data-report-section="employees">
                            Download Employees Report
                        </button>
                    </div>
                </div>

                <div class="two-column">
                    <form class="form-card" id="employeeForm">
                        <div class="form-title">
                            <h3>Add Employee</h3>
                            <p>Salary is calculated automatically from daily rate x number of worked days.</p>
                        </div>
                        <div class="form-grid">
                            <label class="input-stack">
                                <span>Name</span>
                                <input type="text" name="name" placeholder="Employee name" required>
                            </label>
                            <label class="input-stack">
                                <span>Daily Salary (RM)</span>
                                <input type="number" name="daily_salary" min="0" step="0.01" placeholder="60.00" required>
                            </label>
                            <label class="input-stack">
                                <span>Start Date</span>
                                <input type="date" name="start_date" value="<?= h($today) ?>" required>
                            </label>
                            <label class="input-stack">
                                <span>Status</span>
                                <select name="status" required>
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </label>
                        </div>
                        <button type="submit" class="primary-button">Save Employee</button>
                    </form>

                    <div class="stack-card">
                        <div class="table-header">
                            <h3>Attendance</h3>
                            <p>Tick staff who worked on the selected date, then save.</p>
                        </div>
                        <div class="employee-summary">
                            <span>Salary for selected date</span>
                            <strong id="selectedDateSalaryCard">RM0.00</strong>
                        </div>
                        <div class="employee-list" id="employeeList"></div>
                        <button type="button" class="primary-button" id="saveAttendanceButton">Save Attendance</button>
                    </div>
                </div>
            </section>
        </main>
    </div>

    <div class="toast" id="toast"></div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/jspdf@2.5.1/dist/jspdf.umd.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/jspdf-autotable@3.8.2/dist/jspdf.plugin.autotable.min.js"></script>
<script src="assets/js/app.js?v=132"></script>
</body>
</html>
