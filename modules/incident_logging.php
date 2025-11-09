<?php
include_once '../includes/config.php';
include_once '../includes/auth.php';
requireLogin();

if (!hasAccess('incident_logging')) {
    header("location: dashboard.php");
    exit;
}

// Handle form submissions
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['report_incident'])) {
        $title = trim($_POST['title']);
        $description = trim($_POST['description']);
        $location = trim($_POST['location']);
        $incident_date = trim($_POST['incident_date']);
        $incident_time = trim($_POST['incident_time']);
        $severity = $_POST['severity'];
        
        $sql = "INSERT INTO incidents (title, description, location, incident_date, incident_time, severity, reported_by) 
                VALUES (:title, :description, :location, :incident_date, :incident_time, :severity, :reported_by)";
        
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':title', $title, PDO::PARAM_STR);
        $stmt->bindParam(':description', $description, PDO::PARAM_STR);
        $stmt->bindParam(':location', $location, PDO::PARAM_STR);
        $stmt->bindParam(':incident_date', $incident_date, PDO::PARAM_STR);
        $stmt->bindParam(':incident_time', $incident_time, PDO::PARAM_STR);
        $stmt->bindParam(':severity', $severity, PDO::PARAM_STR);
        $stmt->bindParam(':reported_by', $_SESSION['id'], PDO::PARAM_INT);
        
        if ($stmt->execute()) {
            $success_msg = "Incident reported successfully!";
        } else {
            $error_msg = "Error reporting incident.";
        }
    }
    
    if (isset($_POST['update_status'])) {
        $incident_id = $_POST['incident_id'];
        $status = $_POST['status'];
        
        $sql = "UPDATE incidents SET status = :status WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':status', $status, PDO::PARAM_STR);
        $stmt->bindParam(':id', $incident_id, PDO::PARAM_INT);
        
        if ($stmt->execute()) {
            $success_msg = "Incident status updated successfully!";
        } else {
            $error_msg = "Error updating incident status.";
        }
    }
}

// Fetch incidents based on user role
if ($_SESSION['user_role'] === 'teacher') {
    $sql = "SELECT i.* FROM incidents i WHERE i.reported_by = :user_id ORDER BY i.incident_date DESC, i.incident_time DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':user_id', $_SESSION['id'], PDO::PARAM_INT);
} else {
    $sql = "SELECT i.*, u.full_name as reported_by_name FROM incidents i 
            LEFT JOIN users u ON i.reported_by = u.id 
            ORDER BY i.incident_date DESC, i.incident_time DESC";
    $stmt = $pdo->prepare($sql);
}
$stmt->execute();
$incidents = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Incident Logging - OSAS</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container">
        <?php include 'sidebar.php'; ?>
        
        <main class="main-content">
            <div class="module-header">
                <h1>Incident Logging</h1>
                <div class="module-actions">
                    <button class="btn btn-primary" onclick="showModal('reportIncidentModal')">Report Incident</button>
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
                            <th>Title</th>
                            <th>Description</th>
                            <th>Location</th>
                            <th>Date & Time</th>
                            <th>Severity</th>
                            <th>Status</th>
                            <?php if ($_SESSION['user_role'] !== 'teacher'): ?>
                            <th>Reported By</th>
                            <?php endif; ?>
                            <?php if (hasAccess('incident_logging', 'manage')): ?>
                            <th>Actions</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($incidents) > 0): ?>
                            <?php foreach ($incidents as $incident): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($incident['title']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($incident['description']); ?></td>
                                    <td><?php echo htmlspecialchars($incident['location']); ?></td>
                                    <td>
                                        <?php echo date('M j, Y', strtotime($incident['incident_date'])); ?><br>
                                        <small><?php echo date('g:i A', strtotime($incident['incident_time'])); ?></small>
                                    </td>
                                    <td>
                                        <span class="severity-badge severity-<?php echo $incident['severity']; ?>">
                                            <?php echo ucfirst($incident['severity']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?php echo $incident['status']; ?>">
                                            <?php echo ucfirst($incident['status']); ?>
                                        </span>
                                    </td>
                                    <?php if ($_SESSION['user_role'] !== 'teacher'): ?>
                                    <td><?php echo htmlspecialchars($incident['reported_by_name'] ?? 'N/A'); ?></td>
                                    <?php endif; ?>
                                    <?php if (hasAccess('incident_logging', 'manage')): ?>
                                    <td>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="incident_id" value="<?php echo $incident['id']; ?>">
                                            <select name="status" onchange="this.form.submit()" class="status-select">
                                                <option value="reported" <?php echo $incident['status'] == 'reported' ? 'selected' : ''; ?>>Reported</option>
                                                <option value="investigating" <?php echo $incident['status'] == 'investigating' ? 'selected' : ''; ?>>Investigating</option>
                                                <option value="resolved" <?php echo $incident['status'] == 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                                                <option value="closed" <?php echo $incident['status'] == 'closed' ? 'selected' : ''; ?>>Closed</option>
                                            </select>
                                            <input type="hidden" name="update_status" value="1">
                                        </form>
                                    </td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="<?php echo ($_SESSION['user_role'] !== 'teacher' && hasAccess('incident_logging', 'manage')) ? '8' : (($_SESSION['user_role'] !== 'teacher') ? '7' : (hasAccess('incident_logging', 'manage') ? '7' : '6')); ?>" style="text-align: center;">No incidents reported.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
    
    <!-- Report Incident Modal -->
    <div id="reportIncidentModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="hideModal('reportIncidentModal')">&times;</span>
            <h2>Report New Incident</h2>
            <form method="POST">
                <div class="form-group">
                    <label>Title *</label>
                    <input type="text" name="title" class="form-control" required placeholder="Brief description of the incident">
                </div>
                <div class="form-group">
                    <label>Description *</label>
                    <textarea name="description" class="form-control" rows="4" required placeholder="Detailed description of what happened"></textarea>
                </div>
                <div class="form-group">
                    <label>Location *</label>
                    <input type="text" name="location" class="form-control" required placeholder="Where did it happen?">
                </div>
                <div class="form-group">
                    <label>Date *</label>
                    <input type="date" name="incident_date" class="form-control" required max="<?php echo date('Y-m-d'); ?>">
                </div>
                <div class="form-group">
                    <label>Time *</label>
                    <input type="time" name="incident_time" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Severity *</label>
                    <select name="severity" class="form-control" required>
                        <option value="">Select Severity</option>
                        <option value="low">Low</option>
                        <option value="medium">Medium</option>
                        <option value="high">High</option>
                        <option value="critical">Critical</option>
                    </select>
                </div>
                <div class="form-group">
                    <button type="submit" name="report_incident" class="btn btn-primary">Report Incident</button>
                    <button type="button" class="btn btn-secondary" onclick="hideModal('reportIncidentModal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
    <script src="../js/script.js"></script>
</body>
</html>