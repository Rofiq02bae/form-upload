<?php
// Buat folder uploads jika belum ada
$uploadDir = 'uploads/';
if (!file_exists($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

// Proses upload file
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file'])) {
    $file = $_FILES['file'];
    $nama = isset($_POST['nama']) ? htmlspecialchars($_POST['nama']) : '';
    $alamat = isset($_POST['alamat']) ? htmlspecialchars($_POST['alamat']) : '';
    $nomor_hp = isset($_POST['nomor_hp']) ? htmlspecialchars($_POST['nomor_hp']) : '';
    
    if ($file['error'] === UPLOAD_ERR_OK) {
        $fileName = basename($file['name']);
        $targetPath = $uploadDir . $fileName;
        
        // Cek jika file sudah ada, tambahkan timestamp
        if (file_exists($targetPath)) {
            $fileInfo = pathinfo($fileName);
            $fileName = $fileInfo['filename'] . '_' . time() . '.' . $fileInfo['extension'];
            $targetPath = $uploadDir . $fileName;
        }
        
        if (move_uploaded_file($file['tmp_name'], $targetPath)) {
            // Simpan data form ke file data.txt
            $dataFile = $uploadDir . 'data.txt';
            $dataEntry = date('Y-m-d H:i:s') . " | Nama: $nama | Alamat: $alamat | No HP: $nomor_hp | File: $fileName\n";
            file_put_contents($dataFile, $dataEntry, FILE_APPEND);
            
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
    $fileToDelete = $uploadDir . basename($_GET['delete']);
    if (file_exists($fileToDelete)) {
        unlink($fileToDelete);
        $message = '<div class="alert success">File berhasil dihapus.</div>';
        header('Location: up.php');
        exit;
    }
}

// Ambil daftar file yang sudah diupload
$uploadedFiles = [];
if (is_dir($uploadDir)) {
    $files = scandir($uploadDir);
    foreach ($files as $file) {
        if ($file !== '.' && $file !== '..') {
            $filePath = $uploadDir . $file;
            $uploadedFiles[] = [
                'name' => $file,
                'size' => filesize($filePath),
                'date' => date('Y-m-d H:i:s', filemtime($filePath))
            ];
        }
    }
}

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
    <script src="auth.js"></script>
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
        
        .file-actions {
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
    <div class="container">
        <!-- Upload Form -->
        <div class="card">
            <h1>📤 CONTACT FORM</h1>
            <p class="subtitle">Pilih file untuk diupload</p>
            
            <?php echo $message; ?>
            
            <form method="POST" enctype="multipart/form-data" class="upload-form" id="uploadForm">
                <div style="margin-bottom: 20px; text-align: left;">
                    <label for="nama" style="display: block; margin-bottom: 5px; font-weight: 600; color: #333;">
                        Nama Lengkap:
                    </label>
                    <input type="text" id="nama" name="nama" required 
                           style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; font-size: 14px;"
                           placeholder="Masukkan nama lengkap">
                </div>
                
                <div style="margin-bottom: 20px; text-align: left;">
                    <label for="alamat" style="display: block; margin-bottom: 5px; font-weight: 600; color: #333;">
                        Alamat:
                    </label>
                    <textarea id="alamat" name="alamat" required rows="3"
                              style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; font-size: 14px; resize: vertical;"
                              placeholder="Masukkan alamat lengkap"></textarea>
                </div>
                
                <div style="margin-bottom: 20px; text-align: left;">
                    <label for="nomor_hp" style="display: block; margin-bottom: 5px; font-weight: 600; color: #333;">
                        Nomor HP:
                    </label>
                    <input type="tel" id="nomor_hp" name="nomor_hp" required 
                           style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; font-size: 14px;"
                           placeholder="Contoh: 081234567890"
                           pattern="[0-9]{10,13}">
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
                <h2>📂 File Terupload</h2>
                <span class="file-count"><?php echo count($uploadedFiles); ?> file</span>
            </div>
            
            <?php if (empty($uploadedFiles)): ?>
                <div class="empty-state">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor">
                        <path d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <p>Belum ada file yang diupload</p>
                </div>
            <?php else: ?>
                <ul class="file-list">
                    <?php foreach ($uploadedFiles as $file): ?>
                        <li class="file-item">
                            <div class="file-info">
                                <div class="file-name-display">📄 <?php echo htmlspecialchars($file['name']); ?></div>
                                <div class="file-meta">
                                    <?php echo formatSize($file['size']); ?> • <?php echo $file['date']; ?>
                                </div>
                            </div>
                            <div class="file-actions">
                                <a href="<?php echo $uploadDir . urlencode($file['name']); ?>" 
                                   download 
                                   class="btn btn-download">
                                    ⬇️ Download
                                </a>
                                <a href="?delete=<?php echo urlencode($file['name']); ?>" 
                                   class="btn btn-delete"
                                   onclick="return confirm('Yakin ingin menghapus file ini?')">
                                    🗑️ Hapus
                                </a>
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