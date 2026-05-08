<?php
header('Content-Type: application/json');
@session_start();
// Ensure timestamps are treated in local timezone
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
$contact_role_id = $data['contact_role_id'] ?? null;
$login_role_id = $data['login_role_id'] ?? gabung_role_id($login_role, $login_id);

if (!$contact_role_id) {
    echo json_encode(['success' => false, 'error' => 'Invalid contact']);
    exit;
}

// Parse role IDs
$parsed_login = pecah_role_id($login_role_id);
if (!$parsed_login) {
    echo json_encode(['success' => false, 'error' => 'Invalid login_role_id']);
    exit;
}
$login_role_arr = $parsed_login['role'];
$login_id_arr = $parsed_login['id'];

$parsed_contact = pecah_role_id($contact_role_id);
if (!$parsed_contact) {
    echo json_encode(['success' => false, 'error' => 'Invalid contact_role_id']);
    exit;
}
$contact_role_arr = $parsed_contact['role'];
$contact_id_arr = $parsed_contact['id'];

$messages = [];

// Query pesan antara dua user
$query = "SELECT p.id_pesan, p.id_pengirim, p.konten, p.waktu_kirim,
          (p.id_pengirim = ?) as is_sender
          FROM pesan p
          WHERE (p.id_pengirim = ? AND p.id_penerima = ?)
          OR (p.id_pengirim = ? AND p.id_penerima = ?)
          ORDER BY p.waktu_kirim ASC";

$stmt = $conn->prepare($query);
$stmt->bind_param('sssss', $login_role_id, $login_role_id, $contact_role_id, $contact_role_id, $login_role_id);
$stmt->execute();
$res = $stmt->get_result();

while ($row = $res->fetch_assoc()) {
    $messages[] = [
        'konten' => $row['konten'],
        'waktu_kirim' => $row['waktu_kirim'],
        'is_sender' => (bool)$row['is_sender'],
        'sender_name' => get_nama_pengguna($contact_role_arr, (int)$contact_id_arr, $conn)
    ];
}

$stmt->close();
$conn->close();

echo json_encode(['success' => true, 'messages' => $messages]);
?>
