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

// Statistik
$totalUsers = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'user'")->fetch_assoc()['count'];
$totalFiles = $conn->query("SELECT COUNT(*) as count FROM files")->fetch_assoc()['count'];
$totalSize = $conn->query("SELECT SUM(file_size) as total FROM files")->fetch_assoc()['total'] ?? 0;

// Data user dengan jumlah file
$usersQuery = "SELECT u.id, u.username, u.nama_lengkap, u.alamat, u.nomor_hp, u.created_at,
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
        
        .file-actions {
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
        
        .btn-delete {
            background: #dc3545;
            color: white;
        }
        
        .btn-delete:hover {
            background: #c82333;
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
            <h2>👥 Daftar User</h2>
            <?php if ($usersResult->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Username</th>
                            <th>Nama Lengkap</th>
                            <th>Nomor HP</th>
                            <th>Jumlah File</th>
                            <th>Total Size</th>
                            <th>Terdaftar</th>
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
                                <td><?php echo date('d-m-Y', strtotime($user['created_at'])); ?></td>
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
</body>
</html>
<?php $conn->close(); ?>
