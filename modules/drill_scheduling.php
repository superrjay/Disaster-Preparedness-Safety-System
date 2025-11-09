<?php
include_once '../includes/config.php';
include_once '../includes/auth.php';
requireLogin();

if (!hasAccess('drill_scheduling')) {
    header("location: dashboard.php");
    exit;
}

// Handle form submissions
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['add_drill'])) {
        $title = trim($_POST['title']);
        $description = trim($_POST['description']);
        $schedule_date = trim($_POST['schedule_date']);
        $schedule_time = trim($_POST['schedule_time']);
        $location = trim($_POST['location']);
        $type = trim($_POST['type']);
        
        $sql = "INSERT INTO drill_schedules (title, description, schedule_date, schedule_time, location, type, created_by) 
                VALUES (:title, :description, :schedule_date, :schedule_time, :location, :type, :created_by)";
        
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':title', $title, PDO::PARAM_STR);
        $stmt->bindParam(':description', $description, PDO::PARAM_STR);
        $stmt->bindParam(':schedule_date', $schedule_date, PDO::PARAM_STR);
        $stmt->bindParam(':schedule_time', $schedule_time, PDO::PARAM_STR);
        $stmt->bindParam(':location', $location, PDO::PARAM_STR);
        $stmt->bindParam(':type', $type, PDO::PARAM_STR);
        $stmt->bindParam(':created_by', $_SESSION['id'], PDO::PARAM_INT);
        
        if ($stmt->execute()) {
            $success_msg = "Drill scheduled successfully!";
        } else {
            $error_msg = "Error scheduling drill.";
        }
    }
    
    if (isset($_POST['update_status'])) {
        $drill_id = $_POST['drill_id'];
        $status = $_POST['status'];
        
        $sql = "UPDATE drill_schedules SET status = :status WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':status', $status, PDO::PARAM_STR);
        $stmt->bindParam(':id', $drill_id, PDO::PARAM_INT);
        
        if ($stmt->execute()) {
            $success_msg = "Drill status updated successfully!";
        } else {
            $error_msg = "Error updating drill status.";
        }
    }
}

// Fetch drills
$sql = "SELECT ds.*, u.full_name as created_by_name FROM drill_schedules ds 
        LEFT JOIN users u ON ds.created_by = u.id 
        ORDER BY ds.schedule_date DESC, ds.schedule_time DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$drills = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Drill Scheduling - OSAS</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container">
        <?php include 'sidebar.php'; ?>
        
        <main class="main-content">
            <div class="module-header">
                <h1>Drill Scheduling</h1>
                <?php if (hasAccess('drill_scheduling', 'manage')): ?>
                <div class="module-actions">
                    <button class="btn btn-primary" onclick="showModal('addDrillModal')">Schedule Drill</button>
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
                            <th>Date & Time</th>
                            <th>Location</th>
                            <th>Type</th>
                            <th>Status</th>
                            <th>Created By</th>
                            <?php if (hasAccess('drill_scheduling', 'manage')): ?>
                            <th>Actions</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($drills) > 0): ?>
                            <?php foreach ($drills as $drill): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($drill['title']); ?></strong>
                                        <?php if ($drill['description']): ?>
                                        <br><small><?php echo htmlspecialchars($drill['description']); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php echo date('M j, Y', strtotime($drill['schedule_date'])); ?><br>
                                        <small><?php echo date('g:i A', strtotime($drill['schedule_time'])); ?></small>
                                    </td>
                                    <td><?php echo htmlspecialchars($drill['location']); ?></td>
                                    <td><?php echo htmlspecialchars($drill['type']); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $drill['status']; ?>">
                                            <?php echo ucfirst($drill['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($drill['created_by_name']); ?></td>
                                    <?php if (hasAccess('drill_scheduling', 'manage')): ?>
                                    <td>
                                        <form method="POST" class="status-form">
                                            <input type="hidden" name="drill_id" value="<?php echo $drill['id']; ?>">
                                            <select name="status" onchange="this.form.submit()" class="status-select">
                                                <option value="scheduled" <?php echo $drill['status'] == 'scheduled' ? 'selected' : ''; ?>>Scheduled</option>
                                                <option value="completed" <?php echo $drill['status'] == 'completed' ? 'selected' : ''; ?>>Completed</option>
                                                <option value="cancelled" <?php echo $drill['status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                            </select>
                                            <input type="hidden" name="update_status" value="1">
                                        </form>
                                    </td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="<?php echo hasAccess('drill_scheduling', 'manage') ? '7' : '6'; ?>" style="text-align: center;">No drills scheduled.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
    
    <!-- Add Drill Modal -->
    <?php if (hasAccess('drill_scheduling', 'manage')): ?>
    <div id="addDrillModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="hideModal('addDrillModal')">&times;</span>
            <h2>Schedule New Drill</h2>
            <form method="POST">
                <div class="form-group">
                    <label>Title *</label>
                    <input type="text" name="title" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" class="form-control" rows="3"></textarea>
                </div>
                <div class="form-group">
                    <label>Date *</label>
                    <input type="date" name="schedule_date" class="form-control" required min="<?php echo date('Y-m-d'); ?>">
                </div>
                <div class="form-group">
                    <label>Time *</label>
                    <input type="time" name="schedule_time" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Location *</label>
                    <input type="text" name="location" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Drill Type *</label>
                    <select name="type" class="form-control" required>
                        <option value="">Select Type</option>
                        <option value="Fire Drill">Fire Drill</option>
                        <option value="Earthquake Drill">Earthquake Drill</option>
                        <option value="Lockdown Drill">Lockdown Drill</option>
                        <option value="Evacuation Drill">Evacuation Drill</option>
                        <option value="First Aid Drill">First Aid Drill</option>
                    </select>
                </div>
                <div class="form-group">
                    <button type="submit" name="add_drill" class="btn btn-primary">Schedule Drill</button>
                    <button type="button" class="btn btn-secondary" onclick="hideModal('addDrillModal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>
    
    <?php include '../includes/footer.php'; ?>
    <script src="../js/script.js"></script>
</body>
</html>