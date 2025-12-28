<?php
require_once 'config.php';
requireAdmin();

$success_message = '';
$error_message = '';

// Handle delete user
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $user_id = (int)$_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    if ($stmt->execute()) {
        $success_message = "User deleted successfully!";
    } else {
        $error_message = "Failed to delete user.";
    }
    $stmt->close();
}

// Handle edit user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_user'])) {
    $user_id = (int)$_POST['user_id'];
    $username = sanitize($_POST['username']);
    $email = sanitize($_POST['email']);
    $new_password = $_POST['new_password'];
    
    if (!empty($new_password)) {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET username = ?, email = ?, password = ?, plain_password = ? WHERE id = ?");
        $stmt->bind_param("ssssi", $username, $email, $hashed_password, $new_password, $user_id);
    } else {
        $stmt = $conn->prepare("UPDATE users SET username = ?, email = ? WHERE id = ?");
        $stmt->bind_param("ssi", $username, $email, $user_id);
    }
    
    if ($stmt->execute()) {
        $success_message = "User updated successfully!";
    } else {
        $error_message = "Failed to update user.";
    }
    $stmt->close();
}

// Get all registered users
$query = "SELECT id, username, email, plain_password, created_at FROM users ORDER BY created_at DESC";
$result = $conn->query($query);

// Get total users count
$total_users = $result->num_rows;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - GastosMate</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .admin-header {
            background: linear-gradient(135deg, #2C3E50, #34495E);
            color: white;
            padding: 2rem;
            border-radius: 10px;
            margin-bottom: 2rem;
        }
        .admin-header h2 {
            margin-bottom: 0.5rem;
        }
        .admin-header p {
            opacity: 0.8;
        }
        .stats-summary {
            display: flex;
            gap: 1rem;
            margin-top: 1rem;
        }
        .stat-badge {
            background: rgba(255,255,255,0.2);
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.9rem;
        }
        .users-table {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .users-table h3 {
            padding: 1.5rem;
            margin: 0;
            border-bottom: 1px solid #eee;
            background: #f8f9fa;
        }
        .password-cell {
            font-family: monospace;
            font-size: 0.75rem;
            word-break: break-all;
            max-width: 200px;
            color: #7f8c8d;
        }
        .password-toggle {
            cursor: pointer;
            color: #3498db;
            font-size: 0.85rem;
            margin-left: 0.5rem;
        }
        .password-toggle:hover {
            text-decoration: underline;
        }
        .user-id {
            font-weight: bold;
            color: #3498db;
        }
        .created-date {
            color: #7f8c8d;
            font-size: 0.85rem;
        }
        .no-users {
            padding: 2rem;
            text-align: center;
            color: #7f8c8d;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <h1 class="nav-logo">🔐 GastosMate Admin</h1>
            <div class="nav-user">
                <span>Admin: <?php echo htmlspecialchars($_SESSION['admin_username']); ?></span>
                <a href="admin_logout.php" class="btn btn-secondary">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <?php if ($success_message): ?>
            <div class="alert alert-success"><?php echo $success_message; ?></div>
        <?php endif; ?>
        <?php if ($error_message): ?>
            <div class="alert alert-error"><?php echo $error_message; ?></div>
        <?php endif; ?>
        
        <div class="admin-header">
            <h2>👋 Welcome, Administrator</h2>
            <p>Manage and monitor all registered users</p>
            <div class="stats-summary">
                <span class="stat-badge">👥 Total Users: <?php echo $total_users; ?></span>
            </div>
        </div>

        <div class="users-table">
            <h3>📋 Registered Users</h3>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Password</th>
                            <th>Registered Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result->num_rows > 0): ?>
                            <?php while ($user = $result->fetch_assoc()): ?>
                                <tr>
                                    <td class="user-id">#<?php echo $user['id']; ?></td>
                                    <td><?php echo htmlspecialchars($user['username']); ?></td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td class="password-cell">
                                        <span class="password-hidden" id="pwd-<?php echo $user['id']; ?>">••••••••</span>
                                        <span class="password-full" id="pwd-full-<?php echo $user['id']; ?>" style="display:none;"><?php echo htmlspecialchars($user['plain_password']); ?></span>
                                        <span class="password-toggle" onclick="togglePassword(<?php echo $user['id']; ?>)">Show</span>
                                    </td>
                                    <td class="created-date"><?php echo date('M d, Y h:i A', strtotime($user['created_at'])); ?></td>
                                    <td class="actions">
                                        <button class="btn-icon" title="Edit" onclick="openEditModal(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['username'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($user['email'], ENT_QUOTES); ?>')">✏️</button>
                                        <a href="admin_dashboard.php?delete=<?php echo $user['id']; ?>" class="btn-icon" title="Delete" onclick="return confirm('Are you sure you want to delete this user? All their data will be permanently removed.')">🗑️</a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="no-users">No registered users found</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        function togglePassword(userId) {
            var hidden = document.getElementById('pwd-' + userId);
            var full = document.getElementById('pwd-full-' + userId);
            var toggle = hidden.parentElement.querySelector('.password-toggle');
            
            if (hidden.style.display !== 'none') {
                hidden.style.display = 'none';
                full.style.display = 'inline';
                toggle.textContent = 'Hide';
            } else {
                hidden.style.display = 'inline';
                full.style.display = 'none';
                toggle.textContent = 'Show';
            }
        }
        
        function openEditModal(userId, username, email) {
            document.getElementById('edit_user_id').value = userId;
            document.getElementById('edit_username').value = username;
            document.getElementById('edit_email').value = email;
            document.getElementById('edit_password').value = '';
            document.getElementById('editModal').style.display = 'flex';
        }
        
        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
        }
        
        window.onclick = function(event) {
            var modal = document.getElementById('editModal');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }
    </script>
    
    <!-- Edit User Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <span class="modal-close" onclick="closeEditModal()">&times;</span>
            <h2>✏️ Edit User</h2>
            <form method="POST" action="">
                <input type="hidden" name="edit_user" value="1">
                <input type="hidden" name="user_id" id="edit_user_id">
                
                <div class="form-group">
                    <label for="edit_username">Username</label>
                    <input type="text" id="edit_username" name="username" required>
                </div>
                
                <div class="form-group">
                    <label for="edit_email">Email</label>
                    <input type="email" id="edit_email" name="email" required>
                </div>
                
                <div class="form-group">
                    <label for="edit_password">New Password (leave blank to keep current)</label>
                    <input type="text" id="edit_password" name="new_password" placeholder="Enter new password">
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                    <button type="button" class="btn btn-secondary" onclick="closeEditModal()">Cancel</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
