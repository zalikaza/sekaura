<?php
/**
 * fetch_kontak.php - Auto-generate kontak dari relasi database
 * Mengembalikan JSON array dari semua kontak yang sudah terhubung
 */

// Ensure session is started properly
if (session_status() === PHP_SESSION_NONE) { 
    session_start();
}

// Debug: Log request
// error_log("fetch_kontak.php called, session_id: " . session_id() . ", user: " . json_encode($_SESSION['user'] ?? null));

// Auth guard
if (empty($_SESSION['user']) || empty($_SESSION['user']['id']) || empty($_SESSION['user']['role'])) {
    http_response_code(401);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Unauthorized', 'debug' => $_SESSION]);
    exit;
}

require_once __DIR__ . '/chat_utils.php';

mysqli_report(MYSQLI_REPORT_OFF);
$conn = @new mysqli('localhost', 'root', '', 'absensi');
$dbAvailable = $conn && !$conn->connect_errno;

if (!$dbAvailable) {
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Database tidak tersedia']);
    exit;
}

// Ambil role & ID login user
$login_role = $_SESSION['user']['role'] ?? 'user';
$login_id = (int)($_SESSION['user']['id'] ?? 0);
$login_role_id = gabung_role_id($login_role, $login_id);

$contacts = [];

// ===== LOGIC: Generate Kontak berdasarkan Relasi Database =====

if ($login_role === 'user') {
    // User (Sekretaris) bisa chat dengan:
    // 1. Semua walikelas di kelas yang user kelola (via user_kelas -> kelas -> walikelas)
    // 2. Semua guru piket (static, karena guru piket terhubung dengan semua sekretaris)
    
    // 1. Ambil walikelas dari kelas yang user miliki
    $query_walikelas = <<<SQL
        SELECT DISTINCT w.id_walikelas, w.nama_walikelas
        FROM user_kelas uk
        JOIN kelas k ON k.id_kelas = uk.id_kelas
        JOIN walikelas w ON w.id_kelas = k.id_kelas
        WHERE uk.id_user = ?
        ORDER BY w.nama_walikelas
    SQL;
    
    $stmt = $conn->prepare($query_walikelas);
    if ($stmt) {
        $stmt->bind_param('i', $login_id);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $wali_role_id = gabung_role_id('walikelas', (int)$row['id_walikelas']);
            $contacts[] = [
                'contact_role_id' => $wali_role_id,
                'contact_name' => $row['nama_walikelas'] ?? 'Wali Kelas',
                'contact_role' => 'Wali Kelas',
                'preview' => '',
                'unread_count' => 0,
                'waktu_update' => null
            ];
        }
        $stmt->close();
    }
    
    // 2. Ambil semua guru piket
    $query_piket = 'SELECT id_piket, username FROM piket ORDER BY username';
    $stmt = $conn->prepare($query_piket);
    if ($stmt) {
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $piket_role_id = gabung_role_id('piket', (int)$row['id_piket']);
            $piket_name = !empty($row['username']) ? $row['username'] : ('Guru Piket ' . $row['id_piket']);
            $contacts[] = [
                'contact_role_id' => $piket_role_id,
                'contact_name' => $piket_name,
                'contact_role' => 'Guru Piket',
                'preview' => '',
                'unread_count' => 0,
                'waktu_update' => null
            ];
        }
        $stmt->close();
    }
    
} elseif ($login_role === 'walikelas') {
    // Wali Kelas bisa chat dengan:
    // 1. Semua user (sekretaris) di kelas yang sama
    // 2. Semua guru piket
    
    // 1. Ambil user di kelas yang sama
    $query_users = <<<SQL
        SELECT DISTINCT u.id_user, u.nama, u.nama_kelas
        FROM walikelas w
        JOIN kelas k ON k.id_kelas = w.id_kelas
        JOIN user_kelas uk ON uk.id_kelas = k.id_kelas
        JOIN user u ON u.id_user = uk.id_user
        WHERE w.id_walikelas = ?
        ORDER BY u.nama
    SQL;
    
    $stmt = $conn->prepare($query_users);
    if ($stmt) {
        $stmt->bind_param('i', $login_id);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $user_role_id = gabung_role_id('user', (int)$row['id_user']);

            $nama = $row['nama'] ?? 'User';
            $nama_kelas = trim($row['nama_kelas'] ?? '');
            $display_name = $nama_kelas !== '' ? ($nama . ' - ' . $nama_kelas) : $nama;

            $contacts[] = [
                'contact_role_id' => $user_role_id,
                'contact_name' => $display_name,
                'contact_role' => 'Sekretaris',
                'preview' => '',
                'unread_count' => 0,
                'waktu_update' => null
            ];
        }
        $stmt->close();
    }
    
    // 2. Ambil semua guru piket
    $query_piket = 'SELECT id_piket, username FROM piket ORDER BY username';
    $stmt = $conn->prepare($query_piket);
    if ($stmt) {
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $piket_role_id = gabung_role_id('piket', (int)$row['id_piket']);
            $piket_name = !empty($row['username']) ? $row['username'] : ('Guru Piket ' . $row['id_piket']);
            $contacts[] = [
                'contact_role_id' => $piket_role_id,
                'contact_name' => $piket_name,
                'contact_role' => 'Guru Piket',
                'preview' => '',
                'unread_count' => 0,
                'waktu_update' => null
            ];
        }
        $stmt->close();
    }
    
} elseif ($login_role === 'piket') {
    // Guru Piket bisa chat dengan:
    // Semua user (sekretaris)
    
    $query_users = 'SELECT id_user, nama, nama_kelas FROM user ORDER BY nama';
    $stmt = $conn->prepare($query_users);
    if ($stmt) {
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $user_role_id = gabung_role_id('user', (int)$row['id_user']);
            
            $nama = $row['nama'] ?? 'User';
            $nama_kelas = trim($row['nama_kelas'] ?? '');
            $display_name = $nama_kelas !== '' ? ($nama . ' - ' . $nama_kelas) : $nama;

            $contacts[] = [
                'contact_role_id' => $user_role_id,
                'contact_name' => $display_name,
                'contact_role' => 'Sekretaris',
                'preview' => '',
                'unread_count' => 0,
                'waktu_update' => null
            ];
        }
        $stmt->close();
    }
}

// ===== Enrich dengan data dari tabel percakapan (preview, unread, waktu_update) =====
if (!empty($contacts)) {
    // Query untuk mendapatkan percakapan yang ada
    $percakapan_map = [];
    $query_percakapan = <<<SQL
        SELECT id_pengguna_a, id_pengguna_b, id_pesan_terakhir, waktu_update
        FROM percakapan
        WHERE (id_pengguna_a = ? OR id_pengguna_b = ?)
    SQL;
    
    $stmt = $conn->prepare($query_percakapan);
    if ($stmt) {
        $stmt->bind_param('ss', $login_role_id, $login_role_id);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $opponent = ($row['id_pengguna_a'] === $login_role_id) ? $row['id_pengguna_b'] : $row['id_pengguna_a'];
            $percakapan_map[$opponent] = [
                'waktu_update' => $row['waktu_update'],
                'id_pesan_terakhir' => (int)$row['id_pesan_terakhir']
            ];
        }
        $stmt->close();
    }
    
    // Update contacts dengan data percakapan
    foreach ($contacts as &$c) {
        if (isset($percakapan_map[$c['contact_role_id']])) {
            $pc = $percakapan_map[$c['contact_role_id']];
            $c['waktu_update'] = $pc['waktu_update'];
            
            // Ambil preview dari pesan terakhir
            if ($pc['id_pesan_terakhir'] > 0) {
                $query_preview = 'SELECT isi_pesan FROM pesan WHERE id_pesan = ? LIMIT 1';
                $stmt_preview = $conn->prepare($query_preview);
                if ($stmt_preview) {
                    $stmt_preview->bind_param('i', $pc['id_pesan_terakhir']);
                    $stmt_preview->execute();
                    $res_preview = $stmt_preview->get_result();
                    if ($row_preview = $res_preview->fetch_assoc()) {
                        $c['preview'] = $row_preview['isi_pesan'] ?? '';
                    }
                    $stmt_preview->close();
                }
            }
            
            // Count unread untuk percakapan ini
            $query_unread = <<<SQL
                SELECT COUNT(*) as cnt FROM pesan
                WHERE id_penerima = ? AND id_pengirim = ? AND sudah_dibaca = 0
            SQL;
            $stmt_unread = $conn->prepare($query_unread);
            if ($stmt_unread) {
                $stmt_unread->bind_param('ss', $login_role_id, $c['contact_role_id']);
                $stmt_unread->execute();
                $res_unread = $stmt_unread->get_result();
                if ($row_unread = $res_unread->fetch_assoc()) {
                    $c['unread_count'] = (int)$row_unread['cnt'];
                }
                $stmt_unread->close();
            }
        }
    }
    unset($c);
}

// Sort by waktu_update desc (recent first)
usort($contacts, function($a, $b) {
    $aTime = strtotime($a['waktu_update'] ?? '1970-01-01');
    $bTime = strtotime($b['waktu_update'] ?? '1970-01-01');
    return $bTime - $aTime;
});

$conn->close();

header('Content-Type: application/json');
echo json_encode(['success' => true, 'contacts' => $contacts]);
?>

