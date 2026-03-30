<div class="sidebar">
    <div class="sidebar-header">
        <a href="index.php" class="sidebar-brand">Classic Events</a>
    </div>
    <ul class="sidebar-menu">
        <li>
            <a href="dashboard_overview.php"
                class="sidebar-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard_overview.php' ? 'active' : ''; ?>">
                <i class="fa fa-tachometer"></i>
                <span>Dashboard</span>
            </a>
        </li>
        <li>
            <a href="view_order_enhanced.php"
                class="sidebar-link <?php echo basename($_SERVER['PHP_SELF']) == 'view_order_enhanced.php' ? 'active' : ''; ?>">
                <i class="fa fa-list-alt"></i>
                <span>Bookings</span>
            </a>
        </li>
        <li>
            <a href="manage_venues.php"
                class="sidebar-link <?php echo basename($_SERVER['PHP_SELF']) == 'manage_venues.php' ? 'active' : ''; ?>">
                <i class="fa fa-building"></i>
                <span>Venues</span>
            </a>
        </li>
        <li>
            <a href="manage_packages.php"
                class="sidebar-link <?php echo basename($_SERVER['PHP_SELF']) == 'manage_packages.php' ? 'active' : ''; ?>">
                <i class="fa fa-gift"></i>
                <span>Packages</span>
            </a>
        </li>
        <li>
            <a href="logout.php" class="sidebar-link">
                <i class="fa fa-sign-out"></i>
                <span>Logout</span>
            </a>
        </li>
    </ul>
</div>