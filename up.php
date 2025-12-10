<?php
session_start();
require_once 'config.php';

// Cek apakah user sudah login
checkSession();

$conn = getDBConnection();
$currentUserId = getCurrentUserId();
$currentUsername = getCurrentUsername();
$isAdmin = isAdmin();

// Buat folder uploads jika belum ada
$uploadDir = 'uploads/';
if (!file_exists($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

$message = '';

// Proses upload file
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file'])) {
    $file = $_FILES['file'];
    $nama = $_POST['nama'] ?? '';
    $alamat = $_POST['alamat'] ?? '';
    $nomor_hp = $_POST['nomor_hp'] ?? '';
    
    if ($file['error'] === UPLOAD_ERR_OK) {
        $fileName = basename($file['name']);
        $originalFileName = $fileName;
        $targetPath = $uploadDir . $fileName;
        
        // Cek jika file sudah ada, tambahkan timestamp
        if (file_exists($targetPath)) {
            $fileInfo = pathinfo($fileName);
            $fileName = $fileInfo['filename'] . '_' . time() . '.' . $fileInfo['extension'];
            $targetPath = $uploadDir . $fileName;
        }
        
        if (move_uploaded_file($file['tmp_name'], $targetPath)) {
            // Simpan ke database
            $stmt = $conn->prepare("INSERT INTO files (user_id, file_name, file_path, file_size) VALUES (?, ?, ?, ?)");
            $fileSize = filesize($targetPath);
            $stmt->bind_param("issi", $currentUserId, $fileName, $targetPath, $fileSize);
            $stmt->execute();
            $stmt->close();
            
            // Update data user jika ada perubahan
            if (!empty($nama) || !empty($alamat) || !empty($nomor_hp)) {
                $stmt = $conn->prepare("UPDATE users SET nama_lengkap = ?, alamat = ?, nomor_hp = ? WHERE id = ?");
                $stmt->bind_param("sssi", $nama, $alamat, $nomor_hp, $currentUserId);
                $stmt->execute();
                $stmt->close();
            }
            
            $message = '<div class="alert success">File berhasil diupload: ' . htmlspecialchars($fileName) . '</div>';
        } else {
            $message = '<div class="alert error">Gagal mengupload file.</div>';
        }
    } else {
        $message = '<div class="alert error">Error: ' . $file['error'] . '</div>';
    }
}

// Proses hapus file
if (isset($_GET['delete'])) {
    $fileId = (int)$_GET['delete'];
    
    // Cek kepemilikan file atau admin
    $stmt = $conn->prepare("SELECT file_path, user_id FROM files WHERE id = ?");
    $stmt->bind_param("i", $fileId);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $fileData = $result->fetch_assoc();
        
        // Admin bisa hapus semua file, user hanya file sendiri
        if ($isAdmin || $fileData['user_id'] == $currentUserId) {
            // Hapus file fisik
            if (file_exists($fileData['file_path'])) {
                unlink($fileData['file_path']);
            }
            
            // Hapus dari database
            $stmt2 = $conn->prepare("DELETE FROM files WHERE id = ?");
            $stmt2->bind_param("i", $fileId);
            $stmt2->execute();
            $stmt2->close();
            
            $message = '<div class="alert success">File berhasil dihapus.</div>';
        } else {
            $message = '<div class="alert error">Anda tidak memiliki akses untuk menghapus file ini.</div>';
        }
    }
    $stmt->close();
    
    header('Location: up.php');
    exit;
}

// Ambil daftar file
if ($isAdmin) {
    // Admin melihat semua file
    $query = "SELECT f.*, u.username, u.nama_lengkap 
              FROM files f 
              JOIN users u ON f.user_id = u.id 
              ORDER BY f.uploaded_at DESC";
    $result = $conn->query($query);
} else {
    // User hanya melihat file sendiri
    $stmt = $conn->prepare("SELECT f.*, u.username, u.nama_lengkap 
                           FROM files f 
                           JOIN users u ON f.user_id = u.id 
                           WHERE f.user_id = ? 
                           ORDER BY f.uploaded_at DESC");
    $stmt->bind_param("i", $currentUserId);
    $stmt->execute();
    $result = $stmt->get_result();
}

$uploadedFiles = [];
while ($row = $result->fetch_assoc()) {
    $uploadedFiles[] = $row;
}

// Ambil data user untuk form
$stmt = $conn->prepare("SELECT nama_lengkap, alamat, nomor_hp FROM users WHERE id = ?");
$stmt->bind_param("i", $currentUserId);
$stmt->execute();
$userData = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Fungsi untuk format ukuran file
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
    <title>Upload & Download File - Kelompok 3</title>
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
        
        .user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .user-info span {
            color: #333;
            font-weight: 600;
        }
        
        .badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .badge-admin {
            background: #dc3545;
            color: white;
        }
        
        .badge-user {
            background: #28a745;
            color: white;
        }
        
        .header-actions {
            display: flex;
            gap: 10px;
        }
        
        .btn {
            padding: 8px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            text-decoration: none;
            transition: all 0.3s ease;
            display: inline-block;
            font-weight: 600;
        }
        
        .btn-dashboard {
            background: #007bff;
            color: white;
        }
        
        .btn-dashboard:hover {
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
            max-width: 900px;
            margin: 0 auto;
        }
        
        .card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            margin-bottom: 30px;
        }
        
        h1 {
            color: #333;
            margin-bottom: 10px;
            text-align: center;
        }
        
        .subtitle {
            text-align: center;
            color: #666;
            margin-bottom: 30px;
        }
        
        .upload-form {
            border: 2px dashed #667eea;
            border-radius: 10px;
            padding: 40px;
            text-align: center;
            background: #f8f9ff;
            transition: all 0.3s ease;
        }
        
        .upload-form:hover {
            border-color: #764ba2;
            background: #f0f2ff;
        }
        
        .form-group {
            margin-bottom: 20px;
            text-align: left;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #333;
        }
        
        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        
        .form-group textarea {
            resize: vertical;
        }
        
        .file-input-wrapper {
            position: relative;
            overflow: hidden;
            display: inline-block;
            margin-bottom: 20px;
        }
        
        .file-input-wrapper input[type=file] {
            position: absolute;
            left: -9999px;
        }
        
        .file-input-label {
            display: inline-block;
            padding: 12px 30px;
            background: #667eea;
            color: white;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
            transition: background 0.3s ease;
        }
        
        .file-input-label:hover {
            background: #764ba2;
        }
        
        .file-name {
            display: block;
            margin-top: 10px;
            color: #666;
            font-size: 14px;
        }
        
        .upload-btn {
            background: #28a745;
            color: white;
            padding: 12px 40px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            transition: background 0.3s ease;
        }
        
        .upload-btn:hover {
            background: #218838;
        }
        
        .upload-btn:disabled {
            background: #ccc;
            cursor: not-allowed;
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
        
        .files-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .files-header h2 {
            color: #333;
        }
        
        .file-count {
            background: #667eea;
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 14px;
        }
        
        .file-list {
            list-style: none;
        }
        
        .file-item {
            background: #f8f9fa;
            padding: 15px;
            margin-bottom: 10px;
            border-radius: 8px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            transition: all 0.3s ease;
        }
        
        .file-item:hover {
            background: #e9ecef;
            transform: translateX(5px);
        }
        
        .file-info {
            flex: 1;
        }
        
        .file-name-display {
            font-weight: 600;
            color: #333;
            margin-bottom: 5px;
        }
        
        .file-meta {
            font-size: 12px;
            color: #666;
        }
        
        .file-owner {
            display: inline-block;
            padding: 2px 8px;
            background: #e9ecef;
            border-radius: 3px;
            font-size: 11px;
            margin-left: 10px;
        }
        
        .file-actions {
            display: flex;
            gap: 10px;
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
        
        .empty-state svg {
            width: 80px;
            height: 80px;
            margin-bottom: 20px;
            opacity: 0.5;
        }
        
        @media (max-width: 600px) {
            .header {
                flex-direction: column;
                gap: 15px;
            }
            
            .file-item {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .file-actions {
                margin-top: 10px;
                width: 100%;
            }
            
            .btn {
                flex: 1;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="user-info">
            <span>👤 <?php echo htmlspecialchars($currentUsername); ?></span>
            <span class="badge <?php echo $isAdmin ? 'badge-admin' : 'badge-user'; ?>">
                <?php echo $isAdmin ? 'ADMIN' : 'USER'; ?>
            </span>
        </div>
        <div class="header-actions">
            <?php if ($isAdmin): ?>
                <a href="dashboard.php" class="btn btn-dashboard">📊 Dashboard</a>
            <?php endif; ?>
            <a href="logout.php" class="btn btn-logout">🚪 Logout</a>
        </div>
    </div>
    
    <div class="container">
        <!-- Upload Form -->
        <div class="card">
            <h1>📤 Upload File</h1>
            <p class="subtitle">Pilih file untuk diupload</p>
            
            <?php echo $message; ?>
            
            <form method="POST" enctype="multipart/form-data" class="upload-form" id="uploadForm">
                <div class="form-group">
                    <label for="nama">Nama Lengkap:</label>
                    <input type="text" id="nama" name="nama" 
                           placeholder="Masukkan nama lengkap"
                           value="<?php echo htmlspecialchars($userData['nama_lengkap'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label for="alamat">Alamat:</label>
                    <textarea id="alamat" name="alamat" rows="3"
                              placeholder="Masukkan alamat lengkap"><?php echo htmlspecialchars($userData['alamat'] ?? ''); ?></textarea>
                </div>
                
                <div class="form-group">
                    <label for="nomor_hp">Nomor HP:</label>
                    <input type="tel" id="nomor_hp" name="nomor_hp" 
                           placeholder="Contoh: 081234567890"
                           pattern="[0-9]{10,13}"
                           value="<?php echo htmlspecialchars($userData['nomor_hp'] ?? ''); ?>">
                </div>
                
                <div class="file-input-wrapper">
                    <label for="file" class="file-input-label">
                        📁 Pilih File
                    </label>
                    <input type="file" id="file" name="file" required onchange="updateFileName()">
                </div>
                <span class="file-name" id="fileName">Belum ada file dipilih</span>
                <br><br>
                <button type="submit" class="upload-btn" id="uploadBtn" disabled>
                    ⬆️ Upload File
                </button>
            </form>
        </div>
        
        <!-- File List -->
        <div class="card">
            <div class="files-header">
                <h2>📂 <?php echo $isAdmin ? 'Semua File' : 'File Saya'; ?></h2>
                <span class="file-count"><?php echo count($uploadedFiles); ?> file</span>
            </div>
            
            <?php if (empty($uploadedFiles)): ?>
                <div class="empty-state">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
                        <path d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <p><?php echo $isAdmin ? 'Belum ada file yang diupload' : 'Anda belum mengupload file'; ?></p>
                </div>
            <?php else: ?>
                <ul class="file-list">
                    <?php foreach ($uploadedFiles as $file): ?>
                        <li class="file-item">
                            <div class="file-info">
                                <div class="file-name-display">
                                    📄 <?php echo htmlspecialchars($file['file_name']); ?>
                                    <?php if ($isAdmin): ?>
                                        <span class="file-owner">👤 <?php echo htmlspecialchars($file['username']); ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="file-meta">
                                    <?php echo formatSize($file['file_size']); ?> • <?php echo date('d-m-Y H:i', strtotime($file['uploaded_at'])); ?>
                                </div>
                            </div>
                            <div class="file-actions">
                                <a href="<?php echo htmlspecialchars($file['file_path']); ?>" 
                                   download 
                                   class="btn btn-download">
                                    ⬇️ Download
                                </a>
                                <?php if ($isAdmin || $file['user_id'] == $currentUserId): ?>
                                    <a href="?delete=<?php echo $file['id']; ?>" 
                                       class="btn btn-delete"
                                       onclick="return confirm('Yakin ingin menghapus file ini?')">
                                        🗑️ Hapus
                                    </a>
                                <?php endif; ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        function updateFileName() {
            const input = document.getElementById('file');
            const fileNameDisplay = document.getElementById('fileName');
            const uploadBtn = document.getElementById('uploadBtn');
            
            if (input.files.length > 0) {
                fileNameDisplay.textContent = '📎 ' + input.files[0].name;
                uploadBtn.disabled = false;
            } else {
                fileNameDisplay.textContent = 'Belum ada file dipilih';
                uploadBtn.disabled = true;
            }
        }
    </script>
</body>
</html>
<?php $conn->close(); ?>
