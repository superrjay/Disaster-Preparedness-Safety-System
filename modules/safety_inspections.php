<?php
include_once '../includes/config.php';
include_once '../includes/auth.php';
requireLogin();

if (!hasAccess('safety_inspections')) {
    header("location: dashboard.php");
    exit;
}

// Handle form submissions
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['add_inspection'])) {
        $title = trim($_POST['title']);
        $location = trim($_POST['location']);
        $inspection_date = trim($_POST['inspection_date']);
        $inspector_id = $_POST['inspector_id'];
        $findings = trim($_POST['findings']);
        $recommendations = trim($_POST['recommendations']);
        
        $sql = "INSERT INTO safety_inspections (title, location, inspection_date, inspector_id, findings, recommendations) 
                VALUES (:title, :location, :inspection_date, :inspector_id, :findings, :recommendations)";
        
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':title', $title, PDO::PARAM_STR);
        $stmt->bindParam(':location', $location, PDO::PARAM_STR);
        $stmt->bindParam(':inspection_date', $inspection_date, PDO::PARAM_STR);
        $stmt->bindParam(':inspector_id', $inspector_id, PDO::PARAM_INT);
        $stmt->bindParam(':findings', $findings, PDO::PARAM_STR);
        $stmt->bindParam(':recommendations', $recommendations, PDO::PARAM_STR);
        
        if ($stmt->execute()) {
            $success_msg = "Safety inspection scheduled successfully!";
        } else {
            $error_msg = "Error scheduling safety inspection.";
        }
    }
    
    if (isset($_POST['update_inspection'])) {
        $inspection_id = $_POST['inspection_id'];
        $findings = trim($_POST['findings']);
        $recommendations = trim($_POST['recommendations']);
        $status = $_POST['status'];
        
        $sql = "UPDATE safety_inspections SET findings = :findings, recommendations = :recommendations, status = :status WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':findings', $findings, PDO::PARAM_STR);
        $stmt->bindParam(':recommendations', $recommendations, PDO::PARAM_STR);
        $stmt->bindParam(':status', $status, PDO::PARAM_STR);
        $stmt->bindParam(':id', $inspection_id, PDO::PARAM_INT);
        
        if ($stmt->execute()) {
            $success_msg = "Inspection updated successfully!";
        } else {
            $error_msg = "Error updating inspection.";
        }
    }
}

// Fetch safety officers for inspector selection
$officers_sql = "SELECT id, full_name FROM users WHERE role IN ('safety_officer', 'admin') ORDER BY full_name";
$officers_stmt = $pdo->prepare($officers_sql);
$officers_stmt->execute();
$officers = $officers_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch inspections based on user role
if ($_SESSION['user_role'] === 'teacher') {
    $sql = "SELECT si.*, u.full_name as inspector_name FROM safety_inspections si 
            LEFT JOIN users u ON si.inspector_id = u.id 
            WHERE si.inspector_id = :user_id 
            ORDER BY si.inspection_date DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':user_id', $_SESSION['id'], PDO::PARAM_INT);
} else {
    $sql = "SELECT si.*, u.full_name as inspector_name FROM safety_inspections si 
            LEFT JOIN users u ON si.inspector_id = u.id 
            ORDER BY si.inspection_date DESC";
    $stmt = $pdo->prepare($sql);
}
$stmt->execute();
$inspections = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Safety Inspections - OSAS</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container">
        <?php include 'sidebar.php'; ?>
        
        <main class="main-content">
            <div class="module-header">
                <h1>Safety Inspections</h1>
                <?php if (hasAccess('safety_inspections', 'manage')): ?>
                <div class="module-actions">
                    <button class="btn btn-primary" onclick="showModal('addInspectionModal')">Schedule Inspection</button>
                </div>
                <?php endif; ?>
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
                            <th>Title</th>
                            <th>Location</th>
                            <th>Inspection Date</th>
                            <th>Inspector</th>
                            <th>Findings</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($inspections) > 0): ?>
                            <?php foreach ($inspections as $inspection): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($inspection['title']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($inspection['location']); ?></td>
                                    <td><?php echo date('M j, Y', strtotime($inspection['inspection_date'])); ?></td>
                                    <td><?php echo htmlspecialchars($inspection['inspector_name']); ?></td>
                                    <td>
                                        <?php if ($inspection['findings']): ?>
                                            <?php echo strlen($inspection['findings']) > 100 ? substr(htmlspecialchars($inspection['findings']), 0, 100) . '...' : htmlspecialchars($inspection['findings']); ?>
                                        <?php else: ?>
                                            <em>No findings yet</em>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?php echo $inspection['status']; ?>">
                                            <?php echo ucfirst(str_replace('_', ' ', $inspection['status'])); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button class="btn btn-primary" onclick="showInspectionDetails(<?php echo $inspection['id']; ?>)">View</button>
                                        <?php if ($_SESSION['user_role'] === 'teacher' && $inspection['inspector_id'] == $_SESSION['id']): ?>
                                            <button class="btn btn-secondary" onclick="editInspection(<?php echo $inspection['id']; ?>)">Update</button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" style="text-align: center;">No safety inspections scheduled.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
    
    <!-- Add Inspection Modal -->
    <?php if (hasAccess('safety_inspections', 'manage')): ?>
    <div id="addInspectionModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="hideModal('addInspectionModal')">&times;</span>
            <h2>Schedule Safety Inspection</h2>
            <form method="POST">
                <div class="form-group">
                    <label>Title *</label>
                    <input type="text" name="title" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Location *</label>
                    <input type="text" name="location" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Inspection Date *</label>
                    <input type="date" name="inspection_date" class="form-control" required min="<?php echo date('Y-m-d'); ?>">
                </div>
                <div class="form-group">
                    <label>Inspector *</label>
                    <select name="inspector_id" class="form-control" required>
                        <option value="">Select Inspector</option>
                        <?php foreach ($officers as $officer): ?>
                            <option value="<?php echo $officer['id']; ?>"><?php echo htmlspecialchars($officer['full_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Initial Findings</label>
                    <textarea name="findings" class="form-control" rows="3"></textarea>
                </div>
                <div class="form-group">
                    <label>Recommendations</label>
                    <textarea name="recommendations" class="form-control" rows="3"></textarea>
                </div>
                <div class="form-group">
                    <button type="submit" name="add_inspection" class="btn btn-primary">Schedule Inspection</button>
                    <button type="button" class="btn btn-secondary" onclick="hideModal('addInspectionModal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Inspection Details Modal -->
    <div id="inspectionDetailsModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="hideModal('inspectionDetailsModal')">&times;</span>
            <h2>Inspection Details</h2>
            <div id="inspectionDetailsContent">
                <!-- Content will be loaded via JavaScript -->
            </div>
        </div>
    </div>
    
    <!-- Edit Inspection Modal -->
    <div id="editInspectionModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="hideModal('editInspectionModal')">&times;</span>
            <h2>Update Inspection</h2>
            <form method="POST" id="editInspectionForm">
                <input type="hidden" name="inspection_id" id="edit_inspection_id">
                <div class="form-group">
                    <label>Findings</label>
                    <textarea name="findings" id="edit_findings" class="form-control" rows="4"></textarea>
                </div>
                <div class="form-group">
                    <label>Recommendations</label>
                    <textarea name="recommendations" id="edit_recommendations" class="form-control" rows="4"></textarea>
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" id="edit_status" class="form-control">
                        <option value="scheduled">Scheduled</option>
                        <option value="in_progress">In Progress</option>
                        <option value="completed">Completed</option>
                        <option value="follow_up">Follow Up Required</option>
                    </select>
                </div>
                <div class="form-group">
                    <button type="submit" name="update_inspection" class="btn btn-primary">Update Inspection</button>
                    <button type="button" class="btn btn-secondary" onclick="hideModal('editInspectionModal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
    <script src="../js/script.js"></script>
    <script>
    function showInspectionDetails(inspectionId) {
        // In a real application, this would fetch data via AJAX
        // For now, we'll just show a simple message
        document.getElementById('inspectionDetailsContent').innerHTML = `
            <p>Loading inspection details...</p>
            <p>In a complete implementation, this would show detailed inspection information.</p>
        `;
        showModal('inspectionDetailsModal');
    }
    
    function editInspection(inspectionId) {
        // In a real application, this would fetch current data via AJAX
        document.getElementById('edit_inspection_id').value = inspectionId;
        showModal('editInspectionModal');
    }
    </script>
</body>
</html>