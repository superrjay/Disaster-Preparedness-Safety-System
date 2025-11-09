<?php
include_once '../includes/config.php';
include_once '../includes/auth.php';
requireLogin();

if (!hasAccess('parent_notification')) {
    header("location: dashboard.php");
    exit;
}

// Handle form submissions
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['send_notification'])) {
        $title = trim($_POST['title']);
        $message = trim($_POST['message']);
        
        $sql = "INSERT INTO parent_notifications (title, message, sent_by) 
                VALUES (:title, :message, :sent_by)";
        
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':title', $title, PDO::PARAM_STR);
        $stmt->bindParam(':message', $message, PDO::PARAM_STR);
        $stmt->bindParam(':sent_by', $_SESSION['id'], PDO::PARAM_INT);
        
        if ($stmt->execute()) {
            $success_msg = "Notification sent successfully to all parents!";
            
            // In a real implementation, you would:
            // 1. Get parent email/phone numbers from database
            // 2. Send emails/SMS via your preferred service
            // 3. Log the sending process
        } else {
            $error_msg = "Error sending notification.";
        }
    }
}

// Fetch sent notifications
$sql = "SELECT pn.*, u.full_name as sent_by_name FROM parent_notifications pn 
        LEFT JOIN users u ON pn.sent_by = u.id 
        ORDER BY pn.sent_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Parent Notification - OSAS</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container">
        <?php include 'sidebar.php'; ?>
        
        <main class="main-content">
            <div class="module-header">
                <h1>Parent Notification System</h1>
                <div class="module-actions">
                    <button class="btn btn-primary" onclick="showModal('sendNotificationModal')">Send Notification</button>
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
                            <th>Message</th>
                            <th>Sent By</th>
                            <th>Date & Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($notifications) > 0): ?>
                            <?php foreach ($notifications as $notification): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($notification['title']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($notification['message']); ?></td>
                                    <td><?php echo htmlspecialchars($notification['sent_by_name']); ?></td>
                                    <td><?php echo date('M j, Y g:i A', strtotime($notification['sent_at'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" style="text-align: center;">No notifications sent yet.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
    
    <!-- Send Notification Modal -->
    <div id="sendNotificationModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="hideModal('sendNotificationModal')">&times;</span>
            <h2>Send Parent Notification</h2>
            <form method="POST">
                <div class="form-group">
                    <label>Title *</label>
                    <input type="text" name="title" class="form-control" required placeholder="Notification title">
                </div>
                <div class="form-group">
                    <label>Message *</label>
                    <textarea name="message" class="form-control" rows="6" required placeholder="Enter the notification message that will be sent to all parents..."></textarea>
                </div>
                <div class="notification-preview">
                    <h4>Preview:</h4>
                    <div class="preview-content">
                        <strong id="previewTitle">[Title will appear here]</strong>
                        <p id="previewMessage">[Message will appear here]</p>
                        <small>This message will be sent to all registered parents via email and/or SMS.</small>
                    </div>
                </div>
                <div class="form-group">
                    <button type="submit" name="send_notification" class="btn btn-primary">Send to All Parents</button>
                    <button type="button" class="btn btn-secondary" onclick="hideModal('sendNotificationModal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
    <script src="../js/script.js"></script>
    <script>
    // Live preview functionality
    document.addEventListener('DOMContentLoaded', function() {
        const titleInput = document.querySelector('input[name="title"]');
        const messageInput = document.querySelector('textarea[name="message"]');
        const previewTitle = document.getElementById('previewTitle');
        const previewMessage = document.getElementById('previewMessage');
        
        if (titleInput && messageInput) {
            titleInput.addEventListener('input', function() {
                previewTitle.textContent = this.value || '[Title will appear here]';
            });
            
            messageInput.addEventListener('input', function() {
                previewMessage.textContent = this.value || '[Message will appear here]';
            });
        }
    });
    </script>
</body>
</html>