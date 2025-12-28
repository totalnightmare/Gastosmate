<?php
require_once 'config.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];

// Handle reset all expenses
if (isset($_GET['action']) && $_GET['action'] === 'reset_all') {
    $stmt = $conn->prepare("DELETE FROM expenses WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    
    if ($stmt->execute()) {
        $deleted_count = $stmt->affected_rows;
        $_SESSION['success_message'] = "Successfully deleted $deleted_count expense(s). Your expense history has been reset.";
    } else {
        $_SESSION['error_message'] = "Failed to reset expenses. Please try again.";
    }
    $stmt->close();
    
    header('Location: index.php');
    exit();
}

// Get current month and year
$current_month = isset($_GET['month']) ? $_GET['month'] : date('Y-m');
list($year, $month) = explode('-', $current_month);

// Get filter parameters
$category_filter = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$min_amount = isset($_GET['min_amount']) ? (float)$_GET['min_amount'] : 0;
$max_amount = isset($_GET['max_amount']) ? (float)$_GET['max_amount'] : 0;
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';

// Build query for expenses
$query = "SELECT e.*, c.name as category_name, c.color as category_color 
          FROM expenses e 
          JOIN categories c ON e.category_id = c.id 
          WHERE e.user_id = ?";
$params = [$user_id];
$types = "i";

if ($category_filter > 0) {
    $query .= " AND e.category_id = ?";
    $params[] = $category_filter;
    $types .= "i";
}

if ($min_amount > 0) {
    $query .= " AND e.amount >= ?";
    $params[] = $min_amount;
    $types .= "d";
}

if ($max_amount > 0) {
    $query .= " AND e.amount <= ?";
    $params[] = $max_amount;
    $types .= "d";
}

if (!empty($date_from)) {
    $query .= " AND e.expense_date >= ?";
    $params[] = $date_from;
    $types .= "s";
}

if (!empty($date_to)) {
    $query .= " AND e.expense_date <= ?";
    $params[] = $date_to;
    $types .= "s";
}

$query .= " ORDER BY e.expense_date DESC, e.created_at DESC";

$stmt = $conn->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$expenses = $stmt->get_result();

// Get monthly total
$month_start = "$year-$month-01";
$month_end = date("Y-m-t", strtotime($month_start));

$stmt = $conn->prepare("SELECT COALESCE(SUM(amount), 0) as total FROM expenses WHERE user_id = ? AND expense_date BETWEEN ? AND ?");
$stmt->bind_param("iss", $user_id, $month_start, $month_end);
$stmt->execute();
$monthly_total = $stmt->get_result()->fetch_assoc()['total'];

// Get category breakdown for current month
$stmt = $conn->prepare("SELECT c.name, c.color, COALESCE(SUM(e.amount), 0) as total 
                        FROM categories c 
                        LEFT JOIN expenses e ON c.id = e.category_id AND e.expense_date BETWEEN ? AND ? 
                        WHERE c.user_id = ? 
                        GROUP BY c.id 
                        ORDER BY total DESC");
$stmt->bind_param("ssi", $month_start, $month_end, $user_id);
$stmt->execute();
$category_breakdown = $stmt->get_result();

// Get monthly budget for current month
$current_month_key = date('Y-m');
$stmt = $conn->prepare("SELECT budget_amount FROM budgets WHERE user_id = ? AND budget_type = 'monthly' AND period_key = ?");
$stmt->bind_param("is", $user_id, $current_month_key);
$stmt->execute();
$budget_result = $stmt->get_result();
$budget = $budget_result->num_rows > 0 ? $budget_result->fetch_assoc()['budget_amount'] : 0;

// Get all categories for filter dropdown
$stmt = $conn->prepare("SELECT id, name FROM categories WHERE user_id = ? ORDER BY name");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$categories = $stmt->get_result();

$budget_percentage = $budget > 0 ? ($monthly_total / $budget) * 100 : 0;
$budget_status = $budget_percentage >= 100 ? 'over' : ($budget_percentage >= 80 ? 'warning' : 'safe');
$remaining_budget = $budget - $monthly_total;

// Handle success/error messages from session
$success_message = '';
$error_message = '';
if (isset($_SESSION['success_message'])) {
    $success_message = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
}
if (isset($_SESSION['error_message'])) {
    $error_message = $_SESSION['error_message'];
    unset($_SESSION['error_message']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - GastosMate</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <h1 class="nav-logo">💰 GastosMate</h1>
            <div class="nav-user">
                <button class="btn btn-about" onclick="openAboutModal()">About Us</button>
                <span>Welcome, <?php echo htmlspecialchars($username); ?></span>
                <a href="logout.php" class="btn btn-secondary">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <?php if ($success_message): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success_message); ?></div>
        <?php endif; ?>
        <?php if ($error_message): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>
        
        <!-- Dashboard Header -->
        <div class="dashboard-header">
            <h2>Dashboard</h2>
            <div class="header-actions">
                <input type="month" id="monthSelector" value="<?php echo $current_month; ?>" onchange="filterByMonth(this.value)">
                <a href="add_expense.php" class="btn btn-primary">+ Add Expense</a>
                <a href="index.php?action=reset_all" class="btn btn-danger" title="Reset All Expenses" onclick="return confirm('This will permanently delete ALL your expenses. Are you absolutely sure?');">🗑️ Reset All</a>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Monthly Spending</h3>
                <p class="stat-value">₱<?php echo number_format($monthly_total, 2); ?></p>
                <span class="stat-label"><?php echo date('F Y'); ?></span>
            </div>
            
            <div class="stat-card">
                <h3>Monthly Budget</h3>
                <p class="stat-value">₱<?php echo number_format($budget, 2); ?></p>
                <a href="set_budget.php?month=<?php echo $current_month_key; ?>" class="stat-link">Set Budget</a>
            </div>
            
            <div class="stat-card budget-status-<?php echo $budget_status; ?>">
                <h3>Budget Status</h3>
                <p class="stat-value"><?php echo number_format($budget_percentage, 1); ?>%</p>
                <p class="stat-remaining <?php echo $remaining_budget < 0 ? 'over-budget' : 'under-budget'; ?>">
                    <?php if ($remaining_budget >= 0): ?>
                        Remaining: ₱<?php echo number_format($remaining_budget, 2); ?>
                    <?php else: ?>
                        Over by: ₱<?php echo number_format(abs($remaining_budget), 2); ?>
                    <?php endif; ?>
                </p>
                <div class="progress-bar">
                    <div class="progress-fill" style="width: <?php echo min($budget_percentage, 100); ?>%"></div>
                </div>
            </div>
        </div>

        <!-- Category Breakdown -->
        <div class="section">
            <h3>Category Breakdown</h3>
            <div class="category-chart">
                <?php while ($cat = $category_breakdown->fetch_assoc()): ?>
                    <?php if ($cat['total'] > 0): ?>
                        <div class="category-item">
                            <div class="category-info">
                                <span class="category-color" style="background-color: <?php echo $cat['color']; ?>"></span>
                                <span class="category-name"><?php echo htmlspecialchars($cat['name']); ?></span>
                            </div>
                            <span class="category-amount">₱<?php echo number_format($cat['total'], 2); ?></span>
                        </div>
                    <?php endif; ?>
                <?php endwhile; ?>
            </div>
        </div>

        <!-- Filters -->
        <div class="section">
            <h3>Filter Expenses</h3>
            <form method="GET" action="" class="filter-form">
                <input type="hidden" name="month" value="<?php echo $current_month; ?>">
                
                <div class="filter-row">
                    <div class="form-group">
                        <label for="category">Category</label>
                        <select name="category" id="category">
                            <option value="0">All Categories</option>
                            <?php while ($cat = $categories->fetch_assoc()): ?>
                                <option value="<?php echo $cat['id']; ?>" <?php echo $category_filter == $cat['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="date_from">From Date</label>
                        <input type="date" name="date_from" id="date_from" value="<?php echo $date_from; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="date_to">To Date</label>
                        <input type="date" name="date_to" id="date_to" value="<?php echo $date_to; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="min_amount">Min Amount</label>
                        <input type="number" name="min_amount" id="min_amount" step="0.01" value="<?php echo $min_amount > 0 ? $min_amount : ''; ?>" placeholder="0.00">
                    </div>
                    
                    <div class="form-group">
                        <label for="max_amount">Max Amount</label>
                        <input type="number" name="max_amount" id="max_amount" step="0.01" value="<?php echo $max_amount > 0 ? $max_amount : ''; ?>" placeholder="0.00">
                    </div>
                </div>
                
                <div class="filter-actions">
                    <button type="submit" class="btn btn-primary">Apply Filters</button>
                    <a href="index.php?month=<?php echo $current_month; ?>" class="btn btn-secondary">Clear Filters</a>
                </div>
            </form>
        </div>

        <!-- Expenses List -->
        <div class="section">
            <h3>Recent Expenses</h3>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Category</th>
                            <th>Description</th>
                            <th>Amount</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($expenses->num_rows > 0): ?>
                            <?php while ($expense = $expenses->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo date('M d, Y', strtotime($expense['expense_date'])); ?></td>
                                    <td>
                                        <span class="category-badge" style="background-color: <?php echo $expense['category_color']; ?>">
                                            <?php echo htmlspecialchars($expense['category_name']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($expense['description']); ?></td>
                                    <td class="amount">₱<?php echo number_format($expense['amount'], 2); ?></td>
                                    <td class="actions">
                                        <a href="edit_expense.php?id=<?php echo $expense['id']; ?>" class="btn-icon" title="Edit">✏️</a>
                                        <a href="delete_expense.php?id=<?php echo $expense['id']; ?>" class="btn-icon" title="Delete" onclick="return confirm('Are you sure you want to delete this expense?')">🗑️</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center">No expenses found</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- About Modal -->
    <div id="aboutModal" class="modal">
        <div class="modal-content">
            <span class="modal-close" onclick="closeAboutModal()">&times;</span>
            <h2>💰 GastosMate</h2>
            <p class="modal-tagline">Be the hero of your finances</p>
            <div class="modal-body">
                <p><strong>GastosMate</strong> is a simple and intuitive expense tracking system designed to help you take control of your finances. Track your daily expenses, set monthly budgets, and monitor your spending habits with ease.</p>
                <h3>Features:</h3>
                <ul>
                    <li>✅ Track expenses by category</li>
                    <li>✅ Set monthly budgets</li>
                    <li>✅ View spending breakdown</li>
                    <li>✅ Filter and search expenses</li>
                    <li>✅ Simple and clean interface</li>
                </ul>
                <div class="developer-info">
                    <p><strong>Developed by:</strong> DavidTechPh</p>
                </div>
            </div>
        </div>
    </div>

    <script src="js/dashboard.js"></script>
    <script>
        function openAboutModal() {
            document.getElementById('aboutModal').style.display = 'flex';
        }
        function closeAboutModal() {
            document.getElementById('aboutModal').style.display = 'none';
        }
        window.onclick = function(event) {
            var modal = document.getElementById('aboutModal');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }
    </script>
</body>
</html>
