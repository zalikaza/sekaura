<?php
// export_excel_multi_tab_simple.php
session_start();
require_once __DIR__.'/data_dummy.php';

// Koneksi database
mysqli_report(MYSQLI_REPORT_OFF);
$conn = @new mysqli('localhost','root','', 'absensi');
$dbAvailable = $conn && !$conn->connect_errno;

// Ambil parameter
$selectedClass = isset($_GET['kelas']) ? $_GET['kelas'] : '';
$selectedYear = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');
$selectedMonths = isset($_GET['bulan']) ? (array)$_GET['bulan'] : [];

if (!$selectedClass || empty($selectedMonths)) {
    die('<script>alert("Pilih kelas dan bulan dulu!"); history.back();</script>');
}

// Ambil data kelas
$classes = [];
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

// Temukan kelas
$kelasId = null;
foreach ($classes as $classItem) {
    if ($classItem['display'] == $selectedClass) {
        $kelasId = $classItem['id'];
        break;
    }
}

if (!$kelasId) die('Kelas tidak ditemukan');

$bulanNames = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 
               'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

// Nama file
$monthNamesForFile = [];
foreach ($selectedMonths as $month) {
    $monthNamesForFile[] = $bulanNames[intval($month)];
}
$filename = 'Rekap_' . str_replace(' ', '_', $selectedClass) . '_' . 
            implode('-', $monthNamesForFile) . '_' . $selectedYear . '.xls';

// Header untuk download Excel
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment;filename="' . $filename . '"');
header('Cache-Control: max-age=0');

// Fungsi get attendance (sama seperti di excel2.php)
function getAttendanceStatus($id, $day, $year, $month) {
    global $conn, $dbAvailable;

    $tanggal = date('Y-m-d', mktime(0, 0, 0, $month, $day, $year));
    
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
                        'Alpa' => 'A'
                    ];
                    return isset($mapping[$status]) ? $mapping[$status] : 'A';
                }
            }
            $stmt->close();
        }
        return 'A';
    }

    $absensi = get_absen($id, $tanggal);
    if (!$absensi) {
        return 'A';
    }
    
    $status = $absensi['status_absen'];
    $mapping = [
        'Hadir' => 'H',
        'Izin' => 'I',
        'Sakit' => 'S',
        'Alpa' => 'A'
    ];
    return isset($mapping[$status]) ? $mapping[$status] : 'A';
}
?>

<html xmlns:o="urn:schemas-microsoft-com:office:office" 
      xmlns:x="urn:schemas-microsoft-com:office:excel" 
      xmlns="http://www.w3.org/TR/REC-html40">
<head>
    <meta charset="UTF-8">
    <title>Rekap Excel Multi Bulan</title>
    <!--[if gte mso 9]>
    <xml>
        <x:ExcelWorkbook>
            <x:ExcelWorksheets>
                <?php foreach ($selectedMonths as $sheetIndex => $month): ?>
                <x:ExcelWorksheet>
                    <x:Name><?php echo htmlspecialchars($bulanNames[intval($month)]); ?></x:Name>
                    <x:WorksheetSource HRef="#sheet<?php echo $sheetIndex + 1; ?>"/>
                </x:ExcelWorksheet>
                <?php endforeach; ?>
            </x:ExcelWorksheets>
        </x:ExcelWorkbook>
    </xml>
    <![endif]-->
    <style>
        table {
            border-collapse: collapse;
            width: 100%;
            mso-displayed-decimal-separator: "\,";
            mso-displayed-thousand-separator: "\.";
        }
        th, td {
            border: 1px solid #000;
            padding: 4px;
            font-family: Arial, sans-serif;
            font-size: 11px;
        }
        th {
            background-color: #D9D9D9;
            font-weight: bold;
            text-align: center;
        }
        .title {
            font-size: 16px;
            font-weight: bold;
            text-align: center;
            margin-bottom: 10px;
        }
        .subtitle {
            font-size: 12px;
            text-align: center;
            margin-bottom: 20px;
        }
        .hadir { background-color: #C6EFCE; color: #006100; }
        .izin { background-color: #FFEB9C; color: #9C5700; }
        .sakit { background-color: #BDD7EE; color: #0F243E; }
        .alpa { background-color: #FFC7CE; color: #9C0006; }
        .weekend { background-color: #F2F2F2; color: #7F7F7F; }
        .page-break {
            page-break-after: always;
            mso-page-break-after: always;
        }
    </style>
</head>
<body>

<?php foreach ($selectedMonths as $sheetIndex => $month): ?>
<?php
$month = intval($month);
$sheetName = $bulanNames[$month];

// Ambil data siswa
$students = [];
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
                    'nis' => $row['nis']
                ];
            }
        }
        $stmt->close();
    }
} else {
    $muridData = get_murid_by_kelas($kelasId);
    foreach ($muridData as $murid) {
        $students[] = [
            'id' => $murid['id'],
            'name' => $murid['nama'],
            'nis' => $murid['nis']
        ];
    }
}

$daysInMonth = cal_days_in_month(CAL_GREGORIAN, $month, $selectedYear);
?>

<!-- Sheet untuk setiap bulan -->
<div id="sheet<?php echo $sheetIndex + 1; ?>">
    <table width="100%" style="margin-bottom: 20px;">
        <tr>
            <td colspan="<?php echo $daysInMonth + 8; ?>" class="title">REKAP ABSENSI SISWA</td>
        </tr>
        <tr>
            <td colspan="<?php echo $daysInMonth + 8; ?>" class="subtitle">
                Kelas: <?php echo htmlspecialchars($selectedClass); ?> | 
                Bulan: <?php echo htmlspecialchars($sheetName . ' ' . $selectedYear); ?>
            </td>
        </tr>
    </table>

    <table border="1">
        <thead>
            <tr>
                <th>NO</th>
                <th>NIS</th>
                <th>NAMA SISWA</th>
                <?php for ($day = 1; $day <= $daysInMonth; $day++): 
                    $dayOfWeek = date('N', strtotime("$selectedYear-$month-$day"));
                ?>
                <th class="<?php echo $dayOfWeek >= 6 ? 'weekend' : ''; ?>"><?php echo $day; ?></th>
                <?php endfor; ?>
                <th>H</th>
                <th>I</th>
                <th>S</th>
                <th>A</th>
                <th>%</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($students as $index => $student): 
                $hadirCount = 0; $izinCount = 0; $sakitCount = 0; $alpaCount = 0; $weekendCount = 0;
            ?>
            <tr>
                <td align="center"><?php echo $index + 1; ?></td>
                <td><?php echo htmlspecialchars($student['nis']); ?></td>
                <td><?php echo htmlspecialchars($student['name']); ?></td>
                
                <?php for ($day = 1; $day <= $daysInMonth; $day++): 
                    $dayOfWeek = date('N', strtotime("$selectedYear-$month-$day"));
                    
                    if ($dayOfWeek >= 6) {
                        $status = '-';
                        $class = 'weekend';
                        $weekendCount++;
                    } else {
                        $status = getAttendanceStatus($student['id'], $day, $selectedYear, $month);
                        switch ($status) {
                            case 'H': $class = 'hadir'; $hadirCount++; break;
                            case 'I': $class = 'izin'; $izinCount++; break;
                            case 'S': $class = 'sakit'; $sakitCount++; break;
                            case 'A': $class = 'alpa'; $alpaCount++; break;
                            default: $class = ''; break;
                        }
                    }
                ?>
                <td align="center" class="<?php echo $class; ?>"><?php echo $status; ?></td>
                <?php endfor; ?>
                
                <?php
                $workingDays = $daysInMonth - $weekendCount;
                $presentase = $workingDays > 0 ? round(($hadirCount / $workingDays) * 100) : 0;
                ?>
                
                <td align="center"><?php echo $hadirCount; ?></td>
                <td align="center"><?php echo $izinCount; ?></td>
                <td align="center"><?php echo $sakitCount; ?></td>
                <td align="center"><?php echo $alpaCount; ?></td>
                <td align="center"><?php echo $presentase; ?>%</td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    
    <!-- Page break untuk sheet berikutnya -->
    <?php if ($sheetIndex < count($selectedMonths) - 1): ?>
    <div class="page-break"></div>
    <?php endif; ?>
</div>

<?php endforeach; ?>

</body>
</html>