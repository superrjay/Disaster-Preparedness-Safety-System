<?php
// Check if user is logged in
if (!isset($_SESSION)) {
    session_start();
}
?>

<header>
    <div class="header-container">
        <div class="header-left">
            <button class="burger-menu" id="burgerMenu">
                <span></span>
                <span></span>
                <span></span>
            </button>
            <h1>OSAS Dashboard</h1>
        </div>
        <div class="header-right">
            <span class="user-info">Welcome, <?php echo $_SESSION['full_name']; ?> (<?php echo ucfirst($_SESSION['user_role']); ?>)</span>
            <a href="../logout.php" class="logout-btn">Logout</a>
        </div>
    </div>
</header>