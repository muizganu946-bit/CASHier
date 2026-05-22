const FRONTEND_ONLY = false;
const MENU_IMAGE_PLACEHOLDER = "assets/img/item-placeholder.svg";
const MENU_IMAGE_PATHS = {
  "takoyaki": "assets/img/takoyaki.svg",
  "loaded-fries": "assets/img/loaded-fries.svg",
  "signature-burger": "assets/img/signature-burger.svg",
  "satay": "assets/img/satay.svg",
  "lemon-tea": "assets/img/lemon-tea.svg",
  "milo-dinosaur": "assets/img/milo-dinosaur.svg",
  "chicken-wrap": "assets/img/chicken-wrap.svg",
  "cheesy-sausage": "assets/img/cheesy-sausage.svg",
};
const MENU_IMAGE_ALIASES = {
  fries: "loaded-fries",
  "loaded-fries": "loaded-fries",
  burger: "signature-burger",
  "signature-burger": "signature-burger",
  "kambing-bakar": "satay",
};

const state = {
  menuItems: [],
  expenseCategories: [],
  activeCategory: "All",
  cart: new Map(),
  charts: {
    daily: null,
    monthly: null,
  },
};

const elements = {};

document.addEventListener("DOMContentLoaded", () => {
  cacheElements();
  bindEvents();
  initializeSectionNavigation();
  loadBootstrap();
});

function cacheElements() {
  elements.contentStack = document.querySelector(".content-stack");
  elements.currentDateLabel = document.getElementById("currentDateLabel");
  elements.reportButtons = Array.from(
    document.querySelectorAll("[data-report-section]"),
  );
  elements.categoryList = document.getElementById("categoryList");
  elements.menuGrid = document.getElementById("menuGrid");
  elements.cartSummary = document.getElementById("cartSummary");
  elements.cartList = document.getElementById("cartList");
  elements.cartTotal = document.getElementById("cartTotal");
  elements.clearCartButton = document.getElementById("clearCartButton");
  elements.payCashButton = document.getElementById("payCashButton");
  elements.payCashlessButton = document.getElementById("payCashlessButton");
  elements.salesDate = document.getElementById("salesDate");
  elements.salesTotalCard = document.getElementById("salesTotalCard");
  elements.salesCashCard = document.getElementById("salesCashCard");
  elements.salesCashlessCard = document.getElementById("salesCashlessCard");
  elements.salesOrdersCard = document.getElementById("salesOrdersCard");
  elements.salesTableBody = document.getElementById("salesTableBody");
  elements.expenseDate = document.getElementById("expenseDate");
  elements.expenseFormDate = document.getElementById("expenseFormDate");
  elements.expenseCategory = document.getElementById("expenseCategory");
  elements.expenseForm = document.getElementById("expenseForm");
  elements.expenseTotalCard = document.getElementById("expenseTotalCard");
  elements.expenseSalaryCard = document.getElementById("expenseSalaryCard");
  elements.expensesTableBody = document.getElementById("expensesTableBody");
  elements.todaySalesCard = document.getElementById("todaySalesCard");
  elements.todayExpensesCard = document.getElementById("todayExpensesCard");
  elements.todaySalaryCard = document.getElementById("todaySalaryCard");
  elements.todayProfitCard = document.getElementById("todayProfitCard");
  elements.monthlyProfitCard = document.getElementById("monthlyProfitCard");
  elements.attendanceDate = document.getElementById("attendanceDate");
  elements.employeeForm = document.getElementById("employeeForm");
  elements.employeeList = document.getElementById("employeeList");
  elements.selectedDateSalaryCard = document.getElementById(
    "selectedDateSalaryCard",
  );
  elements.saveAttendanceButton = document.getElementById(
    "saveAttendanceButton",
  );
  elements.sectionNav = document.querySelector(".section-nav");
  elements.sectionNavLinks = Array.from(
    document.querySelectorAll(".section-nav a"),
  );
  elements.sectionPanels = Array.from(
    document.querySelectorAll(".content-stack > .panel"),
  );
  elements.toast = document.getElementById("toast");
}

function bindEvents() {
  elements.reportButtons.forEach((button) => {
    button.addEventListener("click", handleSectionReportButtonClick);
  });
  elements.sectionNav?.addEventListener("click", handleSectionNavClick);
  elements.categoryList.addEventListener("click", (event) => {
    const button = event.target.closest("[data-category]");
    if (!button) {
      return;
    }

    state.activeCategory = button.dataset.category;
    renderCategoryPills();
    renderMenu();
  });

  elements.menuGrid.addEventListener("click", (event) => {
    const button = event.target.closest("[data-add-item]");
    if (!button) {
      return;
    }

    addToCart(Number(button.dataset.addItem));
  });

  elements.cartList.addEventListener("click", (event) => {
    const actionButton = event.target.closest("[data-cart-action]");
    if (!actionButton) {
      return;
    }

    const itemId = Number(actionButton.dataset.itemId);
    const action = actionButton.dataset.cartAction;

    if (action === "increase") {
      changeQuantity(itemId, 1);
    }

    if (action === "decrease") {
      changeQuantity(itemId, -1);
    }

    if (action === "remove") {
      state.cart.delete(itemId);
      renderCart();
    }
  });

  elements.clearCartButton.addEventListener("click", () => {
    if (state.cart.size === 0) {
      return;
    }

    state.cart.clear();
    renderCart();
  });

  elements.payCashButton.addEventListener("click", () =>
    submitCheckout("cash"),
  );
  elements.payCashlessButton.addEventListener("click", () =>
    submitCheckout("cashless"),
  );

  elements.salesDate.addEventListener("change", () =>
    loadSales(elements.salesDate.value),
  );
  elements.expenseDate.addEventListener("change", () => {
    elements.expenseFormDate.value = elements.expenseDate.value;
    loadExpenses(elements.expenseDate.value);
  });
  elements.expenseFormDate.addEventListener("change", () => {
    elements.expenseDate.value = elements.expenseFormDate.value;
  });
  elements.attendanceDate.addEventListener("change", () =>
    loadEmployees(elements.attendanceDate.value),
  );

  elements.expenseForm.addEventListener("submit", submitExpense);
  elements.employeeForm.addEventListener("submit", submitEmployee);
  elements.saveAttendanceButton.addEventListener("click", submitAttendance);
  window.addEventListener("hashchange", syncSectionNavigationWithHash);
  window.addEventListener("resize", () => {
    const activeSectionId = getActiveSectionId();

    if (activeSectionId) {
      activateSection(activeSectionId, false, false);
    }
  });
}

function initializeSectionNavigation() {
  if (!elements.contentStack || !elements.sectionPanels.length) {
    return;
  }

  syncSectionNavigationWithHash(false);
}

function handleSectionNavClick(event) {
  const link = event.target.closest('a[href^="#"]');
  if (!link) {
    return;
  }

  const sectionId = link.getAttribute("href")?.slice(1);
  if (!sectionId) {
    return;
  }

  const panel = document.getElementById(sectionId);
  if (!panel || !elements.contentStack) {
    return;
  }

  event.preventDefault();
  activateSection(sectionId, true, true);
}

function syncSectionNavigationWithHash(shouldSmooth = true) {
  const sectionId = window.location.hash.slice(1) || elements.sectionPanels[0]?.id;

  if (!sectionId) {
    return;
  }

  activateSection(sectionId, shouldSmooth, false);
}

function activateSection(sectionId, shouldSmooth = true, updateHash = false) {
  const panel = document.getElementById(sectionId);
  if (!panel || !elements.contentStack) {
    return;
  }

  const left = panel.offsetLeft - elements.contentStack.offsetLeft;

  elements.contentStack.scrollTo({
    left,
    behavior: shouldSmooth ? "smooth" : "auto",
  });

  updateActiveSectionLink(sectionId);

  if (updateHash) {
    history.replaceState(null, "", `#${sectionId}`);
  }
}

function updateActiveSectionLink(sectionId) {
  elements.sectionNavLinks.forEach((link) => {
    const isActive = link.getAttribute("href") === `#${sectionId}`;
    link.classList.toggle("is-active", isActive);

    if (isActive) {
      link.setAttribute("aria-current", "page");
    } else {
      link.removeAttribute("aria-current");
    }
  });
}

function getActiveSectionId() {
  const activeLink = elements.sectionNavLinks.find((link) =>
    link.classList.contains("is-active"),
  );

  return activeLink?.getAttribute("href")?.slice(1) || "";
}

async function loadBootstrap() {
  try {
    setLoadingState(true);
    const response = await apiRequest("bootstrap");
    const payload = response.data;

    state.menuItems = (payload.menu_items || []).map((item) => ({
      ...item,
      image_path: resolveMenuImagePath(item),
    }));
    state.expenseCategories = payload.expense_categories || [];
    state.activeCategory = "All";

    elements.currentDateLabel.textContent = payload.today;
    elements.salesDate.value = payload.sales.date;
    elements.expenseDate.value = payload.expenses.date;
    elements.expenseFormDate.value = payload.expenses.date;
    elements.attendanceDate.value = payload.employees.date;

    populateExpenseCategories();
    renderCategoryPills();
    renderMenu();
    renderCart();
    renderSales(payload.sales);
    renderExpenses(payload.expenses);
    renderEmployees(payload.employees);
    renderDashboard(payload.dashboard);
  } catch (error) {
    showToast(error.message || "Unable to load system data.");
    renderFatalError(error.message || "Unable to connect to the backend.");
  } finally {
    setLoadingState(false);
  }
}

function setLoadingState(loading) {
  elements.payCashButton.disabled = loading || state.cart.size === 0;
  elements.payCashlessButton.disabled = loading || state.cart.size === 0;
}

function populateExpenseCategories() {
  elements.expenseCategory.innerHTML = state.expenseCategories
    .map(
      (category) =>
        `<option value="${escapeHtml(category)}">${escapeHtml(category)}</option>`,
    )
    .join("");
}

function renderCategoryPills() {
  const categories = [
    "All",
    ...new Set(state.menuItems.map((item) => item.category)),
  ];

  elements.categoryList.innerHTML = categories
    .map(
      (category) => `
                <button
                    type="button"
                    class="category-pill ${category === state.activeCategory ? "active" : ""}"
                    data-category="${escapeHtml(category)}"
                >
                    ${escapeHtml(category)}
                </button>
            `,
    )
    .join("");
}

function renderMenu() {
  const filteredItems = state.menuItems.filter((item) => {
    return (
      state.activeCategory === "All" || item.category === state.activeCategory
    );
  });

  if (filteredItems.length === 0) {
    elements.menuGrid.innerHTML = `<div class="empty-state">No menu items available for this category.</div>`;
    return;
  }

  elements.menuGrid.innerHTML = filteredItems
    .map(
      (item) => `
                <article class="menu-card" data-add-item="${item.id}">
                    <img src="${escapeAttribute(resolveMenuImagePath(item))}" alt="${escapeAttribute(item.name)}">
                    <div class="menu-card-header">
                        <div>
                            <span class="menu-category">${escapeHtml(item.category)}</span>
                            <strong>${escapeHtml(item.name)}</strong>
                            <p>${escapeHtml(item.description || "No description available.")}</p>
                        </div>
                    </div>
                    <div class="price-row">
                        <span class="menu-price">${formatMoney(item.price)}</span>
                        <button type="button" class="add-button" data-add-item="${item.id}">Add</button>
                    </div>
                </article>
            `,
    )
    .join("");
}

function addToCart(itemId) {
  const item = state.menuItems.find((menuItem) => menuItem.id === itemId);
  if (!item) {
    return;
  }

  const existing = state.cart.get(itemId);

  if (existing) {
    existing.quantity += 1;
  } else {
    state.cart.set(itemId, {
      id: item.id,
      name: item.name,
      price: Number(item.price),
      quantity: 1,
    });
  }

  renderCart();
}

function resolveMenuImagePath(item) {
  const explicitPath = String(item?.image_path || "").trim();

  if (explicitPath && !explicitPath.endsWith("item-placeholder.svg")) {
    return explicitPath;
  }

  const normalizedName = normalizeMenuImageKey(item?.name);
  const mappedKey = MENU_IMAGE_PATHS[normalizedName]
    ? normalizedName
    : normalizeMenuImageKey(MENU_IMAGE_ALIASES[normalizedName] || "");

  return MENU_IMAGE_PATHS[mappedKey] || MENU_IMAGE_PLACEHOLDER;
}

async function handleSectionReportButtonClick(event) {
  const button = event.currentTarget;
  const sectionKey = button?.dataset?.reportSection || "";

  if (!sectionKey) {
    return;
  }

  try {
    button.disabled = true;

    const report = await buildSectionReportFile(sectionKey);
    downloadReportPdf(report);
    showToast(`${report.label} downloaded successfully.`);
  } catch (error) {
    showToast(error.message || "Unable to generate the report.");
  } finally {
    button.disabled = false;
  }
}

async function buildSectionReportFile(sectionKey) {
  switch (sectionKey) {
    case "cashier":
      return buildCashierReportFile();
    case "sales":
      return buildSalesReportFile();
    case "expenses":
      return buildExpensesReportFile();
    case "dashboard":
      return buildDashboardReportFile();
    case "employees":
      return buildEmployeesReportFile();
    default:
      throw new Error("Unknown report section.");
  }
}

function buildCashierReportFile() {
  const reportDate = elements.currentDateLabel?.textContent?.trim() || todayKey();
  const visibleMenuItems = state.menuItems.filter((item) => {
    return (
      state.activeCategory === "All" || item.category === state.activeCategory
    );
  });
  const cartItems = Array.from(state.cart.values());
  const cartTotal = cartItems.reduce((sum, item) => {
    return sum + Number(item.price || 0) * Number(item.quantity || 0);
  }, 0);

  return {
    label: "Cashier report",
    filename: `cashier-report-${sanitizeFilename(reportDate)}.pdf`,
    title: "Cashier Report",
    subtitle:
      "Menu visibility and current order snapshot from the cashier container.",
    meta: [
      `Report date: ${reportDate}`,
      `Active category: ${state.activeCategory}`,
      `Generated: ${formatGeneratedTimestamp()}`,
    ],
    summaryCards: [
      { label: "Visible Menu Items", value: String(visibleMenuItems.length) },
      { label: "Cart Items", value: String(cartItems.length) },
      {
        label: "Cart Quantity",
        value: String(
          cartItems.reduce((sum, item) => sum + Number(item.quantity || 0), 0),
        ),
      },
      { label: "Current Total", value: formatMoney(cartTotal) },
    ],
    notes: [
      "This report follows the current cashier view, including the active category filter and the cart snapshot before payment.",
    ],
    tables: [
      {
        title: "Visible Menu Items",
        description: "Items currently shown in the cashier menu grid.",
        columns: ["Item", "Category", "Description", "Price"],
        rows: visibleMenuItems.map((item) => [
          item.name,
          item.category,
          item.description || "No description available.",
          formatMoney(item.price),
        ]),
        emptyMessage: "No menu items available for the current category.",
      },
      {
        title: "Current Order Snapshot",
        description: "Items currently inside the order cart.",
        columns: ["Item", "Quantity", "Unit Price", "Line Total"],
        rows: cartItems.map((item) => [
          item.name,
          String(item.quantity),
          formatMoney(item.price),
          formatMoney(Number(item.price || 0) * Number(item.quantity || 0)),
        ]),
        emptyMessage: "The current order cart is empty.",
      },
    ],
  };
}

async function buildSalesReportFile() {
  const reportDate =
    elements.salesDate?.value || elements.currentDateLabel?.textContent?.trim();
  const salesResponse = await apiRequest("sales", {
    query: { date: reportDate },
  });
  const sales = salesResponse.data;

  return {
    label: "Sales report",
    filename: `sales-report-${sanitizeFilename(reportDate)}.pdf`,
    title: "Daily Sales Report",
    subtitle:
      "Sales summary and order listing for the selected Daily Sales container date.",
    meta: [
      `Selected date: ${reportDate}`,
      `Generated: ${formatGeneratedTimestamp()}`,
    ],
    summaryCards: [
      { label: "Total Sales", value: formatMoney(sales.summary.total_sales) },
      { label: "Cash Payment", value: formatMoney(sales.summary.cash_total) },
      {
        label: "Cashless Payment",
        value: formatMoney(sales.summary.cashless_total),
      },
      { label: "Orders", value: String(sales.summary.orders_count) },
    ],
    tables: [
      {
        title: "Orders List",
        description: "Completed payments stored for the selected date.",
        columns: ["Order No.", "Time", "Payment", "Total"],
        rows: sales.orders.map((order) => [
          order.order_number,
          formatTime(order.order_date),
          order.payment_method === "daily_total"
            ? "Daily Total"
            : formatPayment(order.payment_method),
          formatMoney(order.total_amount),
        ]),
        emptyMessage: "No orders found for this date.",
      },
    ],
  };
}

async function buildExpensesReportFile() {
  const reportDate =
    elements.expenseDate?.value || elements.currentDateLabel?.textContent?.trim();
  const expensesResponse = await apiRequest("expenses", {
    query: { date: reportDate },
  });
  const expenses = expensesResponse.data;
  const breakdown = getExpenseDetailsByDate(reportDate);

  return {
    label: "Expenses report",
    filename: `expenses-report-${sanitizeFilename(reportDate)}.pdf`,
    title: "Expenses Report",
    subtitle:
      "Expense totals, salary cost, and recorded expense breakdown for the selected date.",
    meta: [
      `Selected date: ${reportDate}`,
      `Generated: ${formatGeneratedTimestamp()}`,
    ],
    summaryCards: [
      {
        label: "Daily Expenses",
        value: formatMoney(expenses.summary.total_expenses),
      },
      {
        label: "Daily Salary",
        value: formatMoney(expenses.salary.total_salary),
      },
      {
        label: "Expense Entries",
        value: String(breakdown.length),
      },
      {
        label: "Salary Entries",
        value: String(expenses.salary.work_entries || 0),
      },
    ],
    tables: [
      {
        title: "Expense Summary",
        description: "Top-level totals shown in the Expenses container.",
        columns: ["Metric", "Value"],
        rows: [
          ["Daily Expenses", formatMoney(expenses.summary.total_expenses)],
          ["Daily Salary", formatMoney(expenses.salary.total_salary)],
          [
            "Total Expense Rows",
            String(expenses.summary.count || breakdown.length),
          ],
        ],
        emptyMessage: "No summary data found for this date.",
      },
      {
        title: "Expense Breakdown",
        description:
          "Per-entry expense details recorded from the expense form, styled to match the provided report example.",
        columns: ["ID", "Category", "Amount", "Notes", "Time"],
        rows: breakdown.map((item, index) => [
          String(index + 1),
          item.category || "Other",
          formatMoney(item.amount),
          item.notes || "No notes",
          item.time || "-",
        ]),
        emptyMessage: "No expense breakdown recorded for this date.",
      },
    ],
  };
}

async function buildDashboardReportFile() {
  const reportDate = elements.currentDateLabel?.textContent?.trim() || todayKey();
  const reportMonth = reportDate.slice(0, 7);
  const dashboardResponse = await apiRequest("dashboard", {
    query: {
      date: reportDate,
      month: reportMonth,
    },
  });
  const dashboard = dashboardResponse.data;

  return {
    label: "Profit report",
    filename: `profit-report-${sanitizeFilename(reportDate)}.pdf`,
    title: "Profit Report",
    subtitle:
      "Daily and monthly profit metrics exported from the Profit container.",
    meta: [
      `Anchor date: ${reportDate}`,
      `Anchor month: ${reportMonth}`,
      `Generated: ${formatGeneratedTimestamp()}`,
    ],
    summaryCards: [
      {
        label: "Today Sales",
        value: formatMoney(dashboard.summary.today_sales),
      },
      {
        label: "Today Expenses",
        value: formatMoney(dashboard.summary.today_expenses),
      },
      {
        label: "Today Salary Cost",
        value: formatMoney(dashboard.summary.today_salary_cost),
      },
      {
        label: "Today Net Profit",
        value: formatMoney(dashboard.summary.today_net_profit),
      },
      {
        label: "Monthly Net Profit",
        value: formatMoney(dashboard.summary.monthly_net_profit),
      },
    ],
    notes: ["Daily profit = sales - expenses - salary."],
    tables: [
      {
        title: "Daily Profit Trend",
        description: "Last 7 days, matching the Daily Profit chart.",
        columns: ["Day", "Sales", "Expenses", "Salary", "Net Profit"],
        rows: dashboard.daily_chart.labels.map((label, index) => [
          label,
          formatMoney(dashboard.daily_chart.sales[index]),
          formatMoney(dashboard.daily_chart.expenses[index]),
          formatMoney(dashboard.daily_chart.salary[index]),
          formatMoney(dashboard.daily_chart.profits[index]),
        ]),
        emptyMessage: "No daily profit data yet.",
      },
      {
        title: "Monthly Profit Trend",
        description: "Last 6 months, matching the Monthly Profit chart.",
        columns: ["Month", "Net Profit"],
        rows: dashboard.monthly_chart.labels.map((label, index) => [
          label,
          formatMoney(dashboard.monthly_chart.profits[index]),
        ]),
        emptyMessage: "No monthly profit data yet.",
      },
    ],
  };
}

async function buildEmployeesReportFile() {
  const reportDate =
    elements.attendanceDate?.value ||
    elements.currentDateLabel?.textContent?.trim();
  const employeesResponse = await apiRequest("employees", {
    query: { date: reportDate },
  });
  const employees = employeesResponse.data;
  const workedTodayCount = employees.employees.filter(
    (employee) => employee.worked_on_selected_date,
  ).length;

  return {
    label: "Employees report",
    filename: `employees-report-${sanitizeFilename(reportDate)}.pdf`,
    title: "Employees Report",
    subtitle:
      "Attendance, salary, and employee status details for the selected Employees container date.",
    meta: [
      `Attendance date: ${reportDate}`,
      `Generated: ${formatGeneratedTimestamp()}`,
    ],
    summaryCards: [
      {
        label: "Salary For Selected Date",
        value: formatMoney(employees.salary_for_selected_date),
      },
      { label: "Employees", value: String(employees.employees.length) },
      { label: "Worked Today", value: String(workedTodayCount) },
    ],
    tables: [
      {
        title: "Employee Attendance",
        description: "Staff list and selected-date attendance status.",
        columns: [
          "Name",
          "Status",
          "Start Date",
          "Daily Salary",
          "Worked Days",
          "Total Salary",
          "Worked Today",
          "Notes",
        ],
        rows: employees.employees.map((employee) => [
          employee.name,
          employee.status,
          employee.start_date,
          formatMoney(employee.daily_salary),
          String(employee.workdays),
          formatMoney(employee.total_salary),
          employee.worked_on_selected_date ? "Yes" : "No",
          employee.attendance_notes || "-",
        ]),
        emptyMessage: "No employees added yet.",
      },
    ],
  };
}

function downloadReportPdf(report) {
  const jsPdfApi = window.jspdf?.jsPDF;

  if (!jsPdfApi) {
    throw new Error("PDF generator is unavailable.");
  }

  const doc = new jsPdfApi({
    orientation: "landscape",
    unit: "pt",
    format: "a4",
  });

  if (typeof doc.autoTable !== "function") {
    throw new Error("PDF table generator is unavailable.");
  }

  const layout = {
    pageWidth: doc.internal.pageSize.getWidth(),
    pageHeight: doc.internal.pageSize.getHeight(),
    margin: 20,
    contentWidth: doc.internal.pageSize.getWidth() - 40,
  };

  let cursorY = layout.margin;
  cursorY = drawReportPdfTables(doc, report.tables || [], layout, cursorY);

  if (cursorY > layout.pageHeight) {
    cursorY = layout.margin;
  }

  doc.save(report.filename);
}

function drawReportPdfHeader(doc, report, layout, startY) {
  const headerX = layout.margin;
  const headerWidth = layout.contentWidth;
  const titleLines = doc.splitTextToSize(report.title || "", headerWidth - 72);
  const subtitleLines = doc.splitTextToSize(
    report.subtitle || "",
    headerWidth - 72,
  );
  const metaHeight = getMetaSectionHeight(doc, report.meta || [], headerWidth - 72);
  const headerHeight =
    36 +
    22 +
    titleLines.length * 28 +
    10 +
    subtitleLines.length * 16 +
    18 +
    metaHeight +
    18;

  doc.setFillColor(246, 241, 234);
  doc.rect(0, 0, layout.pageWidth, layout.pageHeight, "F");
  doc.setFillColor(255, 109, 26);
  doc.roundedRect(
    headerX,
    startY,
    headerWidth,
    headerHeight,
    26,
    26,
    "F",
  );
  doc.setFillColor(238, 114, 42);
  doc.circle(headerX + headerWidth - 18, startY + headerHeight - 12, 78, "F");

  let cursorY = startY + 26;

  doc.setFillColor(255, 147, 84);
  doc.roundedRect(headerX + 20, cursorY, 146, 24, 12, 12, "F");
  doc.setTextColor(255, 255, 255);
  doc.setFont("helvetica", "bold");
  doc.setFontSize(10);
  doc.text("BOOTH REPORT EXPORT", headerX + 32, cursorY + 16);

  cursorY += 44;

  doc.setFont("helvetica", "bold");
  doc.setFontSize(28);
  doc.text(titleLines, headerX + 20, cursorY);

  cursorY += titleLines.length * 28;

  doc.setFont("helvetica", "normal");
  doc.setFontSize(14);
  doc.text(subtitleLines, headerX + 20, cursorY);

  cursorY += subtitleLines.length * 16 + 14;
  cursorY = drawReportPdfMeta(doc, report.meta || [], headerX + 20, cursorY, headerWidth - 40);

  return startY + headerHeight + 18;
}

function getMetaSectionHeight(doc, metaItems, maxWidth) {
  if (!metaItems.length) {
    return 0;
  }

  doc.setFont("helvetica", "bold");
  doc.setFontSize(10);

  let rowCount = 1;
  let currentRowWidth = 0;

  metaItems.forEach((item) => {
    const pillWidth = doc.getTextWidth(String(item)) + 24;

    if (currentRowWidth > 0 && currentRowWidth + 8 + pillWidth > maxWidth) {
      rowCount += 1;
      currentRowWidth = pillWidth;
      return;
    }

    currentRowWidth += currentRowWidth > 0 ? 8 + pillWidth : pillWidth;
  });

  return rowCount * 24 + (rowCount - 1) * 8;
}

function drawReportPdfMeta(doc, metaItems, startX, startY, maxWidth) {
  if (!metaItems.length) {
    return startY;
  }

  doc.setFont("helvetica", "bold");
  doc.setFontSize(10);
  doc.setTextColor(255, 255, 255);

  let x = startX;
  let y = startY;

  metaItems.forEach((item) => {
    const text = String(item);
    const pillWidth = doc.getTextWidth(text) + 24;

    if (x > startX && x + pillWidth > startX + maxWidth) {
      x = startX;
      y += 32;
    }

    doc.setFillColor(255, 147, 84);
    doc.roundedRect(x, y, pillWidth, 24, 12, 12, "F");
    doc.text(text, x + 12, y + 16);
    x += pillWidth + 8;
  });

  return y + 24;
}

function drawReportPdfSummary(doc, cards, layout, startY) {
  if (!cards.length) {
    return startY;
  }

  const columns = cards.length >= 5 ? 3 : Math.min(4, cards.length);
  const gap = 12;
  const cardWidth = (layout.contentWidth - gap * (columns - 1)) / columns;
  const cardHeight = 72;
  let cursorY = startY;

  cards.forEach((card, index) => {
    const columnIndex = index % columns;

    if (columnIndex === 0 && index > 0) {
      cursorY += cardHeight + gap;
    }

    const x = layout.margin + columnIndex * (cardWidth + gap);

    doc.setFillColor(255, 255, 255);
    doc.setDrawColor(231, 216, 202);
    doc.roundedRect(x, cursorY, cardWidth, cardHeight, 18, 18, "FD");

    doc.setTextColor(122, 91, 75);
    doc.setFont("helvetica", "bold");
    doc.setFontSize(11);
    doc.text(String(card.label || ""), x + 14, cursorY + 22);

    doc.setTextColor(47, 32, 23);
    doc.setFont("helvetica", "bold");
    doc.setFontSize(20);
    doc.text(String(card.value || ""), x + 14, cursorY + 48);
  });

  return cursorY + cardHeight + 18;
}

function drawReportPdfNotes(doc, notes, layout, startY) {
  if (!notes.length) {
    return startY;
  }

  let cursorY = startY;

  notes.forEach((note) => {
    const lines = doc.splitTextToSize(String(note || ""), layout.contentWidth - 32);
    const boxHeight = 18 + lines.length * 14 + 18;

    cursorY = ensurePdfSpace(doc, layout, cursorY, boxHeight + 10);

    doc.setFillColor(255, 247, 238);
    doc.setDrawColor(231, 216, 202);
    doc.roundedRect(
      layout.margin,
      cursorY,
      layout.contentWidth,
      boxHeight,
      18,
      18,
      "FD",
    );
    doc.setTextColor(138, 77, 33);
    doc.setFont("helvetica", "bold");
    doc.setFontSize(11);
    doc.text(lines, layout.margin + 14, cursorY + 24);

    cursorY += boxHeight + 14;
  });

  return cursorY;
}

function drawReportPdfTables(doc, tables, layout, startY) {
  let cursorY = startY;

  tables.forEach((table) => {
    cursorY = ensurePdfSpace(doc, layout, cursorY, 82);

    doc.setFillColor(207, 213, 223);
    doc.setDrawColor(207, 213, 223);
    doc.roundedRect(
      layout.margin,
      cursorY,
      layout.contentWidth,
      62,
      18,
      18,
      "FD",
    );

    doc.setTextColor(52, 82, 120);
    doc.setFont("helvetica", "bold");
    doc.setFontSize(16);
    doc.text(String(table.title || "Report Table"), layout.margin + 16, cursorY + 22);

    if (table.description) {
      const descriptionLines = doc.splitTextToSize(
        String(table.description),
        layout.contentWidth - 32,
      );

      doc.setTextColor(79, 101, 132);
      doc.setFont("helvetica", "normal");
      doc.setFontSize(10);
      doc.text(descriptionLines, layout.margin + 16, cursorY + 42);
    }

    const bodyRows =
      table.rows && table.rows.length
        ? table.rows
        : [[table.emptyMessage || "No data available."]];
    const headRows = table.rows && table.rows.length ? [table.columns] : [table.columns];
    const columnStyles = getPdfColumnStyles(table.columns || []);

    doc.autoTable({
      startY: cursorY + 62,
      margin: {
        left: layout.margin,
        right: layout.margin,
      },
      head: headRows,
      body: bodyRows,
      theme: "grid",
      styles: {
        font: "helvetica",
        fontSize: 9,
        textColor: [35, 31, 32],
        lineColor: [233, 237, 242],
        lineWidth: 0.6,
        cellPadding: 6,
        overflow: "linebreak",
      },
      headStyles: {
        fillColor: [247, 249, 252],
        textColor: [83, 96, 114],
        fontStyle: "bold",
      },
      alternateRowStyles: {
        fillColor: [248, 246, 242],
      },
      bodyStyles: {
        fillColor: [255, 255, 255],
      },
      columnStyles,
    });

    cursorY = doc.lastAutoTable.finalY + 18;
  });

  return cursorY;
}

function getPdfColumnStyles(columns) {
  const styles = {};

  columns.forEach((column, index) => {
    const normalized = String(column || "").toLowerCase();

    if (
      normalized.includes("price") ||
      normalized.includes("amount") ||
      normalized.includes("salary") ||
      normalized.includes("total") ||
      normalized.includes("profit")
    ) {
      styles[index] = {
        halign: "right",
      };
    }
  });

  return styles;
}

function ensurePdfSpace(doc, layout, cursorY, requiredHeight) {
  if (cursorY + requiredHeight <= layout.pageHeight - layout.margin) {
    return cursorY;
  }

  doc.addPage();

  return layout.margin;
}

function formatGeneratedTimestamp() {
  return new Intl.DateTimeFormat("en-MY", {
    year: "numeric",
    month: "short",
    day: "2-digit",
    hour: "numeric",
    minute: "2-digit",
    hour12: true,
  }).format(new Date());
}

function todayKey() {
  const now = new Date();
  const year = now.getFullYear();
  const month = String(now.getMonth() + 1).padStart(2, "0");
  const day = String(now.getDate()).padStart(2, "0");

  return `${year}-${month}-${day}`;
}

function sanitizeFilename(value) {
  return String(value || "report").replace(/[^a-z0-9-_]+/gi, "-");
}

function normalizeMenuImageKey(value) {
  return String(value || "")
    .toLowerCase()
    .trim()
    .replace(/&/g, " and ")
    .replace(/[^a-z0-9]+/g, "-")
    .replace(/^-+|-+$/g, "");
}

function changeQuantity(itemId, delta) {
  const entry = state.cart.get(itemId);
  if (!entry) {
    return;
  }

  entry.quantity += delta;

  if (entry.quantity <= 0) {
    state.cart.delete(itemId);
  }

  renderCart();
}

function renderCart() {
  const items = Array.from(state.cart.values());
  const totalQuantity = items.reduce((sum, item) => sum + item.quantity, 0);
  const total = items.reduce(
    (sum, item) => sum + item.price * item.quantity,
    0,
  );

  elements.cartSummary.textContent = `${totalQuantity} ${totalQuantity === 1 ? "item" : "items"}`;
  elements.cartTotal.textContent = formatMoney(total);

  elements.payCashButton.disabled = items.length === 0;
  elements.payCashlessButton.disabled = items.length === 0;

  if (items.length === 0) {
    elements.cartList.innerHTML = `
            <div class="cart-empty">
                <p>Add food items from the menu to start a customer order.</p>
            </div>
        `;
    return;
  }

  elements.cartList.innerHTML = items
    .map((item) => {
      const subtotal = item.price * item.quantity;
      return `
                <article class="cart-item">
                    <div class="cart-item-top">
                        <div>
                            <strong>${escapeHtml(item.name)}</strong>
                            <span>${formatMoney(item.price)} each</span>
                        </div>
                        <strong>${formatMoney(subtotal)}</strong>
                    </div>
                    <div class="cart-controls">
                        <div class="qty-control">
                            <button type="button" class="qty-button" data-cart-action="decrease" data-item-id="${item.id}">-</button>
                            <strong>${item.quantity}</strong>
                            <button type="button" class="qty-button" data-cart-action="increase" data-item-id="${item.id}">+</button>
                        </div>
                        <button type="button" class="remove-link" data-cart-action="remove" data-item-id="${item.id}">Remove</button>
                    </div>
                </article>
            `;
    })
    .join("");
}

async function submitCheckout(paymentMethod) {
  if (state.cart.size === 0) {
    showToast("Add at least one item before payment.");
    return;
  }

  const items = Array.from(state.cart.values()).map((item) => ({
    id: item.id,
    quantity: item.quantity,
  }));

  try {
    elements.payCashButton.disabled = true;
    elements.payCashlessButton.disabled = true;

    const response = await apiRequest("checkout", {
      method: "POST",
      body: {
        payment_method: paymentMethod,
        items,
      },
    });

    const amountPaid = response.data.amount_paid || 0;

    showToast(
      `${formatPayment(paymentMethod)} payment saved: ${formatMoney(amountPaid)}`,
    );

    state.cart.clear();
    renderCart();

    await loadSales(elements.salesDate.value);
    await loadDashboard();
  } catch (error) {
    showToast(error.message || "Payment failed.");
    renderCart();
  }
}

async function loadSales(date) {
  try {
    const response = await apiRequest("sales", {
      query: { date },
    });
    renderSales(response.data);
  } catch (error) {
    showToast(error.message || "Unable to load sales data.");
  }
}

function renderSales(payload) {
  const { summary, orders } = payload;
  elements.salesTotalCard.textContent = formatMoney(summary.total_sales);
  elements.salesCashCard.textContent = formatMoney(summary.cash_total);
  elements.salesCashlessCard.textContent = formatMoney(summary.cashless_total);
  elements.salesOrdersCard.textContent = summary.orders_count;

  if (!orders.length) {
    elements.salesTableBody.innerHTML = `
            <tr>
                <td colspan="4"><div class="empty-state">No orders found for this date.</div></td>
            </tr>
        `;
    return;
  }

  elements.salesTableBody.innerHTML = orders
    .map(
      (order) => `
                <tr>
                    <td>${escapeHtml(order.order_number)}</td>
                    <td>${escapeHtml(formatTime(order.order_date))}</td>
                    <td>${escapeHtml(order.payment_method === "daily_total" ? "Daily Total" : formatPayment(order.payment_method))}</td>
                    <td>${formatMoney(order.total_amount)}</td>
                </tr>
            `,
    )
    .join("");
}

async function submitExpense(event) {
  event.preventDefault();

  const formData = new FormData(elements.expenseForm);

  const payload = {
    date: formData.get("date"),
    category: formData.get("category"),
    amount: Number(formData.get("amount")),
    notes: formData.get("notes") || "",
  };

  if (!payload.amount || payload.amount <= 0) {
    showToast("Expense amount must be greater than zero.");
    return;
  }

  try {
    const response = await apiRequest("expense-store", {
      method: "POST",
      body: payload,
    });

    saveExpenseDetailToBrowser(payload.date, {
      category: payload.category,
      amount: payload.amount,
      notes: payload.notes,
    });

    showToast(`Expense saved: ${formatMoney(response.data.amount)}`);

    elements.expenseForm.reset();
    elements.expenseFormDate.value = elements.expenseDate.value;

    await loadExpenses(elements.expenseDate.value);
    await loadDashboard();
  } catch (error) {
    showToast(error.message || "Expense saving failed.");
  }
}

const EXPENSE_DETAILS_KEY = "booth_expense_details_v1";

function getStoredExpenseDetails() {
  try {
    return JSON.parse(localStorage.getItem(EXPENSE_DETAILS_KEY)) || {};
  } catch (error) {
    return {};
  }
}

function saveExpenseDetailToBrowser(date, detail) {
  const store = getStoredExpenseDetails();

  if (!store[date]) {
    store[date] = [];
  }

  store[date].push({
    id: Date.now(),
    category: detail.category || "Other",
    amount: Number(detail.amount || 0),
    notes: detail.notes || "",
    time: new Intl.DateTimeFormat("en-MY", {
      hour: "numeric",
      minute: "2-digit",
      hour12: true,
    }).format(new Date()),
  });

  localStorage.setItem(EXPENSE_DETAILS_KEY, JSON.stringify(store));
}

function getExpenseDetailsByDate(date) {
  const store = getStoredExpenseDetails();
  return store[date] || [];
}

async function loadExpenses(date) {
  try {
    const response = await apiRequest("expenses", {
      query: { date },
    });
    renderExpenses(response.data);
  } catch (error) {
    showToast(error.message || "Unable to load expenses.");
  }
}

function renderExpenses(payload) {
  elements.expenseTotalCard.textContent = formatMoney(
    payload.summary.total_expenses,
  );
  elements.expenseSalaryCard.textContent = formatMoney(
    payload.salary.total_salary,
  );

  const details = getExpenseDetailsByDate(payload.date);

  if (!details.length) {
    elements.expensesTableBody.innerHTML = `
      <tr>
        <td colspan="3">
          <div class="empty-state">No expense breakdown recorded for this date.</div>
        </td>
      </tr>
    `;
    return;
  }

  const totalBreakdown = details.reduce(
    (sum, item) => sum + Number(item.amount || 0),
    0,
  );

  elements.expensesTableBody.innerHTML = `
    <tr>
      <td colspan="3">
        <details class="expense-dropdown" open>
          <summary>
            <span>Expense breakdown</span>
            <strong>${formatMoney(totalBreakdown)}</strong>
          </summary>

          <div class="expense-breakdown-list">
            ${details
              .map(
                (item) => `
                  <div class="expense-breakdown-item">
                    <div>
                      <strong>${escapeHtml(item.category)}</strong>
                      <p>${escapeHtml(item.notes || "No notes")}</p>
                      <small>${escapeHtml(item.time || "")}</small>
                    </div>
                    <span>${formatMoney(item.amount)}</span>
                  </div>
                `,
              )
              .join("")}
          </div>
        </details>
      </td>
    </tr>
  `;
}

async function submitEmployee(event) {
  event.preventDefault();

  const formData = new FormData(elements.employeeForm);

  const payload = {
    name: formData.get("name"),
    daily_salary: Number(formData.get("daily_salary")),
    start_date: formData.get("start_date"),
    status: formData.get("status"),
  };

  if (!payload.name || !payload.daily_salary || payload.daily_salary <= 0) {
    showToast("Employee name and daily salary are required.");
    return;
  }

  try {
    const response = await apiRequest("employee-store", {
      method: "POST",
      body: payload,
    });

    showToast(`Employee saved: ${response.data.name}`);

    elements.employeeForm.reset();

    await loadEmployees(elements.attendanceDate.value);
  } catch (error) {
    showToast(error.message || "Employee saving failed.");
  }
}

async function loadEmployees(date) {
  try {
    const response = await apiRequest("employees", {
      query: { date },
    });
    renderEmployees(response.data);
  } catch (error) {
    showToast(error.message || "Unable to load employees.");
  }
}

function renderEmployees(payload) {
  elements.selectedDateSalaryCard.textContent = formatMoney(
    payload.salary_for_selected_date,
  );

  if (!payload.employees.length) {
    elements.employeeList.innerHTML = `<div class="empty-state">No employees added yet.</div>`;
    return;
  }

  elements.employeeList.innerHTML = payload.employees
    .map(
      (employee) => `
                <article class="employee-card" data-employee-id="${employee.id}">
                    <div class="employee-top">
                        <div>
                            <h4>${escapeHtml(employee.name)}</h4>
                            <p>Started ${escapeHtml(employee.start_date)}</p>
                        </div>
                        <span class="status-badge ${escapeHtml(employee.status)}">${escapeHtml(employee.status)}</span>
                    </div>
                    <div class="employee-meta">
                        <div class="meta-chip">
                            <span>Daily Salary</span>
                            <strong>${formatMoney(employee.daily_salary)}</strong>
                        </div>
                        <div class="meta-chip">
                            <span>Worked Days</span>
                            <strong>${employee.workdays}</strong>
                        </div>
                        <div class="meta-chip">
                            <span>Total Salary</span>
                            <strong>${formatMoney(employee.total_salary)}</strong>
                        </div>
                    </div>
                    <div class="attendance-row">
                        <label class="check-toggle">
                            <input type="checkbox" data-worked ${employee.worked_on_selected_date ? "checked" : ""}>
                            Worked on selected date
                        </label>
                        <input type="text" data-notes placeholder="Optional notes" value="${escapeAttribute(employee.attendance_notes || "")}">
                    </div>
                </article>
            `,
    )
    .join("");
}

async function submitAttendance() {
  const employeeCards = Array.from(document.querySelectorAll(".employee-card"));

  const records = employeeCards.map((card) => {
    const workedInput = card.querySelector("[data-worked]");
    const notesInput = card.querySelector("[data-notes]");

    return {
      employee_id: Number(card.dataset.employeeId),
      worked: workedInput ? workedInput.checked : false,
      notes: notesInput ? notesInput.value : "",
    };
  });

  try {
    const response = await apiRequest("attendance-save", {
      method: "POST",
      body: {
        date: elements.attendanceDate.value,
        records,
      },
    });

    showToast("Attendance saved.");

    renderEmployees(response.data);
    await loadExpenses(elements.attendanceDate.value);
    await loadDashboard();
  } catch (error) {
    showToast(error.message || "Attendance saving failed.");
  }
}

async function loadDashboard() {
  try {
    const response = await apiRequest("dashboard", {
      query: {
        date: elements.currentDateLabel.textContent,
        month: elements.currentDateLabel.textContent.slice(0, 7),
      },
    });
    renderDashboard(response.data);
  } catch (error) {
    showToast(error.message || "Unable to load dashboard data.");
  }
}

function renderDashboard(payload) {
  elements.todaySalesCard.textContent = formatMoney(
    payload.summary.today_sales,
  );
  elements.todayExpensesCard.textContent = formatMoney(
    payload.summary.today_expenses,
  );
  elements.todaySalaryCard.textContent = formatMoney(
    payload.summary.today_salary_cost,
  );
  elements.todayProfitCard.textContent = formatMoney(
    payload.summary.today_net_profit,
  );
  elements.monthlyProfitCard.textContent = formatMoney(
    payload.summary.monthly_net_profit,
  );

  renderChart(
    "daily",
    "dailyProfitChart",
    payload.daily_chart.labels,
    payload.daily_chart.profits,
    {
      sales: payload.daily_chart.sales,
      expenses: payload.daily_chart.expenses,
      salary: payload.daily_chart.salary,
    },
  );

  renderChart(
    "monthly",
    "monthlyProfitChart",
    payload.monthly_chart.labels,
    payload.monthly_chart.profits,
  );
}

function renderChartPlaceholder(chartKey, canvasId, message) {
  const canvas = document.getElementById(canvasId);

  if (!canvas) {
    return;
  }

  if (state.charts[chartKey]) {
    state.charts[chartKey].destroy();
    state.charts[chartKey] = null;
  }

  const chartCard = canvas.closest(".chart-card");

  if (!chartCard) {
    return;
  }

  chartCard.querySelectorAll(".chart-empty-state").forEach((element) => {
    element.remove();
  });

  canvas.hidden = true;
  canvas.style.display = "none";

  const emptyState = document.createElement("div");
  emptyState.className = "chart-empty-state";
  emptyState.textContent = message;

  chartCard.appendChild(emptyState);
}

function chartHasRenderableData(labels, values) {
  const hasLabels =
    Array.isArray(labels) &&
    labels.some((label) => String(label ?? "").trim() !== "");

  const hasNonZeroValue =
    Array.isArray(values) && values.some((value) => Number(value) !== 0);

  return hasLabels && hasNonZeroValue;
}

function clearChartEmptyState(chartCard) {
  const emptyState = chartCard?.querySelector(".chart-empty-state");

  if (emptyState) {
    emptyState.remove();
  }
}

function showChartEmptyState(chartCard, canvas, message) {
  if (!chartCard) {
    canvas.hidden = true;
    return;
  }

  clearChartEmptyState(chartCard);
  canvas.hidden = true;

  const emptyState = document.createElement("div");
  emptyState.className = "chart-empty-state";
  emptyState.textContent = message;
  chartCard.insertBefore(emptyState, canvas);
}

function renderChart(chartKey, canvasId, labels, values, extra = null) {
  const canvas = document.getElementById(canvasId);
  const chartCard = canvas.closest(".chart-card");
  const normalizedLabels = Array.isArray(labels) ? labels : [];
  const normalizedValues = Array.isArray(values) ? values : [];
  const context = canvas.getContext("2d");

  clearChartEmptyState(chartCard);

  if (state.charts[chartKey]) {
    state.charts[chartKey].destroy();
    state.charts[chartKey] = null;
  }

  if (!chartHasRenderableData(normalizedLabels, normalizedValues)) {
    showChartEmptyState(chartCard, canvas, "No profit data yet");
    return;
  }

  canvas.hidden = false;

  const colors = normalizedValues.map((value) =>
    Number(value) >= 0 ? "rgba(15, 118, 110, 0.82)" : "rgba(220, 38, 38, 0.78)",
  );
  const borders = normalizedValues.map((value) =>
    Number(value) >= 0 ? "rgb(15, 118, 110)" : "rgb(220, 38, 38)",
  );

  state.charts[chartKey] = new Chart(context, {
    type: "bar",
    data: {
      labels: normalizedLabels,
      datasets: [
        {
          label: "Net Profit",
          data: normalizedValues,
          backgroundColor: colors,
          borderColor: borders,
          borderWidth: 1.6,
          borderRadius: 12,
          maxBarThickness: 42,
        },
      ],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: {
          display: false,
        },
        tooltip: {
          callbacks: {
            label(context) {
              const lines = [`Net profit: ${formatMoney(context.raw)}`];
              if (extra) {
                const index = context.dataIndex;
                lines.push(`Sales: ${formatMoney(extra.sales[index])}`);
                lines.push(`Expenses: ${formatMoney(extra.expenses[index])}`);
                lines.push(`Salary: ${formatMoney(extra.salary[index])}`);
              }
              return lines;
            },
          },
        },
      },
      scales: {
        x: {
          grid: {
            display: false,
          },
          ticks: {
            color: "#7b5c4d",
          },
        },
        y: {
          beginAtZero: true,
          ticks: {
            color: "#7b5c4d",
            callback(value) {
              return `RM${Number(value).toFixed(0)}`;
            },
          },
          grid: {
            color: "rgba(123, 92, 77, 0.1)",
          },
        },
      },
    },
  });
}

async function apiRequest(action, options = {}) {
  if (FRONTEND_ONLY) {
    return mockApiRequest(action, options);
  }

  const url = new URL("api.php", window.location.href);
  url.searchParams.set("action", action);

  if (options.query) {
    Object.entries(options.query).forEach(([key, value]) => {
      url.searchParams.set(key, value);
    });
  }

  const fetchOptions = {
    method: options.method || "GET",
    headers: {
      Accept: "application/json",
    },
  };

  if (options.body) {
    fetchOptions.headers["Content-Type"] = "application/json";
    fetchOptions.body = JSON.stringify(options.body);
  }

  const response = await fetch(url.toString(), fetchOptions);
  let data;

  try {
    data = await response.json();
  } catch (error) {
    throw new Error("Server returned an invalid response.");
  }

  if (!response.ok || !data.success) {
    throw new Error(data.message || "Request failed.");
  }

  return data;
}

async function mockApiRequest(action, options = {}) {
  const today = "2026-05-18";

  if (action === "bootstrap") {
    return {
      success: true,
      data: {
        today,
        current_month: "2026-05",
        menu_items: [
          {
            id: 1,
            name: "takoyaki",
            price: 8,
            description: "8pcs",
            image_path: "assets/img/item-placeholder.svg",
            category: "Food",
          },
          {
            id: 2,
            name: "fries",
            price: 6,
            description: "Crispy loaded fries",
            image_path: "assets/img/item-placeholder.svg",
            category: "Food",
          },
          {
            id: 3,
            name: "kambing bakar",
            price: 15,
            description: "110g",
            image_path: "assets/img/item-placeholder.svg",
            category: "Food",
          },
          {
            id: 4,
            name: "signature burger",
            price: 14,
            description: "Juicy beef burger",
            image_path: "assets/img/item-placeholder.svg",
            category: "Food",
          },
          {
            id: 5,
            name: "chicken wrap",
            price: 11,
            description: "Grilled chicken filling",
            image_path: "assets/img/item-placeholder.svg",
            category: "Food",
          },
          {
            id: 6,
            name: "cheesy sausage",
            price: 9,
            description: "Sausage topped with cheese",
            image_path: "assets/img/item-placeholder.svg",
            category: "Food",
          },
          {
            id: 7,
            name: "satay",
            price: 12,
            description: "6 skewers with sauce",
            image_path: "assets/img/item-placeholder.svg",
            category: "Food",
          },
          {
            id: 8,
            name: "lemon tea",
            price: 4,
            description: "Iced refreshing drink",
            image_path: "assets/img/item-placeholder.svg",
            category: "Drink",
          },
          {
            id: 9,
            name: "milo dinosaur",
            price: 7,
            description: "Cold Milo with extra powder",
            image_path: "assets/img/item-placeholder.svg",
            category: "Drink",
          },
        ],
        expense_categories: [
          "Petrol",
          "Parking",
          "Food",
          "Raw Materials",
          "Packaging",
          "Utilities",
          "Other",
        ],
        sales: {
          date: today,
          summary: {
            total_sales: 120,
            cash_total: 70,
            cashless_total: 50,
            orders_count: 1,
          },
          orders: [
            {
              order_number: "SALES-1",
              order_date: today + " 20:30:00",
              payment_method: "daily_total",
              total_amount: 120,
            },
          ],
        },
        expenses: {
          date: today,
          summary: {
            total_expenses: 40,
            count: 1,
          },
          salary: {
            total_salary: 60,
            work_entries: 1,
          },
          expenses: [],
        },
        employees: {
          date: today,
          salary_for_selected_date: 60,
          employees: [
            {
              id: 1,
              name: "Ali",
              daily_salary: 60,
              start_date: today,
              status: "active",
              workdays: 1,
              total_salary: 60,
              worked_on_selected_date: true,
              attendance_notes: "",
            },
          ],
        },
        dashboard: {
          summary: {
            today_sales: 120,
            today_expenses: 100,
            today_salary_cost: 60,
            today_net_profit: 20,
            monthly_net_profit: 350,
          },
          daily_chart: {
            labels: ["Mon", "Tue", "Wed", "Thu", "Fri", "Sat", "Sun"],
            sales: [80, 120, 90, 150, 200, 180, 120],
            expenses: [30, 50, 40, 70, 80, 60, 40],
            salary: [60, 60, 60, 60, 60, 60, 60],
            profits: [-10, 10, -10, 20, 60, 60, 20],
          },
          monthly_chart: {
            labels: ["Jan", "Feb", "Mar", "Apr", "May"],
            profits: [200, 350, 180, 420, 350],
          },
        },
      },
    };
  }

  if (action === "checkout") {
    const amount = Array.from(state.cart.values()).reduce(
      (sum, item) => sum + item.price * item.quantity,
      0,
    );

    return {
      success: true,
      data: {
        amount_paid: amount,
      },
    };
  }

  if (action === "expense-store") {
    return {
      success: true,
      data: {
        amount: options.body?.amount || 0,
      },
    };
  }

  if (action === "employee-store") {
    return {
      success: true,
      data: {
        name: options.body?.name || "Employee",
      },
    };
  }

  if (action === "attendance-save") {
    return {
      success: true,
      data: {
        date: today,
        salary_for_selected_date: 60,
        employees: [
          {
            id: 1,
            name: "Ali",
            daily_salary: 60,
            start_date: today,
            status: "active",
            workdays: 1,
            total_salary: 60,
            worked_on_selected_date: true,
            attendance_notes: "",
          },
        ],
      },
    };
  }

  if (action === "sales") {
  return {
    success: true,
    data: {
      date: today,
      summary: {
        total_sales: 120,
        cash_total: 70,
        cashless_total: 50,
        orders_count: 1,
      },
      orders: [
        {
          order_number: "SALES-1",
          order_date: today + " 20:30:00",
          payment_method: "daily_total",
          total_amount: 120,
        },
      ],
    },
  };
}

if (action === "expenses") {
  return {
    success: true,
    data: {
      date: today,
      summary: {
        total_expenses: 40,
        count: 1,
      },
      salary: {
        total_salary: 60,
        work_entries: 1,
      },
      expenses: [],
    },
  };
}

if (action === "employees") {
  return {
    success: true,
    data: {
      date: today,
      salary_for_selected_date: 60,
      employees: [
        {
          id: 1,
          name: "Ali",
          daily_salary: 60,
          start_date: today,
          status: "active",
          workdays: 1,
          total_salary: 60,
          worked_on_selected_date: true,
          attendance_notes: "",
        },
      ],
    },
  };
}

if (action === "dashboard") {
  return {
    success: true,
    data: {
      summary: {
        today_sales: 120,
        today_expenses: 100,
        today_salary_cost: 60,
        today_net_profit: 20,
        monthly_net_profit: 350,
      },
      daily_chart: {
        labels: ["Mon", "Tue", "Wed", "Thu", "Fri", "Sat", "Sun"],
        sales: [80, 120, 90, 150, 200, 180, 120],
        expenses: [30, 50, 40, 70, 80, 60, 40],
        salary: [60, 60, 60, 60, 60, 60, 60],
        profits: [-10, 10, -10, 20, 60, 60, 20],
      },
      monthly_chart: {
        labels: ["Jan", "Feb", "Mar", "Apr", "May"],
        profits: [200, 350, 180, 420, 350],
      },
    },
  };
}

  return {
    success: true,
    data: {},
  };
}

function renderFatalError(message) {
  const errorMarkup = `
        <div class="empty-state">
            <div>
                <p>${escapeHtml(message)}</p>
                <p>Open setup.php after creating the Access database file and confirming the ODBC driver is installed.</p>
            </div>
        </div>
    `;

  elements.menuGrid.innerHTML = errorMarkup;
  elements.cartList.innerHTML = errorMarkup;
  elements.salesTableBody.innerHTML = `<tr><td colspan="4">${errorMarkup}</td></tr>`;
  elements.expensesTableBody.innerHTML = `<tr><td colspan="3">${errorMarkup}</td></tr>`;
  elements.employeeList.innerHTML = errorMarkup;
}

function showToast(message) {
  elements.toast.textContent = message;
  elements.toast.classList.add("show");

  clearTimeout(showToast.timeoutId);
  showToast.timeoutId = window.setTimeout(() => {
    elements.toast.classList.remove("show");
  }, 2800);
}

function formatMoney(value) {
  return `RM${Number(value || 0).toFixed(2)}`;
}

function formatPayment(value) {
  return value === "cashless" ? "QR / Cashless" : "Cash";
}

function formatTime(dateTimeString) {
  const date = new Date(dateTimeString.replace(" ", "T"));

  if (Number.isNaN(date.getTime())) {
    return dateTimeString;
  }

  return new Intl.DateTimeFormat("en-MY", {
    hour: "numeric",
    minute: "2-digit",
    hour12: true,
  }).format(date);
}

function escapeHtml(value) {
  return String(value ?? "")
    .replaceAll("&", "&amp;")
    .replaceAll("<", "&lt;")
    .replaceAll(">", "&gt;")
    .replaceAll('"', "&quot;")
    .replaceAll("'", "&#39;");
}

function escapeAttribute(value) {
  return escapeHtml(value);
}
