<?php
include_once '../includes/config.php';
include_once '../includes/auth.php';
requireLogin();

if (!hasAccess('risk_assessment')) {
    header("location: dashboard.php");
    exit;
}

// Handle form submissions
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['submit_assessment'])) {
        $title = trim($_POST['title']);
        $description = trim($_POST['description']);
        $location = trim($_POST['location']);
        $risk_level = $_POST['risk_level'];
        $mitigation_plan = trim($_POST['mitigation_plan']);
        
        $sql = "INSERT INTO risk_assessments (title, description, location, risk_level, mitigation_plan, submitted_by) 
                VALUES (:title, :description, :location, :risk_level, :mitigation_plan, :submitted_by)";
        
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':title', $title, PDO::PARAM_STR);
        $stmt->bindParam(':description', $description, PDO::PARAM_STR);
        $stmt->bindParam(':location', $location, PDO::PARAM_STR);
        $stmt->bindParam(':risk_level', $risk_level, PDO::PARAM_STR);
        $stmt->bindParam(':mitigation_plan', $mitigation_plan, PDO::PARAM_STR);
        $stmt->bindParam(':submitted_by', $_SESSION['id'], PDO::PARAM_INT);
        
        if ($stmt->execute()) {
            $success_msg = "Risk assessment submitted successfully!";
        } else {
            $error_msg = "Error submitting risk assessment.";
        }
    }
    
    if (isset($_POST['update_status'])) {
        $assessment_id = $_POST['assessment_id'];
        $status = $_POST['status'];
        
        $sql = "UPDATE risk_assessments SET status = :status WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':status', $status, PDO::PARAM_STR);
        $stmt->bindParam(':id', $assessment_id, PDO::PARAM_INT);
        
        if ($stmt->execute()) {
            $success_msg = "Assessment status updated successfully!";
        } else {
            $error_msg = "Error updating assessment status.";
        }
    }
}

// Fetch risk assessments based on user role
if ($_SESSION['user_role'] === 'teacher') {
    $sql = "SELECT ra.* FROM risk_assessments ra WHERE ra.submitted_by = :user_id ORDER BY ra.created_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':user_id', $_SESSION['id'], PDO::PARAM_INT);
} else {
    $sql = "SELECT ra.*, u.full_name as submitted_by_name FROM risk_assessments ra 
            LEFT JOIN users u ON ra.submitted_by = u.id 
            ORDER BY ra.created_at DESC";
    $stmt = $pdo->prepare($sql);
}
$stmt->execute();
$assessments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Risk Assessment - OSAS</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container">
        <?php include 'sidebar.php'; ?>
        
        <main class="main-content">
            <div class="module-header">
                <h1>Risk Assessment</h1>
                <div class="module-actions">
                    <button class="btn btn-primary" onclick="showModal('submitAssessmentModal')">Submit Assessment</button>
                </div>
            </div>
            
            <?php if (isset($success_msg)): ?>
                <div class="alert success"><?php echo $success_msg; ?></div>
            <?php endif; ?>
            
            <?php if (isset($error_msg)): ?>
                <div class="alert error"><?php echo $error_msg; ?></div>
            <?php endif; ?>
            
            <div class="grid">
                <?php if (count($assessments) > 0): ?>
                    <?php foreach ($assessments as $assessment): ?>
                        <div class="card risk-card risk-<?php echo $assessment['risk_level']; ?>">
                            <div class="card-header">
                                <h3><?php echo htmlspecialchars($assessment['title']); ?></h3>
                                <span class="risk-level risk-<?php echo $assessment['risk_level']; ?>">
                                    <?php echo ucfirst($assessment['risk_level']); ?> Risk
                                </span>
                            </div>
                            <div class="card-body">
                                <p><strong>Location:</strong> <?php echo htmlspecialchars($assessment['location']); ?></p>
                                <p><strong>Description:</strong> <?php echo htmlspecialchars($assessment['description']); ?></p>
                                
                                <?php if ($assessment['mitigation_plan']): ?>
                                    <p><strong>Mitigation Plan:</strong> <?php echo htmlspecialchars($assessment['mitigation_plan']); ?></p>
                                <?php endif; ?>
                                
                                <div class="assessment-meta">
                                    <small><strong>Status:</strong> 
                                        <span class="status-badge status-<?php echo $assessment['status']; ?>">
                                            <?php echo ucfirst($assessment['status']); ?>
                                        </span>
                                    </small>
                                    <small><strong>Submitted by:</strong> <?php echo htmlspecialchars($assessment['submitted_by_name'] ?? 'You'); ?></small>
                                    <small><strong>Date:</strong> <?php echo date('M j, Y', strtotime($assessment['created_at'])); ?></small>
                                </div>
                            </div>
                            <div class="card-footer">
                                <?php if (hasAccess('risk_assessment', 'manage')): ?>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="assessment_id" value="<?php echo $assessment['id']; ?>">
                                    <select name="status" onchange="this.form.submit()" class="status-select">
                                        <option value="submitted" <?php echo $assessment['status'] == 'submitted' ? 'selected' : ''; ?>>Submitted</option>
                                        <option value="reviewed" <?php echo $assessment['status'] == 'reviewed' ? 'selected' : ''; ?>>Reviewed</option>
                                        <option value="addressed" <?php echo $assessment['status'] == 'addressed' ? 'selected' : ''; ?>>Addressed</option>
                                        <option value="closed" <?php echo $assessment['status'] == 'closed' ? 'selected' : ''; ?>>Closed</option>
                                    </select>
                                    <input type="hidden" name="update_status" value="1">
                                </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-data">
                        <p>No risk assessments submitted yet.</p>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <!-- Submit Assessment Modal -->
    <div id="submitAssessmentModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="hideModal('submitAssessmentModal')">&times;</span>
            <h2>Submit Risk Assessment</h2>
            <form method="POST">
                <div class="form-group">
                    <label>Title *</label>
                    <input type="text" name="title" class="form-control" required placeholder="Brief title of the risk">
                </div>
                <div class="form-group">
                    <label>Description *</label>
                    <textarea name="description" class="form-control" rows="4" required placeholder="Detailed description of the risk"></textarea>
                </div>
                <div class="form-group">
                    <label>Location *</label>
                    <input type="text" name="location" class="form-control" required placeholder="Where is this risk located?">
                </div>
                <div class="form-group">
                    <label>Risk Level *</label>
                    <select name="risk_level" class="form-control" required>
                        <option value="">Select Risk Level</option>
                        <option value="low">Low</option>
                        <option value="medium">Medium</option>
                        <option value="high">High</option>
                        <option value="critical">Critical</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Mitigation Plan</label>
                    <textarea name="mitigation_plan" class="form-control" rows="4" placeholder="Proposed actions to mitigate this risk"></textarea>
                </div>
                <div class="form-group">
                    <button type="submit" name="submit_assessment" class="btn btn-primary">Submit Assessment</button>
                    <button type="button" class="btn btn-secondary" onclick="hideModal('submitAssessmentModal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
    <script src="../js/script.js"></script>
</body>
</html>