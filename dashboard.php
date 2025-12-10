<?php
session_start();
require_once 'config.php';

// Cek apakah user adalah admin
checkSession();
if (!isAdmin()) {
    header('Location: up.php');
    exit;
}

$conn = getDBConnection();
$message = '';

// Proses tambah user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add') {
        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';
        $nama_lengkap = $_POST['nama_lengkap'] ?? '';
        $alamat = $_POST['alamat'] ?? '';
        $nomor_hp = $_POST['nomor_hp'] ?? '';
        $role = $_POST['role'] ?? 'user';
        
        if (!empty($username) && !empty($password)) {
            $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $message = '<div class="alert error">Username sudah digunakan!</div>';
            } else {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("INSERT INTO users (username, password, role, nama_lengkap, alamat, nomor_hp) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("ssssss", $username, $hashedPassword, $role, $nama_lengkap, $alamat, $nomor_hp);
                
                if ($stmt->execute()) {
                    $message = '<div class="alert success">User berhasil ditambahkan!</div>';
                } else {
                    $message = '<div class="alert error">Gagal menambahkan user!</div>';
                }
            }
            $stmt->close();
        }
    }
    
    // Proses edit user
    if ($_POST['action'] === 'edit') {
        $user_id = (int)$_POST['user_id'];
        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';
        $nama_lengkap = $_POST['nama_lengkap'] ?? '';
        $alamat = $_POST['alamat'] ?? '';
        $nomor_hp = $_POST['nomor_hp'] ?? '';
        $role = $_POST['role'] ?? 'user';
        
        if (!empty($username)) {
            $stmt = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
            $stmt->bind_param("si", $username, $user_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $message = '<div class="alert error">Username sudah digunakan!</div>';
            } else {
                if (!empty($password)) {
                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare("UPDATE users SET username = ?, password = ?, role = ?, nama_lengkap = ?, alamat = ?, nomor_hp = ? WHERE id = ?");
                    $stmt->bind_param("ssssssi", $username, $hashedPassword, $role, $nama_lengkap, $alamat, $nomor_hp, $user_id);
                } else {
                    $stmt = $conn->prepare("UPDATE users SET username = ?, role = ?, nama_lengkap = ?, alamat = ?, nomor_hp = ? WHERE id = ?");
                    $stmt->bind_param("sssssi", $username, $role, $nama_lengkap, $alamat, $nomor_hp, $user_id);
                }
                
                if ($stmt->execute()) {
                    $message = '<div class="alert success">User berhasil diupdate!</div>';
                } else {
                    $message = '<div class="alert error">Gagal mengupdate user!</div>';
                }
            }
            $stmt->close();
        }
    }
    
    // Proses hapus user
    if ($_POST['action'] === 'delete') {
        $user_id = (int)$_POST['user_id'];
        
        $stmt = $conn->prepare("SELECT file_path FROM files WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($file = $result->fetch_assoc()) {
            if (file_exists($file['file_path'])) {
                unlink($file['file_path']);
            }
        }
        $stmt->close();
        
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        
        if ($stmt->execute()) {
            $message = '<div class="alert success">User berhasil dihapus!</div>';
        } else {
            $message = '<div class="alert error">Gagal menghapus user!</div>';
        }
        $stmt->close();
    }
}

// Statistik
$totalUsers = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'user'")->fetch_assoc()['count'];
$totalFiles = $conn->query("SELECT COUNT(*) as count FROM files")->fetch_assoc()['count'];
$totalSize = $conn->query("SELECT SUM(file_size) as total FROM files")->fetch_assoc()['total'] ?? 0;

// Data user dengan jumlah file
$usersQuery = "SELECT u.id, u.username, u.nama_lengkap, u.alamat, u.nomor_hp, u.role, u.created_at,
                      COUNT(f.id) as file_count, 
                      COALESCE(SUM(f.file_size), 0) as total_size
               FROM users u
               LEFT JOIN files f ON u.id = f.user_id
               WHERE u.role = 'user'
               GROUP BY u.id
               ORDER BY u.created_at DESC";
$usersResult = $conn->query($usersQuery);

// File terbaru
$recentFilesQuery = "SELECT f.*, u.username 
                     FROM files f 
                     JOIN users u ON f.user_id = u.id 
                     ORDER BY f.uploaded_at DESC 
                     LIMIT 10";
$recentFilesResult = $conn->query($recentFilesQuery);

// Fungsi format ukuran
function formatSize($bytes) {
    $units = ['B', 'KB', 'MB', 'GB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= (1 << (10 * $pow));
    return round($bytes, 2) . ' ' . $units[$pow];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Kelompok 3</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .header {
            background: white;
            border-radius: 10px;
            padding: 15px 30px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .header h1 {
            color: #333;
            font-size: 24px;
        }
        
        .header-actions {
            display: flex;
            gap: 10px;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            text-decoration: none;
            transition: all 0.3s ease;
            display: inline-block;
            font-weight: 600;
        }
        
        .btn-primary {
            background: #007bff;
            color: white;
        }
        
        .btn-primary:hover {
            background: #0056b3;
        }
        
        .btn-success {
            background: #28a745;
            color: white;
        }
        
        .btn-success:hover {
            background: #218838;
        }
        
        .btn-logout {
            background: #dc3545;
            color: white;
        }
        
        .btn-logout:hover {
            background: #c82333;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-icon {
            font-size: 40px;
            margin-bottom: 10px;
        }
        
        .stat-value {
            font-size: 32px;
            font-weight: bold;
            color: #333;
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: #666;
            font-size: 14px;
        }
        
        .card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            margin-bottom: 30px;
        }
        
        .card h2 {
            color: #333;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .alert {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .alert.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #333;
        }
        
        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        
        .form-group textarea {
            resize: vertical;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        table thead {
            background: #f8f9fa;
        }
        
        table th {
            padding: 12px;
            text-align: left;
            font-weight: 600;
            color: #333;
            border-bottom: 2px solid #dee2e6;
        }
        
        table td {
            padding: 12px;
            border-bottom: 1px solid #dee2e6;
            color: #666;
        }
        
        table tbody tr:hover {
            background: #f8f9fa;
        }
        
        .badge {
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .badge-success {
            background: #d4edda;
            color: #155724;
        }
        
        .badge-info {
            background: #d1ecf1;
            color: #0c5460;
        }
        
        .action-buttons {
            display: flex;
            gap: 5px;
        }
        
        .btn-sm {
            padding: 5px 12px;
            font-size: 12px;
        }
        
        .btn-download {
            background: #007bff;
            color: white;
        }
        
        .btn-download:hover {
            background: #0056b3;
        }
        
        .btn-edit {
            background: #ffc107;
            color: #333;
        }
        
        .btn-edit:hover {
            background: #e0a800;
        }
        
        .btn-delete {
            background: #dc3545;
            color: white;
        }
        
        .btn-delete:hover {
            background: #c82333;
        }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            overflow: auto;
        }
        
        .modal-content {
            background: white;
            margin: 50px auto;
            padding: 30px;
            border-radius: 15px;
            max-width: 600px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .modal-header h2 {
            margin: 0;
            color: #333;
            border: none;
            padding: 0;
        }
        
        .close {
            font-size: 28px;
            font-weight: bold;
            color: #999;
            cursor: pointer;
            line-height: 1;
        }
        
        .close:hover {
            color: #333;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px;
            color: #999;
        }
        
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .header {
                flex-direction: column;
                gap: 15px;
            }
            
            table {
                font-size: 12px;
            }
            
            table th,
            table td {
                padding: 8px;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>📊 Dashboard Admin</h1>
        <div class="header-actions">
            <a href="up.php" class="btn btn-primary">📤 Upload File</a>
            <a href="logout.php" class="btn btn-logout">🚪 Logout</a>
        </div>
    </div>
    
    <div class="container">
        <?php echo $message; ?>
        
        <!-- Statistik -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">👥</div>
                <div class="stat-value"><?php echo $totalUsers; ?></div>
                <div class="stat-label">Total Users</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">📁</div>
                <div class="stat-value"><?php echo $totalFiles; ?></div>
                <div class="stat-label">Total Files</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">💾</div>
                <div class="stat-value"><?php echo formatSize($totalSize); ?></div>
                <div class="stat-label">Total Storage</div>
            </div>
        </div>
        
        <!-- Daftar User -->
        <div class="card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h2 style="margin: 0; border: none; padding: 0;">👥 Daftar User</h2>
                <button onclick="openAddModal()" class="btn btn-success">➕ Tambah User</button>
            </div>
            
            <?php if ($usersResult->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>Nama Lengkap</th>
                            <th>Nomor HP</th>
                            <th>Jumlah File</th>
                            <th>Total Size</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($user = $usersResult->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($user['username']); ?></strong></td>
                                <td><?php echo htmlspecialchars($user['nama_lengkap'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($user['nomor_hp'] ?? '-'); ?></td>
                                <td><span class="badge badge-info"><?php echo $user['file_count']; ?> file</span></td>
                                <td><?php echo formatSize($user['total_size']); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <button onclick='openEditModal(<?php echo json_encode($user); ?>)' class="btn btn-sm btn-edit">✏️</button>
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Yakin ingin menghapus user ini beserta semua filenya?')">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-delete">🗑️</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">Belum ada user terdaftar</div>
            <?php endif; ?>
        </div>
        
        <!-- File Terbaru -->
        <div class="card">
            <h2>📂 File Terbaru</h2>
            <?php if ($recentFilesResult->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Nama File</th>
                            <th>User</th>
                            <th>Ukuran</th>
                            <th>Upload</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($file = $recentFilesResult->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($file['file_name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($file['username']); ?></td>
                                <td><?php echo formatSize($file['file_size']); ?></td>
                                <td><?php echo date('d-m-Y H:i', strtotime($file['uploaded_at'])); ?></td>
                                <td>
                                    <div class="file-actions">
                                        <a href="<?php echo htmlspecialchars($file['file_path']); ?>" 
                                           download 
                                           class="btn btn-sm btn-download">
                                            ⬇️
                                        </a>
                                        <a href="up.php?delete=<?php echo $file['id']; ?>" 
                                           class="btn btn-sm btn-delete"
                                           onclick="return confirm('Yakin ingin menghapus file ini?')">
                                            🗑️
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">Belum ada file yang diupload</div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Modal Tambah User -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>➕ Tambah User Baru</h2>
                <span class="close" onclick="closeAddModal()">&times;</span>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add">
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="add_username">Username *</label>
                        <input type="text" id="add_username" name="username" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="add_password">Password *</label>
                        <input type="password" id="add_password" name="password" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="add_nama">Nama Lengkap</label>
                    <input type="text" id="add_nama" name="nama_lengkap">
                </div>
                
                <div class="form-group">
                    <label for="add_alamat">Alamat</label>
                    <textarea id="add_alamat" name="alamat" rows="3"></textarea>
                </div>
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="add_nomor_hp">Nomor HP</label>
                        <input type="tel" id="add_nomor_hp" name="nomor_hp" pattern="[0-9]{10,13}">
                    </div>
                    
                    <div class="form-group">
                        <label for="add_role">Role</label>
                        <select id="add_role" name="role">
                            <option value="user">User</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-success" style="width: 100%; margin-top: 10px;">
                    ✅ Tambah User
                </button>
            </form>
        </div>
    </div>
    
    <!-- Modal Edit User -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>✏️ Edit User</h2>
                <span class="close" onclick="closeEditModal()">&times;</span>
            </div>
            <div id="editFormContainer"></div>
        </div>
    </div>
    
    <script>
        function openAddModal() {
            document.getElementById('addModal').style.display = 'block';
        }
        
        function closeAddModal() {
            document.getElementById('addModal').style.display = 'none';
        }
        
        function openEditModal(user) {
            const formHtml = `
                <form method="POST">
                    <input type="hidden" name="action" value="edit">
                    <input type="hidden" name="user_id" value="${user.id}">
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Username *</label>
                            <input type="text" name="username" value="${user.username || ''}" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Password (kosongkan jika tidak diubah)</label>
                            <input type="password" name="password" placeholder="Masukkan password baru">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Nama Lengkap</label>
                        <input type="text" name="nama_lengkap" value="${user.nama_lengkap || ''}">
                    </div>
                    
                    <div class="form-group">
                        <label>Alamat</label>
                        <textarea name="alamat" rows="3">${user.alamat || ''}</textarea>
                    </div>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Nomor HP</label>
                            <input type="tel" name="nomor_hp" value="${user.nomor_hp || ''}" pattern="[0-9]{10,13}">
                        </div>
                        
                        <div class="form-group">
                            <label>Role</label>
                            <select name="role">
                                <option value="user" ${user.role === 'user' ? 'selected' : ''}>User</option>
                                <option value="admin" ${user.role === 'admin' ? 'selected' : ''}>Admin</option>
                            </select>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-success" style="width: 100%; margin-top: 10px;">
                        ✅ Update User
                    </button>
                </form>
            `;
            document.getElementById('editFormContainer').innerHTML = formHtml;
            document.getElementById('editModal').style.display = 'block';
        }
        
        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const addModal = document.getElementById('addModal');
            const editModal = document.getElementById('editModal');
            if (event.target == addModal) {
                closeAddModal();
            }
            if (event.target == editModal) {
                closeEditModal();
            }
        }
    </script>
</body>
</html>
<?php $conn->close(); ?>
