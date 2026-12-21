<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm fixed-top">

    <div class="container">
        <a class="navbar-brand" href="../index.php">
            <i class="fas fa-water text-primary"></i> 
            <span class="fw-bold text-primary">PDAM Asset Management</span>
        </a>
        
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <?php if(isset($_SESSION['user_role']) && $_SESSION['user_role'] == 'admin'): ?>
                <li class="nav-item">
                    <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>" 
                       href="../pages/dashboard.php">
                        <i class="fas fa-tachometer-alt me-1"></i> Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'asset-list.php' ? 'active' : ''; ?>" 
                       href="../pages/asset-list.php">
                        <i class="fas fa-list me-1"></i> Data Aset
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'qr-scanner.php' ? 'active' : ''; ?>" 
                       href="../pages/qr-scanner.php">
                        <i class="fas fa-qrcode me-1"></i> Scan QR
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'maintenance.php' ? 'active' : ''; ?>" 
                       href="../pages/maintenance.php">
                        <i class="fas fa-tools me-1"></i> Maintenance
                    </a>
                </li>
                <!-- <li class="nav-item">
                    <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'active' : ''; ?>" 
                       href="../pages/reports.php">
                        <i class="fas fa-chart-bar me-1"></i> Laporan
                    </a>
                </li> -->
                <li class="nav-item">
                    <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'leak-reports.php' ? 'active' : ''; ?>" 
                       href="../pages/leak-reports.php">
                        <i class="fas fa-exclamation-triangle me-1"></i> Laporan Customer
                    </a>
                </li>
                
                <li class="nav-item">
                    <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : ''; ?>" 
                       href="../pages/users.php">
                        <i class="fas fa-users me-1"></i> Pengguna
                    </a>
                </li>
                <?php endif; ?>
                <?php if(isset($_SESSION['user_role']) && $_SESSION['user_role'] == 'teknisi'): ?>
                <li class="nav-item">
                    <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'qr-scanner.php' ? 'active' : ''; ?>" 
                       href="../pages/qr-scanner.php">
                        <i class="fas fa-qrcode me-1"></i> Scan QR
                    </a>
                </li>
                <?php endif; ?>
            </ul>
            
            <ul class="navbar-nav">
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle user-dropdown" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <div class="user-avatar">
                            <i class="fas fa-user-circle"></i>
                        </div>
                        <span class="user-name"><?php echo $_SESSION['nama_lengkap'] ?? 'User'; ?></span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li>
                            <a class="dropdown-item" href="../pages/profile.php">
                                <i class="fas fa-user me-2"></i> Profile
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item text-danger" href="../logout.php">
                                <i class="fas fa-sign-out-alt me-2"></i> Logout
                            </a>
                        </li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>
                    