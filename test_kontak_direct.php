<?php
// Quick test: Check user 1 kontak tanpa session issue
require_once __DIR__ . '/config.local.php';
require_once __DIR__ . '/chat_utils.php';

$conn = new mysqli('localhost', 'root', '', 'absensi');

echo "<pre>Testing kontak generate untuk User 1:\n\n";

// Simulasi login user 1
$login_role = 'user';
$login_id = 1;
$login_role_id = gabung_role_id($login_role, $login_id);

echo "Login: $login_role_id\n\n";

$contacts = [];

// 1. Ambil walikelas dari kelas user
$query = "SELECT DISTINCT w.id_walikelas, w.nama_walikelas FROM user_kelas uk JOIN kelas k ON k.id_kelas = uk.id_kelas JOIN walikelas w ON w.id_kelas = k.id_kelas WHERE uk.id_user = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param('i', $login_id);
$stmt->execute();
$res = $stmt->get_result();

echo "1. WALIKELAS dari kelas user 1:\n";
while ($row = $res->fetch_assoc()) {
    $wali_id = gabung_role_id('walikelas', (int)$row['id_walikelas']);
    echo "  - {$row['nama_walikelas']} ($wali_id)\n";
    $contacts[] = [
        'contact_role_id' => $wali_id,
        'contact_name' => $row['nama_walikelas'],
        'contact_role' => 'Wali Kelas',
        'preview' => '',
        'unread_count' => 0,
        'waktu_update' => null
    ];
}
$stmt->close();

// 2. Ambil piket
echo "\n2. PIKET:\n";
$query = "SELECT id_piket, username FROM piket ORDER BY username";
$stmt = $conn->prepare($query);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows == 0) {
    echo "  ⚠️ Tidak ada piket di database!\n";
} else {
    while ($row = $res->fetch_assoc()) {
        $piket_id = gabung_role_id('piket', (int)$row['id_piket']);
        echo "  - {$row['username']} ($piket_id)\n";
        $contacts[] = [
            'contact_role_id' => $piket_id,
            'contact_name' => $row['username'],
            'contact_role' => 'Guru Piket',
            'preview' => '',
            'unread_count' => 0,
            'waktu_update' => null
        ];
    }
}
$stmt->close();

echo "\n3. TOTAL KONTAK: " . count($contacts) . "\n";
echo "\n4. JSON Response:\n";
echo json_encode(['success' => true, 'contacts' => $contacts], JSON_PRETTY_PRINT);

$conn->close();
?>
