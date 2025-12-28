<?php
require_once 'config.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$expense_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$error = '';
$success = '';

// Get expense details
$stmt = $conn->prepare("SELECT * FROM expenses WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $expense_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header('Location: index.php');
    exit();
}

$expense = $result->fetch_assoc();

// Get all categories for the user
$stmt = $conn->prepare("SELECT id, name FROM categories WHERE user_id = ? ORDER BY name");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$categories = $stmt->get_result();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $category_id = (int)$_POST['category_id'];
    $amount = (float)$_POST['amount'];
    $description = sanitize($_POST['description']);
    $expense_date = $_POST['expense_date'];
    
    // Validation
    if (empty($category_id) || $category_id <= 0) {
        $error = 'Please select a category';
    } elseif (empty($amount) || $amount <= 0) {
        $error = 'Please enter a valid amount';
    } elseif (empty($expense_date)) {
        $error = 'Please select a date';
    } else {
        // Verify category belongs to user
        $stmt = $conn->prepare("SELECT id FROM categories WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $category_id, $user_id);
        $stmt->execute();
        
        if ($stmt->get_result()->num_rows === 0) {
            $error = 'Invalid category selected';
        } else {
            // Update expense
            $stmt = $conn->prepare("UPDATE expenses SET category_id = ?, amount = ?, description = ?, expense_date = ? WHERE id = ? AND user_id = ?");
            $stmt->bind_param("idssii", $category_id, $amount, $description, $expense_date, $expense_id, $user_id);
            
            if ($stmt->execute()) {
                $success = 'Expense updated successfully!';
                header('Location: index.php');
                exit();
            } else {
                $error = 'Failed to update expense. Please try again.';
            }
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
    <title>Edit Expense - GastosMate</title>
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
            <h2>Edit Expense</h2>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="" id="expenseForm" novalidate>
                <div class="form-group">
                    <label for="category_id">Category *</label>
                    <select name="category_id" id="category_id" required>
                        <option value="">Select a category</option>
                        <?php while ($cat = $categories->fetch_assoc()): ?>
                            <option value="<?php echo $cat['id']; ?>" 
                                    <?php echo (isset($_POST['category_id']) ? $_POST['category_id'] == $cat['id'] : $expense['category_id'] == $cat['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                    <span class="error-message" id="categoryError"></span>
                </div>
                
                <div class="form-group">
                    <label for="amount">Amount *</label>
                    <input type="number" id="amount" name="amount" step="0.01" min="0.01" required 
                           value="<?php echo isset($_POST['amount']) ? htmlspecialchars($_POST['amount']) : $expense['amount']; ?>" 
                           placeholder="0.00">
                    <span class="error-message" id="amountError"></span>
                </div>
                
                <div class="form-group">
                    <label for="expense_date">Date *</label>
                    <input type="date" id="expense_date" name="expense_date" required 
                           value="<?php echo isset($_POST['expense_date']) ? htmlspecialchars($_POST['expense_date']) : $expense['expense_date']; ?>">
                    <span class="error-message" id="dateError"></span>
                </div>
                
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" rows="4" 
                              placeholder="Enter expense description (optional)"><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : htmlspecialchars($expense['description']); ?></textarea>
                    <span class="error-message" id="descriptionError"></span>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Update Expense</button>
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
