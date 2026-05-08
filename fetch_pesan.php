<?php
/**
 * fetch_pesan.php - Ambil riwayat pesan dengan kontak tertentu
 * POST: contact_role_id
 * Mengembalikan JSON array pesan dan mark pesan sebagai dibaca
 */

if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (empty($_SESSION['user'])) {
    http_response_code(401);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

require_once __DIR__ . '/chat_utils.php';

$contact_role_id = $_POST['contact_role_id'] ?? '';
if (!$contact_role_id) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Missing contact_role_id']);
    exit;
}

mysqli_report(MYSQLI_REPORT_OFF);
$conn = @new mysqli('localhost', 'root', '', 'absensi');
$dbAvailable = $conn && !$conn->connect_errno;

if (!$dbAvailable) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Database tidak tersedia']);
    exit;
}

$login_role = $_SESSION['user']['role'] ?? 'user';
$login_id = (int)($_SESSION['user']['id'] ?? 0);
$login_role_id = gabung_role_id($login_role, $login_id);

// Ambil pesan dari percakapan
$query = <<<SQL
    SELECT id_pesan, id_pengirim, id_penerima, isi_pesan, tipe_pesan, waktu_kirim, sudah_dibaca
    FROM pesan
    WHERE 
        (id_pengirim = ? AND id_penerima = ?) OR
        (id_pengirim = ? AND id_penerima = ?)
    ORDER BY waktu_kirim ASC
SQL;

$stmt = $conn->prepare($query);
if (!$stmt) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Database error']);
    $conn->close();
    exit;
}

$stmt->bind_param('ssss', $login_role_id, $contact_role_id, $contact_role_id, $login_role_id);
if (!$stmt->execute()) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Query failed']);
    $stmt->close();
    $conn->close();
    exit;
}

$result = $stmt->get_result();
$messages = [];

while ($row = $result->fetch_assoc()) {
    $messages[] = [
        'id_pesan' => (int)$row['id_pesan'],
        'id_pengirim' => $row['id_pengirim'],
        'id_penerima' => $row['id_penerima'],
        'isi_pesan' => $row['isi_pesan'],
        'tipe_pesan' => $row['tipe_pesan'],
        'waktu_kirim' => $row['waktu_kirim'],
        'sudah_dibaca' => (bool)$row['sudah_dibaca'],
        'is_sender' => ($row['id_pengirim'] === $login_role_id)
    ];
}

$stmt->close();

// Mark pesan sebagai dibaca (WAJIB)
$update_query = "UPDATE pesan SET sudah_dibaca = 1 WHERE id_penerima = ? AND id_pengirim = ? AND sudah_dibaca = 0";
$update_stmt = $conn->prepare($update_query);
if ($update_stmt) {
    $update_stmt->bind_param('ss', $login_role_id, $contact_role_id);
    $update_stmt->execute();
    $update_stmt->close();
}

$conn->close();

header('Content-Type: application/json');
echo json_encode(['success' => true, 'messages' => $messages]);
?>
