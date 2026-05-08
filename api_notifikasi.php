<?php
@session_start();
header('Content-Type: application/json');

date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/chat_utils.php';

$login = $_SESSION['user'] ?? null;
if (!$login || !isset($login['id'], $login['role'])) {
  http_response_code(401);
  echo json_encode(['success' => false, 'error' => 'Not authenticated']);
  exit;
}

$login_id = (int)$login['id'];
$login_role = (string)$login['role'];
// Untuk konsistensi dengan chat, sekretaris disimpan sebagai "user-{id}"
$role_for_id = ($login_role === 'sekretaris') ? 'user' : $login_role;
$login_role_id = gabung_role_id($role_for_id, $login_id);

mysqli_report(MYSQLI_REPORT_OFF);
$conn = @new mysqli('localhost', 'root', '', 'absensi');
if (!$conn || $conn->connect_errno) {
  http_response_code(500);
  echo json_encode(['success' => false, 'error' => 'Database error']);
  exit;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$mode = $_GET['mode'] ?? 'list';

function format_relative_time(string $dt): string {
  $ts = strtotime($dt);
  if (!$ts) return '';
  $now = time();
  $diff = max(0, $now - $ts);
  if ($diff < 60) return 'Baru saja';
  if ($diff < 3600) return floor($diff/60) . 'm';
  if ($diff < 86400) return floor($diff/3600) . 'h';
  $days = floor($diff/86400);
  return $days . 'h';
}

if ($mode === 'list' && $method === 'GET') {
  $items = [];
  if ($stmt = $conn->prepare('SELECT id_notifikasi, id_penerima, judul, konten, url_tujuan, waktu, dibaca FROM notifikasi WHERE id_penerima = ? ORDER BY waktu DESC LIMIT 30')) {
    $stmt->bind_param('s', $login_role_id);
    if ($stmt->execute()) {
      $res = $stmt->get_result();
      while ($row = $res->fetch_assoc()) {
        $row['id_notifikasi'] = (int)$row['id_notifikasi'];
        $row['dibaca'] = (int)$row['dibaca'] ? 1 : 0;
        $row['waktu_label'] = $row['waktu'] ? format_relative_time($row['waktu']) : '';
        $items[] = $row;
      }
    }
    $stmt->close();
  }
  $unread = 0;
  foreach ($items as $it) if (!$it['dibaca']) $unread++;

  echo json_encode(['success' => true, 'items' => $items, 'unread' => $unread]);
  $conn->close();
  exit;
}

if ($mode === 'mark_all' && $method === 'POST') {
  if ($stmt = $conn->prepare('UPDATE notifikasi SET dibaca = 1 WHERE id_penerima = ? AND dibaca = 0')) {
    $stmt->bind_param('s', $login_role_id);
    $stmt->execute();
    $stmt->close();
  }
  echo json_encode(['success' => true]);
  $conn->close();
  exit;
}

if ($mode === 'mark_one' && $method === 'POST') {
  $payload = json_decode(file_get_contents('php://input'), true) ?: [];
  $id = isset($payload['id']) ? (int)$payload['id'] : 0;
  if ($id > 0 && ($stmt = $conn->prepare('UPDATE notifikasi SET dibaca = 1 WHERE id_notifikasi = ? AND id_penerima = ?'))) {
    $stmt->bind_param('is', $id, $login_role_id);
    $stmt->execute();
    $stmt->close();
  }
  echo json_encode(['success' => true]);
  $conn->close();
  exit;
}

if ($mode === 'piket_reminder' && $method === 'POST') {
  // Hanya guru piket yang boleh mengirim pengingat absensi
  if ($login_role !== 'piket') {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Hanya guru piket yang dapat mengirim pengingat absensi']);
    $conn->close();
    exit;
  }

  $payload = json_decode(file_get_contents('php://input'), true) ?: [];
  $id_kelas = isset($payload['id_kelas']) ? (int)$payload['id_kelas'] : 0;
  $label = trim($payload['label'] ?? '');

  if ($id_kelas <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Data kelas tidak valid']);
    $conn->close();
    exit;
  }

  // Ambil semua sekretaris (user) yang memegang kelas ini
  $users = [];
  if ($st = $conn->prepare('SELECT id_user FROM user_kelas WHERE id_kelas = ?')) {
    $st->bind_param('i', $id_kelas);
    if ($st->execute()) {
      $res = $st->get_result();
      while ($row = $res->fetch_assoc()) {
        $users[] = (int)$row['id_user'];
      }
    }
    $st->close();
  }

  if (!$users) {
    echo json_encode(['success' => false, 'error' => 'Tidak ada sekretaris untuk kelas ini']);
    $conn->close();
    exit;
  }

  // Jelaskan bahwa pengingat ini berasal dari Guru Piket
  $judul_base = 'Guru Piket: Pengingat Absen ' . ($label !== '' ? $label : ('Kelas ID ' . $id_kelas));
  $konten = 'Guru Piket mengingatkan untuk segera melakukan absensi kehadiran hari ini.';
  $url = 'beranda.php';
  $created = 0;

  // Siapkan statement cek dan insert
  $checkSql = 'SELECT 1 FROM notifikasi WHERE id_penerima = ? AND judul = ? AND DATE(waktu) = CURDATE() LIMIT 1';
  $insertSql = 'INSERT INTO notifikasi (id_penerima, judul, konten, url_tujuan, waktu, dibaca) VALUES (?, ?, ?, ?, NOW(), 0)';

  $checkStmt = $conn->prepare($checkSql);
  $insertStmt = $conn->prepare($insertSql);

  if ($checkStmt && $insertStmt) {
    foreach ($users as $uid) {
      $id_penerima = 'user-' . (int)$uid;
      $judul = $judul_base;

      // Cek apakah sudah ada pengingat hari ini untuk user + kelas ini
      $checkStmt->bind_param('ss', $id_penerima, $judul);
      if ($checkStmt->execute()) {
        $r = $checkStmt->get_result();
        $already = $r && $r->fetch_row();
      } else {
        $already = false;
      }

      if ($already) {
        continue;
      }

      $insertStmt->bind_param('ssss', $id_penerima, $judul, $konten, $url);
      if ($insertStmt->execute()) {
        $created++;
      }
    }
  }

  if ($checkStmt) $checkStmt->close();
  if ($insertStmt) $insertStmt->close();

  echo json_encode(['success' => true, 'created' => $created]);
  $conn->close();
  exit;
}

if ($mode === 'wali_reminder' && $method === 'POST') {
  // Hanya wali kelas yang boleh mengirim pengingat ini
  if ($login_role !== 'walikelas') {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Hanya wali kelas yang dapat mengirim pengingat ini']);
    $conn->close();
    exit;
  }

  $payload = json_decode(file_get_contents('php://input'), true) ?: [];
  $id_kelas = isset($payload['id_kelas']) ? (int)$payload['id_kelas'] : 0;
  $label = trim($payload['label'] ?? '');

  if ($id_kelas <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Data kelas tidak valid']);
    $conn->close();
    exit;
  }

  // Ambil semua sekretaris (user) yang memegang kelas ini
  $users = [];
  if ($st = $conn->prepare('SELECT id_user FROM user_kelas WHERE id_kelas = ?')) {
    $st->bind_param('i', $id_kelas);
    if ($st->execute()) {
      $res = $st->get_result();
      while ($row = $res->fetch_assoc()) {
        $users[] = (int)$row['id_user'];
      }
    }
    $st->close();
  }

  if (!$users) {
    echo json_encode(['success' => false, 'error' => 'Tidak ada sekretaris untuk kelas ini']);
    $conn->close();
    exit;
  }

  $judul_base = 'Wali Kelas: Pengingat Absen ' . ($label !== '' ? $label : ('Kelas ID ' . $id_kelas));
  $konten = 'Wali kelas mengingatkan untuk segera melakukan absensi kehadiran hari ini.';
  $url = 'beranda.php';
  $created = 0;

  $checkSql = 'SELECT 1 FROM notifikasi WHERE id_penerima = ? AND judul = ? AND DATE(waktu) = CURDATE() LIMIT 1';
  $insertSql = 'INSERT INTO notifikasi (id_penerima, judul, konten, url_tujuan, waktu, dibaca) VALUES (?, ?, ?, ?, NOW(), 0)';

  $checkStmt = $conn->prepare($checkSql);
  $insertStmt = $conn->prepare($insertSql);

  if ($checkStmt && $insertStmt) {
    foreach ($users as $uid) {
      $id_penerima = 'user-' . (int)$uid;
      $judul = $judul_base;

      $checkStmt->bind_param('ss', $id_penerima, $judul);
      if ($checkStmt->execute()) {
        $r = $checkStmt->get_result();
        $already = $r && $r->fetch_row();
      } else {
        $already = false;
      }

      if ($already) continue;

      $insertStmt->bind_param('ssss', $id_penerima, $judul, $konten, $url);
      if ($insertStmt->execute()) $created++;
    }
  }

  if ($checkStmt) $checkStmt->close();
  if ($insertStmt) $insertStmt->close();

  echo json_encode(['success' => true, 'created' => $created]);
  $conn->close();
  exit;
}

http_response_code(400);
echo json_encode(['success' => false, 'error' => 'Invalid mode']);
$conn->close();
