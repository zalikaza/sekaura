<?php
/**
 * fetch_kontak_v2.php - Alternatif endpoint dengan better error handling
 */

// Force proper session handling
@session_start();
// Ensure timezone matches local environment
date_default_timezone_set('Asia/Jakarta');

header('Content-Type: application/json');

// Get login info dari session OR dari query params (untuk AJAX)
$login_id = $_SESSION['user']['id'] ?? $_GET['login_id'] ?? null;
$login_role = $_SESSION['user']['role'] ?? $_GET['login_role'] ?? null;

// Auth check
if (!$login_id || !$login_role) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

require_once __DIR__ . '/chat_utils.php';

$conn = new mysqli('localhost', 'root', '', 'absensi');
if ($conn->connect_errno) {
    http_response_code(500);
    echo json_encode(['error' => 'DB connection failed: ' . $conn->connect_error]);
    exit;
}

$login_id = (int)$login_id;
// Normalisasi ID chat: khusus sekretaris, gunakan prefix 'user' agar konsisten
// dengan penyimpanan id_pengirim/id_penerima di tabel pesan dan dengan LOGIN_ROLE_ID di UI obrolan.
$chat_role_for_id = ($login_role === 'sekretaris') ? 'user' : $login_role;
$login_role_id = gabung_role_id($chat_role_for_id, $login_id);

$contacts = [];

// DEBUG: log values
error_log("LOGIN_ROLE: '$login_role', LOGIN_ID: $login_id");

// Generate kontak berdasarkan role
if ($login_role === 'sekretaris') {
    // User: ambil walikelas + piket
    
    // Walikelas
    $query = "SELECT DISTINCT w.id_walikelas, w.nama_walikelas 
              FROM user_kelas uk 
              JOIN kelas k ON k.id_kelas = uk.id_kelas 
              JOIN walikelas w ON w.id_kelas = k.id_kelas 
              WHERE uk.id_user = ? 
              ORDER BY w.nama_walikelas";
    
    if ($stmt = $conn->prepare($query)) {
        $stmt->bind_param('i', $login_id);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $contacts[] = [
                'contact_role_id' => gabung_role_id('walikelas', (int)$row['id_walikelas']),
                'contact_name' => $row['nama_walikelas'],
                'contact_role' => 'Wali Kelas'
            ];
        }
        $stmt->close();
    }
    
    // Piket
    $query = "SELECT id_piket, username FROM piket ORDER BY username";
    if ($stmt = $conn->prepare($query)) {
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $contacts[] = [
                'contact_role_id' => gabung_role_id('piket', (int)$row['id_piket']),
                'contact_name' => $row['username'],
                'contact_role' => 'Guru Piket'
            ];
        }
        $stmt->close();
    }
    
} elseif ($login_role === 'walikelas') {
    // Walikelas: ambil user di kelas yang sama + piket
    
    // User
    $query = "SELECT DISTINCT u.id_user, u.nama, u.nama_kelas 
              FROM walikelas w 
              JOIN kelas k ON k.id_kelas = w.id_kelas 
              JOIN user_kelas uk ON uk.id_kelas = k.id_kelas 
              JOIN user u ON u.id_user = uk.id_user 
              WHERE w.id_walikelas = ? 
              ORDER BY u.nama";
    
    if ($stmt = $conn->prepare($query)) {
        $stmt->bind_param('i', $login_id);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $nama = $row['nama'] ?? 'User';
            $nama_kelas = trim($row['nama_kelas'] ?? '');
            $display_name = $nama_kelas !== '' ? ($nama . ' - ' . $nama_kelas) : $nama;

            $contacts[] = [
                'contact_role_id' => gabung_role_id('user', (int)$row['id_user']),
                'contact_name' => $display_name,
                'contact_role' => 'Sekretaris'
            ];
        }
        $stmt->close();
    }
    
    // Piket
    $query = "SELECT id_piket, username FROM piket ORDER BY username";
    if ($stmt = $conn->prepare($query)) {
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $contacts[] = [
                'contact_role_id' => gabung_role_id('piket', (int)$row['id_piket']),
                'contact_name' => $row['username'],
                'contact_role' => 'Guru Piket'
            ];
        }
        $stmt->close();
    }
    
} elseif ($login_role === 'piket') {
    // Piket: ambil semua user
    
    $query = "SELECT id_user, nama, nama_kelas FROM user ORDER BY nama";
    if ($stmt = $conn->prepare($query)) {
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $nama = $row['nama'] ?? 'User';
            $nama_kelas = trim($row['nama_kelas'] ?? '');
            $display_name = $nama_kelas !== '' ? ($nama . ' - ' . $nama_kelas) : $nama;

            $contacts[] = [
                'contact_role_id' => gabung_role_id('user', (int)$row['id_user']),
                'contact_name' => $display_name,
                'contact_role' => 'Sekretaris'
            ];
        }
        $stmt->close();
    }
}

$conn->close();
// Enrich contacts: last message preview, waktu_update, unread_count
$conn = new mysqli('localhost', 'root', '', 'absensi');
if (!$conn->connect_errno) {
    foreach ($contacts as &$c) {
        $contact_id = $c['contact_role_id'];
        // waktu_update from percakapan
        $waktu = null;
        $preview = null;
        $unread = 0;

        // percakapan table does not have waktu_update in this schema; only id_pesan_terakhir
        $q = "SELECT id_pesan_terakhir FROM percakapan WHERE (id_pengguna_a = ? AND id_pengguna_b = ?) OR (id_pengguna_a = ? AND id_pengguna_b = ?) LIMIT 1";
        if ($s = $conn->prepare($q)) {
            $s->bind_param('ssss', $contact_id, $login_role_id, $login_role_id, $contact_id);
            $s->execute();
            $r = $s->get_result();
            if ($row = $r->fetch_assoc()) {
                if (!empty($row['id_pesan_terakhir'])) {
                    $q2 = "SELECT konten, waktu_kirim FROM pesan WHERE id_pesan = ? LIMIT 1";
                    if ($s2 = $conn->prepare($q2)) {
                        $s2->bind_param('i', $row['id_pesan_terakhir']);
                        $s2->execute();
                        $r2 = $s2->get_result();
                        if ($r2row = $r2->fetch_assoc()) {
                            $preview = $r2row['konten'];
                            if (empty($waktu) && !empty($r2row['waktu_kirim'])) $waktu = $r2row['waktu_kirim'];
                        }
                        $s2->close();
                    }
                }
            }
            $s->close();
        }

        // Fallback: if no percakapan row or no preview found, try to fetch the last message
        // directly from `pesan` table (covers cases where percakapan wasn't created yet).
        if (empty($preview)) {
            $qFallback = "SELECT konten, waktu_kirim FROM pesan WHERE (id_pengirim = ? AND id_penerima = ?) OR (id_pengirim = ? AND id_penerima = ?) ORDER BY waktu_kirim DESC LIMIT 1";
                $dbg = "FALLBACK_SQL for contact={$contact_id} login={$login_role_id} | SQL=" . $qFallback . "\n";
                @file_put_contents(__DIR__ . '/api_kontak_debug.log', $dbg, FILE_APPEND);
                $sf = $conn->prepare($qFallback);
                if (!$sf) {
                    @file_put_contents(__DIR__ . '/api_kontak_debug.log', "prepare_failed: " . $conn->error . "\n", FILE_APPEND);
                } else {
                    $sf->bind_param('ssss', $contact_id, $login_role_id, $login_role_id, $contact_id);
                    $sf->execute();
                    $rf = $sf->get_result();
                    if ($frow = $rf->fetch_assoc()) {
                        if (empty($preview) && !empty($frow['konten'])) $preview = $frow['konten'];
                        if (empty($waktu) && !empty($frow['waktu_kirim'])) $waktu = $frow['waktu_kirim'];
                    }
                    $sf->close();
                }
        }

        // unread count where pengirim = contact_id and penerima = login_role_id
        $q3 = "SELECT COUNT(*) as cnt FROM pesan WHERE id_pengirim = ? AND id_penerima = ? AND sudah_dibaca = 0";
        if ($s3 = $conn->prepare($q3)) {
            $s3->bind_param('ss', $contact_id, $login_role_id);
            $s3->execute();
            $r3 = $s3->get_result();
            if ($r3row = $r3->fetch_assoc()) $unread = (int)$r3row['cnt'];
            $s3->close();
        }

        $c['preview'] = $preview ?? '';
        $c['waktu_update'] = $waktu ?? null;
        $c['unread_count'] = $unread;
            // DEBUG: write debug info to file for inspection
            @file_put_contents(__DIR__ . '/api_kontak_debug.log', date('c') . " | contact={$contact_id} preview_len=" . strlen($c['preview']) . " waktu=" . ($c['waktu_update']??'NULL') . " unread={$c['unread_count']}\n", FILE_APPEND);
    }
    $conn->close();
}

echo json_encode(['success' => true, 'contacts' => $contacts]);
?>
