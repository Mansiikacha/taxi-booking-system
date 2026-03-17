<!-- Sidebar -->
<div class="sidebar">
    <div class="sidebar-brand">
        <h4>Taxi<span>Book</span></h4>
    </div>
    
    <div class="nav-item">
        <a href="dashboard.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
            <i class="fas fa-th-large"></i>
            <span>Dashboard</span>
        </a>
    </div>
    
    <div class="nav-item">
        <a href="taxis.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'taxis.php' ? 'active' : ''; ?>">
            <i class="fas fa-taxi"></i>
            <span>Manage Taxis</span>
        </a>
    </div>
    
    <div class="nav-item">
        <a href="bookings.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'bookings.php' ? 'active' : ''; ?>">
            <i class="fas fa-calendar-check"></i>
            <span>Bookings</span>
        </a>
    </div>
    
    <div class="nav-item">
        <a href="users.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : ''; ?>">
            <i class="fas fa-users"></i>
            <span>Users</span>
        </a>
    </div>
    
    <div class="nav-item">
        <a href="manage-about.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'manage-about.php' ? 'active' : ''; ?>">
            <i class="fas fa-info-circle"></i>
            <span>About Page</span>
        </a>
    </div>
    
    <div class="nav-item">
        <a href="logout.php" class="nav-link logout">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
        </a>
    </div>
</div>

<!-- Main Content Area Start -->
<div class="main-content">
    <div class="top-navbar">
        <h5 class="page-title">
            <?php 
                $page = basename($_SERVER['PHP_SELF'], ".php");
                echo ucwords(str_replace("-", " ", $page));
            ?>
        </h5>
        
        <div class="user-info">
            <div class="user-details">
                <p class="user-name"><?php echo $_SESSION['admin_username']; ?></p>
                <p class="user-role">Administrator</p>
            </div>
            <div class="user-avatar">
                <?php echo strtoupper(substr($_SESSION['admin_username'], 0, 1)); ?>
            </div>
        </div>
    </div>
    
    <div class="content-wrapper">