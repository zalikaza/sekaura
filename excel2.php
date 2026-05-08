<?php
require_once __DIR__.'/menu.php';
require_once __DIR__.'/data_dummy.php';

// Mendapatkan nilai filter dari form
$selectedClass = isset($_GET['kelas']) ? $_GET['kelas'] : '';
$selectedMonth = isset($_GET['bulan']) ? $_GET['bulan'] : date('n');
$selectedYear = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');
$exportMonths = isset($_GET['export_months']) ? $_GET['export_months'] : [];

// Koneksi database
mysqli_report(MYSQLI_REPORT_OFF);
$conn = @new mysqli('localhost','root','', 'absensi');
$dbAvailable = $conn && !$conn->connect_errno;

// Ambil data kelas
$classes = [];
$kelasData = [];
$userId = (int)($_SESSION['user']['id'] ?? 0);

if ($dbAvailable && $userId > 0) {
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

// Ambil data siswa
$students = [];
$kelasId = null;
$selectedClassData = null;

if ($selectedClass) {
    foreach ($classes as $classItem) {
        if ($classItem['display'] == $selectedClass) {
            $kelasId = $classItem['id'];
            $selectedClassData = $classItem;
            break;
        }
    }
    
    if ($kelasId) {
        if ($dbAvailable) {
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

function getAttendanceStatus($id, $day, $selectedYear, $selectedMonth) {
    global $conn, $dbAvailable;

    $tanggal = date('Y-m-d', mktime(0, 0, 0, $selectedMonth, $day, $selectedYear));
    
    $dayOfWeek = date('N', strtotime($tanggal));
    if ($dayOfWeek >= 6) {
        return '-';
    }

    if ($dbAvailable) {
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
                }
            }
            $stmt->close();
        }
        // Tidak ada record absensi untuk hari tersebut -> tampilkan benar-benar kosong
        return '';
    }

    $absensi = get_absen($id, $tanggal);
    if (!$absensi) {
        // Fallback dummy: kalau tidak ada data, juga dikosongkan
        return '';
    }
    
    $status = $absensi['status_absen'];
    $mapping = [
        'Hadir' => 'H',
        'Izin' => 'I',
        'Sakit' => 'S',
        'Alpa' => 'A',
        'Alfa' => 'A'
    ];
    return isset($mapping[$status]) ? $mapping[$status] : 'A';
}

function getStatusClass($status) {
    $statusClasses = [
        'H' => 'agenda-status-hadir',
        'I' => 'agenda-status-izin',
        'S' => 'agenda-status-sakit',
        'A' => 'agenda-status-alpa',
        '-' => 'agenda-status-empty'
    ];
    return isset($statusClasses[$status]) ? $statusClasses[$status] : 'agenda-status-empty';
}

// Siapkan data multi-bulan untuk kebutuhan export .xlsx multi-sheet (SheetJS di browser)
$multiMonthData = [];
if (!empty($students)) {
    for ($m = 1; $m <= 12; $m++) {
        $daysInMonthTmp = cal_days_in_month(CAL_GREGORIAN, $m, $selectedYear);

        // Hitung hari kerja di bulan ini
        $weekendDaysTmp = 0;
        for ($d = 1; $d <= $daysInMonthTmp; $d++) {
            $dayOfWeekTmp = date('N', strtotime($selectedYear . '-' . $m . '-' . $d));
            if ($dayOfWeekTmp >= 6) {
                $weekendDaysTmp++;
            }
        }
        $totalWorkingDaysTmp = $daysInMonthTmp - $weekendDaysTmp;

        $rows = [];
        $no = 1;
        foreach ($students as $student) {
            $hadirCount = 0;
            $izinCount = 0;
            $sakitCount = 0;
            $alpaCount = 0;
            $daysStatuses = [];

            for ($d = 1; $d <= $daysInMonthTmp; $d++) {
                $status = getAttendanceStatus($student['id'], $d, $selectedYear, $m);
                $daysStatuses[] = $status;

                if ($status !== '-') {
                    if ($status === 'H') {
                        $hadirCount++;
                    } elseif ($status === 'I') {
                        $izinCount++;
                    } elseif ($status === 'S') {
                        $sakitCount++;
                    } elseif ($status === 'A') {
                        $alpaCount++;
                    }
                }
            }

            $presentaseHadir = ($totalWorkingDaysTmp > 0)
                ? round(($hadirCount / $totalWorkingDaysTmp) * 100)
                : 0;

            $rows[] = [
                'no' => $no++,
                'nis' => $student['nis'] ?? '',
                'name' => $student['name'],
                'days' => $daysStatuses,
                'hadir' => $hadirCount,
                'izin' => $izinCount,
                'sakit' => $sakitCount,
                'alpa' => $alpaCount,
                'persen' => $presentaseHadir,
            ];
        }

        $multiMonthData[$m] = [
            'daysInMonth' => $daysInMonthTmp,
            'rows' => $rows,
        ];
    }
}

$daysInMonth = cal_days_in_month(CAL_GREGORIAN, $selectedMonth, $selectedYear);
$bulanNames = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 
               'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

// Hitung statistik
$totalStudents = count($students);
$totalHadir = 0;
$totalIzin = 0;
$totalSakit = 0;
$totalAlpa = 0;

$weekendDays = 0;
for ($day = 1; $day <= $daysInMonth; $day++) {
    $dayOfWeek = date('N', strtotime("$selectedYear-$selectedMonth-$day"));
    if ($dayOfWeek >= 6) {
        $weekendDays++;
    }
}
$totalWorkingDays = $daysInMonth - $weekendDays;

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
        $status = getAttendanceStatus($student['id'], $day, $selectedYear, $selectedMonth);
        $studentAttendance['days'][$day] = $status;
        
        if ($status !== '-') {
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

    if ($totalWorkingDays > 0) {
        $studentAttendance['presentaseHadir'] = round(($studentAttendance['hadirCount'] / $totalWorkingDays) * 100);
    } else {
        $studentAttendance['presentaseHadir'] = 0;
    }
    
    $attendanceData[] = $studentAttendance;
}

$rataHadir = ($totalWorkingDays > 0 && $totalStudents > 0) ? round(($totalHadir / ($totalStudents * $totalWorkingDays)) * 100) : 0;

ob_start();
?>
<!DOCTYPE html>
<html lang="id" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap Excel - Agenda Kehadiran</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/3.5.0/remixicon.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
    <style>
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
    }

    body {
        background: var(--bg);
        margin: 0;
        padding: 0;
        font-family: 'Inter', -apple-system, Segoe UI, Roboto, sans-serif;
        color: var(--text);
        min-height: 100vh;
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

    /* ===== HEADER TOP LAYOUT ===== */
    .agenda-header-top {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 20px;
        gap: 16px;
        flex-wrap: wrap;
    }

    .agenda-header-top > div:first-child {
        flex: 1;
    }

    /* ===== BUTTONS ===== */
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

    .agenda-button-group {
        display: flex;
        gap: 8px;
        align-items: center;
        margin-top: 0;
        flex-shrink: 0;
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

    /* Status Colors untuk tema gelap */
    html[data-theme="dark"] .agenda-status-hadir {
        background: transparent;
        color: #4ade80;
        font-weight: 600;
    }

    html[data-theme="dark"] .agenda-status-izin {
        background: transparent;
        color: #facc15;
        font-weight: 600;
    }

    html[data-theme="dark"] .agenda-status-sakit {
        background: transparent;
        color: #60a5fa;
        font-weight: 600;
    }

    html[data-theme="dark"] .agenda-status-alpa {
        background: transparent;
        color: #f97373;
        font-weight: 600;
    }

    .agenda-status-hadir { 
        background: transparent; 
        color: #4ade80;
        font-weight: 600;
    }
    .agenda-status-izin  { 
        background: transparent; 
        color: #facc15;
        font-weight: 600;
    }
    .agenda-status-sakit { 
        background: transparent; 
        color: #60a5fa;
        font-weight: 600;
    }
    .agenda-status-alpa  { 
        background: transparent; 
        color: #f97373;
        font-weight: 600;
    }
    .agenda-status-empty { 
        background: transparent; 
        color: #64748b;
        font-weight: 500;
    }

    .agenda-legend-hadir { background: rgba(34,197,94,0.15); border-color: #22c55e; }
    .agenda-legend-izin  { background: rgba(234,179,8,0.15); border-color: #eab308; }
    .agenda-legend-sakit { background: rgba(59,130,246,0.15); border-color: #3b82f6; }
    .agenda-legend-alpa  { background: rgba(239,68,68,0.15); border-color: #ef4444; }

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
        color: var(--text-secondary);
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

    /* Header hari weekend dibedakan warnanya */
    .agenda-day-weekend {
        background: #020617;
        color: #94a3b8;
    }

    html[data-theme="light"] .agenda-day-weekend {
        background: #e5e7eb;
        color: #4b5563;
    }

    /* Empty State */
    .agenda-empty-state {
        text-align: center;
        padding: 60px 20px;
        color: var(--text-secondary);
        background: var(--card-bg);
        border-radius: 8px;
        border: 1px solid var(--border-color);
        margin-top: 20px;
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
        font-weight: 600;
    }

    .agenda-empty-state p {
        font-size: 14px;
        margin-bottom: 20px;
        opacity: 0.7;
    }

    /* Tabs / navigation di dalam header */
    .agenda-nav-links {
        display: flex;
        gap: 10px;
        margin-top: 16px;
    }

    .agenda-nav-link {
        padding: 8px 14px;
        background: var(--bg-secondary);
        color: var(--text-primary);
        text-decoration: none;
        border-radius: 999px;
        font-size: 13px;
        font-weight: 600;
        border: 1px solid var(--border-color);
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.2s ease;
    }

    .agenda-nav-link:hover {
        background: var(--hover-bg);
    }

    .agenda-nav-link.active {
        background: var(--primary);
        color: #ffffff;
        border-color: var(--primary);
    }

    /* Card pilihan bulan untuk export */
    .agenda-months-card {
        margin-top: 18px;
        padding: 16px 18px;
        border-radius: 14px;
        border: 1px dashed var(--border-color);
        background: radial-gradient(circle at top right, rgba(15,118,110,0.12), transparent 55%);
    }

    .agenda-months-title {
        font-size: 12px;
        font-weight: 600;
        color: var(--text-secondary);
        margin-bottom: 12px;
    }

    .agenda-month-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 8px 16px;
    }

    .agenda-month-item {
        display: flex;
        align-items: center;
        gap: 6px;
        font-size: 12px;
        color: var(--text-secondary);
    }

    .agenda-month-item input[type="checkbox"] {
        width: 14px;
        height: 14px;
        accent-color: #22c55e;
    }

    /* Loading Overlay */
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
        margin-top: 8px;
        color: var(--text-secondary);
        font-size: 11px;
        font-style: italic;
        font-family: 'Inter', sans-serif;
    }

    .agenda-no-print {
        /* Class untuk elemen yang tidak mau di-print */
    }

    /* Responsive Design */
    @media (max-width: 1024px) {
        .agenda-month-grid {
            grid-template-columns: repeat(3, 1fr);
        }
    }

    @media (max-width: 768px) {
        .agenda-container {
            padding: 15px;
        }
        
        .agenda-month-grid {
            grid-template-columns: repeat(2, 1fr);
        }
        
        .agenda-header-top {
            flex-direction: column;
            align-items: flex-start;
            gap: 12px;
        }
        
        .agenda-button-group {
            width: 100%;
            justify-content: flex-start;
            margin-top: 12px;
        }
        
        .agenda-filters {
            flex-direction: column;
        }
        
        .agenda-filter-group {
            min-width: 100%;
        }
    }

    @media (max-width: 480px) {
        .agenda-month-grid {
            grid-template-columns: 1fr;
        }
        
        .agenda-button-group {
            flex-direction: column;
            width: 100%;
        }
        
        .agenda-button-group .agenda-btn {
            width: 100%;
            justify-content: center;
        }
    }

    @media print {
        .agenda-no-print {
            display: none !important;
        }
        
        .agenda-table {
            min-width: auto;
            font-size: 9px;
        }
        
        .agenda-table th,
        .agenda-table td {
            padding: 4px 6px;
        }
    }
    </style>
</head>
<body data-theme="dark">
<div class="agenda-container">
    <!-- Loading Overlay -->
    <div class="agenda-loading-overlay" id="agendaLoadingOverlay">
        <div class="agenda-loading-content">
            <div class="agenda-loading-spinner"></div>
            <h3><i class="ri-file-download-line"></i> Membuat Excel...</h3>
            <p>Mohon tunggu sebentar</p>
        </div>
    </div>

    <!-- HEADER -->
    <div class="agenda-header-card">
        <!-- Bagian atas dengan tombol di kanan atas -->
        <div class="agenda-header-top">
            <div>
                <h1>Rekap Excel</h1>
                <p class="subtitle">Export data kehadiran dalam format Excel dengan layout agenda</p>
            </div>

            <div class="agenda-button-group agenda-no-print">
                <button class="agenda-btn agenda-btn-primary" type="button" id="exportMultiBtn">
                    <i class="ri-file-download-line"></i> Export ke Excel (Multi Bulan)
                </button>
                <button class="agenda-btn agenda-btn-secondary" type="button" onclick="printAgenda()">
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
                            <option value="<?php echo htmlspecialchars($class['display']); ?>" <?php echo ($selectedClass == $class['display']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($class['display']); ?>
                            </option>
                        <?php endforeach; ?>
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
                
                <!-- Dropdown Bulan disembunyikan -->
                <div class="agenda-filter-group" style="display: none;">
                    <label for="bulanSelect">Bulan</label>
                    <select id="bulanSelect" name="bulan">
                        <?php for ($i = 1; $i <= 12; $i++): ?>
                            <option value="<?php echo $i; ?>" <?php echo ($selectedMonth == $i) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($bulanNames[$i]); ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
            </div>

            <!-- Tabs Format Agenda / Rekap Bulanan -->
            <div class="agenda-nav-links agenda-no-print">
                <a href="excel1.php" class="agenda-nav-link">
                    <i class="ri-file-list-3-line"></i> Rekap Perbulan
                </a>
                <a href="excel2.php" class="agenda-nav-link active">
                    <i class="ri-bar-chart-2-line"></i> Rekap Banyak Bulan
                </a>
            </div>

            <!-- Pilih bulan untuk export (multi select) -->
            <div class="agenda-months-card agenda-no-print">
                <div class="agenda-months-title">Pilih Bulan untuk Export Excel (bisa pilih lebih dari 1)</div>
                <div class="agenda-month-grid">
                    <?php for ($i = 1; $i <= 12; $i++): 
                        $isChecked = false;
                        if (!empty($exportMonths)) {
                            if (is_array($exportMonths)) {
                                $isChecked = in_array($i, $exportMonths);
                            } else {
                                $isChecked = ($exportMonths == $i);
                            }
                        } elseif ($selectedMonth == $i) {
                            $isChecked = true;
                        }
                    ?>
                        <label class="agenda-month-item">
                            <input type="checkbox" name="export_months[]" value="<?php echo $i; ?>" 
                                   <?php echo $isChecked ? 'checked' : ''; ?>
                                   onchange="updateExportButton()">
                            <span><?php echo htmlspecialchars($bulanNames[$i]); ?></span>
                        </label>
                    <?php endfor; ?>
                </div>
            </div>
        </form>

        <!-- LEGEND -->
        <div class="agenda-legend-container">
            <div class="agenda-legend-section">
                <div class="agenda-legend-title">Status Kehadiran</div>
                <div class="agenda-legend">
                    <div class="agenda-legend-item"><div class="agenda-legend-box agenda-legend-hadir"></div> H - Hadir</div>
                    <div class="agenda-legend-item"><div class="agenda-legend-box agenda-legend-izin"></div> I - Izin</div>
                    <div class="agenda-legend-item"><div class="agenda-legend-box agenda-legend-sakit"></div> S - Sakit</div>
                    <div class="agenda-legend-item"><div class="agenda-legend-box agenda-legend-alpa"></div> A - Alpa</div>
                </div>
            </div>
            <div class="agenda-legend-section">
                <div class="agenda-legend-title">Keterangan</div>
                <div class="agenda-legend">
                    <div class="agenda-legend-item"><div class="agenda-legend-box" style="background: rgba(148, 163, 184, 0.1); border-color: #94a3b8;"></div> - - Weekend (Sabtu/Minggu)</div>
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
                                $isWeekendCol = $dayOfWeek >= 6;
                            ?>
                            <th class="<?php echo $isWeekendCol ? 'agenda-day-weekend' : ''; ?>"><?php echo $day; ?></th>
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
                                <td>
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
// Data multi-bulan dari PHP untuk kebutuhan export SheetJS
const MULTI_MONTH_DATA = <?php echo json_encode($multiMonthData, JSON_UNESCAPED_UNICODE); ?>;
const BULAN_NAMES = <?php echo json_encode($bulanNames, JSON_UNESCAPED_UNICODE); ?>;
const SELECTED_CLASS_LABEL = <?php echo json_encode($selectedClass); ?>;
const SELECTED_YEAR = <?php echo json_encode($selectedYear); ?>;

function updateExportButton() {
    const checkboxes = document.querySelectorAll('input[name="export_months[]"]:checked');
    const selectedCount = checkboxes.length;
    const exportBtn = document.getElementById('exportMultiBtn');

    if (!exportBtn) return;

    if (selectedCount > 0) {
        const bulanNames = [
            '', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        ];

        const selectedNames = Array.from(checkboxes)
            .map(cb => bulanNames[parseInt(cb.value)])
            .slice(0, 2)
            .join(', ');

        const moreText = selectedCount > 2 ? ` +${selectedCount - 2} bulan` : '';
        exportBtn.innerHTML = `<i class="ri-file-download-line"></i> Export (${selectedCount} bulan)`;
        exportBtn.title = `Export data untuk bulan: ${selectedNames}${moreText}`;
    } else {
        exportBtn.innerHTML = `<i class="ri-file-download-line"></i> Export ke Excel (Multi Bulan)`;
        exportBtn.title = 'Pilih bulan terlebih dahulu';
    }
}

function exportToExcelMultiMonth() {
    const kelas = document.getElementById('kelasSelect').value;
    const tahun = document.getElementById('tahunSelect').value;

    if (!kelas || !tahun) {
        showToast('Mohon pilih Kelas dan Tahun terlebih dahulu!', 'warning');
        return;
    }

    const checkboxes = document.querySelectorAll('input[name="export_months[]"]:checked');
    const selectedMonths = Array.from(checkboxes).map(cb => parseInt(cb.value));

    if (selectedMonths.length === 0) {
        showToast('Mohon pilih minimal satu bulan untuk export!', 'warning');
        return;
    }

    const overlay = document.getElementById('agendaLoadingOverlay');
    if (overlay) overlay.style.display = 'flex';

    setTimeout(() => {
        const wb = XLSX.utils.book_new();

        selectedMonths.forEach(m => {
            const monthData = MULTI_MONTH_DATA[m];
            if (!monthData) return;

            const daysInMonth = monthData.daysInMonth;
            const rows = monthData.rows || [];

            // Header: NO, NIS, NAMA, 1..N, H, I, S, A, %
            const header = ['NO', 'NIS', 'NAMA SISWA'];
            for (let d = 1; d <= daysInMonth; d++) {
                header.push(String(d));
            }
            header.push('H', 'I', 'S', 'A', '%');

            const aoa = [header];

            rows.forEach(r => {
                const row = [];
                row.push(r.no);
                row.push(r.nis || '');
                row.push(r.name || '');

                (r.days || []).forEach(st => {
                    // Hilangkan huruf 'H' (Hadir) di Excel, ganti dengan kosong
                    row.push(st === 'H' ? '' : st);
                });

                row.push(r.hadir || 0);
                row.push(r.izin || 0);
                row.push(r.sakit || 0);
                row.push(r.alpa || 0);
                row.push((r.persen || 0) + '%');

                aoa.push(row);
            });

            const ws = XLSX.utils.aoa_to_sheet(aoa);
            
            // Atur lebar kolom seperti di excel1.php
            const cols = [
                { wch: 6 },   // NO
                { wch: 10 },  // NIS
                { wch: 26 },  // NAMA SISWA
                ...Array(Math.max(daysInMonth, 0)).fill({ wch: 4 }),  // Tanggal-tanggal
                { wch: 6 },   // H
                { wch: 6 },   // I
                { wch: 6 },   // S
                { wch: 6 },   // A
                { wch: 6 },   // %
            ];
            ws['!cols'] = cols;
            
            // Tambahkan border ke semua sel
            const range = XLSX.utils.decode_range(ws['!ref']);
            const borderStyle = {
                style: 'thin',
                color: { rgb: '000000' }
            };
            
            for (let R = range.s.r; R <= range.e.r; ++R) {
                for (let C = range.s.c; C <= range.e.c; ++C) {
                    const cellAddress = XLSX.utils.encode_cell({ r: R, c: C });
                    let cell = ws[cellAddress];
                    
                    if (!cell) {
                        cell = { t: 's', v: '' };
                        ws[cellAddress] = cell;
                    }
                    
                    // Hilangkan huruf 'H' di file Excel
                    if (cell.v === 'H') {
                        cell.v = '';
                    }
                    
                    // Terapkan border
                    cell.s = cell.s || {};
                    cell.s.border = {
                        top: borderStyle,
                        bottom: borderStyle,
                        left: borderStyle,
                        right: borderStyle
                    };
                }
            }
            
            const sheetName = BULAN_NAMES[m] || ('Bulan_' + m);
            XLSX.utils.book_append_sheet(wb, ws, sheetName.substring(0, 31));
        });

        const monthLabels = selectedMonths.map(m => BULAN_NAMES[m]).filter(Boolean);
        let monthPart = '';
        if (monthLabels.length <= 3) {
            monthPart = monthLabels.join('-');
        } else {
            monthPart = monthLabels.slice(0, 3).join('-') + '-Lainnya';
        }

        const cleanClass = (SELECTED_CLASS_LABEL || kelas || '')
            .replace(/[^a-zA-Z0-9_-]+/g, '_');
        const fileName = `Rekap_${cleanClass}_${monthPart}_${SELECTED_YEAR}.xlsx`;

        try {
            XLSX.writeFile(wb, fileName);
        } catch (e) {
            console.error(e);
            showToast('Gagal membuat file Excel. Lihat console untuk detail.', 'error');
        } finally {
            if (overlay) overlay.style.display = 'none';
        }
    }, 200);
}

function showToast(message, type = 'info') {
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
    
    const toast = document.createElement('div');
    toast.style.cssText = `
        background: #1e293b;
        color: #e2e8f0;
        padding: 12px 20px;
        border-radius: 8px;
        margin-bottom: 10px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.3);
        border: 1px solid #334155;
        animation: slideIn 0.3s ease;
        display: flex;
        align-items: center;
        gap: 8px;
        max-width: 300px;
        font-size: 12px;
    `;
    
    let iconHtml = '<i class="ri-information-line"></i>';
    if (type === 'success') {
        iconHtml = '<i class="ri-check-line"></i>';
        toast.style.borderLeft = '3px solid #22c55e';
    }
    if (type === 'warning') {
        iconHtml = '<i class="ri-alert-line"></i>';
        toast.style.borderLeft = '3px solid #facc15';
    }
    if (type === 'error') {
        iconHtml = '<i class="ri-close-line"></i>';
        toast.style.borderLeft = '3px solid #f97373';
    }
    
    toast.innerHTML = iconHtml + ' ' + message;
    
    toastContainer.appendChild(toast);
    
    setTimeout(() => {
        toast.style.animation = 'slideOut 0.3s ease';
        setTimeout(() => {
            toastContainer.removeChild(toast);
        }, 300);
    }, 3000);
}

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

document.addEventListener('DOMContentLoaded', function() {
    updateExportButton();
    
    const exportBtn = document.getElementById('exportMultiBtn');
    if (exportBtn) {
        exportBtn.addEventListener('click', exportToExcelMultiMonth);
    }
});
</script>

</body>
</html>
<?php
$content = ob_get_clean();
if (function_exists('render_page')) {
    render_page('Rekap Excel', 'rekap-excel', $content);
} else {
    echo $content;
}
?>