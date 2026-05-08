<?php
/**
 * debug_kontak.php - Test fetch_kontak.php response
 */

session_start();
require_once __DIR__ . '/config.local.php';

// Set user dummy untuk testing
if (empty($_SESSION['user'])) {
    $_SESSION['user'] = [
        'id' => 1,
        'role' => 'user',
        'nama' => 'Test User'
    ];
}

echo '<pre>';
echo "=== DEBUG FETCH KONTAK ===\n\n";

// Test 1: Check session
echo "1. SESSION USER:\n";
var_dump($_SESSION['user']);
echo "\n";

// Test 2: Check DB connection
echo "2. DATABASE CONNECTION:\n";
$conn = @new mysqli('localhost', 'root', '', 'absensi');
if ($conn && !$conn->connect_errno) {
    echo "✓ Connected\n";
} else {
    echo "✗ Connection failed: " . $conn->connect_error . "\n";
    exit;
}
echo "\n";

// Test 3: Check tables exist
echo "3. TABLE STRUCTURE:\n";
$tables = ['user', 'user_kelas', 'walikelas', 'kelas', 'piket'];
foreach ($tables as $tbl) {
    $check = $conn->query("SHOW TABLES LIKE '$tbl'");
    if ($check && $check->num_rows > 0) {
        echo "✓ Table '$tbl' exists\n";
        
        // Show columns
        $cols = $conn->query("DESCRIBE $tbl");
        while ($col = $cols->fetch_assoc()) {
            echo "  - {$col['Field']} ({$col['Type']})\n";
        }
    } else {
        echo "✗ Table '$tbl' NOT found\n";
    }
}
echo "\n";

// Test 4: Check user_kelas data
echo "4. USER_KELAS DATA:\n";
$result = $conn->query("SELECT * FROM user_kelas WHERE id_user = 1");
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        echo "  User 1 is in kelas: " . $row['id_kelas'] . "\n";
    }
} else {
    echo "  ✗ User 1 has no kelas\n";
}
echo "\n";

// Test 5: Check kelas data
echo "5. KELAS DATA (for user_1):\n";
$query = "SELECT k.id_kelas, k.kelas FROM user_kelas uk JOIN kelas k ON k.id_kelas = uk.id_kelas WHERE uk.id_user = 1";
$result = $conn->query($query);
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        echo "  Kelas: " . $row['kelas'] . " (id=" . $row['id_kelas'] . ")\n";
    }
} else {
    echo "  ✗ No kelas found for user 1\n";
}
echo "\n";

// Test 6: Check walikelas for those kelas
echo "6. WALIKELAS (for those kelas):\n";
$query = "SELECT DISTINCT w.id_walikelas, w.nama_walikelas FROM user_kelas uk JOIN kelas k ON k.id_kelas = uk.id_kelas JOIN walikelas w ON w.id_kelas = k.id_kelas WHERE uk.id_user = 1";
$result = $conn->query($query);
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        echo "  Wali: " . $row['nama_walikelas'] . " (id=" . $row['id_walikelas'] . ")\n";
    }
} else {
    echo "  ✗ No walikelas found\n";
}
echo "\n";

// Test 7: Check piket
echo "7. ALL PIKET:\n";
$result = $conn->query("SELECT id_piket, nama_piket FROM piket");
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        echo "  Piket: " . $row['nama_piket'] . " (id=" . $row['id_piket'] . ")\n";
    }
} else {
    echo "  ✗ No piket found\n";
}
echo "\n";

// Test 8: Call fetch_kontak.php
echo "8. FETCH_KONTAK RESPONSE:\n";
$json_response = file_get_contents('http://localhost/absensi/fetch_kontak.php');
$data = json_decode($json_response, true);
var_dump($data);

$conn->close();
echo "\n=== END DEBUG ===\n";
echo '</pre>';
?>
