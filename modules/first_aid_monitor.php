<?php
include_once '../includes/config.php';
include_once '../includes/auth.php';
requireLogin();

if (!hasAccess('first_aid_monitor')) {
    header("location: dashboard.php");
    exit;
}

// Handle form submissions
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['add_supply'])) {
        $item_name = trim($_POST['item_name']);
        $quantity = (int)$_POST['quantity'];
        $location = trim($_POST['location']);
        $expiry_date = !empty($_POST['expiry_date']) ? $_POST['expiry_date'] : null;
        
        // Determine status based on quantity
        $status = 'adequate';
        if ($quantity < 10) {
            $status = 'low';
        } elseif ($quantity == 0) {
            $status = 'out_of_stock';
        }
        
        $sql = "INSERT INTO first_aid_supplies (item_name, quantity, location, expiry_date, status, updated_by) 
                VALUES (:item_name, :quantity, :location, :expiry_date, :status, :updated_by)";
        
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':item_name', $item_name, PDO::PARAM_STR);
        $stmt->bindParam(':quantity', $quantity, PDO::PARAM_INT);
        $stmt->bindParam(':location', $location, PDO::PARAM_STR);
        $stmt->bindParam(':expiry_date', $expiry_date, PDO::PARAM_STR);
        $stmt->bindParam(':status', $status, PDO::PARAM_STR);
        $stmt->bindParam(':updated_by', $_SESSION['id'], PDO::PARAM_INT);
        
        if ($stmt->execute()) {
            $success_msg = "First aid supply added successfully!";
        } else {
            $error_msg = "Error adding first aid supply.";
        }
    }
    
    if (isset($_POST['update_supply'])) {
        $supply_id = $_POST['supply_id'];
        $quantity = (int)$_POST['quantity'];
        $location = trim($_POST['location']);
        $expiry_date = !empty($_POST['expiry_date']) ? $_POST['expiry_date'] : null;
        
        // Determine status based on quantity
        $status = 'adequate';
        if ($quantity < 10) {
            $status = 'low';
        } elseif ($quantity == 0) {
            $status = 'out_of_stock';
        }
        
        $sql = "UPDATE first_aid_supplies SET quantity = :quantity, location = :location, 
                expiry_date = :expiry_date, status = :status, updated_by = :updated_by 
                WHERE id = :id";
        
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':quantity', $quantity, PDO::PARAM_INT);
        $stmt->bindParam(':location', $location, PDO::PARAM_STR);
        $stmt->bindParam(':expiry_date', $expiry_date, PDO::PARAM_STR);
        $stmt->bindParam(':status', $status, PDO::PARAM_STR);
        $stmt->bindParam(':updated_by', $_SESSION['id'], PDO::PARAM_INT);
        $stmt->bindParam(':id', $supply_id, PDO::PARAM_INT);
        
        if ($stmt->execute()) {
            $success_msg = "Supply updated successfully!";
        } else {
            $error_msg = "Error updating supply.";
        }
    }
    
    if (isset($_POST['delete_supply'])) {
        $supply_id = $_POST['supply_id'];
        
        $sql = "DELETE FROM first_aid_supplies WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':id', $supply_id, PDO::PARAM_INT);
        
        if ($stmt->execute()) {
            $success_msg = "Supply deleted successfully!";
        } else {
            $error_msg = "Error deleting supply.";
        }
    }
}

// Fetch first aid supplies
$sql = "SELECT fas.*, u.full_name as updated_by_name FROM first_aid_supplies fas 
        LEFT JOIN users u ON fas.updated_by = u.id 
        ORDER BY fas.status, fas.item_name";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$supplies = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate statistics
$total_items = count($supplies);
$low_stock = 0;
$out_of_stock = 0;
$expiring_soon = 0;

$current_date = new DateTime();
foreach ($supplies as $supply) {
    if ($supply['status'] === 'low') $low_stock++;
    if ($supply['status'] === 'out_of_stock') $out_of_stock++;
    
    if ($supply['expiry_date']) {
        $expiry_date = new DateTime($supply['expiry_date']);
        $interval = $current_date->diff($expiry_date);
        if ($interval->days <= 30 && $interval->invert == 0) {
            $expiring_soon++;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>First Aid Monitor - OSAS</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container">
        <?php include 'sidebar.php'; ?>
        
        <main class="main-content">
            <div class="module-header">
                <h1>First Aid Supplies Monitor</h1>
                <?php if (hasAccess('first_aid_monitor', 'manage')): ?>
                <div class="module-actions">
                    <button class="btn btn-primary" onclick="showModal('addSupplyModal')">Add Supply</button>
                    <button class="btn btn-secondary" onclick="generateSupplyReport()">Generate Report</button>
                </div>
                <?php endif; ?>
            </div>
            
            <?php if (isset($success_msg)): ?>
                <div class="alert success"><?php echo $success_msg; ?></div>
            <?php endif; ?>
            
            <?php if (isset($error_msg)): ?>
                <div class="alert error"><?php echo $error_msg; ?></div>
            <?php endif; ?>
            
            <!-- Statistics Overview -->
            <div class="supply-statistics">
                <h2>Inventory Overview</h2>
                <div class="stats-grid">
                    <div class="stat-card">
                        <h3>Total Items</h3>
                        <p class="count"><?php echo $total_items; ?></p>
                    </div>
                    <div class="stat-card warning">
                        <h3>Low Stock</h3>
                        <p class="count"><?php echo $low_stock; ?></p>
                    </div>
                    <div class="stat-card danger">
                        <h3>Out of Stock</h3>
                        <p class="count"><?php echo $out_of_stock; ?></p>
                    </div>
                    <div class="stat-card info">
                        <h3>Expiring Soon</h3>
                        <p class="count"><?php echo $expiring_soon; ?></p>
                    </div>
                </div>
            </div>
            
            <!-- Supplies Table -->
            <div class="data-table">
                <table>
                    <thead>
                        <tr>
                            <th>Item Name</th>
                            <th>Quantity</th>
                            <th>Location</th>
                            <th>Expiry Date</th>
                            <th>Status</th>
                            <th>Last Updated</th>
                            <th>Updated By</th>
                            <?php if (hasAccess('first_aid_monitor', 'manage')): ?>
                            <th>Actions</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($supplies) > 0): ?>
                            <?php foreach ($supplies as $supply): ?>
                                <tr class="supply-row status-<?php echo $supply['status']; ?>">
                                    <td><strong><?php echo htmlspecialchars($supply['item_name']); ?></strong></td>
                                    <td>
                                        <span class="quantity-display"><?php echo $supply['quantity']; ?></span>
                                    </td>
                                    <td><?php echo htmlspecialchars($supply['location']); ?></td>
                                    <td>
                                        <?php if ($supply['expiry_date']): ?>
                                            <?php 
                                            $expiry_date = new DateTime($supply['expiry_date']);
                                            $current_date = new DateTime();
                                            $interval = $current_date->diff($expiry_date);
                                            
                                            if ($interval->invert == 1) {
                                                echo '<span class="expiry-expired">' . date('M j, Y', strtotime($supply['expiry_date'])) . ' (Expired)</span>';
                                            } elseif ($interval->days <= 30) {
                                                echo '<span class="expiry-soon">' . date('M j, Y', strtotime($supply['expiry_date'])) . ' (' . $interval->days . ' days)</span>';
                                            } else {
                                                echo date('M j, Y', strtotime($supply['expiry_date']));
                                            }
                                            ?>
                                        <?php else: ?>
                                            <em>No expiry</em>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?php echo $supply['status']; ?>">
                                            <?php echo ucfirst(str_replace('_', ' ', $supply['status'])); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M j, Y', strtotime($supply['updated_at'])); ?></td>
                                    <td><?php echo htmlspecialchars($supply['updated_by_name']); ?></td>
                                    <?php if (hasAccess('first_aid_monitor', 'manage')): ?>
                                    <td>
                                        <button class="btn btn-primary" onclick="editSupply(<?php echo $supply['id']; ?>)">Edit</button>
                                        <form method="POST" style="display: inline;" onsubmit="return confirmAction('Are you sure you want to delete this supply item?')">
                                            <input type="hidden" name="supply_id" value="<?php echo $supply['id']; ?>">
                                            <button type="submit" name="delete_supply" class="btn btn-secondary">Delete</button>
                                        </form>
                                    </td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="<?php echo hasAccess('first_aid_monitor', 'manage') ? '8' : '7'; ?>" style="text-align: center;">No first aid supplies recorded.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Low Stock Alert -->
            <?php if ($low_stock > 0 || $out_of_stock > 0): ?>
            <div class="alert warning">
                <h3>Stock Alert</h3>
                <p>
                    <?php if ($out_of_stock > 0): ?>
                        <strong><?php echo $out_of_stock; ?> item(s) are out of stock</strong>
                        <?php if ($low_stock > 0): ?> and <?php endif; ?>
                    <?php endif; ?>
                    <?php if ($low_stock > 0): ?>
                        <strong><?php echo $low_stock; ?> item(s) are running low</strong>
                    <?php endif; ?>
                    . Please restock these items soon.
                </p>
            </div>
            <?php endif; ?>
        </main>
    </div>
    
    <!-- Add Supply Modal -->
    <?php if (hasAccess('first_aid_monitor', 'manage')): ?>
    <div id="addSupplyModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="hideModal('addSupplyModal')">&times;</span>
            <h2>Add First Aid Supply</h2>
            <form method="POST">
                <div class="form-group">
                    <label>Item Name *</label>
                    <input type="text" name="item_name" class="form-control" required placeholder="e.g., Bandages, Antiseptic, etc.">
                </div>
                <div class="form-group">
                    <label>Quantity *</label>
                    <input type="number" name="quantity" class="form-control" required min="0" value="0">
                </div>
                <div class="form-group">
                    <label>Location *</label>
                    <input type="text" name="location" class="form-control" required placeholder="e.g., Main Office, Nurse Station, etc.">
                </div>
                <div class="form-group">
                    <label>Expiry Date</label>
                    <input type="date" name="expiry_date" class="form-control">
                    <small>Leave blank for non-perishable items</small>
                </div>
                <div class="form-group">
                    <button type="submit" name="add_supply" class="btn btn-primary">Add Supply</button>
                    <button type="button" class="btn btn-secondary" onclick="hideModal('addSupplyModal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Edit Supply Modal -->
    <div id="editSupplyModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="hideModal('editSupplyModal')">&times;</span>
            <h2>Edit First Aid Supply</h2>
            <form method="POST" id="editSupplyForm">
                <input type="hidden" name="supply_id" id="edit_supply_id">
                <div class="form-group">
                    <label>Item Name *</label>
                    <input type="text" name="item_name" id="edit_item_name" class="form-control" required readonly>
                </div>
                <div class="form-group">
                    <label>Quantity *</label>
                    <input type="number" name="quantity" id="edit_quantity" class="form-control" required min="0">
                </div>
                <div class="form-group">
                    <label>Location *</label>
                    <input type="text" name="location" id="edit_location" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Expiry Date</label>
                    <input type="date" name="expiry_date" id="edit_expiry_date" class="form-control">
                </div>
                <div class="form-group">
                    <button type="submit" name="update_supply" class="btn btn-primary">Update Supply</button>
                    <button type="button" class="btn btn-secondary" onclick="hideModal('editSupplyModal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>
    
    <?php include '../includes/footer.php'; ?>
    <script src="../js/script.js"></script>
    <script>
    function editSupply(supplyId) {
        // In a real implementation, this would fetch supply data via AJAX
        // For demo purposes, we'll set some placeholder values
        document.getElementById('edit_supply_id').value = supplyId;
        document.getElementById('edit_item_name').value = 'First Aid Item ' + supplyId;
        document.getElementById('edit_quantity').value = 15;
        document.getElementById('edit_location').value = 'Main Office';
        document.getElementById('edit_expiry_date').value = '2024-12-31';
        
        showModal('editSupplyModal');
    }
    
    function generateSupplyReport() {
        if (confirm('Generate a first aid supplies inventory report?')) {
            // In a real implementation, this would generate a PDF or CSV report
            alert('Report generation would be implemented here. The report would include current stock levels, low stock alerts, and expiring items.');
        }
    }
    
    // Auto-refresh status based on quantity
    document.addEventListener('DOMContentLoaded', function() {
        const quantityInputs = document.querySelectorAll('input[name="quantity"]');
        quantityInputs.forEach(input => {
            input.addEventListener('input', function() {
                const quantity = parseInt(this.value);
                let status = 'adequate';
                
                if (quantity < 10) {
                    status = 'low';
                } else if (quantity === 0) {
                    status = 'out_of_stock';
                }
                
                // You could update a status display here if needed
                console.log('Quantity changed to ' + quantity + ', status: ' + status);
            });
        });
    });
    </script>
</body>
</html>