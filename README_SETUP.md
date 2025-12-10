# 📋 DOKUMENTASI SETUP DATABASE - KELOMPOK 3

## 🗂️ File yang Dibuat

1. **config.php** - Konfigurasi koneksi database dan fungsi helper
2. **setup_database.sql** - SQL script untuk membuat database dan tabel
3. **login.php** - Halaman login dengan validasi database
4. **dashboard.php** - Dashboard khusus admin (full access)
5. **up.php** - Halaman upload file dengan role management
6. **logout.php** - Logout dan destroy session

---

## 🚀 LANGKAH INSTALASI

### 1️⃣ Setup MySQL Database

#### Opsi A: Via MySQL Command Line
```bash
# Login ke MySQL
mysql -u root -p

# Jalankan script SQL
source /var/www/html/setup_database.sql

# Atau copy-paste isi file setup_database.sql
```

#### Opsi B: Via phpMyAdmin
1. Buka phpMyAdmin di browser
2. Klik tab "SQL"
3. Copy-paste isi file `setup_database.sql`
4. Klik "Go" atau "Jalankan"

#### Opsi C: Import langsung dari terminal
```bash
mysql -u root -p < /var/www/html/setup_database.sql
```

---

### 2️⃣ Konfigurasi Database (config.php)

Edit file `config.php` sesuai dengan konfigurasi MySQL Anda:

```php
define('DB_HOST', 'localhost');      // Host MySQL
define('DB_USER', 'root');           // Username MySQL
define('DB_PASS', '');               // Password MySQL (kosongkan jika tidak ada)
define('DB_NAME', 'kelompok3_db');   // Nama database
```

**Untuk server production, ganti dengan:**
```php
define('DB_USER', 'your_mysql_user');
define('DB_PASS', 'your_strong_password');
```

---

### 3️⃣ Set Permission Folder

```bash
# Set permission folder uploads
sudo chmod 777 /var/www/html/uploads/

# Set ownership (opsional, sesuaikan dengan user web server)
sudo chown -R www-data:www-data /var/www/html/uploads/
# atau untuk ubuntu
sudo chown -R ubuntu:ubuntu /var/www/html/uploads/
```

---

### 4️⃣ Install PHP MySQL Extension (jika belum)

```bash
# Untuk Ubuntu/Debian
sudo apt-get update
sudo apt-get install php-mysql

# Restart web server
sudo systemctl restart apache2
# atau
sudo systemctl restart nginx
```

---

## 👥 AKUN USER

Database sudah di-seed dengan 4 akun default:

| Username | Password | Role  | Akses                                    |
|----------|----------|-------|------------------------------------------|
| admin    | 1234     | Admin | Full access + Dashboard + Semua file    |
| user1    | 1234     | User  | Upload file + Lihat file sendiri         |
| user2    | 1234     | User  | Upload file + Lihat file sendiri         |
| user3    | 1234     | User  | Upload file + Lihat file sendiri         |

**⚠️ PENTING:** Ganti password default setelah instalasi!

---

## 🔐 ROLE MANAGEMENT

### Admin (admin)
✅ Akses dashboard statistik  
✅ Melihat semua file dari semua user  
✅ Download semua file  
✅ Hapus semua file  
✅ Melihat data semua user  
✅ Upload file  

### User (user1, user2, user3)
✅ Upload file sendiri  
✅ Melihat file sendiri saja  
✅ Download file sendiri  
✅ Hapus file sendiri  
❌ Tidak bisa melihat file user lain  
❌ Tidak bisa akses dashboard  

---

## 📊 STRUKTUR DATABASE

### Tabel: `users`
```sql
- id (INT, PRIMARY KEY, AUTO_INCREMENT)
- username (VARCHAR 50, UNIQUE)
- password (VARCHAR 255, hashed)
- role (ENUM: 'admin', 'user')
- nama_lengkap (VARCHAR 100)
- alamat (TEXT)
- nomor_hp (VARCHAR 20)
- created_at (TIMESTAMP)
```

### Tabel: `files`
```sql
- id (INT, PRIMARY KEY, AUTO_INCREMENT)
- user_id (INT, FOREIGN KEY -> users.id)
- file_name (VARCHAR 255)
- file_path (VARCHAR 255)
- file_size (BIGINT)
- uploaded_at (TIMESTAMP)
```

---

## 🔄 FLOW APLIKASI

### 1. Login (login.php)
- User masukkan username dan password
- Sistem validasi dengan database
- Jika valid, buat session dan redirect:
  - Admin → `dashboard.php`
  - User → `up.php`

### 2. Dashboard Admin (dashboard.php)
- Hanya bisa diakses oleh role admin
- Menampilkan:
  - Statistik (total user, file, storage)
  - Daftar semua user
  - File terbaru dari semua user

### 3. Upload File (up.php)
- User upload file + isi form (nama, alamat, no HP)
- File disimpan ke folder `uploads/`
- Data file disimpan ke tabel `files`
- User info disimpan/update ke tabel `users`

### 4. File Management
- **Admin**: Lihat semua file, bisa hapus semua
- **User**: Hanya lihat & hapus file sendiri

### 5. Logout (logout.php)
- Destroy session
- Redirect ke login.php

---

## 🧪 TESTING

### Test 1: Login sebagai Admin
```
1. Buka: http://your-domain/login.php
2. Login: admin / 1234
3. Harus redirect ke dashboard.php
4. Cek apakah muncul statistik dan data user
```

### Test 2: Login sebagai User
```
1. Logout jika sudah login
2. Login: user1 / 1234
3. Harus redirect ke up.php
4. Upload file
5. Cek apakah file muncul di daftar
```

### Test 3: Permission Test
```
1. Login sebagai user1
2. Upload beberapa file
3. Logout, login sebagai user2
4. User2 TIDAK boleh melihat file user1
5. Logout, login sebagai admin
6. Admin HARUS bisa melihat semua file
```

---

## ❗ TROUBLESHOOTING

### Error: "Connection failed"
```bash
# Cek apakah MySQL berjalan
sudo systemctl status mysql

# Cek username/password di config.php
# Cek apakah database kelompok3_db sudah dibuat
```

### Error: "Gagal mengupload file"
```bash
# Cek permission folder uploads
ls -la /var/www/html/uploads/

# Set permission jika perlu
sudo chmod 777 /var/www/html/uploads/
```

### Error: "Call to undefined function mysqli_connect"
```bash
# Install PHP MySQL extension
sudo apt-get install php-mysql
sudo systemctl restart apache2
```

### File tidak muncul setelah upload
```bash
# Cek error log PHP
tail -f /var/log/apache2/error.log

# Cek apakah data masuk ke database
mysql -u root -p
USE kelompok3_db;
SELECT * FROM files;
```

---

## 🔒 SECURITY RECOMMENDATIONS

1. **Ganti Password Default**
   ```sql
   UPDATE users SET password = '$2y$10$...' WHERE username = 'admin';
   ```

2. **Set Permission yang Benar**
   ```bash
   chmod 755 /var/www/html/
   chmod 644 /var/www/html/*.php
   chmod 777 /var/www/html/uploads/
   ```

3. **Lindungi config.php**
   - Jangan commit config.php ke Git
   - Tambahkan ke `.gitignore`

4. **Validasi Upload File**
   - Tambahkan validasi tipe file
   - Limit ukuran file
   - Scan virus (ClamAV)

5. **SQL Injection Prevention**
   - Sudah menggunakan prepared statements ✅
   - Jangan gabungkan query dengan user input

---

## 📞 SUPPORT

Jika ada masalah saat setup:
1. Cek error log: `tail -f /var/log/apache2/error.log`
2. Cek PHP info: buat file `info.php` dengan `<?php phpinfo(); ?>`
3. Verifikasi koneksi database: test file config.php

---

## 📝 CHANGELOG

**Version 1.0 - December 2025**
- ✅ Multi-user authentication
- ✅ Role management (Admin & User)
- ✅ Dashboard admin
- ✅ File isolation per user
- ✅ Session management
- ✅ Database integration

---

**Dibuat untuk Kelompok 3**
