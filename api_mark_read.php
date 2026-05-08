<?php
header('Content-Type: application/json');
@session_start();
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
    echo json_encode(['success' => false, 'error' => 'DB error']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$contact_role_id = $data['contact_role_id'] ?? null;
$login_role_id = $data['login_role_id'] ?? gabung_role_id($login_role, $login_id);

if (!$contact_role_id) {
    echo json_encode(['success' => false, 'error' => 'Invalid contact']);
    exit;
}

// Mark pesan sudah_dibaca where pengirim = contact and penerima = login
$stmt = $conn->prepare("UPDATE pesan SET sudah_dibaca = 1 WHERE id_pengirim = ? AND id_penerima = ?");
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'DB prepare failed']);
    exit;
}
$stmt->bind_param('ss', $contact_role_id, $login_role_id);
$stmt->execute();
$affected = $stmt->affected_rows;
$stmt->close();
$conn->close();

echo json_encode(['success' => true, 'updated' => $affected]);
?>