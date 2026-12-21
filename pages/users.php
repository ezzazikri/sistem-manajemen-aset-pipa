<?php
$page_title = "Manajemen Pengguna";
require_once '../config/config.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

checkLogin();
checkRole('admin');

$message = '';
$error = '';
$current_tab = $_GET['tab'] ?? 'users';

// Handle user actions
// PERBAIKAN: Tambahkan validasi isset() untuk mencegah undefined array key
if (($_POST['action'] ?? '') == 'add_user') {
    try {
        // PERBAIKAN: Validasi field sebelum digunakan
        if (!isset($_POST['username']) || !isset($_POST['password']) || 
            !isset($_POST['nama_lengkap']) || !isset($_POST['email']) || !isset($_POST['role'])) {
            throw new Exception("Semua field wajib harus diisi.");
        }
        
        $username = trim($_POST['username']);
        $password = md5($_POST['password']);
        $nama_lengkap = trim($_POST['nama_lengkap']);
        $email = trim($_POST['email']);
        $role = $_POST['role'];
        $wilayah_kerja = trim($_POST['wilayah_kerja'] ?? '');

        // Validasi field tidak kosong
        if (empty($username) || empty($nama_lengkap) || empty($email) || empty($role)) {
            throw new Exception("Username, nama lengkap, email, dan role wajib diisi.");
        }

        // Check if username exists
        $check = $pdo->prepare("SELECT id_user FROM users WHERE username = ? OR email = ?");
        $check->execute([$username, $email]);
        if ($check->fetch()) {
            throw new Exception("Username atau email sudah digunakan!");
        }

        $stmt = $pdo->prepare("
            INSERT INTO users (username, password, nama_lengkap, email, role, wilayah_kerja)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        
        if ($stmt->execute([$username, $password, $nama_lengkap, $email, $role, $wilayah_kerja])) {
            $message = "Pengguna berhasil ditambahkan!";
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// PERBAIKAN: Update Status dengan validasi
if (($_POST['action'] ?? '') == 'update_status') {
    try {
        if (!isset($_POST['user_id']) || !isset($_POST['status'])) {
            throw new Exception("Data tidak lengkap.");
        }
        
        $user_id = (int)$_POST['user_id'];
        $status = $_POST['status'];
        $type = $_POST['type'] ?? 'user';
        
        if ($type == 'user') {
            $stmt = $pdo->prepare("UPDATE users SET status = ? WHERE id_user = ?");
            $stmt->execute([$status, $user_id]);
            $message = "Status pengguna berhasil diupdate!";
        } elseif ($type == 'customer') {
            $stmt = $pdo->prepare("UPDATE customers SET status = ? WHERE id_customer = ?");
            $stmt->execute([$status, $user_id]);
            $message = "Status pelanggan berhasil diupdate!";
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// PERBAIKAN: Reset Password dengan validasi
if (($_POST['action'] ?? '') == 'reset_password') {
    try {
        if (!isset($_POST['user_id']) || !isset($_POST['new_password'])) {
            throw new Exception("Data tidak lengkap.");
        }
        
        $new_password_raw = $_POST['new_password'];
        
        // Validasi password tidak kosong
        if (empty($new_password_raw)) {
            throw new Exception("Password baru wajib diisi.");
        }
        
        $user_id = (int)$_POST['user_id'];
        $new_password = md5($new_password_raw);
        $type = $_POST['type'] ?? 'user';
        
        if ($type == 'user') {
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id_user = ?");
            $stmt->execute([$new_password, $user_id]);
            $message = "Password pengguna berhasil direset!";
        } elseif ($type == 'customer') {
            $stmt = $pdo->prepare("UPDATE customers SET password = ? WHERE id_customer = ?");
            $stmt->execute([$new_password, $user_id]);
            $message = "Password pelanggan berhasil direset!";
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// PERBAIKAN: Delete User dengan handling foreign key constraint
if (($_POST['action'] ?? '') == 'delete_user') {
    try {
        if (!isset($_POST['user_id'])) {
            throw new Exception("ID pengguna tidak valid.");
        }
        
        $user_id = (int)$_POST['user_id'];
        $type = $_POST['type'] ?? 'user';
        
        if ($type == 'user') {
            // Cek apakah user bukan admin utama
            $check = $pdo->prepare("SELECT username FROM users WHERE id_user = ?");
            $check->execute([$user_id]);
            $user_check = $check->fetch();
            
            if ($user_check && $user_check['username'] == 'admin') {
                throw new Exception("User admin utama tidak dapat dihapus!");
            }
            
            // PERBAIKAN: Update foreign key references ke NULL sebelum delete
            // Update leak_reports assigned_teknisi
            $stmt = $pdo->prepare("UPDATE leak_reports SET assigned_teknisi = NULL WHERE assigned_teknisi = ?");
            $stmt->execute([$user_id]);
            
            // Update maintenance_history assigned_teknisi_id
            $stmt = $pdo->prepare("UPDATE maintenance_history SET assigned_teknisi_id = NULL WHERE assigned_teknisi_id = ?");
            $stmt->execute([$user_id]);
            
            // Update assets user_input (opsional - set ke NULL atau user admin)
            $stmt = $pdo->prepare("UPDATE assets SET user_input = NULL WHERE user_input = ?");
            $stmt->execute([$user_id]);
            
            // Update maintenance_history user_input
            $stmt = $pdo->prepare("UPDATE maintenance_history SET user_input = NULL WHERE user_input = ?");
            $stmt->execute([$user_id]);
            
            // Update maintenance_workflow assigned_teknisi
            $stmt = $pdo->prepare("UPDATE maintenance_workflow SET assigned_teknisi = NULL WHERE assigned_teknisi = ?");
            $stmt->execute([$user_id]);
            
            // Update maintenance_workflow updated_by
            $stmt = $pdo->prepare("UPDATE maintenance_workflow SET updated_by = NULL WHERE updated_by = ?");
            $stmt->execute([$user_id]);
            
            // Update report_status_history admin_id
            $stmt = $pdo->prepare("UPDATE report_status_history SET admin_id = NULL WHERE admin_id = ?");
            $stmt->execute([$user_id]);
            
            // Sekarang hapus user
            $stmt = $pdo->prepare("DELETE FROM users WHERE id_user = ? AND username != 'admin'");
            $stmt->execute([$user_id]);
            
            if ($stmt->rowCount() > 0) {
                $message = "Pengguna berhasil dihapus!";
            } else {
                throw new Exception("Gagal menghapus pengguna atau pengguna tidak ditemukan.");
            }
            
        } elseif ($type == 'customer') {
            // Update leak_reports customer reference ke NULL
            $stmt = $pdo->prepare("UPDATE leak_reports SET id_customer = NULL WHERE id_customer = ?");
            $stmt->execute([$user_id]);
            
            $stmt = $pdo->prepare("DELETE FROM customers WHERE id_customer = ?");
            $stmt->execute([$user_id]);
            
            if ($stmt->rowCount() > 0) {
                $message = "Pelanggan berhasil dihapus!";
            } else {
                throw new Exception("Gagal menghapus pelanggan atau pelanggan tidak ditemukan.");
            }
        }
        
    } catch (PDOException $e) {
        // Handle database error dengan pesan yang lebih user-friendly
        if (strpos($e->getMessage(), 'foreign key constraint') !== false) {
            $error = "Pengguna tidak dapat dihapus karena masih memiliki data terkait di sistem. Silakan nonaktifkan pengguna saja.";
        } else {
            $error = "Database error: " . $e->getMessage();
        }
        error_log("Delete user error: " . $e->getMessage());
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Get users list
$users = $pdo->query("
    SELECT u.*, 
           (SELECT COUNT(*) FROM assets WHERE user_input = u.id_user) as total_assets,
           (SELECT COUNT(*) FROM maintenance_history WHERE user_input = u.id_user) as total_maintenance
    FROM users u 
    ORDER BY u.created_at DESC
")->fetchAll();

// Get customers list
$customers = $pdo->query("
    SELECT c.*,
           (SELECT COUNT(*) FROM leak_reports WHERE id_customer = c.id_customer) as total_laporan
    FROM customers c 
    ORDER BY c.created_at DESC
")->fetchAll();

include '../includes/header.php';
include '../includes/navbar.php';
?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="fas fa-users"></i> Manajemen Pengguna & Pelanggan</h2>
        <div>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
                <i class="fas fa-plus"></i> Tambah Pengguna
            </button>
        </div>
    </div>

    <?php if($message): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fas fa-check-circle"></i> <?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if($error): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Navigation Tabs -->
    <ul class="nav nav-tabs mb-4">
        <li class="nav-item">
            <a class="nav-link <?php echo $current_tab == 'users' ? 'active' : ''; ?>" 
               href="?tab=users">Pengguna Sistem</a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?php echo $current_tab == 'customers' ? 'active' : ''; ?>" 
               href="?tab=customers">Pelanggan</a>
        </li>
    </ul>

    <!-- Statistics -->
    <div class="row mb-4">
        <?php if($current_tab == 'users'): ?>
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body text-center">
                    <h3><?php echo count($users); ?></h3>
                    <p class="mb-0">Total Pengguna</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body text-center">
                    <h3><?php echo count(array_filter($users, fn($u) => ($u['status'] ?? '') == 'aktif')); ?></h3>
                    <p class="mb-0">Pengguna Aktif</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-white">
                <div class="card-body text-center">
                    <h3><?php echo count(array_filter($users, fn($u) => ($u['role'] ?? '') == 'admin')); ?></h3>
                    <p class="mb-0">Administrator</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body text-center">
                    <h3><?php echo count(array_filter($users, fn($u) => ($u['role'] ?? '') == 'teknisi')); ?></h3>
                    <p class="mb-0">Teknisi</p>
                </div>
            </div>
        </div>
        <?php else: ?>
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body text-center">
                    <h3><?php echo count($customers); ?></h3>
                    <p class="mb-0">Total Pelanggan</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body text-center">
                    <h3><?php echo count(array_filter($customers, fn($c) => ($c['status'] ?? '') == 'aktif')); ?></h3>
                    <p class="mb-0">Pelanggan Aktif</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-white">
                <div class="card-body text-center">
                    <h3><?php echo count(array_filter($customers, fn($c) => ($c['status'] ?? '') == 'nonaktif')); ?></h3>
                    <p class="mb-0">Pelanggan Nonaktif</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body text-center">
                    <h3><?php echo array_sum(array_column($customers, 'total_laporan')); ?></h3>
                    <p class="mb-0">Total Laporan</p>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Content based on tab -->
    <?php if($current_tab == 'users'): ?>
    <!-- Users Table -->
    <div class="card">
        <div class="card-header">
            <h5><i class="fas fa-list"></i> Daftar Pengguna Sistem</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead class="bg-primary text-white">
                        <tr>
                            <th>Username</th>
                            <th>Nama Lengkap</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Wilayah Kerja</th>
                            <th>Status</th>
                            <th>Aktivitas</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($users as $user): ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($user['username'] ?? ''); ?></strong>
                                <br><small class="text-muted">
                                    Bergabung: <?php echo isset($user['created_at']) ? date('d/m/Y', strtotime($user['created_at'])) : '-'; ?>
                                </small>
                            </td>
                            <td><?php echo htmlspecialchars($user['nama_lengkap'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($user['email'] ?? ''); ?></td>
                            <td>
                                <span class="badge bg-<?php 
                                    $role = $user['role'] ?? '';
                                    echo $role == 'admin' ? 'danger' : 
                                         ($role == 'supervisor' ? 'warning' : 'info'); 
                                ?>">
                                    <?php echo ucfirst($user['role'] ?? '-'); ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($user['wilayah_kerja'] ?? '') ?: '-'; ?></td>
                            <td>
                                <span class="badge bg-<?php echo ($user['status'] ?? '') == 'aktif' ? 'success' : 'secondary'; ?>">
                                    <?php echo ucfirst($user['status'] ?? 'tidak diketahui'); ?>
                                </span>
                            </td>
                            <td>
                                <small>
                                    Aset: <span class="badge bg-primary"><?php echo $user['total_assets'] ?? 0; ?></span><br>
                                    Maintenance: <span class="badge bg-success"><?php echo $user['total_maintenance'] ?? 0; ?></span><br>
                                    Login terakhir: <?php echo isset($user['last_login']) && $user['last_login'] ? date('d/m/Y H:i', strtotime($user['last_login'])) : 'Belum login'; ?>
                                </small>
                            </td>
                            <td>
                                <div class="btn-group-vertical btn-group-sm">
                                    <?php if(($user['status'] ?? '') == 'aktif'): ?>
                                    <button onclick="updateStatus(<?php echo $user['id_user']; ?>, 'nonaktif', 'user')" 
                                            class="btn btn-warning btn-sm">
                                        <i class="fas fa-pause"></i> Nonaktifkan
                                    </button>
                                    <?php else: ?>
                                    <button onclick="updateStatus(<?php echo $user['id_user']; ?>, 'aktif', 'user')" 
                                            class="btn btn-success btn-sm">
                                        <i class="fas fa-play"></i> Aktifkan
                                    </button>
                                    <?php endif; ?>
                                    
                                    <button onclick="showResetPasswordModal(<?php echo $user['id_user']; ?>, 'user')" 
                                            class="btn btn-info btn-sm">
                                        <i class="fas fa-key"></i> Reset Password
                                    </button>
                                    
                                    <?php if(($user['username'] ?? '') != 'admin'): ?>
                                    <button onclick="deleteUser(<?php echo $user['id_user']; ?>, 'user')" 
                                            class="btn btn-danger btn-sm">
                                        <i class="fas fa-trash"></i> Hapus
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php else: ?>
    <!-- Customers Table -->
    <div class="card">
        <div class="card-header">
            <h5><i class="fas fa-users"></i> Daftar Pelanggan</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead class="bg-primary text-white">
                        <tr>
                            <th>Nomor Pelanggan</th>
                            <th>Nama Lengkap</th>
                            <th>Email</th>
                            <th>No. Telepon</th>
                            <th>Wilayah</th>
                            <th>Status</th>
                            <th>Aktivitas</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($customers as $customer): ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($customer['nomor_pelanggan'] ?? ''); ?></strong>
                                <br><small class="text-muted">
                                    Bergabung: <?php echo isset($customer['created_at']) ? date('d/m/Y', strtotime($customer['created_at'])) : '-'; ?>
                                </small>
                            </td>
                            <td><?php echo htmlspecialchars($customer['nama_lengkap'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($customer['email'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($customer['no_telepon'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($customer['wilayah'] ?? ''); ?></td>
                            <td>
                                <span class="badge bg-<?php echo ($customer['status'] ?? '') == 'aktif' ? 'success' : 'secondary'; ?>">
                                    <?php echo ucfirst($customer['status'] ?? 'tidak diketahui'); ?>
                                </span>
                            </td>
                            <td>
                                <small>
                                    Laporan: <span class="badge bg-primary"><?php echo $customer['total_laporan'] ?? 0; ?></span><br>
                                    Login terakhir: <?php echo isset($customer['last_login']) && $customer['last_login'] ? date('d/m/Y H:i', strtotime($customer['last_login'])) : 'Belum login'; ?>
                                </small>
                            </td>
                            <td>
                                <div class="btn-group-vertical btn-group-sm">
                                    <?php if(($customer['status'] ?? '') == 'aktif'): ?>
                                    <button onclick="updateStatus(<?php echo $customer['id_customer']; ?>, 'nonaktif', 'customer')" 
                                            class="btn btn-warning btn-sm">
                                        <i class="fas fa-pause"></i> Nonaktifkan
                                    </button>
                                    <?php else: ?>
                                    <button onclick="updateStatus(<?php echo $customer['id_customer']; ?>, 'aktif', 'customer')" 
                                            class="btn btn-success btn-sm">
                                        <i class="fas fa-play"></i> Aktifkan
                                    </button>
                                    <?php endif; ?>
                                    
                                    <button onclick="showResetPasswordModal(<?php echo $customer['id_customer']; ?>, 'customer')" 
                                            class="btn btn-info btn-sm">
                                        <i class="fas fa-key"></i> Reset Password
                                    </button>
                                    
                                    <button onclick="deleteUser(<?php echo $customer['id_customer']; ?>, 'customer')" 
                                            class="btn btn-danger btn-sm">
                                        <i class="fas fa-trash"></i> Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Add User Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Tambah Pengguna Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add_user">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Username *</label>
                        <input type="text" name="username" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password *</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nama Lengkap *</label>
                        <input type="text" name="nama_lengkap" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email *</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Role *</label>
                        <select name="role" class="form-select" required>
                            <option value="">Pilih Role</option>
                            <option value="admin">Administrator</option>
                            <option value="supervisor">Supervisor</option>
                            <option value="teknisi">Teknisi</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Wilayah Kerja</label>
                        <input type="text" name="wilayah_kerja" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Reset Password Modal -->
<div class="modal fade" id="resetPasswordModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Reset Password</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="resetPasswordForm" onsubmit="return validateResetPassword()">
                <input type="hidden" name="action" value="reset_password">
                <input type="hidden" name="user_id" id="reset_user_id">
                <input type="hidden" name="type" id="reset_type">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Password Baru *</label>
                        <input type="password" name="new_password" id="new_password" class="form-control" required minlength="4">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Konfirmasi Password Baru *</label>
                        <input type="password" name="confirm_password" id="confirm_password" class="form-control" required minlength="4">
                    </div>
                    <div id="password_error" class="alert alert-danger d-none"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Reset Password</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function updateStatus(userId, status, type) {
    if (confirm('Apakah Anda yakin ingin mengubah status ' + (type === 'user' ? 'pengguna' : 'pelanggan') + ' ini?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="update_status">
            <input type="hidden" name="user_id" value="${userId}">
            <input type="hidden" name="status" value="${status}">
            <input type="hidden" name="type" value="${type}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

function showResetPasswordModal(userId, type) {
    document.getElementById('reset_user_id').value = userId;
    document.getElementById('reset_type').value = type;
    document.getElementById('new_password').value = '';
    document.getElementById('confirm_password').value = '';
    document.getElementById('password_error').classList.add('d-none');
    const modal = new bootstrap.Modal(document.getElementById('resetPasswordModal'));
    modal.show();
}

function validateResetPassword() {
    const newPassword = document.getElementById('new_password').value;
    const confirmPassword = document.getElementById('confirm_password').value;
    const errorDiv = document.getElementById('password_error');
    
    if (newPassword.length < 4) {
        errorDiv.textContent = 'Password minimal 4 karakter!';
        errorDiv.classList.remove('d-none');
        return false;
    }
    
    if (newPassword !== confirmPassword) {
        errorDiv.textContent = 'Password dan konfirmasi password tidak sama!';
        errorDiv.classList.remove('d-none');
        return false;
    }
    
    return true;
}

function deleteUser(userId, type) {
    const confirmMessage = type === 'user' 
        ? 'Apakah Anda yakin ingin menghapus pengguna ini?\n\nSemua referensi ke pengguna ini di sistem akan dihapus.\nData tidak dapat dikembalikan!'
        : 'Apakah Anda yakin ingin menghapus pelanggan ini?\n\nData tidak dapat dikembalikan!';
    
    if (confirm(confirmMessage)) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="delete_user">
            <input type="hidden" name="user_id" value="${userId}">
            <input type="hidden" name="type" value="${type}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}
</script>

<?php include '../includes/footer.php'; ?>