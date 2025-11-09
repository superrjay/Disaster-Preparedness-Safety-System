<?php
include_once '../includes/config.php';
include_once '../includes/auth.php';
requireLogin();

if (!hasAccess('emergency_contacts')) {
    header("location: dashboard.php");
    exit;
}

// Handle form submissions
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['add_contact'])) {
        $name = trim($_POST['name']);
        $relationship = trim($_POST['relationship']);
        $phone = trim($_POST['phone']);
        $email = trim($_POST['email']);
        $address = trim($_POST['address']);
        
        $sql = "INSERT INTO emergency_contacts (user_id, name, relationship, phone, email, address) 
                VALUES (:user_id, :name, :relationship, :phone, :email, :address)";
        
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':user_id', $_SESSION['id'], PDO::PARAM_INT);
        $stmt->bindParam(':name', $name, PDO::PARAM_STR);
        $stmt->bindParam(':relationship', $relationship, PDO::PARAM_STR);
        $stmt->bindParam(':phone', $phone, PDO::PARAM_STR);
        $stmt->bindParam(':email', $email, PDO::PARAM_STR);
        $stmt->bindParam(':address', $address, PDO::PARAM_STR);
        
        if ($stmt->execute()) {
            $success_msg = "Emergency contact added successfully!";
        } else {
            $error_msg = "Error adding emergency contact.";
        }
    }
    
    if (isset($_POST['delete_contact'])) {
        $contact_id = $_POST['contact_id'];
        
        // Check if user owns this contact or has admin access
        $check_sql = "SELECT * FROM emergency_contacts WHERE id = :id";
        $check_stmt = $pdo->prepare($check_sql);
        $check_stmt->bindParam(':id', $contact_id, PDO::PARAM_INT);
        $check_stmt->execute();
        $contact = $check_stmt->fetch();
        
        if ($contact && ($_SESSION['user_role'] === 'admin' || $_SESSION['user_role'] === 'safety_officer' || $contact['user_id'] == $_SESSION['id'])) {
            $delete_sql = "DELETE FROM emergency_contacts WHERE id = :id";
            $delete_stmt = $pdo->prepare($delete_sql);
            $delete_stmt->bindParam(':id', $contact_id, PDO::PARAM_INT);
            
            if ($delete_stmt->execute()) {
                $success_msg = "Emergency contact deleted successfully!";
            } else {
                $error_msg = "Error deleting emergency contact.";
            }
        } else {
            $error_msg = "You don't have permission to delete this contact.";
        }
    }
}

// Fetch contacts based on user role
if ($_SESSION['user_role'] === 'teacher') {
    $sql = "SELECT * FROM emergency_contacts WHERE user_id = :user_id ORDER BY name";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':user_id', $_SESSION['id'], PDO::PARAM_INT);
} else {
    $sql = "SELECT ec.*, u.full_name as owner FROM emergency_contacts ec 
            LEFT JOIN users u ON ec.user_id = u.id 
            ORDER BY ec.name";
    $stmt = $pdo->prepare($sql);
}
$stmt->execute();
$contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Emergency Contacts - OSAS</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container">
        <?php include 'sidebar.php'; ?>
        
        <main class="main-content">
            <div class="module-header">
                <h1>Emergency Contacts</h1>
                <div class="module-actions">
                    <button class="btn btn-primary" onclick="showModal('addContactModal')">Add Contact</button>
                </div>
            </div>
            
            <?php if (isset($success_msg)): ?>
                <div class="alert success"><?php echo $success_msg; ?></div>
            <?php endif; ?>
            
            <?php if (isset($error_msg)): ?>
                <div class="alert error"><?php echo $error_msg; ?></div>
            <?php endif; ?>
            
            <div class="data-table">
                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Relationship</th>
                            <th>Phone</th>
                            <th>Email</th>
                            <?php if ($_SESSION['user_role'] !== 'teacher'): ?>
                            <th>Owner</th>
                            <?php endif; ?>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($contacts) > 0): ?>
                            <?php foreach ($contacts as $contact): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($contact['name']); ?></td>
                                    <td><?php echo htmlspecialchars($contact['relationship']); ?></td>
                                    <td><?php echo htmlspecialchars($contact['phone']); ?></td>
                                    <td><?php echo htmlspecialchars($contact['email']); ?></td>
                                    <?php if ($_SESSION['user_role'] !== 'teacher'): ?>
                                    <td><?php echo htmlspecialchars($contact['owner'] ?? 'N/A'); ?></td>
                                    <?php endif; ?>
                                    <td>
                                        <form method="POST" style="display: inline;" onsubmit="return confirmAction('Are you sure you want to delete this contact?')">
                                            <input type="hidden" name="contact_id" value="<?php echo $contact['id']; ?>">
                                            <button type="submit" name="delete_contact" class="btn btn-secondary">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="<?php echo ($_SESSION['user_role'] !== 'teacher') ? '6' : '5'; ?>" style="text-align: center;">No emergency contacts found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
    
    <!-- Add Contact Modal -->
    <div id="addContactModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="hideModal('addContactModal')">&times;</span>
            <h2>Add Emergency Contact</h2>
            <form method="POST">
                <div class="form-group">
                    <label>Name *</label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Relationship</label>
                    <input type="text" name="relationship" class="form-control">
                </div>
                <div class="form-group">
                    <label>Phone *</label>
                    <input type="tel" name="phone" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" class="form-control">
                </div>
                <div class="form-group">
                    <label>Address</label>
                    <textarea name="address" class="form-control" rows="3"></textarea>
                </div>
                <div class="form-group">
                    <button type="submit" name="add_contact" class="btn btn-primary">Add Contact</button>
                    <button type="button" class="btn btn-secondary" onclick="hideModal('addContactModal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
    <script src="../js/script.js"></script>
</body>
</html>