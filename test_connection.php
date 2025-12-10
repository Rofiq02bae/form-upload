<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Test Koneksi Database</h2>";

// Test mysqli extension
if (class_exists('mysqli')) {
    echo "✅ mysqli extension: INSTALLED<br>";
} else {
    echo "❌ mysqli extension: NOT INSTALLED<br>";
    die();
}

// Test koneksi
$host = 'localhost';
$user = 'ubuntu';
$pass = 'ubuntu';
$db = 'kelompok3_db';

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    echo "❌ Koneksi Database: FAILED<br>";
    echo "Error: " . $conn->connect_error . "<br>";
    die();
}

echo "✅ Koneksi Database: SUCCESS<br>";
echo "Database: <strong>{$db}</strong><br><br>";

// Test users table
$result = $conn->query("SELECT id, username, role FROM users");
if ($result) {
    echo "<h3>Daftar Users:</h3>";
    echo "<table border='1' cellpadding='10' style='border-collapse: collapse;'>";
    echo "<tr><th>ID</th><th>Username</th><th>Role</th><th>Password Test</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr>";
        echo "<td>{$row['id']}</td>";
        echo "<td><strong>{$row['username']}</strong></td>";
        echo "<td>{$row['role']}</td>";
        echo "<td>1234</td>";
        echo "</tr>";
    }
    echo "</table>";
    echo "<br>Total users: " . $result->num_rows . "<br>";
} else {
    echo "❌ Error: " . $conn->error . "<br>";
}

// Test files table
$result2 = $conn->query("SELECT COUNT(*) as total FROM files");
if ($result2) {
    $row = $result2->fetch_assoc();
    echo "<br>Total files uploaded: <strong>{$row['total']}</strong><br>";
}

echo "<br><hr>";
echo "<p>Jika semua ✅ maka sistem siap digunakan!</p>";
echo "<p><a href='login.php'>→ Go to Login Page</a></p>";

$conn->close();
?>
