<?php
// export_excel_multi_tab.php
session_start();

// Load PHPExcel manual
// Disesuaikan dengan struktur folder: libs/Classes/PHPExcel.php
$phpExcelPath = __DIR__ . '/libs/Classes/PHPExcel.php';

if (!file_exists($phpExcelPath)) {
    die("ERROR: PHPExcel tidak ditemukan di: $phpExcelPath");
}

require_once $phpExcelPath;

// Inisialisasi koneksi database
$dbAvailable = false;
$conn = null;

// Coba koneksi ke database
@$conn = new mysqli('localhost', 'root', '', 'absensi');
if (!$conn->connect_error) {
    $dbAvailable = true;
}

// Include data dummy fallback jika diperlukan
$dataDummyPath = __DIR__.'/data_dummy.php';
if (file_exists($dataDummyPath)) {
    require_once $dataDummyPath;
}

// Ambil parameter dari GET
$selectedClass = isset($_GET['kelas']) ? $_GET['kelas'] : '';
$selectedYear = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');
$selectedMonths = isset($_GET['bulan']) ? (array)$_GET['bulan'] : [];

// Validasi input
if (!$selectedClass || empty($selectedMonths)) {
    die('<script>alert("Parameter kelas atau bulan tidak lengkap!"); history.back();</script>');
}

// Validasi bulan
$validMonths = array_filter($selectedMonths, function($month) {
    return is_numeric($month) && $month >= 1 && $month <= 12;
});

if (empty($validMonths)) {
    die('<script>alert("Bulan yang dipilih tidak valid!"); history.back();</script>');
}

// Urutkan bulan sesuai urutan pilihan user
$sortedMonths = [];
foreach ($selectedMonths as $month) {
    if (in_array($month, $validMonths)) {
        $sortedMonths[] = (int)$month;
    }
}

// Nama bulan
$bulanNames = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];

// Ambil data kelas
$kelasId = null;
$selectedClassData = null;

if ($dbAvailable) {
    // Ambil dari database
    $userId = (int)($_SESSION['user']['id'] ?? 0);
    if ($userId > 0) {
        $stmt = $conn->prepare('
            SELECT k.id_kelas, k.kelas, k.jurusan 
            FROM kelas k 
            INNER JOIN user_kelas uk ON k.id_kelas = uk.id_kelas 
            WHERE uk.id_user = ? 
            ORDER BY k.kelas ASC
        ');
        
        if ($stmt) {
            $stmt->bind_param('i', $userId);
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $displayName = !empty($row['jurusan']) 
                    ? $row['kelas'] . ' ' . $row['jurusan'] 
                    : $row['kelas'];
                
                if ($displayName == $selectedClass) {
                    $kelasId = $row['id_kelas'];
                    $selectedClassData = [
                        'id' => $row['id_kelas'],
                        'display' => $displayName,
                        'kelas' => $row['kelas'],
                        'jurusan' => $row['jurusan']
                    ];
                    break;
                }
            }
            $stmt->close();
        }
    }
} else {
    // Fallback ke data dummy jika ada
    if (function_exists('get_kelas')) {
        $kelasData = get_kelas();
        foreach ($kelasData as $kelas) {
            $displayName = !empty($kelas['jurusan']) 
                ? $kelas['nama_kelas'] . ' ' . $kelas['jurusan'] 
                : $kelas['nama_kelas'];
            
            if ($displayName == $selectedClass) {
                $kelasId = $kelas['id'];
                $selectedClassData = [
                    'id' => $kelas['id'],
                    'display' => $displayName,
                    'kelas' => $kelas['nama_kelas'],
                    'jurusan' => $kelas['jurusan'] ?? null
                ];
                break;
            }
        }
    }
}

if (!$kelasId) {
    die('<script>alert("Kelas tidak ditemukan!"); history.back();</script>');
}

// Fungsi untuk mendapatkan data absensi
function getAttendanceStatus($studentId, $day, $year, $month, $conn, $dbAvailable) {
    $tanggal = sprintf('%04d-%02d-%02d', $year, $month, $day);
    
    // Cek apakah weekend
    $dayOfWeek = date('N', strtotime($tanggal));
    if ($dayOfWeek >= 6) {
        return '-';
    }

    if ($dbAvailable && $conn) {
        $stmt = $conn->prepare('
            SELECT jenis 
            FROM absensi 
            WHERE id_murid = ? AND tanggal = ? 
            LIMIT 1
        ');
        
        if ($stmt) {
            $stmt->bind_param('is', $studentId, $tanggal);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($row = $result->fetch_assoc()) {
                $status = strtolower(trim($row['jenis']));
                $mapping = [
                    'hadir' => 'H',
                    'izin' => 'I',
                    'sakit' => 'S',
                    'alpa' => 'A'
                ];
                
                $stmt->close();
                return isset($mapping[$status]) ? $mapping[$status] : 'A';
            }
            $stmt->close();
        }
        return 'A';
    }

    // Fallback ke data dummy jika ada
    if (function_exists('get_absen')) {
        $absensi = get_absen($studentId, $tanggal);
        if ($absensi && isset($absensi['status_absen'])) {
            $status = $absensi['status_absen'];
            $mapping = [
                'Hadir' => 'H',
                'Izin' => 'I',
                'Sakit' => 'S',
                'Alpa' => 'A'
            ];
            return isset($mapping[$status]) ? $mapping[$status] : 'A';
        }
    }
    
    return 'A';
}

// Fungsi untuk mendapatkan data siswa
function getStudents($kelasId, $conn, $dbAvailable) {
    $students = [];
    
    if ($dbAvailable && $conn) {
        $stmt = $conn->prepare('
            SELECT id_murid, nama, nis 
            FROM murid 
            WHERE id_kelas = ? 
            ORDER BY nama ASC
        ');
        
        if ($stmt) {
            $stmt->bind_param('i', $kelasId);
            $stmt->execute();
            $result = $stmt->get_result();
            
            while ($row = $result->fetch_assoc()) {
                $students[] = [
                    'id' => $row['id_murid'],
                    'name' => $row['nama'],
                    'nis' => $row['nis']
                ];
            }
            $stmt->close();
        }
    } else if (function_exists('get_murid_by_kelas')) {
        // Fallback ke data dummy
        $muridData = get_murid_by_kelas($kelasId);
        foreach ($muridData as $murid) {
            $students[] = [
                'id' => $murid['id'],
                'name' => $murid['nama'],
                'nis' => $murid['nis']
            ];
        }
    }
    
    return $students;
}

// ============================================
// BUAT EXCEL DENGAN MULTIPLE SHEETS
// ============================================

try {
    // Buat objek PHPExcel
    $objPHPExcel = new PHPExcel();
    
    // Hapus sheet default jika ada lebih dari 0 sheet
    if ($objPHPExcel->getSheetCount() > 0) {
        $objPHPExcel->removeSheetByIndex(0);
    }
    
    // Counter untuk sheet index
    $sheetIndex = 0;
    
    // Buat sheet untuk setiap bulan sesuai urutan pilihan user
    foreach ($sortedMonths as $month) {
        $month = (int)$month;
        $sheetName = isset($bulanNames[$month]) ? $bulanNames[$month] : "Bulan_$month";
        
        // Batasi panjang nama sheet (max 31 karakter untuk Excel)
        $sheetName = substr($sheetName, 0, 31);
        
        // Buat worksheet baru
        $objWorksheet = new PHPExcel_Worksheet($objPHPExcel, $sheetName);
        $objPHPExcel->addSheet($objWorksheet, $sheetIndex);
        $objPHPExcel->setActiveSheetIndex($sheetIndex);
        $sheet = $objPHPExcel->getActiveSheet();
        
        // Ambil data siswa
        $students = getStudents($kelasId, $conn, $dbAvailable);
        
        if (empty($students)) {
            $sheet->setCellValue('A1', 'Tidak ada data siswa');
            continue;
        }
        
        $daysInMonth = cal_days_in_month(CAL_GREGORIAN, $month, $selectedYear);
        
        // ===== HEADER UTAMA =====
        // Judul (baris 1)
        $lastCol = PHPExcel_Cell::stringFromColumnIndex($daysInMonth + 6); // +6 untuk kolom NO, NIS, NAMA, H, I, S, A, %
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->setCellValue('A1', 'REKAP ABSENSI SISWA');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);
        
        // Info kelas (baris 2)
        $sheet->mergeCells("A2:{$lastCol}2");
        $infoText = 'Kelas: ' . $selectedClass . ' | Bulan: ' . $sheetName . ' ' . $selectedYear;
        $sheet->setCellValue('A2', $infoText);
        $sheet->getStyle('A2')->getFont()->setSize(11);
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);
        
        // Baris kosong
        $sheet->setCellValue('A3', '');
        
        // ===== HEADER TABEL =====
        $headerRow = 4;
        $col = 0; // Kolom A = 0
        
        // Header kolom
        $headers = ['NO', 'NIS', 'NAMA SISWA'];
        
        // Tambahkan header hari
        for ($day = 1; $day <= $daysInMonth; $day++) {
            $headers[] = $day;
        }
        
        // Tambahkan header summary
        $headers = array_merge($headers, ['H', 'I', 'S', 'A', '%']);
        
        // Tulis header
        foreach ($headers as $header) {
            $cellAddress = PHPExcel_Cell::stringFromColumnIndex($col) . $headerRow;
            $sheet->setCellValue($cellAddress, $header);
            $col++;
        }
        
        // Style untuk header
        $lastHeaderCol = $col - 1;
        $headerRange = 'A' . $headerRow . ':' . PHPExcel_Cell::stringFromColumnIndex($lastHeaderCol) . $headerRow;
        
        $headerStyle = [
            'font' => [
                'bold' => true,
                'color' => ['rgb' => '000000']
            ],
            'alignment' => [
                'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER,
                'vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER
            ],
            'borders' => [
                'allborders' => [
                    'style' => PHPExcel_Style_Border::BORDER_THIN
                ]
            ],
            'fill' => [
                'type' => PHPExcel_Style_Fill::FILL_SOLID,
                'color' => ['rgb' => 'E0E0E0']
            ]
        ];
        
        $sheet->getStyle($headerRange)->applyFromArray($headerStyle);
        
        // ===== DATA SISWA =====
        $dataRow = $headerRow + 1;
        
        foreach ($students as $index => $student) {
            $col = 0;
            
            // Nomor
            $sheet->setCellValueByColumnAndRow($col++, $dataRow, $index + 1);
            
            // NIS
            $sheet->setCellValueByColumnAndRow($col++, $dataRow, $student['nis']);
            
            // Nama
            $sheet->setCellValueByColumnAndRow($col++, $dataRow, $student['name']);
            
            $hadirCount = 0;
            $izinCount = 0;
            $sakitCount = 0;
            $alpaCount = 0;
            $weekendCount = 0;
            
            // Data absensi per hari
            for ($day = 1; $day <= $daysInMonth; $day++) {
                $dayOfWeek = date('N', strtotime("$selectedYear-$month-$day"));
                
                if ($dayOfWeek >= 6) {
                    // Weekend
                    $status = '-';
                    $weekendCount++;
                    $cellColor = 'FFCCCCCC'; // Abu-abu
                } else {
                    // Hari kerja
                    $status = getAttendanceStatus(
                        $student['id'], 
                        $day, 
                        $selectedYear, 
                        $month, 
                        $conn, 
                        $dbAvailable
                    );
                    
                    // Tentukan warna berdasarkan status
                    switch ($status) {
                        case 'H':
                            $hadirCount++;
                            $cellColor = 'FFC6EFCE'; // Hijau muda
                            break;
                        case 'I':
                            $izinCount++;
                            $cellColor = 'FFFFEB9C'; // Kuning muda
                            break;
                        case 'S':
                            $sakitCount++;
                            $cellColor = 'FFBDD7EE'; // Biru muda
                            break;
                        case 'A':
                            $alpaCount++;
                            $cellColor = 'FFFFC7CE'; // Merah muda
                            break;
                        default:
                            $cellColor = 'FFFFFFFF'; // Putih
                    }
                }
                
                // Tulis status
                $sheet->setCellValueByColumnAndRow($col, $dataRow, $status);
                
                // Warna cell
                $cellAddress = PHPExcel_Cell::stringFromColumnIndex($col) . $dataRow;
                $sheet->getStyle($cellAddress)
                    ->getFill()
                    ->setFillType(PHPExcel_Style_Fill::FILL_SOLID)
                    ->getStartColor()
                    ->setARGB($cellColor);
                
                // Center align
                $sheet->getStyle($cellAddress)
                    ->getAlignment()
                    ->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);
                
                $col++;
            }
            
            // Summary columns
            $sheet->setCellValueByColumnAndRow($col++, $dataRow, $hadirCount);
            $sheet->setCellValueByColumnAndRow($col++, $dataRow, $izinCount);
            $sheet->setCellValueByColumnAndRow($col++, $dataRow, $sakitCount);
            $sheet->setCellValueByColumnAndRow($col++, $dataRow, $alpaCount);
            
            // Persentase kehadiran
            $workingDays = $daysInMonth - $weekendCount;
            $presentase = ($workingDays > 0) ? round(($hadirCount / $workingDays) * 100) : 0;
            $sheet->setCellValueByColumnAndRow($col++, $dataRow, $presentase . '%');
            
            $dataRow++;
        }
        
        // ===== STYLE DATA =====
        // Border untuk semua data
        $lastDataRow = $dataRow - 1;
        $dataStartCol = 0; // Kolom A
        $dataEndCol = $col - 1;
        $dataRange = 'A' . $headerRow . ':' . 
                    PHPExcel_Cell::stringFromColumnIndex($dataEndCol) . $lastDataRow;
        
        $dataStyle = [
            'borders' => [
                'allborders' => [
                    'style' => PHPExcel_Style_Border::BORDER_THIN
                ]
            ],
            'alignment' => [
                'horizontal' => PHPExcel_Style_Alignment::HORIZONTAL_CENTER,
                'vertical' => PHPExcel_Style_Alignment::VERTICAL_CENTER
            ]
        ];
        
        $sheet->getStyle($dataRange)->applyFromArray($dataStyle);
        
        // Left align untuk kolom Nama
        $sheet->getStyle('C' . ($headerRow + 1) . ':C' . $lastDataRow)
            ->getAlignment()
            ->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_LEFT);
        
        // Auto size columns
        for ($i = 0; $i < $col; $i++) {
            $column = PHPExcel_Cell::stringFromColumnIndex($i);
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }
        
        // Set width untuk kolom nama lebih lebar
        $sheet->getColumnDimension('C')->setWidth(25);
        
        // Freeze pane (header tetap terlihat saat scroll)
        $sheet->freezePane('A' . ($headerRow + 1));
        
        // Increment sheet index
        $sheetIndex++;
    }
    
    // Set sheet pertama sebagai aktif saat file dibuka
    $objPHPExcel->setActiveSheetIndex(0);
    
    // ===== GENERATE FILENAME =====
    $monthNamesForFile = [];
    foreach ($sortedMonths as $month) {
        if (isset($bulanNames[$month])) {
            $monthNamesForFile[] = $bulanNames[$month];
        }
    }
    
    // Buat nama file yang aman
    $cleanClassName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $selectedClass);
    $filename = 'Rekap_' . $cleanClassName . '_' . 
                implode('-', array_slice($monthNamesForFile, 0, 3)) . 
                (count($monthNamesForFile) > 3 ? '-Lainnya' : '') . 
                '_' . $selectedYear . '.xlsx';
    
    // ===== OUTPUT KE BROWSER =====
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    header('Cache-Control: max-age=1');
    header('Expires: Mon, 26 Jul 1997 05:00:00 GMT');
    header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT');
    header('Cache-Control: cache, must-revalidate');
    header('Pragma: public');
    
    $objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');
    $objWriter->save('php://output');
    
} catch (Exception $e) {
    die('Error: ' . $e->getMessage());
}

// Tutup koneksi database jika ada
if ($dbAvailable && $conn) {
    $conn->close();
}

exit;