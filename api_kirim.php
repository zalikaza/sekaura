<?php
header('Content-Type: application/json');
@session_start();
// Ensure timestamps use local timezone (Jakarta)
date_default_timezone_set('Asia/Jakarta');

$login_id = $_SESSION['user']['id'] ?? $_GET['login_id'] ?? null;
$login_role = $_SESSION['user']['role'] ?? $_GET['login_role'] ?? null;

if (!$login_id || !$login_role) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit;
}

require_once __DIR__ . '/chat_utils.php';

$conn = new mysqli('localhost', 'root', '', 'absensi');
if ($conn->connect_errno) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database error']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$receiver_role_id = $data['receiver_role_id'] ?? null;
$content = $data['content'] ?? '';
$login_role_id = $data['login_role_id'] ?? gabung_role_id($login_role, $login_id);

if (!$receiver_role_id || !$content) {
    echo json_encode(['success' => false, 'error' => 'Missing data']);
    exit;
}

$content = trim($content);
$waktu_kirim = date('Y-m-d H:i:s');

// Get receiver ID
$parsed_receiver = pecah_role_id($receiver_role_id);
if (!$parsed_receiver) {
    echo json_encode(['success' => false, 'error' => 'Invalid receiver_role_id']);
    exit;
}
$receiver_role = $parsed_receiver['role'];
$receiver_id = $parsed_receiver['id'];

// Table 'pesan' structure: id_pesan, id_pengirim, id_penerima, konten, tipe_pesan, waktu_kirim, sudah_dibaca

$query = "INSERT INTO pesan (id_pengirim, id_penerima, konten, tipe_pesan, waktu_kirim, sudah_dibaca) 
          VALUES (?, ?, ?, ?, ?, 0)";

$tipe_pesan = 'teks';
// Prepare insert statement and handle prepare errors
$stmt = $conn->prepare($query);
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'DB prepare failed', 'db_error' => $conn->error]);
    exit;
}
$stmt->bind_param('sssss', $login_role_id, $receiver_role_id, $content, $tipe_pesan, $waktu_kirim);

if ($stmt->execute()) {
    // Update atau buat percakapan record
    $pair = urutkan_role_id_pair($login_role_id, $receiver_role_id);
    $idA = $pair[0];
    $idB = $pair[1];
    
    $query2 = "INSERT INTO percakapan (id_pengguna_a, id_pengguna_b, waktu_update) 
               VALUES (?, ?, ?)
               ON DUPLICATE KEY UPDATE waktu_update = ?";
    
    $stmt2 = $conn->prepare($query2);
    if (!$stmt2) {
        // Non-fatal: return success for message insert but log/update failed
        error_log('Percakapan prepare failed: ' . $conn->error);
    } else {
        $stmt2->bind_param('ssss', $idA, $idB, $waktu_kirim, $waktu_kirim);
        $stmt2->execute();
        $stmt2->close();
    }
    
    echo json_encode(['success' => true, 'message' => 'Sent']);
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Insert failed']);
}

$stmt->close();
$conn->close();
?>
