<?php
require_once 'config.php';

$error = '';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: index.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = sanitize($_POST['username']);
    $password = $_POST['password'];
    
    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password';
    } else {
        // Check if admin credentials
        if ($username === ADMIN_USERNAME && $password === ADMIN_PASSWORD) {
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_username'] = ADMIN_USERNAME;//named = David | Pass = 633943
            header('Location: admin_dashboard.php');
            exit();
        }
        
        // Check regular user credentials
        $stmt = $conn->prepare("SELECT id, username, password FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                header('Location: index.php');
                exit();
            } else {
                $error = 'Invalid username or password';
            }
        } else {
            $error = 'Invalid username or password';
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
    <title>Login - GastosMate</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="auth-page">
    <div class="auth-container">
        <div class="auth-box">
            <h1>💰 GastosMate</h1>
            <p class="tagline">Be the hero of your finances</p>
            <h2>Login</h2>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="" id="loginForm" novalidate>
                <div class="form-group">
                    <label for="username">Username or Email</label>
                    <input type="text" id="username" name="username" required 
                           value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                    <span class="error-message" id="usernameError"></span>
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="password-input-wrapper">
                        <input type="password" id="password" name="password" required>
                        <span class="password-toggle-btn" onclick="togglePasswordVisibility()">👁️</span>
                    </div>
                    <span class="error-message" id="passwordError"></span>
                </div>
                
                <button type="submit" class="btn btn-primary">Login</button>
            </form>
            
            <p class="auth-link">Don't have an account? <a href="register.php">Register here</a></p>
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
        function togglePasswordVisibility() {
            var passwordInput = document.getElementById('password');
            var toggleBtn = document.querySelector('.password-toggle-btn');
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleBtn.textContent = '🙈';
            } else {
                passwordInput.type = 'password';
                toggleBtn.textContent = '👁️';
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
