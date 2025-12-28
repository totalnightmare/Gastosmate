<?php
require_once 'config.php';

$error = '';
$success = '';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: index.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = sanitize($_POST['username']);
    $email = sanitize($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validation
    if (empty($username) || empty($email) || empty($password)) {
        $error = 'All fields are required';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match';
    } else {
        // Check if username or email already exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $error = 'Username or email already exists';
        } else {
            // Hash password and insert user
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (username, email, password, plain_password) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $username, $email, $hashed_password, $password);
            
            if ($stmt->execute()) {
                $user_id = $conn->insert_id;
                
                // Create default categories for the new user
                $default_categories = [
                    ['Food & Dining', '#FF6B6B'],
                    ['Transportation', '#4ECDC4'],
                    ['Shopping', '#FFD93D'],
                    ['Entertainment', '#6C63FF'],
                    ['Bills & Utilities', '#95E1D3'],
                    ['Healthcare', '#F38181'],
                    ['Others', '#AA96DA']
                ];
                
                $stmt = $conn->prepare("INSERT INTO categories (user_id, name, color) VALUES (?, ?, ?)");
                foreach ($default_categories as $cat) {
                    $stmt->bind_param("iss", $user_id, $cat[0], $cat[1]);
                    $stmt->execute();
                }
                
                $success = 'Registration successful! You can now login.';
            } else {
                $error = 'Registration failed. Please try again.';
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
    <title>Register - GastosMate</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="auth-page">
    <div class="auth-container">
        <div class="auth-box">
            <h1>💰 GastosMate</h1>
            <p class="tagline">Be the hero of your finances</p>
            <h2>Create Account</h2>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="" id="registerForm" novalidate>
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required 
                           value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                    <span class="error-message" id="usernameError"></span>
                </div>
                
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" required 
                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                    <span class="error-message" id="emailError"></span>
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="password-input-wrapper">
                        <input type="password" id="password" name="password" required>
                        <span class="password-toggle-btn" onclick="togglePasswordVisibility('password', this)">👁️</span>
                    </div>
                    <span class="error-message" id="passwordError"></span>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>
                    <div class="password-input-wrapper">
                        <input type="password" id="confirm_password" name="confirm_password" required>
                        <span class="password-toggle-btn" onclick="togglePasswordVisibility('confirm_password', this)">👁️</span>
                    </div>
                    <span class="error-message" id="confirmPasswordError"></span>
                </div>
                
                <button type="submit" class="btn btn-primary">Register</button>
            </form>
            
            <p class="auth-link">Already have an account? <a href="login.php">Login here</a></p>
            <button class="btn btn-about" onclick="openAboutModal()">About Us</button>
        </div>
    </div>
    
    <style>
        .password-input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }
        .password-input-wrapper input {
            flex: 1;
            padding-right: 40px;
        }
        .password-toggle-btn {
            position: absolute;
            right: 10px;
            cursor: pointer;
            user-select: none;
            font-size: 1.1rem;
        }
        .password-toggle-btn:hover {
            opacity: 0.7;
        }
    </style>
    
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
        function togglePasswordVisibility(inputId, btn) {
            var passwordInput = document.getElementById(inputId);
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                btn.textContent = '🙈';
            } else {
                passwordInput.type = 'password';
                btn.textContent = '👁️';
            }
        }
        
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
