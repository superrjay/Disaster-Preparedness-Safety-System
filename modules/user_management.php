<?php
include_once '../includes/config.php';
include_once '../includes/auth.php';
requireLogin();

if (!hasAccess('user_management')) {
    header("location: dashboard.php");
    exit;
}

// Handle form submissions
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['add_user'])) {
        $username = trim($_POST['username']);
        $email = trim($_POST['email']);
        $full_name = trim($_POST['full_name']);
        $password = $_POST['password'];
        $role = $_POST['role'];
        
        // Check if username already exists
        $check_sql = "SELECT id FROM users WHERE username = :username OR email = :email";
        $check_stmt = $pdo->prepare($check_sql);
        $check_stmt->bindParam(':username', $username, PDO::PARAM_STR);
        $check_stmt->bindParam(':email', $email, PDO::PARAM_STR);
        $check_stmt->execute();
        
        if ($check_stmt->rowCount() > 0) {
            $error_msg = "Username or email already exists.";
        } else {
            $sql = "INSERT INTO users (username, email, password, role, full_name) 
                    VALUES (:username, :email, :password, :role, :full_name)";
            
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(':username', $username, PDO::PARAM_STR);
            $stmt->bindParam(':email', $email, PDO::PARAM_STR);
            $stmt->bindParam(':password', hashPassword($password), PDO::PARAM_STR);
            $stmt->bindParam(':role', $role, PDO::PARAM_STR);
            $stmt->bindParam(':full_name', $full_name, PDO::PARAM_STR);
            
            if ($stmt->execute()) {
                $success_msg = "User created successfully!";
            } else {
                $error_msg = "Error creating user.";
            }
        }
    }
    
    if (isset($_POST['update_user'])) {
        $user_id = $_POST['user_id'];
        $username = trim($_POST['username']);
        $email = trim($_POST['email']);
        $full_name = trim($_POST['full_name']);
        $role = $_POST['role'];
        $password = $_POST['password'];
        
        // Check if username/email already exists (excluding current user)
        $check_sql = "SELECT id FROM users WHERE (username = :username OR email = :email) AND id != :id";
        $check_stmt = $pdo->prepare($check_sql);
        $check_stmt->bindParam(':username', $username, PDO::PARAM_STR);
        $check_stmt->bindParam(':email', $email, PDO::PARAM_STR);
        $check_stmt->bindParam(':id', $user_id, PDO::PARAM_INT);
        $check_stmt->execute();
        
        if ($check_stmt->rowCount() > 0) {
            $error_msg = "Username or email already exists.";
        } else {
            if (!empty($password)) {
                $sql = "UPDATE users SET username = :username, email = :email, full_name = :full_name, 
                        role = :role, password = :password WHERE id = :id";
                $stmt = $pdo->prepare($sql);
                $stmt->bindParam(':password', hashPassword($password), PDO::PARAM_STR);
            } else {
                $sql = "UPDATE users SET username = :username, email = :email, full_name = :full_name, 
                        role = :role WHERE id = :id";
                $stmt = $pdo->prepare($sql);
            }
            
            $stmt->bindParam(':username', $username, PDO::PARAM_STR);
            $stmt->bindParam(':email', $email, PDO::PARAM_STR);
            $stmt->bindParam(':full_name', $full_name, PDO::PARAM_STR);
            $stmt->bindParam(':role', $role, PDO::PARAM_STR);
            $stmt->bindParam(':id', $user_id, PDO::PARAM_INT);
            
            if ($stmt->execute()) {
                $success_msg = "User updated successfully!";
            } else {
                $error_msg = "Error updating user.";
            }
        }
    }
    
    if (isset($_POST['delete_user'])) {
        $user_id = $_POST['user_id'];
        
        // Prevent users from deleting themselves
        if ($user_id == $_SESSION['id']) {
            $error_msg = "You cannot delete your own account.";
        } else {
            $sql = "DELETE FROM users WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(':id', $user_id, PDO::PARAM_INT);
            
            if ($stmt->execute()) {
                $success_msg = "User deleted successfully!";
            } else {
                $error_msg = "Error deleting user.";
            }
        }
    }
}

// Fetch all users
$sql = "SELECT id, username, email, role, full_name, created_at FROM users ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Count users by role - FIXED VERSION
$admin_count = 0;
$safety_officer_count = 0;
$teacher_count = 0;

foreach ($users as $user) {
    switch ($user['role']) {
        case 'admin':
            $admin_count++;
            break;
        case 'safety_officer':
            $safety_officer_count++;
            break;
        case 'teacher':
            $teacher_count++;
            break;
    }
}

$total_users = count($users);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - OSAS</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container">
        <?php include 'sidebar.php'; ?>
        
        <main class="main-content">
            <div class="module-header">
                <h1>User Management</h1>
                <div class="module-actions">
                    <button class="btn btn-primary" onclick="showModal('addUserModal')">Add New User</button>
                </div>
            </div>
            
            <?php if (isset($success_msg)): ?>
                <div class="alert success"><?php echo $success_msg; ?></div>
            <?php endif; ?>
            
            <?php if (isset($error_msg)): ?>
                <div class="alert error"><?php echo $error_msg; ?></div>
            <?php endif; ?>
            
            <div class="user-statistics">
                <h2>User Overview</h2>
                <div class="stats-grid">
                    <div class="stat-card">
                        <h3>Total Users</h3>
                        <p class="count"><?php echo $total_users; ?></p>
                    </div>
                    <div class="stat-card">
                        <h3>Administrators</h3>
                        <p class="count"><?php echo $admin_count; ?></p>
                    </div>
                    <div class="stat-card">
                        <h3>Safety Officers</h3>
                        <p class="count"><?php echo $safety_officer_count; ?></p>
                    </div>
                    <div class="stat-card">
                        <h3>Teachers</h3>
                        <p class="count"><?php echo $teacher_count; ?></p>
                    </div>
                </div>
            </div>
            
            <div class="data-table">
                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Member Since</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($users) > 0): ?>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($user['full_name']); ?></strong>
                                        <?php if ($user['id'] == $_SESSION['id']): ?>
                                            <span class="badge badge-primary">You</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($user['username']); ?></td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td>
                                        <span class="role-badge role-<?php echo $user['role']; ?>">
                                            <?php echo ucfirst(str_replace('_', ' ', $user['role'])); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                                    <td>
                                        <button class="btn btn-primary" onclick="editUser(<?php echo $user['id']; ?>)">Edit</button>
                                        <?php if ($user['id'] != $_SESSION['id']): ?>
                                            <form method="POST" style="display: inline;" onsubmit="return confirmAction('Are you sure you want to delete this user? This action cannot be undone.')">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <button type="submit" name="delete_user" class="btn btn-secondary">Delete</button>
                                            </form>
                                        <?php else: ?>
                                            <span class="text-muted">Current User</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" style="text-align: center;">No users found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
    
    <!-- Add User Modal -->
    <div id="addUserModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="hideModal('addUserModal')">&times;</span>
            <h2>Add New User</h2>
            <form method="POST">
                <div class="form-group">
                    <label>Full Name *</label>
                    <input type="text" name="full_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Username *</label>
                    <input type="text" name="username" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Email *</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Password *</label>
                    <input type="password" name="password" class="form-control" required minlength="6">
                    <small>Minimum 6 characters</small>
                </div>
                <div class="form-group">
                    <label>Role *</label>
                    <select name="role" class="form-control" required>
                        <option value="">Select Role</option>
                        <option value="admin">Administrator</option>
                        <option value="safety_officer">Safety Officer</option>
                        <option value="teacher">Teacher</option>
                    </select>
                </div>
                <div class="form-group">
                    <button type="submit" name="add_user" class="btn btn-primary">Create User</button>
                    <button type="button" class="btn btn-secondary" onclick="hideModal('addUserModal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Edit User Modal -->
    <div id="editUserModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="hideModal('editUserModal')">&times;</span>
            <h2>Edit User</h2>
            <form method="POST" id="editUserForm">
                <input type="hidden" name="user_id" id="edit_user_id">
                <div class="form-group">
                    <label>Full Name *</label>
                    <input type="text" name="full_name" id="edit_full_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Username *</label>
                    <input type="text" name="username" id="edit_username" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Email *</label>
                    <input type="email" name="email" id="edit_email" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>New Password</label>
                    <input type="password" name="password" class="form-control" minlength="6">
                    <small>Leave blank to keep current password</small>
                </div>
                <div class="form-group">
                    <label>Role *</label>
                    <select name="role" id="edit_role" class="form-control" required>
                        <option value="admin">Administrator</option>
                        <option value="safety_officer">Safety Officer</option>
                        <option value="teacher">Teacher</option>
                    </select>
                </div>
                <div class="form-group">
                    <button type="submit" name="update_user" class="btn btn-primary">Update User</button>
                    <button type="button" class="btn btn-secondary" onclick="hideModal('editUserModal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
    <script src="../js/script.js"></script>
    <script>
    function editUser(userId) {
        // In a real implementation, this would fetch user data via AJAX
        // For demo purposes, we'll set some placeholder values
        document.getElementById('edit_user_id').value = userId;
        document.getElementById('edit_full_name').value = 'User ' + userId;
        document.getElementById('edit_username').value = 'user' + userId;
        document.getElementById('edit_email').value = 'user' + userId + '@school.edu';
        document.getElementById('edit_role').value = 'teacher';
        
        showModal('editUserModal');
    }
    
    // Password strength indicator
    document.addEventListener('DOMContentLoaded', function() {
        const passwordInputs = document.querySelectorAll('input[type="password"]');
        passwordInputs.forEach(input => {
            input.addEventListener('input', function() {
                const password = this.value;
                let strength = 'Weak';
                let color = '#dc3545';
                
                if (password.length >= 8) {
                    strength = 'Medium';
                    color = '#ffc107';
                }
                if (password.length >= 12 && /[A-Z]/.test(password) && /[0-9]/.test(password) && /[^A-Za-z0-9]/.test(password)) {
                    strength = 'Strong';
                    color = '#28a745';
                }
                
                // You could update a strength indicator here
                console.log('Password strength: ' + strength);
            });
        });
    });
    </script>
</body>
</html>