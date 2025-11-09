<?php
include_once '../includes/config.php';
include_once '../includes/auth.php';
requireLogin();

if (!hasAccess('compliance_reports')) {
    header("location: dashboard.php");
    exit;
}

// Handle form submissions
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['generate_report'])) {
        $title = trim($_POST['title']);
        $report_type = trim($_POST['report_type']);
        $description = trim($_POST['description']);
        $findings = trim($_POST['findings']);
        $recommendations = trim($_POST['recommendations']);
        
        $sql = "INSERT INTO compliance_reports (title, report_type, description, findings, recommendations, generated_by) 
                VALUES (:title, :report_type, :description, :findings, :recommendations, :generated_by)";
        
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':title', $title, PDO::PARAM_STR);
        $stmt->bindParam(':report_type', $report_type, PDO::PARAM_STR);
        $stmt->bindParam(':description', $description, PDO::PARAM_STR);
        $stmt->bindParam(':findings', $findings, PDO::PARAM_STR);
        $stmt->bindParam(':recommendations', $recommendations, PDO::PARAM_STR);
        $stmt->bindParam(':generated_by', $_SESSION['id'], PDO::PARAM_INT);
        
        if ($stmt->execute()) {
            $success_msg = "Compliance report generated successfully!";
        } else {
            $error_msg = "Error generating compliance report.";
        }
    }
    
    if (isset($_POST['delete_report'])) {
        $report_id = $_POST['report_id'];
        
        // Check if user has permission to delete this report
        $check_sql = "SELECT * FROM compliance_reports WHERE id = :id";
        $check_stmt = $pdo->prepare($check_sql);
        $check_stmt->bindParam(':id', $report_id, PDO::PARAM_INT);
        $check_stmt->execute();
        $report = $check_stmt->fetch();
        
        if ($report && ($_SESSION['user_role'] === 'admin' || $report['generated_by'] == $_SESSION['id'])) {
            $delete_sql = "DELETE FROM compliance_reports WHERE id = :id";
            $delete_stmt = $pdo->prepare($delete_sql);
            $delete_stmt->bindParam(':id', $report_id, PDO::PARAM_INT);
            
            if ($delete_stmt->execute()) {
                $success_msg = "Report deleted successfully!";
            } else {
                $error_msg = "Error deleting report.";
            }
        } else {
            $error_msg = "You don't have permission to delete this report.";
        }
    }
}

// Fetch compliance reports based on user role
if ($_SESSION['user_role'] === 'teacher') {
    $sql = "SELECT cr.* FROM compliance_reports cr WHERE cr.generated_by = :user_id ORDER BY cr.created_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':user_id', $_SESSION['id'], PDO::PARAM_INT);
} else {
    $sql = "SELECT cr.*, u.full_name as generated_by_name FROM compliance_reports cr 
            LEFT JOIN users u ON cr.generated_by = u.id 
            ORDER BY cr.created_at DESC";
    $stmt = $pdo->prepare($sql);
}
$stmt->execute();
$reports = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Compliance Reports - OSAS</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container">
        <?php include 'sidebar.php'; ?>
        
        <main class="main-content">
            <div class="module-header">
                <h1>Safety Compliance Reports</h1>
                <div class="module-actions">
                    <button class="btn btn-primary" onclick="showModal('generateReportModal')">Generate Report</button>
                    <button class="btn btn-secondary" onclick="exportReports()">Export All</button>
                </div>
            </div>
            
            <?php if (isset($success_msg)): ?>
                <div class="alert success"><?php echo $success_msg; ?></div>
            <?php endif; ?>
            
            <?php if (isset($error_msg)): ?>
                <div class="alert error"><?php echo $error_msg; ?></div>
            <?php endif; ?>
            
            <div class="reports-summary">
                <div class="summary-cards">
                    <div class="summary-card">
                        <h3>Total Reports</h3>
                        <p class="count"><?php echo count($reports); ?></p>
                    </div>
                    <div class="summary-card">
                        <h3>This Month</h3>
                        <p class="count">
                            <?php
                            $month_sql = "SELECT COUNT(*) as count FROM compliance_reports 
                                         WHERE MONTH(created_at) = MONTH(CURRENT_DATE()) 
                                         AND YEAR(created_at) = YEAR(CURRENT_DATE())";
                            if ($_SESSION['user_role'] === 'teacher') {
                                $month_sql .= " AND generated_by = :user_id";
                                $month_stmt = $pdo->prepare($month_sql);
                                $month_stmt->bindParam(':user_id', $_SESSION['id'], PDO::PARAM_INT);
                            } else {
                                $month_stmt = $pdo->prepare($month_sql);
                            }
                            $month_stmt->execute();
                            $month_count = $month_stmt->fetch(PDO::FETCH_ASSOC);
                            echo $month_count['count'];
                            ?>
                        </p>
                    </div>
                </div>
            </div>
            
            <div class="data-table">
                <table>
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Type</th>
                            <th>Description</th>
                            <th>Findings</th>
                            <th>Generated By</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($reports) > 0): ?>
                            <?php foreach ($reports as $report): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($report['title']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($report['report_type']); ?></td>
                                    <td>
                                        <?php if ($report['description']): ?>
                                            <?php echo strlen($report['description']) > 100 ? substr(htmlspecialchars($report['description']), 0, 100) . '...' : htmlspecialchars($report['description']); ?>
                                        <?php else: ?>
                                            <em>No description</em>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($report['findings']): ?>
                                            <?php echo strlen($report['findings']) > 100 ? substr(htmlspecialchars($report['findings']), 0, 100) . '...' : htmlspecialchars($report['findings']); ?>
                                        <?php else: ?>
                                            <em>No findings</em>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($report['generated_by_name'] ?? 'You'); ?></td>
                                    <td><?php echo date('M j, Y', strtotime($report['created_at'])); ?></td>
                                    <td>
                                        <button class="btn btn-primary" onclick="viewReport(<?php echo $report['id']; ?>)">View</button>
                                        <?php if ($_SESSION['user_role'] === 'admin' || $report['generated_by'] == $_SESSION['id']): ?>
                                            <form method="POST" style="display: inline;" onsubmit="return confirmAction('Are you sure you want to delete this report?')">
                                                <input type="hidden" name="report_id" value="<?php echo $report['id']; ?>">
                                                <button type="submit" name="delete_report" class="btn btn-secondary">Delete</button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" style="text-align: center;">No compliance reports generated yet.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
    
    <!-- Generate Report Modal -->
    <div id="generateReportModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="hideModal('generateReportModal')">&times;</span>
            <h2>Generate Compliance Report</h2>
            <form method="POST">
                <div class="form-group">
                    <label>Report Title *</label>
                    <input type="text" name="title" class="form-control" required placeholder="e.g., Monthly Safety Compliance Report">
                </div>
                <div class="form-group">
                    <label>Report Type *</label>
                    <select name="report_type" class="form-control" required>
                        <option value="">Select Report Type</option>
                        <option value="Monthly Compliance">Monthly Compliance</option>
                        <option value="Quarterly Audit">Quarterly Audit</option>
                        <option value="Annual Review">Annual Review</option>
                        <option value="Incident Analysis">Incident Analysis</option>
                        <option value="Drill Evaluation">Drill Evaluation</option>
                        <option value="Safety Inspection">Safety Inspection</option>
                        <option value="Risk Assessment">Risk Assessment</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" class="form-control" rows="3" placeholder="Brief description of the report"></textarea>
                </div>
                <div class="form-group">
                    <label>Findings *</label>
                    <textarea name="findings" class="form-control" rows="4" required placeholder="Detailed findings and observations"></textarea>
                </div>
                <div class="form-group">
                    <label>Recommendations</label>
                    <textarea name="recommendations" class="form-control" rows="4" placeholder="Recommended actions and improvements"></textarea>
                </div>
                <div class="form-group">
                    <button type="submit" name="generate_report" class="btn btn-primary">Generate Report</button>
                    <button type="button" class="btn btn-secondary" onclick="hideModal('generateReportModal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- View Report Modal -->
    <div id="viewReportModal" class="modal">
        <div class="modal-content" style="max-width: 800px;">
            <span class="close" onclick="hideModal('viewReportModal')">&times;</span>
            <h2>Compliance Report</h2>
            <div id="reportDetails">
                <!-- Report details will be loaded here -->
            </div>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
    <script src="../js/script.js"></script>
    <script>
    function viewReport(reportId) {
        // In a real implementation, this would fetch report details via AJAX
        // For demo purposes, we'll show a static message
        document.getElementById('reportDetails').innerHTML = `
            <div class="report-details">
                <p><strong>Report ID:</strong> ${reportId}</p>
                <p>In a complete implementation, this would show the full report details including title, type, description, findings, and recommendations.</p>
                <p>The system would also allow printing and exporting the report in various formats (PDF, Word, etc.).</p>
            </div>
        `;
        showModal('viewReportModal');
    }
    
    function exportReports() {
        if (confirm('This will export all compliance reports to a CSV file. Continue?')) {
            // In a real implementation, this would generate and download a CSV file
            alert('Export functionality would be implemented here. Reports would be downloaded as a CSV file.');
        }
    }
    </script>
</body>
</html>