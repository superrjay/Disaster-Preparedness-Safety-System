<?php
include_once '../includes/config.php';
include_once '../includes/auth.php';
requireLogin();

if (!hasAccess('role_assignment')) {
    header("location: dashboard.php");
    exit;
}

// Handle form submissions
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['update_role'])) {
        $user_id = $_POST['user_id'];
        $new_role = $_POST['new_role'];
        
        // Prevent users from changing their own role
        if ($user_id == $_SESSION['id']) {
            $error_msg = "You cannot change your own role.";
        } else {
            $sql = "UPDATE users SET role = :role WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(':role', $new_role, PDO::PARAM_STR);
            $stmt->bindParam(':id', $user_id, PDO::PARAM_INT);
            
            if ($stmt->execute()) {
                $success_msg = "User role updated successfully!";
            } else {
                $error_msg = "Error updating user role.";
            }
        }
    }
    
    if (isset($_POST['assign_emergency_role'])) {
        $user_id = $_POST['user_id'];
        $emergency_role = trim($_POST['emergency_role']);
        
        // This would typically update a separate emergency_roles table
        // For this demo, we'll just show a success message
        $success_msg = "Emergency role assigned successfully!";
    }
}

// Fetch all users
$sql = "SELECT id, username, email, role, full_name, created_at FROM users ORDER BY role, full_name";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Count users by role
$role_counts = [
    'admin' => 0,
    'safety_officer' => 0,
    'teacher' => 0
];

foreach ($users as $user) {
    $role_counts[$user['role']]++;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Role Assignment - OSAS</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container">
        <?php include 'sidebar.php'; ?>
        
        <main class="main-content">
            <div class="module-header">
                <h1>Role Assignment</h1>
                <p>Manage user roles and emergency responsibilities</p>
            </div>
            
            <?php if (isset($success_msg)): ?>
                <div class="alert success"><?php echo $success_msg; ?></div>
            <?php endif; ?>
            
            <?php if (isset($error_msg)): ?>
                <div class="alert error"><?php echo $error_msg; ?></div>
            <?php endif; ?>
            
            <div class="role-statistics">
                <h2>User Statistics</h2>
                <div class="stats-grid">
                    <div class="stat-card">
                        <h3>Total Users</h3>
                        <p class="count"><?php echo count($users); ?></p>
                    </div>
                    <div class="stat-card">
                        <h3>Administrators</h3>
                        <p class="count"><?php echo $role_counts['admin']; ?></p>
                    </div>
                    <div class="stat-card">
                        <h3>Safety Officers</h3>
                        <p class="count"><?php echo $role_counts['safety_officer']; ?></p>
                    </div>
                    <div class="stat-card">
                        <h3>Teachers</h3>
                        <p class="count"><?php echo $role_counts['teacher']; ?></p>
                    </div>
                </div>
            </div>
            
            <div class="tabs">
                <button class="tab-button active" onclick="openTab('systemRoles')">System Roles</button>
                <button class="tab-button" onclick="openTab('emergencyRoles')">Emergency Roles</button>
            </div>
            
            <!-- System Roles Tab -->
            <div id="systemRoles" class="tab-content active">
                <h2>System Role Management</h2>
                <div class="data-table">
                    <table>
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Current Role</th>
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
                                            <?php if ($user['id'] != $_SESSION['id']): ?>
                                                <button class="btn btn-primary" onclick="showRoleModal(<?php echo $user['id']; ?>, '<?php echo $user['role']; ?>', '<?php echo htmlspecialchars($user['full_name']); ?>')">Change Role</button>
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
            </div>
            
            <!-- Emergency Roles Tab -->
            <div id="emergencyRoles" class="tab-content">
                <h2>Emergency Role Assignment</h2>
                <p>Assign specific emergency response roles to staff members.</p>
                
                <div class="emergency-roles-grid">
                    <div class="emergency-role-card">
                        <h3>Emergency Coordinator</h3>
                        <p>Overall responsibility for emergency response coordination</p>
                        <div class="assigned-users">
                            <strong>Assigned to:</strong>
                            <ul id="coordinatorList">
                                <!-- Would be populated from database in real implementation -->
                                <li>No one assigned</li>
                            </ul>
                        </div>
                        <button class="btn btn-primary" onclick="assignEmergencyRole('coordinator')">Assign Role</button>
                    </div>
                    
                    <div class="emergency-role-card">
                        <h3>First Aid Team Lead</h3>
                        <p>Leads first aid response during emergencies</p>
                        <div class="assigned-users">
                            <strong>Assigned to:</strong>
                            <ul id="firstAidList">
                                <li>No one assigned</li>
                            </ul>
                        </div>
                        <button class="btn btn-primary" onclick="assignEmergencyRole('first_aid')">Assign Role</button>
                    </div>
                    
                    <div class="emergency-role-card">
                        <h3>Evacuation Director</h3>
                        <p>Directs evacuation procedures and routes</p>
                        <div class="assigned-users">
                            <strong>Assigned to:</strong>
                            <ul id="evacuationList">
                                <li>No one assigned</li>
                            </ul>
                        </div>
                        <button class="btn btn-primary" onclick="assignEmergencyRole('evacuation')">Assign Role</button>
                    </div>
                    
                    <div class="emergency-role-card">
                        <h3>Communication Officer</h3>
                        <p>Manages emergency communications</p>
                        <div class="assigned-users">
                            <strong>Assigned to:</strong>
                            <ul id="communicationList">
                                <li>No one assigned</li>
                            </ul>
                        </div>
                        <button class="btn btn-primary" onclick="assignEmergencyRole('communication')">Assign Role</button>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <!-- Change Role Modal -->
    <div id="changeRoleModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="hideModal('changeRoleModal')">&times;</span>
            <h2>Change User Role</h2>
            <form method="POST" id="changeRoleForm">
                <input type="hidden" name="user_id" id="modal_user_id">
                <div class="form-group">
                    <label>User</label>
                    <input type="text" id="modal_user_name" class="form-control" readonly>
                </div>
                <div class="form-group">
                    <label>Current Role</label>
                    <input type="text" id="modal_current_role" class="form-control" readonly>
                </div>
                <div class="form-group">
                    <label>New Role *</label>
                    <select name="new_role" class="form-control" required>
                        <option value="">Select New Role</option>
                        <option value="admin">Administrator</option>
                        <option value="safety_officer">Safety Officer</option>
                        <option value="teacher">Teacher</option>
                    </select>
                </div>
                <div class="form-group">
                    <button type="submit" name="update_role" class="btn btn-primary">Update Role</button>
                    <button type="button" class="btn btn-secondary" onclick="hideModal('changeRoleModal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Assign Emergency Role Modal -->
    <div id="assignEmergencyRoleModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="hideModal('assignEmergencyRoleModal')">&times;</span>
            <h2 id="emergencyRoleTitle">Assign Emergency Role</h2>
            <form method="POST" id="assignEmergencyRoleForm">
                <input type="hidden" name="emergency_role" id="emergency_role_type">
                <div class="form-group">
                    <label>Select User *</label>
                    <select name="user_id" class="form-control" required>
                        <option value="">Select User</option>
                        <?php foreach ($users as $user): ?>
                            <option value="<?php echo $user['id']; ?>"><?php echo htmlspecialchars($user['full_name']); ?> (<?php echo ucfirst($user['role']); ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <button type="submit" name="assign_emergency_role" class="btn btn-primary">Assign Role</button>
                    <button type="button" class="btn btn-secondary" onclick="hideModal('assignEmergencyRoleModal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
    <script src="../js/script.js"></script>
    <script>
    function openTab(tabName) {
        // Hide all tab contents
        const tabContents = document.getElementsByClassName('tab-content');
        for (let i = 0; i < tabContents.length; i++) {
            tabContents[i].classList.remove('active');
        }
        
        // Remove active class from all tab buttons
        const tabButtons = document.getElementsByClassName('tab-button');
        for (let i = 0; i < tabButtons.length; i++) {
            tabButtons[i].classList.remove('active');
        }
        
        // Show the selected tab content and activate the button
        document.getElementById(tabName).classList.add('active');
        event.currentTarget.classList.add('active');
    }
    
    function showRoleModal(userId, currentRole, userName) {
        document.getElementById('modal_user_id').value = userId;
        document.getElementById('modal_user_name').value = userName;
        document.getElementById('modal_current_role').value = currentRole.charAt(0).toUpperCase() + currentRole.slice(1).replace('_', ' ');
        
        // Set the select to current role
        const roleSelect = document.querySelector('select[name="new_role"]');
        roleSelect.value = currentRole;
        
        showModal('changeRoleModal');
    }
    
    function assignEmergencyRole(roleType) {
        const roleTitles = {
            'coordinator': 'Emergency Coordinator',
            'first_aid': 'First Aid Team Lead',
            'evacuation': 'Evacuation Director',
            'communication': 'Communication Officer'
        };
        
        document.getElementById('emergencyRoleTitle').textContent = 'Assign ' + roleTitles[roleType];
        document.getElementById('emergency_role_type').value = roleType;
        showModal('assignEmergencyRoleModal');
    }
    </script>
</body>
</html>