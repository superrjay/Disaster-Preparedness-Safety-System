<?php
include_once '../includes/config.php';
include_once '../includes/auth.php';
requireLogin();

if (!hasAccess('evacuation_maps')) {
    header("location: dashboard.php");
    exit;
}

// Handle form submissions
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['add_map'])) {
        $title = trim($_POST['title']);
        $description = trim($_POST['description']);
        $location = trim($_POST['location']);
        
        // File upload handling
        $file_path = '';
        if (isset($_FILES['map_file']) && $_FILES['map_file']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../uploads/maps/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_extension = pathinfo($_FILES['map_file']['name'], PATHINFO_EXTENSION);
            $file_name = uniqid() . '_' . preg_replace('/[^a-zA-Z0-9]/', '_', $title) . '.' . $file_extension;
            $file_path = $upload_dir . $file_name;
            
            if (move_uploaded_file($_FILES['map_file']['tmp_name'], $file_path)) {
                $file_path = 'uploads/maps/' . $file_name;
            } else {
                $error_msg = "Error uploading file.";
            }
        }
        
        if (empty($error_msg)) {
            $sql = "INSERT INTO evacuation_maps (title, description, file_path, location, created_by) 
                    VALUES (:title, :description, :file_path, :location, :created_by)";
            
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(':title', $title, PDO::PARAM_STR);
            $stmt->bindParam(':description', $description, PDO::PARAM_STR);
            $stmt->bindParam(':file_path', $file_path, PDO::PARAM_STR);
            $stmt->bindParam(':location', $location, PDO::PARAM_STR);
            $stmt->bindParam(':created_by', $_SESSION['id'], PDO::PARAM_INT);
            
            if ($stmt->execute()) {
                $success_msg = "Evacuation map added successfully!";
            } else {
                $error_msg = "Error adding evacuation map.";
            }
        }
    }
    
    if (isset($_POST['delete_map'])) {
        $map_id = $_POST['map_id'];
        
        // Get file path before deletion
        $sql = "SELECT file_path FROM evacuation_maps WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':id', $map_id, PDO::PARAM_INT);
        $stmt->execute();
        $map = $stmt->fetch();
        
        if ($map) {
            // Delete file from server
            if ($map['file_path'] && file_exists('../' . $map['file_path'])) {
                unlink('../' . $map['file_path']);
            }
            
            // Delete from database
            $delete_sql = "DELETE FROM evacuation_maps WHERE id = :id";
            $delete_stmt = $pdo->prepare($delete_sql);
            $delete_stmt->bindParam(':id', $map_id, PDO::PARAM_INT);
            
            if ($delete_stmt->execute()) {
                $success_msg = "Evacuation map deleted successfully!";
            } else {
                $error_msg = "Error deleting evacuation map.";
            }
        }
    }
}

// Fetch evacuation maps
$sql = "SELECT em.*, u.full_name as created_by_name FROM evacuation_maps em 
        LEFT JOIN users u ON em.created_by = u.id 
        ORDER BY em.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$maps = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Evacuation Maps - OSAS</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container">
        <?php include 'sidebar.php'; ?>
        
        <main class="main-content">
            <div class="module-header">
                <h1>Evacuation Maps & Plans</h1>
                <?php if (hasAccess('evacuation_maps', 'manage')): ?>
                <div class="module-actions">
                    <button class="btn btn-primary" onclick="showModal('addMapModal')">Add Map</button>
                </div>
                <?php endif; ?>
            </div>
            
            <?php if (isset($success_msg)): ?>
                <div class="alert success"><?php echo $success_msg; ?></div>
            <?php endif; ?>
            
            <?php if (isset($error_msg)): ?>
                <div class="alert error"><?php echo $error_msg; ?></div>
            <?php endif; ?>
            
            <div class="grid">
                <?php if (count($maps) > 0): ?>
                    <?php foreach ($maps as $map): ?>
                        <div class="card">
                            <h3><?php echo htmlspecialchars($map['title']); ?></h3>
                            <p><strong>Location:</strong> <?php echo htmlspecialchars($map['location']); ?></p>
                            <p><?php echo htmlspecialchars($map['description']); ?></p>
                            
                            <?php if ($map['file_path']): ?>
                                <div class="map-preview">
                                    <?php 
                                    $file_extension = pathinfo($map['file_path'], PATHINFO_EXTENSION);
                                    if (in_array(strtolower($file_extension), ['jpg', 'jpeg', 'png', 'gif'])): 
                                    ?>
                                        <img src="../<?php echo $map['file_path']; ?>" alt="<?php echo htmlspecialchars($map['title']); ?>" style="max-width: 100%; height: auto; border: 1px solid #ddd; border-radius: 4px;">
                                    <?php else: ?>
                                        <div class="file-download">
                                            <a href="../<?php echo $map['file_path']; ?>" download class="btn btn-primary">Download Map</a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="card-footer">
                                <small>Created by: <?php echo htmlspecialchars($map['created_by_name']); ?></small>
                                <small>Date: <?php echo date('M j, Y', strtotime($map['created_at'])); ?></small>
                                
                                <?php if (hasAccess('evacuation_maps', 'manage')): ?>
                                <form method="POST" style="margin-top: 10px;" onsubmit="return confirmAction('Are you sure you want to delete this map?')">
                                    <input type="hidden" name="map_id" value="<?php echo $map['id']; ?>">
                                    <button type="submit" name="delete_map" class="btn btn-secondary">Delete</button>
                                </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-data">
                        <p>No evacuation maps available.</p>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <!-- Add Map Modal -->
    <?php if (hasAccess('evacuation_maps', 'manage')): ?>
    <div id="addMapModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="hideModal('addMapModal')">&times;</span>
            <h2>Add Evacuation Map</h2>
            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label>Title *</label>
                    <input type="text" name="title" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" class="form-control" rows="3"></textarea>
                </div>
                <div class="form-group">
                    <label>Location *</label>
                    <input type="text" name="location" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Map File *</label>
                    <input type="file" name="map_file" class="form-control" accept=".jpg,.jpeg,.png,.gif,.pdf,.doc,.docx" required>
                    <small>Accepted formats: JPG, PNG, GIF, PDF, DOC (Max: 10MB)</small>
                </div>
                <div class="form-group">
                    <button type="submit" name="add_map" class="btn btn-primary">Add Map</button>
                    <button type="button" class="btn btn-secondary" onclick="hideModal('addMapModal')">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>
    
    <?php include '../includes/footer.php'; ?>
    <script src="../js/script.js"></script>
</body>
</html>