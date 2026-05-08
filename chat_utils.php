<?php
/**
 * Utility functions untuk sistem obrolan
 * Digunakan oleh fetch_kontak.php, fetch_pesan.php, kirim_pesan.php
 */

/**
 * Memecah Role ID Gabungan (format: "role-id") menjadi array asosiatif
 * @param string $role_id_gabungan Format: "walikelas-1", "user-5", "piket-2"
 * @return array|false Array dengan keys 'role' dan 'id', atau false jika format invalid
 */
function pecah_role_id($role_id_gabungan) {
    if (!$role_id_gabungan || !is_string($role_id_gabungan)) {
        return false;
    }
    
    $parts = explode('-', $role_id_gabungan, 2);
    if (count($parts) !== 2 || !is_numeric($parts[1])) {
        return false;
    }
    
    return [
        'role' => $parts[0],
        'id' => (int)$parts[1]
    ];
}

/**
 * Ambil nama pengguna berdasarkan role dan ID
 * @param string $role Role pengguna ('user', 'walikelas', 'piket')
 * @param int $id ID numerik dari tabel role
 * @param mysqli $conn Koneksi database
 * @return string|null Nama pengguna atau null jika tidak ditemukan
 */
function get_nama_pengguna($role, $id, $conn) {
    $role = preg_replace('/[^a-z]/', '', $role);
    $id = (int)$id;
    
    $nama_field = '';
    $table = '';
    $id_field = '';
    
    switch ($role) {
        case 'user':
            $table = 'user';
            $id_field = 'id_user';
            $nama_field = 'nama';
            break;
        case 'walikelas':
            $table = 'walikelas';
            $id_field = 'id_walikelas';
            $nama_field = 'nama_walikelas';
            break;
        case 'piket':
            $table = 'piket';
            $id_field = 'id_piket';
            $nama_field = 'username';  // Gunakan username karena tidak ada nama_piket
            break;
        default:
            return null;
    }
    
    if (!$table || !$id_field || !$nama_field) return null;
    
    $query = "SELECT `$nama_field` FROM `$table` WHERE `$id_field` = ?";
    $stmt = $conn->prepare($query);
    if (!$stmt) return null;
    
    $stmt->bind_param('i', $id);
    if (!$stmt->execute()) {
        $stmt->close();
        return null;
    }
    
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    
    return $row ? $row[$nama_field] : null;
}

/**
 * Gabungkan role dan id menjadi role_id
 * @param string $role
 * @param int $id
 * @return string Format: "role-id"
 */
function gabung_role_id($role, $id) {
    return $role . '-' . (int)$id;
}

/**
 * Urutkan dua role ID secara alfabetis untuk konsistensi percakapan
 * @param string $role_id_1
 * @param string $role_id_2
 * @return array Array dengan 2 elemen, terurut alfabetis
 */
function urutkan_role_id_pair($role_id_1, $role_id_2) {
    $pair = [$role_id_1, $role_id_2];
    sort($pair);
    return $pair;
}
?>
