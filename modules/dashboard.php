<?php
include_once '../includes/config.php';
include_once '../includes/auth.php';
requireLogin();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - OSAS</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container">
        <?php include 'sidebar.php'; ?>
        
        <main class="main-content">
            <div class="dashboard-header">
                <h1>Welcome, <?php echo $_SESSION['full_name']; ?>!</h1>
                <p>Role: <?php echo ucfirst(str_replace('_', ' ', $_SESSION['user_role'])); ?></p>
            </div>
            
            <div class="dashboard-stats">
                <div class="stat-card">
                    <h3>Emergency Contacts</h3>
                    <p>
                        <?php
                        $sql = "SELECT COUNT(*) as count FROM emergency_contacts";
                        if ($_SESSION['user_role'] === 'teacher') {
                            $sql .= " WHERE user_id = :user_id";
                            $stmt = $pdo->prepare($sql);
                            $stmt->bindParam(':user_id', $_SESSION['id'], PDO::PARAM_INT);
                        } else {
                            $stmt = $pdo->prepare($sql);
                        }
                        $stmt->execute();
                        $result = $stmt->fetch(PDO::FETCH_ASSOC);
                        echo $result['count'];
                        ?>
                    </p>
                </div>
                
                <div class="stat-card">
                    <h3>Upcoming Drills</h3>
                    <p>
                        <?php
                        $sql = "SELECT COUNT(*) as count FROM drill_schedules WHERE schedule_date >= CURDATE() AND status = 'scheduled'";
                        $stmt = $pdo->prepare($sql);
                        $stmt->execute();
                        $result = $stmt->fetch(PDO::FETCH_ASSOC);
                        echo $result['count'];
                        ?>
                    </p>
                </div>
                
                <div class="stat-card">
                    <h3>Recent Incidents</h3>
                    <p>
                        <?php
                        $sql = "SELECT COUNT(*) as count FROM incidents WHERE incident_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
                        if ($_SESSION['user_role'] === 'teacher') {
                            $sql .= " AND reported_by = :user_id";
                            $stmt = $pdo->prepare($sql);
                            $stmt->bindParam(':user_id', $_SESSION['id'], PDO::PARAM_INT);
                        } else {
                            $stmt = $pdo->prepare($sql);
                        }
                        $stmt->execute();
                        $result = $stmt->fetch(PDO::FETCH_ASSOC);
                        echo $result['count'];
                        ?>
                    </p>
                </div>
                
                <div class="stat-card">
                    <h3>Pending Inspections</h3>
                    <p>
                        <?php
                        $sql = "SELECT COUNT(*) as count FROM safety_inspections WHERE status IN ('scheduled', 'in_progress')";
                        if ($_SESSION['user_role'] === 'teacher') {
                            $sql .= " AND inspector_id = :user_id";
                            $stmt = $pdo->prepare($sql);
                            $stmt->bindParam(':user_id', $_SESSION['id'], PDO::PARAM_INT);
                        } else {
                            $stmt = $pdo->prepare($sql);
                        }
                        $stmt->execute();
                        $result = $stmt->fetch(PDO::FETCH_ASSOC);
                        echo $result['count'];
                        ?>
                    </p>
                </div>
            </div>
            
            <div class="recent-activities">
                <h2>Recent Activities</h2>
                <div class="activity-list">
                    <!-- Recent activities would be displayed here -->
                    <p>No recent activities to display.</p>
                </div>
            </div>
        </main>
    </div>
    
    <?php include '../includes/footer.php'; ?>
    <script src="../js/script.js"></script>
</body>
</html>