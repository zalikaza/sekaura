<?php
/**
 * kirim_pesan.php - Mengirim pesan baru dan upsert percakapan
 * POST: receiver_role_id, content, tipe_pesan (optional)
 */

if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (empty($_SESSION['user'])) {
    http_response_code(401);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

require_once __DIR__ . '/chat_utils.php';

$receiver_role_id = $_POST['receiver_role_id'] ?? '';
$content = $_POST['content'] ?? '';
$tipe_pesan = $_POST['tipe_pesan'] ?? 'teks';

if (!$receiver_role_id || !$content) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Missing receiver_role_id or content']);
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

// Validasi receiver role ID
$receiver_info = pecah_role_id($receiver_role_id);
if (!$receiver_info) {
    http_response_code(400);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Invalid receiver_role_id format']);
    $conn->close();
    exit;
}

// 1. INSERT PESAN
$now = date('Y-m-d H:i:s');
$insert_query = <<<SQL
    INSERT INTO pesan (id_pengirim, id_penerima, isi_pesan, tipe_pesan, waktu_kirim, sudah_dibaca)
    VALUES (?, ?, ?, ?, ?, 0)
SQL;

$insert_stmt = $conn->prepare($insert_query);
if (!$insert_stmt) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Prepare failed']);
    $conn->close();
    exit;
}

$insert_stmt->bind_param('sssss', $login_role_id, $receiver_role_id, $content, $tipe_pesan, $now);
if (!$insert_stmt->execute()) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Insert pesan failed']);
    $insert_stmt->close();
    $conn->close();
    exit;
}

$last_insert_id = $insert_stmt->insert_id;
$insert_stmt->close();

// 2. UPSERT PERCAKAPAN dengan urutan alfabetis
$pair = urutkan_role_id_pair($login_role_id, $receiver_role_id);
$id_pengguna_a = $pair[0];
$id_pengguna_b = $pair[1];

// Cek apakah percakapan sudah ada
$check_query = "SELECT id_percakapan FROM percakapan WHERE id_pengguna_a = ? AND id_pengguna_b = ?";
$check_stmt = $conn->prepare($check_query);
$check_stmt->bind_param('ss', $id_pengguna_a, $id_pengguna_b);
$check_stmt->execute();
$check_result = $check_stmt->get_result();
$conversation_exists = $check_result->num_rows > 0;
$check_stmt->close();

if ($conversation_exists) {
    // UPDATE
    $update_query = "UPDATE percakapan SET id_pesan_terakhir = ?, waktu_update = ? WHERE id_pengguna_a = ? AND id_pengguna_b = ?";
    $update_stmt = $conn->prepare($update_query);
    $update_stmt->bind_param('isss', $last_insert_id, $now, $id_pengguna_a, $id_pengguna_b);
    if (!$update_stmt->execute()) {
        http_response_code(500);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Update percakapan failed']);
        $update_stmt->close();
        $conn->close();
        exit;
    }
    $update_stmt->close();
} else {
    // INSERT
    $insert_conv_query = <<<SQL
        INSERT INTO percakapan (id_pengguna_a, id_pengguna_b, id_pesan_terakhir, waktu_update)
        VALUES (?, ?, ?, ?)
    SQL;
    
    $insert_conv_stmt = $conn->prepare($insert_conv_query);
    $insert_conv_stmt->bind_param('ssis', $id_pengguna_a, $id_pengguna_b, $last_insert_id, $now);
    if (!$insert_conv_stmt->execute()) {
        http_response_code(500);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Insert percakapan failed']);
        $insert_conv_stmt->close();
        $conn->close();
        exit;
    }
    $insert_conv_stmt->close();
}

$conn->close();

header('Content-Type: application/json');
echo json_encode([
    'success' => true,
    'id_pesan' => $last_insert_id,
    'waktu_kirim' => $now
]);
?>
