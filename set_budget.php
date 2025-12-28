<?php
require_once 'config.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$period = isset($_GET['month']) ? $_GET['month'] : date('Y-m');
$error = '';
$success = '';

// Get current budget if exists
$stmt = $conn->prepare("SELECT budget_amount FROM budgets WHERE user_id = ? AND budget_type = 'monthly' AND period_key = ?");
$stmt->bind_param("is", $user_id, $period);
$stmt->execute();
$result = $stmt->get_result();
$current_budget = $result->num_rows > 0 ? $result->fetch_assoc()['budget_amount'] : 0;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $budget_amount = (float)$_POST['budget_amount'];
    $period_key = sanitize($_POST['period_key']);
    
    if ($budget_amount < 0) {
        $error = 'Please enter a valid budget amount';
    } else {
        // Insert or update budget
        $stmt = $conn->prepare("INSERT INTO budgets (user_id, budget_amount, budget_type, period_key) VALUES (?, ?, 'monthly', ?) 
                               ON DUPLICATE KEY UPDATE budget_amount = ?");
        $stmt->bind_param("idsd", $user_id, $budget_amount, $period_key, $budget_amount);
        
        if ($stmt->execute()) {
            $success = 'Budget set successfully!';
            header('Location: index.php');
            exit();
        } else {
            $error = 'Failed to set budget. Please try again.';
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Set Budget - GastosMate</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <h1 class="nav-logo">💰 GastosMate</h1>
            <div class="nav-user">
                <button class="btn btn-about" onclick="openAboutModal()">About Us</button>
                <a href="index.php" class="btn btn-secondary">← Back to Dashboard</a>
                <a href="logout.php" class="btn btn-secondary">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="form-container">
            <h2>Set Monthly Budget</h2>
            <p class="form-subtitle">For <?php echo date('F Y', strtotime($period . '-01')); ?></p>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="" id="budgetForm" novalidate>
                <div class="form-group">
                    <label for="period_key">Month *</label>
                    <input type="month" id="period_key" name="period_key" required value="<?php echo $period; ?>">
                    <span class="error-message" id="periodError"></span>
                </div>
                
                <div class="form-group">
                    <label for="budget_amount">Budget Amount *</label>
                    <input type="number" id="budget_amount" name="budget_amount" step="0.01" min="0" required 
                           value="<?php echo isset($_POST['budget_amount']) ? htmlspecialchars($_POST['budget_amount']) : $current_budget; ?>" 
                           placeholder="0.00">
                    <span class="error-message" id="budgetError"></span>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Set Budget</button>
                    <a href="index.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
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
    
    <script src="js/validation.js"></script>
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
