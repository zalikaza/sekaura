<?php
require_once __DIR__.'/menu.php';
require_once __DIR__.'/data_dummy.php';  // Integrasi dengan data dummy untuk fallback

// Koneksi database
mysqli_report(MYSQLI_REPORT_OFF);
$conn = @new mysqli('localhost','root','', 'absensi');
$dbAvailable = $conn && !$conn->connect_errno;

// Mendapatkan nilai filter dari form
$selectedClass = isset($_GET['kelas']) ? $_GET['kelas'] : '';
$selectedMonth = isset($_GET['bulan']) ? $_GET['bulan'] : date('n');
$selectedYear = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');

// Ambil data kelas dari database (untuk user yang login)
$classes = [];
$kelasData = [];
$userId = (int)($_SESSION['user']['id'] ?? 0);

if ($dbAvailable && $userId > 0) {
    // Query kelas yang terkait dengan user
    if ($stmt = $conn->prepare('
        SELECT k.id_kelas, k.kelas, k.jurusan 
        FROM kelas k 
        INNER JOIN user_kelas uk ON k.id_kelas = uk.id_kelas 
        WHERE uk.id_user = ? 
        ORDER BY k.kelas ASC
    ')) {
        $stmt->bind_param('i', $userId);
        if ($stmt->execute()) {
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $kelasData[] = $row;
                // Build display name: "kelas jurusan" jika jurusan ada, hanya "kelas" jika NULL
                $displayName = !empty($row['jurusan']) ? $row['kelas'] . ' ' . $row['jurusan'] : $row['kelas'];
                $classes[] = [
                    'id' => $row['id_kelas'],
                    'display' => $displayName,
                    'kelas' => $row['kelas'],
                    'jurusan' => $row['jurusan']
                ];
            }
        }
        $stmt->close();
    }
} else {
    // Fallback ke data dummy jika DB tidak tersedia
    $kelasData = get_kelas();
    foreach ($kelasData as $kelas) {
        $displayName = !empty($kelas['jurusan']) ? $kelas['nama_kelas'] . ' ' . $kelas['jurusan'] : $kelas['nama_kelas'];
        $classes[] = [
            'id' => $kelas['id'],
            'display' => $displayName,
            'kelas' => $kelas['nama_kelas'],
            'jurusan' => $kelas['jurusan'] ?? null
        ];
    }
}

// Ambil data siswa berdasarkan kelas yang dipilih
$students = [];
$kelasId = null;
$selectedClassData = null;

if ($selectedClass) {
    // Cari ID kelas berdasarkan display name (format baru)
    foreach ($classes as $classItem) {
        if ($classItem['display'] == $selectedClass) {
            $kelasId = $classItem['id'];
            $selectedClassData = $classItem;
            break;
        }
    }
    
    if ($kelasId) {
        if ($dbAvailable) {
            // Ambil data murid dari database
            if ($stmt = $conn->prepare('
                SELECT id_murid, nama, nis 
                FROM murid 
                WHERE id_kelas = ? 
                ORDER BY nama ASC
            ')) {
                $stmt->bind_param('i', $kelasId);
                if ($stmt->execute()) {
                    $result = $stmt->get_result();
                    while ($row = $result->fetch_assoc()) {
                        $students[] = [
                            'id' => $row['id_murid'],
                            'name' => $row['nama'],
                            'gender' => 'L',
                            'nis' => $row['nis']
                        ];
                    }
                }
                $stmt->close();
            }
        } else {
            // Fallback ke data dummy
            $muridData = get_murid_by_kelas($kelasId);
            foreach ($muridData as $index => $murid) {
                $students[] = [
                    'id' => $murid['id'],
                    'name' => $murid['nama'],
                    'gender' => 'L',
                    'nis' => $murid['nis']
                ];
            }
        }
    }
}

// Fungsi untuk mendapatkan status kehadiran
function getAttendanceStatus($id, $day, $selectedYear, $selectedMonth, $conn, $dbAvailable) {
    $tanggal = date('Y-m-d', mktime(0, 0, 0, $selectedMonth, $day, $selectedYear));
    
    // Cek apakah hari weekend terlebih dahulu
    $dayOfWeek = date('N', strtotime($tanggal));
    if ($dayOfWeek >= 6) { // Sabtu (6) dan Minggu (7)
        return '-';
    }
    
    // Cek apakah tanggal sudah terlewat (bukan hari masa depan)
    $currentDate = new DateTime();
    $checkDate = new DateTime($tanggal);
    if ($checkDate > $currentDate) {
        return ''; // Kosong untuk hari yang belum terlewat
    }
    
    // Jika bukan weekend, cek dari database
    if ($dbAvailable) {
        // Query dari database
        if ($stmt = $conn->prepare('
            SELECT jenis 
            FROM absensi 
            WHERE id_murid = ? AND tanggal = ? 
            LIMIT 1
        ')) {
            $stmt->bind_param('is', $id, $tanggal);
            if ($stmt->execute()) {
                $result = $stmt->get_result();
                if ($row = $result->fetch_assoc()) {
                    $status = $row['jenis'];
                    $mapping = [
                        'hadir' => 'H',
                        'Hadir' => 'H',
                        'izin' => 'I',
                        'Izin' => 'I',
                        'sakit' => 'S',
                        'Sakit' => 'S',
                        'alpa' => 'A',
                        'Alpa' => 'A',
                        'alfa' => 'A',
                        'Alfa' => 'A'
                    ];
                    
                    return isset($mapping[$status]) ? $mapping[$status] : 'A';
                } else {
                    return ''; // Kosong jika tidak ada data absensi
                }
            }
            $stmt->close();
        }
    } else {
        // Fallback ke data dummy
        $absensi = get_absen($id, $tanggal);
        if ($absensi) {
            $status = $absensi['status_absen'];
            $mapping = [
                'Hadir' => 'H',
                'Izin' => 'I',
                'Sakit' => 'S',
                'Alpa' => 'A',
                'Alfa' => 'A'
            ];
            return isset($mapping[$status]) ? $mapping[$status] : 'A';
        } else {
            return ''; // Kosong jika tidak ada data absensi
        }
    }
    
    return ''; // Kosong jika tidak ada data (hanya untuk hari kerja)
}

// Fungsi untuk mendapatkan kelas status
function getStatusClass($status) {
    $statusClasses = [
        'H' => 'agenda-status-hadir',
        'I' => 'agenda-status-izin',
        'S' => 'agenda-status-sakit',
        'A' => 'agenda-status-alpa',
        '-' => 'agenda-status-weekend', // Kelas baru untuk weekend
        '' => 'agenda-status-empty' // Kosong untuk data yang belum ada
    ];
    return isset($statusClasses[$status]) ? $statusClasses[$status] : 'agenda-status-empty';
}

// Jumlah hari dalam bulan yang dipilih
$daysInMonth = cal_days_in_month(CAL_GREGORIAN, $selectedMonth, $selectedYear);

// Nama bulan
$bulanNames = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 
               'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

// Hitung statistik
$totalStudents = count($students);
$totalHadir = 0;
$totalIzin = 0;
$totalSakit = 0;
$totalAlpa = 0;
$totalWeekend = 0;

// Hitung hari weekend
for ($day = 1; $day <= $daysInMonth; $day++) {
    $dayOfWeek = date('N', strtotime("$selectedYear-$selectedMonth-$day"));
    if ($dayOfWeek >= 6) { // Sabtu (6) dan Minggu (7)
        $totalWeekend++;
    }
}

// Generate data kehadiran untuk setiap siswa
$attendanceData = [];
foreach ($students as $student) {
    $studentAttendance = [
        'id' => $student['id'],
        'name' => $student['name'],
        'gender' => $student['gender'],
        'nis' => $student['nis'] ?? '',
        'days' => [],
        'hadirCount' => 0,
        'sakitCount' => 0,
        'izinCount' => 0,
        'alpaCount' => 0,
        'presentaseHadir' => 0,
    ];
    
    for ($day = 1; $day <= $daysInMonth; $day++) {
        $status = getAttendanceStatus($student['id'], $day, $selectedYear, $selectedMonth, $conn, $dbAvailable);
        $studentAttendance['days'][$day] = $status;
        
        // Hanya hitung untuk hari kerja (bukan weekend dan bukan kosong)
        $dayOfWeek = date('N', strtotime("$selectedYear-$selectedMonth-$day"));
        $isWeekend = ($dayOfWeek >= 6);
        
        if (!$isWeekend && $status !== '') { // Tidak hitung jika status kosong
            if ($status === 'H') {
                $studentAttendance['hadirCount']++;
                $totalHadir++;
            } else if ($status === 'I') {
                $studentAttendance['izinCount']++;
                $totalIzin++;
            } else if ($status === 'S') {
                $studentAttendance['sakitCount']++;
                $totalSakit++;
            } else if ($status === 'A') {
                $studentAttendance['alpaCount']++;
                $totalAlpa++;
            }
        }
    }

    // Presentase hadir per siswa dari total hari kerja
    $totalWorkingDays = $daysInMonth - $totalWeekend;
    if ($totalWorkingDays > 0) {
        $studentAttendance['presentaseHadir'] = round(($studentAttendance['hadirCount'] / $totalWorkingDays) * 100);
    }
    
    $attendanceData[] = $studentAttendance;
}

// Hitung rata-rata kehadiran
$totalWorkingDays = $daysInMonth - $totalWeekend;
$rataHadir = 0;
if ($totalWorkingDays > 0 && $totalStudents > 0) {
    $rataHadir = round((($totalHadir / ($totalStudents * $totalWorkingDays)) * 100), 1);
}

ob_start();
?>

<!-- Library untuk Export PDF -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

<style>
/* ===== AGENDA STYLES ===== */
/* Sesuaikan dengan CSS variables dari sekre.css */
:root {
    --primary: #22c55e;
    --primary-dark: #16a34a;
    --bg: #f5f7fb;
    --surface: #ffffff;
    --text: #334155;
    --text-primary: #334155;
    --text-secondary: #64748b;
    --muted: #64748b;
    --card-bg: #ffffff;
    --bg-secondary: #f8fafc;
    --border-color: rgba(148,163,184,.22);
    --border-light: rgba(148,163,184,.15);
    --hover-bg: rgba(2,6,23,.04);
    --shadow: 0 12px 30px rgba(2,6,23,.08);
    --input-bg: #ffffff;
    --weekend-bg: #f3f4f6;
    --weekend-text: #9ca3af;
}

html[data-theme="dark"] {
    --primary: #22c55e;
    --primary-dark: #1aa34e;
    --bg: #0b1220;
    --surface: #0f172a;
    --text: #e2e8f0;
    --text-primary: #e2e8f0;
    --text-secondary: #94a3b8;
    --muted: #94a3b8;
    --card-bg: #0f172a;
    --bg-secondary: #1e293b;
    --border-color: rgba(148,163,184,.20);
    --border-light: rgba(148,163,184,.12);
    --hover-bg: rgba(255,255,255,.04);
    --shadow: 0 12px 30px rgba(0,0,0,.40);
    --input-bg: #1e293b;
    --weekend-bg: #1e293b;
    --weekend-text: #6b7280;
}

.agenda-container {
    padding: 0;
    max-width: 100%;
    margin: 0 auto;
    font-family: 'Inter', -apple-system, Segoe UI, Roboto, sans-serif;
}

/* ===== HEADER CARD ===== */
.agenda-header-card {
    background: var(--card-bg);
    border-radius: 16px;
    padding: 20px;
    margin-bottom: 16px;
    border: 1px solid var(--border-color);
    box-shadow: var(--shadow);
}

.agenda-header-card h1 {
    font-size: 20px;
    font-weight: 700;
    color: var(--text-primary);
    letter-spacing: -0.3px;
    margin: 0 0 2px 0;
    font-family: 'Inter', sans-serif;
}

.agenda-header-card .subtitle {
    color: var(--text-secondary);
    font-size: 13px;
    margin: 0;
    font-family: 'Inter', sans-serif;
}

.agenda-header-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    gap: 16px;
}

.agenda-button-group {
    display: flex;
    gap: 10px;
    flex-wrap: nowrap;
}

/* Buttons */
.agenda-btn {
    padding: 8px 14px;
    border-radius: 10px;
    border: none;
    cursor: pointer;
    font-size: 13px;
    font-weight: 500;
    display: flex;
    align-items: center;
    gap: 6px;
    transition: all 0.2s ease;
    font-family: 'Inter', -apple-system, sans-serif;
    text-decoration: none;
}

.agenda-btn-primary {
    background: var(--primary);
    color: white;
}

.agenda-btn-primary:hover {
    background: var(--primary-dark);
    transform: translateY(-1px);
}

.agenda-btn-secondary {
    background: var(--bg-secondary);
    color: var(--text-primary);
    border: 1px solid var(--border-color);
}

.agenda-btn-secondary:hover {
    background: var(--hover-bg);
    transform: translateY(-1px);
}

/* ===== FILTERS ===== */
.agenda-filters {
    display: flex;
    gap: 12px;
    margin-bottom: 20px;
    flex-wrap: wrap;
}

.agenda-filter-group {
    flex: 1;
    min-width: 160px;
}

.agenda-filter-group label {
    display: block;
    font-size: 12px;
    font-weight: 600;
    color: var(--text-primary);
    margin-bottom: 6px;
    font-family: 'Inter', sans-serif;
}

/* Dropdown styles - improved for both themes */
.agenda-filter-group select {
    width: 100%;
    padding: 8px 10px;
    border-radius: 10px;
    border: 1px solid var(--border-color);
    background: var(--input-bg);
    color: var(--text-primary);
    font-size: 13px;
    font-family: 'Inter', sans-serif;
    transition: border-color 0.2s, box-shadow 0.2s;
    appearance: none;
    background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3e%3c/svg%3e");
    background-position: right 0.5rem center;
    background-repeat: no-repeat;
    background-size: 1.5em 1.5em;
    padding-right: 2.5rem;
}

/* Dark theme dropdown improvements */
html[data-theme="dark"] .agenda-filter-group select {
    background-color: #2d3748;
    color: #e2e8f0;
    border-color: #4a5568;
}

html[data-theme="dark"] .agenda-filter-group select:focus {
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.3);
}

html[data-theme="dark"] .agenda-filter-group select:hover {
    border-color: #718096;
}

/* Dark theme dropdown options */
html[data-theme="dark"] .agenda-filter-group select option {
    background-color: #2d3748;
    color: #e2e8f0;
    padding: 8px 12px;
}

html[data-theme="dark"] .agenda-filter-group select option:hover {
    background-color: #4a5568;
}

html[data-theme="dark"] .agenda-filter-group select option:checked {
    background-color: var(--primary);
    color: white;
}

/* Light theme dropdown improvements */
html[data-theme="light"] .agenda-filter-group select {
    background-color: white;
    color: #1a202c;
    border-color: #e2e8f0;
}

html[data-theme="light"] .agenda-filter-group select:focus {
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.2);
}

html[data-theme="light"] .agenda-filter-group select:hover {
    border-color: #cbd5e0;
}

/* Light theme dropdown options */
html[data-theme="light"] .agenda-filter-group select option {
    background-color: white;
    color: #1a202c;
    padding: 8px 12px;
}

html[data-theme="light"] .agenda-filter-group select option:hover {
    background-color: #edf2f7;
}

html[data-theme="light"] .agenda-filter-group select option:checked {
    background-color: var(--primary);
    color: white;
}

.agenda-filter-group select:focus {
    outline: none;
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(var(--primary-rgb), 0.2);
}

/* ===== LEGEND ===== */
.agenda-legend-container {
    display: flex;
    justify-content: space-between;
    gap: 30px;
    flex-wrap: wrap;
    margin-top: 20px;
    padding-top: 20px;
    border-top: 1px solid var(--border-color);
}

.agenda-legend-section {
    display: flex;
    flex-direction: column;
}

.agenda-legend-title {
    font-size: 12px;
    font-weight: 700;
    margin-bottom: 8px;
    color: var(--text-primary);
    font-family: 'Inter', sans-serif;
}

.agenda-legend {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
}

.agenda-legend-item {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 12px;
    color: var(--text-secondary);
    font-family: 'Inter', sans-serif;
}

.agenda-legend-box {
    width: 16px;
    height: 16px;
    border-radius: 4px;
    border: 1px solid rgba(0,0,0,0.1);
}

html[data-theme="dark"] .agenda-legend-box {
    border-color: rgba(255,255,255,0.1);
}

/* Status badge styles */
.agenda-status-badge {
    display: inline-block;
    padding: 2px 6px;
    border-radius: 4px;
    font-weight: 600;
    font-size: 11px;
    min-width: 16px;
    text-align: center;
}

.agenda-status-hadir { 
    background: rgba(34,197,94,0.15); 
    color: #059669;
    border: 1px solid rgba(34,197,94,0.3);
}
.agenda-status-izin  { 
    background: rgba(234,179,8,0.15); 
    color: #b45309;
    border: 1px solid rgba(234,179,8,0.3);
}
.agenda-status-sakit { 
    background: rgba(59,130,246,0.15); 
    color: #1d4ed8;
    border: 1px solid rgba(59,130,246,0.3);
}
.agenda-status-alpa  { 
    background: rgba(239,68,68,0.15); 
    color: #b91c1c;
    border: 1px solid rgba(239,68,68,0.3);
}
.agenda-status-weekend { 
    background: var(--weekend-bg); 
    color: var(--weekend-text);
    border: 1px solid var(--border-light);
    font-weight: normal;
}

html[data-theme="dark"] .agenda-status-hadir {
    background: rgba(34,197,94,0.2);
    color: #4ade80;
    border-color: rgba(34,197,94,0.4);
}

html[data-theme="dark"] .agenda-status-izin {
    background: rgba(234,179,8,0.2);
    color: #facc15;
    border-color: rgba(234,179,8,0.4);
}

html[data-theme="dark"] .agenda-status-sakit {
    background: rgba(59,130,246,0.2);
    color: #60a5fa;
    border-color: rgba(59,130,246,0.4);
}

html[data-theme="dark"] .agenda-status-alpa {
    background: rgba(239,68,68,0.2);
    color: #f97373;
    border-color: rgba(239,68,68,0.4);
}

html[data-theme="dark"] .agenda-status-weekend {
    background: rgba(107,114,128,0.2);
    color: #9ca3af;
    border-color: rgba(107,114,128,0.3);
}

.agenda-legend-hadir { background: rgba(34,197,94,0.15); border-color: #22c55e; }
.agenda-legend-izin  { background: rgba(234,179,8,0.15); border-color: #eab308; }
.agenda-legend-sakit { background: rgba(59,130,246,0.15); border-color: #3b82f6; }
.agenda-legend-alpa  { background: rgba(239,68,68,0.15); border-color: #ef4444; }
.agenda-legend-weekend { background: var(--weekend-bg); border-color: var(--weekend-text); }

/* ===== STAT CARDS ===== */
.agenda-stats-container {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
    gap: 12px;
    margin-bottom: 20px;
}

.agenda-stat-card {
    background: var(--card-bg);
    padding: 16px;
    border-radius: 16px;
    border: 1px solid var(--border-color);
    display: flex;
    justify-content: space-between;
    align-items: center;
    transition: transform 0.2s;
}

.agenda-stat-card:hover {
    transform: translateY(-2px);
}

.agenda-stat-info h3 {
    font-size: 12px;
    color: var(--text-secondary);
    margin-bottom: 4px;
    font-weight: 600;
    font-family: 'Inter', sans-serif;
}

.agenda-stat-info p {
    font-size: 20px;
    font-weight: 700;
    color: var(--text-primary);
    margin: 0;
    font-family: 'Inter', sans-serif;
}

.agenda-stat-icon {
    font-size: 24px;
    opacity: 0.5;
}

/* ===== TABLE ===== */
.agenda-table-card {
    background: var(--card-bg);
    border-radius: 16px;
    border: 1px solid var(--border-color);
    margin-bottom: 12px;
    max-width: 100%;
    overflow-x: auto;
    overflow-y: auto;
}

.agenda-table {
    width: max-content;
    min-width: 100%;
    border-collapse: collapse;
    font-size: 12px;
    font-family: 'Inter', sans-serif;
}

.agenda-table thead {
    background: var(--bg-secondary);
    position: sticky;
    top: 0;
    z-index: 10;
}

.agenda-table th {
    padding: 10px;
    color: var(--text-secondary);
    font-weight: 600;
    border-bottom: 1px solid var(--border-color);
    white-space: nowrap;
    text-align: center;
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    font-family: 'Inter', sans-serif;
}

/* Header hari weekend */
.agenda-table th.agenda-day-weekend {
    background: var(--weekend-bg);
    color: var(--weekend-text);
}

.agenda-table td {
    padding: 9px;
    border-bottom: 1px solid var(--border-light);
    color: var(--text-primary);
    text-align: center;
    transition: background 0.2s;
    font-size: 12px;
}

/* Isi kolom nama align kiri */
.agenda-table td.agenda-col-nama {
    text-align: left;
    padding-left: 12px;
}

/* Header identitas lebih enak dibaca kalau kiri */
.agenda-table th.agenda-col-no,
.agenda-table th.agenda-col-nis,
.agenda-table th.agenda-col-nama {
    text-align: left;
}

/* Kolom pemisah identitas vs tanggal */
.agenda-col-no, .agenda-col-nis {
    border-right: 1px solid var(--border-color);
}

.agenda-col-nama {
    border-right: 2px solid var(--border-color);
}

.agenda-col-summary {
    border-left: 2px solid var(--border-color);
}

.agenda-col-percent {
    border-left: 2px solid var(--border-color);
}

/* Kolom tanggal weekend */
.agenda-table td.agenda-td-weekend {
    background: var(--weekend-bg);
}

/* Cell weekend lebih kecil padding karena hanya menampilkan "-" */
.agenda-td-weekend .agenda-status-badge {
    padding: 0;
    min-width: auto;
    background: transparent !important;
    border: none !important;
    font-weight: normal;
}

/* Empty State */
.agenda-empty-state {
    text-align: center;
    padding: 40px;
    color: var(--text-secondary);
}

.agenda-empty-state i {
    font-size: 48px;
    margin-bottom: 16px;
    opacity: 0.5;
}

.agenda-empty-state h3 {
    font-size: 18px;
    margin-bottom: 8px;
    color: var(--text-primary);
}

.agenda-empty-state p {
    font-size: 14px;
    margin-bottom: 20px;
}

/* ===== PDF EXPORT STYLES ===== */
.agenda-pdf-info-header {
    display: none;
    background: var(--bg-secondary);
    padding: 16px;
    border-radius: 16px;
    margin-bottom: 16px;
    border: 1px solid var(--border-color);
}

.agenda-pdf-info-header h2 {
    font-size: 16px;
    color: var(--text-primary);
    margin-bottom: 10px;
    font-weight: 700;
    font-family: 'Inter', sans-serif;
}

.agenda-pdf-info-row {
    display: flex;
    gap: 20px;
    font-size: 12px;
    color: var(--text-secondary);
    flex-wrap: wrap;
}

.agenda-pdf-info-item {
    display: flex;
    gap: 4px;
    font-family: 'Inter', sans-serif;
}

.agenda-pdf-info-item strong {
    color: var(--text-primary);
    font-weight: 600;
}

/* Loading overlay */
.agenda-loading-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0,0,0,0.7);
    z-index: 9999;
    align-items: center;
    justify-content: center;
    backdrop-filter: blur(4px);
}

.agenda-loading-content {
    background: var(--card-bg);
    padding: 32px;
    border-radius: 16px;
    text-align: center;
    border: 1px solid var(--border-color);
    box-shadow: 0 20px 40px rgba(0,0,0,0.2);
}

.agenda-loading-spinner {
    width: 48px;
    height: 48px;
    border: 3px solid var(--border-color);
    border-top: 3px solid var(--primary);
    border-radius: 50%;
    animation: agenda-spin 1s linear infinite;
    margin: 0 auto 16px;
}

@keyframes agenda-spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

.agenda-scroll-hint {
    text-align: center;
    margin-top: 6px;
    color: var(--text-secondary);
    font-size: 11px;
    font-style: italic;
    font-family: 'Inter', sans-serif;
}

.agenda-no-print {
    /* Class untuk elemen yang tidak mau di-print */
}

@media print {
    .agenda-no-print {
        display: none !important;
    }
    
    .agenda-pdf-info-header {
        display: block !important;
    }
    
    .agenda-table {
        min-width: auto;
    }
    
    .agenda-status-badge,
    .agenda-gender-badge {
        border: 1px solid #ddd !important;
    }
}

</style>

<div class="agenda-container">
    <!-- Loading Overlay -->
    <div class="agenda-loading-overlay" id="agendaLoadingOverlay">
        <div class="agenda-loading-content">
            <div class="agenda-loading-spinner"></div>
            <h3><i class="ri-file-download-line"></i> <span id="loadingText">Membuat dokumen...</span></h3>
            <p>Mohon tunggu sebentar</p>
        </div>
    </div>

    <!-- HEADER -->
    <div class="agenda-header-card">
        <div class="agenda-header-top">
            <div>
                <h1>Rekap Agenda</h1>
                <p class="subtitle">Kelola dan rekap data kehadiran siswa</p>
            </div>

            <div class="agenda-button-group agenda-no-print">
                <button class="agenda-btn agenda-btn-primary" onclick="exportAgenda()">
                    <i class="ri-file-download-line"></i> Export PDF
                </button>
                <button class="agenda-btn agenda-btn-secondary" onclick="printAgenda()">
                    <i class="ri-printer-line"></i> Print
                </button>
            </div>
        </div>

        <!-- FILTERS -->
        <form method="get" action="" id="filterForm">
            <div class="agenda-filters">
                <div class="agenda-filter-group">
                    <label for="kelasSelect">Pilih Kelas</label>
                    <select id="kelasSelect" name="kelas" onchange="document.getElementById('filterForm').submit()">
                        <option value="">-- Pilih Kelas --</option>
                        <?php foreach ($classes as $class): ?>
                            <option value="<?php echo htmlspecialchars($class['display']); ?>" 
                                    data-kelas-id="<?php echo $class['id']; ?>"
                                    data-jurusan="<?php echo htmlspecialchars($class['jurusan'] ?? ''); ?>"
                                    data-nama-walikelas="<?php echo htmlspecialchars($class['nama_walikelas'] ?? ''); ?>"
                                    <?php echo ($selectedClass == $class['display']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($class['display']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="agenda-filter-group">
                    <label for="bulanSelect">Bulan</label>
                    <select id="bulanSelect" name="bulan" onchange="document.getElementById('filterForm').submit()">
                        <?php for ($i = 1; $i <= 12; $i++): ?>
                            <option value="<?php echo $i; ?>" <?php echo ($selectedMonth == $i) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($bulanNames[$i]); ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
                
                <div class="agenda-filter-group">
                    <label for="tahunSelect">Tahun</label>
                    <select id="tahunSelect" name="tahun" onchange="document.getElementById('filterForm').submit()">
                        <?php 
                        $currentYear = date('Y');
                        for ($i = $currentYear; $i >= $currentYear - 3; $i--): 
                        ?>
                            <option value="<?php echo $i; ?>" <?php echo ($selectedYear == $i) ? 'selected' : ''; ?>>
                                <?php echo $i; ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
            </div>
        </form>

        <!-- PDF INFO HEADER (Hidden, only shown in PDF) -->
        <div class="agenda-pdf-info-header" id="pdfInfoHeader">
            <h2><i class="ri-calendar-line"></i> Agenda Kehadiran Siswa</h2>
            <div class="agenda-pdf-info-row">
                <div class="agenda-pdf-info-item">
                    <strong>Kelas:</strong>
                    <span id="pdfKelas"><?php echo $selectedClass ? htmlspecialchars($selectedClass) : '-'; ?></span>
                </div>
                <div class="agenda-pdf-info-item">
                    <strong>Bulan:</strong>
                    <span id="pdfBulan"><?php echo htmlspecialchars($bulanNames[$selectedMonth]); ?></span>
                </div>
                <div class="agenda-pdf-info-item">
                    <strong>Tahun:</strong>
                    <span id="pdfTahun"><?php echo htmlspecialchars($selectedYear); ?></span>
                </div>
                <div class="agenda-pdf-info-item">
                    <strong>Jumlah Siswa:</strong>
                    <span id="pdfTotalSiswa"><?php echo $totalStudents; ?></span>
                </div>
                <div class="agenda-pdf-info-item">
                    <strong>Hari Kerja:</strong>
                    <span id="pdfHariKerja"><?php echo $daysInMonth - $totalWeekend; ?></span>
                </div>
            </div>
        </div>

        <!-- LEGEND -->
        <div class="agenda-legend-container">
            <div class="agenda-legend-section">
                <div class="agenda-legend-title">Status Kehadiran</div>
                <div class="agenda-legend">
                    <div class="agenda-legend-item"><div class="agenda-legend-box agenda-legend-hadir"></div> H - Hadir</div>
                    <div class="agenda-legend-item"><div class="agenda-legend-box agenda-legend-izin"></div> I - Izin</div>
                    <div class="agenda-legend-item"><div class="agenda-legend-box agenda-legend-sakit"></div> S - Sakit</div>
                    <div class="agenda-legend-item"><div class="agenda-legend-box agenda-legend-alpa"></div> A - Alpa</div>
                    <div class="agenda-legend-item"><div class="agenda-legend-box agenda-legend-weekend"></div> - - Weekend</div>
                </div>
            </div>
        </div>
    </div>

    <?php if (!$selectedClass): ?>
        <!-- Empty State - Belum Pilih Kelas -->
        <div class="agenda-empty-state">
            <i class="ri-inbox-line"></i>
            <h3>Belum ada kelas yang dipilih</h3>
            <p>Silakan pilih kelas terlebih dahulu untuk melihat agenda kehadiran</p>
        </div>
    <?php elseif (empty($students)): ?>
        <!-- Empty State - Tidak Ada Data -->
        <div class="agenda-empty-state">
            <i class="ri-database-2-line"></i>
            <h3>Tidak ada data siswa</h3>
            <p>Tidak ditemukan data siswa untuk kelas <?php echo htmlspecialchars($selectedClass); ?></p>
        </div>
    <?php else: ?>
        <!-- STATS -->
        <div class="agenda-stats-container">
            <div class="agenda-stat-card">
                <div class="agenda-stat-info">
                    <h3>Total Siswa</h3>
                    <p id="totalSiswa"><?php echo $totalStudents; ?></p>
                </div>
                <div class="agenda-stat-icon"><i class="ri-user-3-line"></i></div>
            </div>
            <div class="agenda-stat-card">
                <div class="agenda-stat-info">
                    <h3>Rata-rata Hadir</h3>
                    <p id="rataHadir"><?php echo $rataHadir; ?>%</p>
                </div>
                <div class="agenda-stat-icon"><i class="ri-check-line"></i></div>
            </div>
            <div class="agenda-stat-card">
                <div class="agenda-stat-info">
                    <h3>Total Izin/Sakit</h3>
                    <p id="totalIzinSakit"><?php echo $totalIzin + $totalSakit; ?></p>
                </div>
                <div class="agenda-stat-icon"><i class="ri-alert-line"></i></div>
            </div>
            <div class="agenda-stat-card">
                <div class="agenda-stat-info">
                    <h3>Total Alpa</h3>
                    <p id="totalAlpa"><?php echo $totalAlpa; ?></p>
                </div>
                <div class="agenda-stat-icon"><i class="ri-close-line"></i></div>
            </div>
        </div>

        <p class="agenda-scroll-hint agenda-no-print">→ Geser ke kanan untuk melihat data selengkapnya ←</p>

        <!-- TABLE -->
        <div class="agenda-table-card">
            <table class="agenda-table">
                <thead>
                    <tr>
                        <th class="agenda-col-no">No</th>
                        <th class="agenda-col-nis">NIS</th>
                        <th class="agenda-col-nama">Nama</th>
                        <?php for ($day = 1; $day <= $daysInMonth; $day++): ?>
                            <?php 
                                $dayOfWeek = date('N', strtotime("$selectedYear-$selectedMonth-$day"));
                                $isWeekend = $dayOfWeek >= 6;
                                $dayName = $isWeekend ? 'weekend' : '';
                            ?>
                            <th class="<?php echo $isWeekend ? 'agenda-day-weekend' : ''; ?>">
                                <?php echo $day; ?>
                                <?php if ($isWeekend): ?>
                                    <div style="font-size:9px; opacity:0.7;">
                                        <?php echo $dayOfWeek == 6 ? 'Sab' : 'Min'; ?>
                                    </div>
                                <?php endif; ?>
                            </th>
                        <?php endfor; ?>
                        <th class="agenda-col-summary">S</th>
                        <th>I</th>
                        <th>A</th>
                        <th class="agenda-col-percent">%</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($attendanceData as $index => $student): ?>
                        <tr>
                            <td class="agenda-col-no"><?php echo $index + 1; ?></td>
                            <td class="agenda-col-nis"><?php echo htmlspecialchars($student['nis']); ?></td>
                            <td class="agenda-col-nama"><?php echo htmlspecialchars($student['name']); ?></td>
                            <?php foreach ($student['days'] as $day => $status): ?>
                                <?php 
                                    $dayOfWeek = date('N', strtotime("$selectedYear-$selectedMonth-$day"));
                                    $isWeekend = $dayOfWeek >= 6;
                                ?>
                                <td class="<?php echo $isWeekend ? 'agenda-td-weekend' : ''; ?>">
                                    <span class="agenda-status-badge <?php echo getStatusClass($status); ?>">
                                        <?php echo $status; ?>
                                    </span>
                                </td>
                            <?php endforeach; ?>
                            <td class="agenda-col-summary"><?php echo $student['sakitCount']; ?></td>
                            <td><?php echo $student['izinCount']; ?></td>
                            <td><?php echo $student['alpaCount']; ?></td>
                            <td class="agenda-col-percent"><?php echo $student['presentaseHadir']; ?>%</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<script>
function exportAgenda() {
    // Validasi: pastikan kelas, bulan, dan tahun sudah dipilih
    const kelasDisplay = document.getElementById('kelasSelect').value;
    const bulan = document.getElementById('bulanSelect').value;
    const tahun = document.getElementById('tahunSelect').value;

    if (!kelasDisplay || !bulan) {
        showToast('Mohon pilih Kelas dan Bulan terlebih dahulu!', 'warning');
        return;
    }

    // Ambil data kelas dari data PHP
    const kelasOption = document.querySelector(`#kelasSelect option[value="${kelasDisplay}"]`);
    const kelasId = kelasOption.getAttribute('data-kelas-id') || '';
    const jurusan = kelasOption.getAttribute('data-jurusan') || '';

    if (!kelasId) {
        showToast('Data kelas tidak valid!', 'error');
        return;
    }

    // Get nama walikelas dari global variable atau dari page
    const namaWaliKelas = kelasOption.getAttribute('data-nama-walikelas') || '';

    // Show loading
    document.getElementById('agendaLoadingOverlay').style.display = 'flex';
    document.getElementById('loadingText').textContent = 'Membuat PDF...';

    // Build query string untuk download PDF
    const params = new URLSearchParams({
        kelas_id: kelasId,
        kelas_name: kelasDisplay,
        jurusan: jurusan,
        bulan: bulan,
        tahun: tahun,
        nama_walikelas: namaWaliKelas
    });

    // Open download page di tab baru (akan auto-download)
    const url = 'export_backend/download-pdf.php?' + params.toString();
    const newWindow = window.open(url, '_blank', 'width=1200,height=800');
    
    // Hide loading setelah tab dibuka
    setTimeout(() => {
        document.getElementById('agendaLoadingOverlay').style.display = 'none';
    }, 1000);
    
    if (newWindow) {
        showToast('PDF sedang diunduh...', 'success');
    } else {
        showToast('Popup diblokir browser. Silakan coba lagi.', 'warning');
    }
}

function printAgenda() {
    const kelasDisplay = document.getElementById('kelasSelect').value;
    const bulan = document.getElementById('bulanSelect').value;
    const tahun = document.getElementById('tahunSelect').value;

    if (!kelasDisplay || !bulan) {
        showToast('Mohon pilih Kelas dan Bulan terlebih dahulu!', 'warning');
        return;
    }

    const kelasOption = document.querySelector(`#kelasSelect option[value="${kelasDisplay}"]`);
    const kelasId = kelasOption ? kelasOption.getAttribute('data-kelas-id') : '';
    const jurusan = kelasOption ? kelasOption.getAttribute('data-jurusan') : '';
    const namaWaliKelas = kelasOption ? kelasOption.getAttribute('data-nama-walikelas') : '';

    if (!kelasId) {
        showToast('Data kelas tidak valid!', 'error');
        return;
    }

    document.getElementById('agendaLoadingOverlay').style.display = 'flex';
    document.getElementById('loadingText').textContent = 'Menyiapkan preview print...';

    const params = new URLSearchParams({
        kelas_id: kelasId,
        kelas_name: kelasDisplay,
        jurusan: jurusan || '',
        bulan: bulan,
        tahun: tahun,
        nama_walikelas: namaWaliKelas || ''
    });

    const url = 'export_backend/print-pdf.php?' + params.toString();
    const newWindow = window.open(url, '_blank', 'width=1200,height=800');

    setTimeout(() => {
        document.getElementById('agendaLoadingOverlay').style.display = 'none';
    }, 1000);

    if (newWindow) {
        showToast('Membuka jendela print...', 'success');
    } else {
        showToast('Popup diblokir browser. Silakan izinkan popup dan coba lagi.', 'warning');
    }
}

// Tambahkan di bagian akhir sebelum atau di file JS terpisah
function showToast(message, type = 'info') {
    // Cek apakah sudah ada container toast
    let toastContainer = document.getElementById('toast-container');
    if (!toastContainer) {
        toastContainer = document.createElement('div');
        toastContainer.id = 'toast-container';
        toastContainer.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
        `;
        document.body.appendChild(toastContainer);
    }
    
    // Buat toast
    const toast = document.createElement('div');
    toast.style.cssText = `
        background: #333;
        color: white;
        padding: 12px 20px;
        border-radius: 8px;
        margin-bottom: 10px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        animation: slideIn 0.3s ease;
        display: flex;
        align-items: center;
        gap: 8px;
        max-width: 300px;
    `;
    
    // Icon berdasarkan type (menggunakan Remix Icon)
    let iconHtml = '<i class="ri-information-line"></i>';
    if (type === 'success') iconHtml = '<i class="ri-check-line"></i>';
    if (type === 'warning') iconHtml = '<i class="ri-alert-line"></i>';
    if (type === 'error') iconHtml = '<i class="ri-close-line"></i>';
    
    toast.innerHTML = iconHtml + ' ' + message;
    
    toastContainer.appendChild(toast);
    
    // Hapus toast setelah 3 detik
    setTimeout(() => {
        toast.style.animation = 'slideOut 0.3s ease';
        setTimeout(() => {
            toastContainer.removeChild(toast);
        }, 300);
    }, 3000);
}

// Tambahkan style untuk animasi
const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    @keyframes slideOut {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(100%);
            opacity: 0;
        }
    }
`;
document.head.appendChild(style);
</script>

<?php
// Tutup koneksi database
if ($dbAvailable && $conn) {
    $conn->close();
}

$content = ob_get_clean();
render_page('Agenda Kehadiran', 'rekap-agenda', $content);
?>