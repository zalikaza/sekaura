<?php
// beranda.php — Dashboard ringkasan & aksi cepat
require_once __DIR__.'/data_dummy.php';
require_once __DIR__.'/menu.php';
 
 // AJAX endpoint: list absensi by jenis for today and kelas
 if (isset($_GET['ajax']) && $_GET['ajax'] === 'absensi_list') {
   header('Content-Type: application/json');
   $kelasId = (int)($_GET['kelas_id'] ?? 0);
   $jenis   = strtolower(trim($_GET['jenis'] ?? ''));
   $allowed = ['hadir','sakit','izin','alfa'];
   if ($kelasId <= 0 || !in_array($jenis, $allowed, true)) { echo json_encode(['ok'=>false,'data'=>[]]); exit; }
   mysqli_report(MYSQLI_REPORT_OFF);
   $rows = [];
   $connA = @new mysqli('localhost','root','', 'absensi');
   if ($connA && !$connA->connect_errno) {
     if ($st = $connA->prepare('SELECT m.id_murid, m.nama, m.nis, a.keterangan FROM absensi a JOIN murid m ON m.id_murid=a.id_murid WHERE a.tanggal = CURDATE() AND a.jenis = ? AND m.id_kelas = ? ORDER BY CAST(m.nis AS UNSIGNED), m.nama')) {
       $st->bind_param('si', $jenis, $kelasId);
       $st->execute();
       $res = $st->get_result();
       while ($r = $res->fetch_assoc()) { $rows[] = $r; }
       $st->close();
     }
     $connA->close();
   }
   echo json_encode(['ok'=>true,'data'=>$rows]);
   exit;
 }

// Handle reset absen (hapus semua absensi hari ini untuk kelas terpilih)
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['reset_absen'])) {
  $kelasId = (int)($_POST['kelas_id'] ?? 0);
  mysqli_report(MYSQLI_REPORT_OFF);
  $connR = @new mysqli('localhost','root','', 'absensi');
  if ($connR && !$connR->connect_errno) {
    $connR->begin_transaction();
    if ($stmtR = $connR->prepare('DELETE a FROM absensi a JOIN murid m ON m.id_murid = a.id_murid WHERE a.tanggal = CURDATE() AND m.id_kelas = ?')) {
      $stmtR->bind_param('i', $kelasId);
      $stmtR->execute();
      $stmtR->close();

      // Hapus juga event kalender bertipe acara untuk hari ini
      if ($stmtK = $connR->prepare('DELETE FROM kalender WHERE jenis = "acara" AND tanggal = CURDATE()')) {
        $stmtK->execute();
        $stmtK->close();
      }

      $connR->commit();
    } else { $connR->rollback(); }
    $connR->close();
  }
  header('Location: beranda.php?'.http_build_query(['kelas_id'=>$kelasId]));
  exit;
}

// Handle submit absensi (multi-insert) + optional event (kalender)
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['submit_absensi'])) {
  $kelasId = (int)($_POST['kelas_id'] ?? 0);
  $statuses = $_POST['status'] ?? [];
  $kets = $_POST['ket'] ?? [];
  $tanggal = date('Y-m-d');
  $saved = 0; $err = '';

  // Data acara opsional
  $eventEnable = isset($_POST['event_enable']);
  $eventTitle  = trim($_POST['event_title'] ?? '');
  $eventNote   = trim($_POST['event_note'] ?? '');
  $eventKet    = null;
  if ($eventEnable && $eventTitle !== '') {
    $eventKet = $eventTitle;
    if ($eventNote !== '') {
      $eventKet .= ' - ' . $eventNote;
    }
  }
  mysqli_report(MYSQLI_REPORT_OFF);
  $connSave = @new mysqli('localhost','root','', 'absensi');
  if ($connSave && !$connSave->connect_errno) {
    $connSave->begin_transaction();
    $stmt = $connSave->prepare('INSERT INTO absensi (id_murid, jenis, tanggal, keterangan, lampiran, status) VALUES (?,?,?,?,?,?)');
    if ($stmt) {
      // ensure upload dir for izin/sakit attachments
      $uploadDir = __DIR__ . '/uploads/izin';
      if (!is_dir($uploadDir)) { @mkdir($uploadDir, 0777, true); }

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['reset_absen'])) {
  $kelasId = (int)($_POST['kelas_id'] ?? 0);
  mysqli_report(MYSQLI_REPORT_OFF);
  $connR = @new mysqli('localhost','root','', 'absensi');
  if ($connR && !$connR->connect_errno) {
    $connR->begin_transaction();
    if ($stmt = $connR->prepare('DELETE a FROM absensi a JOIN murid m ON m.id_murid = a.id_murid WHERE a.tanggal = CURDATE() AND m.id_kelas = ?')) {
      $stmt->bind_param('i', $kelasId);
      $stmt->execute();
      $stmt->close();
      $connR->commit();
    } else { $connR->rollback(); }
    $connR->close();
  }
  header('Location: beranda.php?'.http_build_query(['kelas_id'=>$kelasId]));
  exit;
}
      foreach ($statuses as $muridId => $jenis) {
        $muridId = (int)$muridId;
        $jenis = strtoupper(trim($jenis));
        $ketVal = null; $lampVal = null; $statusVal = null;
        if ($jenis==='S' || $jenis==='I') {
          // Keterangan
          $ketVal = trim($kets[$muridId] ?? '');
          if ($ketVal==='') { $ketVal = null; }
          // Upload lampiran per murid key "lampiran[ID]" -> simpan ke uploads/izin
          if (!empty($_FILES['lampiran']) && isset($_FILES['lampiran']['name'][$muridId]) && $_FILES['lampiran']['error'][$muridId] === UPLOAD_ERR_OK) {
            $tmp = $_FILES['lampiran']['tmp_name'][$muridId];
            $name = basename($_FILES['lampiran']['name'][$muridId]);
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            $jenisSlug = ($jenis==='S'?'sakit':($jenis==='I'?'izin':''));
            $fileBase = $muridId.'-'.$jenisSlug.'-'.$tanggal;
            $safe = $fileBase . ($ext?'.'.$ext:'');
            $dest = $uploadDir . '/' . $safe;
            @mkdir(dirname($dest), 0777, true);
            if (@move_uploaded_file($tmp, $dest)) {
              $lampVal = 'uploads/izin/'.$safe; // save relative path
            }
          }
          // Status default untuk S/I
          $statusVal = 'menunggu';
        }
        // map jenis to string penuh untuk DB jika diperlukan
        $jenisFull = ($jenis==='H'?'hadir':($jenis==='S'?'sakit':($jenis==='I'?'izin':'alfa')));
        $stmt->bind_param('isssss', $muridId, $jenisFull, $tanggal, $ketVal, $lampVal, $statusVal);
        if (!$stmt->execute()) { $err = 'Gagal menyimpan data.'; break; }
        $saved++;
      }

      // Simpan acara ke tabel kalender jika diisi dan belum ada error dari penyimpanan absensi
      if (!$err && $eventKet !== null) {
        if ($stmtKal = $connSave->prepare('INSERT INTO kalender (jenis, tanggal, keterangan) VALUES (?,?,?)')) {
          $jenisKal = 'acara';
          $stmtKal->bind_param('sss', $jenisKal, $tanggal, $eventKet);
          if (!$stmtKal->execute()) { $err = 'Gagal menyimpan acara.'; }
          $stmtKal->close();
        } else {
          $err = 'Gagal menyiapkan penyimpanan acara.';
        }
      }

      if ($err) { $connSave->rollback(); }
      else { $connSave->commit(); }
      $stmt->close();
    } else { $err = 'Gagal menyiapkan penyimpanan.'; }
    $connSave->close();
  } else { $err = 'Tidak dapat terhubung ke database.'; }

  // Redirect back with flash via query string
  $qs = http_build_query(['kelas_id'=>$kelasId, 'saved'=>$saved, 'err'=>$err]);
  header('Location: beranda.php?'.$qs);
  exit;
}

// Tandai libur hari ini (global/libur umum)
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['set_libur'])) {
  $judulLibur = trim($_POST['judul_libur'] ?? '');
  $ketLibur   = trim($_POST['ket_libur'] ?? '');
  $tanggal    = date('Y-m-d');
  $ketFinal   = $judulLibur;
  if ($ketLibur !== '') { $ketFinal .= ($ketFinal !== '' ? ' - ' : '') . $ketLibur; }

  mysqli_report(MYSQLI_REPORT_OFF);
  $connL = @new mysqli('localhost','root','', 'absensi');
  if ($connL && !$connL->connect_errno) {
    if ($stmtL = $connL->prepare('INSERT INTO kalender (jenis, tanggal, keterangan) VALUES ("libur", ?, ?)')) {
      $stmtL->bind_param('ss', $tanggal, $ketFinal);
      $stmtL->execute();
      $stmtL->close();
    }
    $connL->close();
  }
  header('Location: beranda.php');
  exit;
}

// Batalkan libur hari ini
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['batal_libur'])) {
  $tanggal = date('Y-m-d');
  mysqli_report(MYSQLI_REPORT_OFF);
  $connBL = @new mysqli('localhost','root','', 'absensi');
  if ($connBL && !$connBL->connect_errno) {
    if ($stmtBL = $connBL->prepare('DELETE FROM kalender WHERE jenis="libur" AND tanggal = ?')) {
      $stmtBL->bind_param('s', $tanggal);
      $stmtBL->execute();
      $stmtBL->close();
    }
    $connBL->close();
  }
  header('Location: beranda.php');
  exit;
}

// Ambil daftar kelas untuk dropdown dari DB.
// Prioritas: jika ada mapping user_kelas, pakai itu.
// Catatan penting: JANGAN lagi fallback ke semua kelas untuk user yang sudah login tapi belum punya mapping,
// supaya akun baru (misal sekretaris baru) tidak otomatis memegang semua kelas.
$kelasDb = [];
mysqli_report(MYSQLI_REPORT_OFF);
$conn = @new mysqli('localhost','root','', 'absensi');
if ($conn && !$conn->connect_errno) {
  $uid = (int)($_SESSION['user']['id'] ?? 0);
  $hasUserMap = false;

  // 1) Jika user sudah login, ambil hanya kelas yang terdaftar di user_kelas
  if ($uid > 0 && ($stmt = $conn->prepare('SELECT k.id_kelas AS id, k.kelas, k.jurusan, k.hari_masuk FROM user_kelas uk JOIN kelas k ON k.id_kelas = uk.id_kelas WHERE uk.id_user = ? ORDER BY k.kelas, k.jurusan'))) {
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
      $label = trim(($row['kelas'] ?? '').' '.($row['jurusan'] ?? ''));
      $kelasDb[] = [
        'id'        => (int)$row['id'],
        'kelas'     => $row['kelas'] ?? '',
        'jurusan'   => $row['jurusan'] ?? '',
        'hari_masuk'=> $row['hari_masuk'] ?? '',
        'label'     => $label !== '' ? $label : ('Kelas '.$row['id'])
      ];
    }
    $hasUserMap = !empty($kelasDb);
    $stmt->close();
  }

  // 2) Fallback hanya kalau TIDAK ada user login (uid == 0): tampilkan semua kelas.
  //    Untuk user yang sudah login tapi belum punya mapping, biarkan $kelasDb kosong.
  if (!$hasUserMap && $uid === 0) {
    if ($stAll = $conn->prepare('SELECT id_kelas AS id, kelas, jurusan, hari_masuk FROM kelas ORDER BY kelas, jurusan')) {
      $stAll->execute();
      $resAll = $stAll->get_result();
      while ($row = $resAll->fetch_assoc()) {
        $label = trim(($row['kelas'] ?? '').' '.($row['jurusan'] ?? ''));
        $kelasDb[] = [
          'id'        => (int)$row['id'],
          'kelas'     => $row['kelas'] ?? '',
          'jurusan'   => $row['jurusan'] ?? '',
          'hari_masuk'=> $row['hari_masuk'] ?? '',
          'label'     => $label !== '' ? $label : ('Kelas '.$row['id'])
        ];
      }
      $stAll->close();
    }
  }
  $conn->close();
}
// Fallback terakhir kalau DB benar-benar kosong: pakai data_dummy HANYA jika belum ada user login
if (!$kelasDb) {
  $uidFallback = (int)($_SESSION['user']['id'] ?? 0);
  if ($uidFallback === 0) {
    foreach (get_kelas() as $k){
      $kelasDb[] = [
        'id'        => $k['id'],
        'kelas'     => '',
        'jurusan'   => '',
        'hari_masuk'=> '',
        'label'     => $k['nama_kelas']
      ];
    }
  }
}

// Pertahankan pilihan kelas terakhir di session agar dropdown konsisten saat kembali ke beranda
// Jika user tidak punya kelas sama sekali, jangan paksa pilih kelas id 1: biarkan 0 (tidak ada kelas aktif).
if (isset($_GET['kelas_id'])) {
  $_SESSION['last_kelas_id'] = (int)$_GET['kelas_id'];
}
$selected = 0;
if (!empty($kelasDb)) {
  $selected = isset($_SESSION['last_kelas_id'])
    ? (int)$_SESSION['last_kelas_id']
    : (int)($kelasDb[0]['id'] ?? 0);
}

// Cek apakah kelas terpilih sudah memiliki absensi untuk hari ini
$sudahAbsenHariIni = false;
mysqli_report(MYSQLI_REPORT_OFF);
$connCk = @new mysqli('localhost','root','', 'absensi');
if ($connCk && !$connCk->connect_errno) {
  if ($stmt = $connCk->prepare('SELECT 1 FROM absensi a JOIN murid m ON m.id_murid = a.id_murid WHERE a.tanggal = CURDATE() AND m.id_kelas = ? LIMIT 1')) {
    $stmt->bind_param('i', $selected);
    $stmt->execute();
    $stmt->store_result();
    $sudahAbsenHariIni = $stmt->num_rows > 0;
    $stmt->close();
  }
  $connCk->close();
}

// Cek apakah hari ini tertandai libur di tabel kalender
$isLiburHariIni = false;
mysqli_report(MYSQLI_REPORT_OFF);
$connKal = @new mysqli('localhost','root','', 'absensi');
if ($connKal && !$connKal->connect_errno) {
  if ($stmtKal = $connKal->prepare('SELECT 1 FROM kalender WHERE jenis = "libur" AND tanggal = CURDATE() LIMIT 1')) {
    $stmtKal->execute();
    $stmtKal->store_result();
    $isLiburHariIni = $stmtKal->num_rows > 0;
    $stmtKal->close();
  }
  $connKal->close();
}

$persen = kelas_attendance_percentage($selected, 7);
$break = kelas_status_breakdown_percentages($selected, 7);

// KPI hari ini berdasarkan DB (default 0 jika belum absen)
$kpiHariIni = ['hadir'=>0,'sakit'=>0,'izin'=>0,'alfa'=>0];
mysqli_report(MYSQLI_REPORT_OFF);
$connKpi = @new mysqli('localhost','root','', 'absensi');
if ($connKpi && !$connKpi->connect_errno) {
  if ($stmt = $connKpi->prepare('SELECT a.jenis, COUNT(*) AS n FROM absensi a JOIN murid m ON m.id_murid=a.id_murid WHERE a.tanggal=CURDATE() AND m.id_kelas=? GROUP BY a.jenis')) {
    $stmt->bind_param('i', $selected);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
      $jenis = strtolower($row['jenis'] ?? '');
      if (isset($kpiHariIni[$jenis])) { $kpiHariIni[$jenis] = (int)$row['n']; }
    }
    $stmt->close();
  }
  $connKpi->close();
}

// Siapkan data untuk Bar Chart mengikuti kolom hari_masuk per kelas.
// Fallback bila kosong: Senin–Jumat (5 hari kerja).
function parse_hari_list($str){
  $out=[]; foreach (explode(',', (string)$str) as $p){ $t=trim($p); if($t!==''){ $out[]=$t; } }
  // Normalisasi kapitalisasi
  $norm=[]; $valid=['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'];
  foreach ($out as $d){ $d1=ucfirst(strtolower($d)); if (in_array($d1,$valid,true)) $norm[]=$d1; }
  // Hilangkan duplikasi sambil pertahankan urutan
  $norm = array_values(array_unique($norm));
  return $norm;
}
function day_to_index($d){ $map=['Senin'=>1,'Selasa'=>2,'Rabu'=>3,'Kamis'=>4,'Jumat'=>5,'Sabtu'=>6,'Minggu'=>7]; return $map[$d]??null; }
$hariMasukStr = '';
$kSelIndex = array_search($selected, array_column($kelasDb,'id'));
if ($kSelIndex!==false) { $hariMasukStr = $kelasDb[$kSelIndex]['hari_masuk'] ?? ''; }
if ($hariMasukStr===''){
  $connTmp = @new mysqli('localhost','root','', 'absensi');
  if ($connTmp && !$connTmp->connect_errno){
    if ($st = $connTmp->prepare('SELECT hari_masuk FROM kelas WHERE id_kelas=? LIMIT 1')){
      $st->bind_param('i',$selected); $st->execute(); $st->bind_result($hariMasukStr); $st->fetch(); $st->close();
    }
    $connTmp->close();
  }
}
$hariList = parse_hari_list($hariMasukStr);
if (!$hariList) { $hariList = ['Senin','Selasa','Rabu','Kamis','Jumat']; }
$barLabels = $hariList;
function week_range_mon_to_sun($offset=0){ $today=strtotime('today'); $monday=strtotime('monday this week',$today); if (date('N',$today)==1){ $monday=$today; } if ($offset>0){ $monday=strtotime("-$offset week",$monday);} $sunday=strtotime('+6 days',$monday); return [date('Y-m-d',$monday), date('Y-m-d',$sunday)]; }
$barWeeks=[];
for ($w=0;$w<=2;$w++){
  [$start,$end]=week_range_mon_to_sun($w);
  $data=[]; foreach ($barLabels as $h){ $data[$h]=['hadir'=>0,'sakit'=>0,'izin'=>0,'alfa'=>0]; }
  $connB=@new mysqli('localhost','root','', 'absensi');
  if ($connB && !$connB->connect_errno){
    if ($st=$connB->prepare('SELECT a.tanggal, a.jenis, COUNT(*) AS n FROM absensi a JOIN murid m ON m.id_murid=a.id_murid WHERE m.id_kelas=? AND a.tanggal BETWEEN ? AND ? GROUP BY a.tanggal, a.jenis')){
      $st->bind_param('iss',$selected,$start,$end);
      $st->execute(); $res=$st->get_result();
      while($row=$res->fetch_assoc()){
        $dow=(int)date('N', strtotime($row['tanggal'])); $jenis=strtolower($row['jenis']); $n=(int)$row['n'];
        // Petakan hari 1..7 ke daftar hari_masuk aktif saja
        foreach ($barLabels as $h){ if (day_to_index($h)===$dow){ if(isset($data[$h][$jenis])){ $data[$h][$jenis]+= $n; } break; } }
      }
      $st->close();
    }
    $connB->close();
  }
  $barWeeks[$w]=[
    'hadir'=>array_map(fn($h)=>(int)($data[$h]['hadir']??0),$barLabels),
    'sakit'=>array_map(fn($h)=>(int)($data[$h]['sakit']??0),$barLabels),
    'izin' =>array_map(fn($h)=>(int)($data[$h]['izin'] ??0),$barLabels),
    'alfa' =>array_map(fn($h)=>(int)($data[$h]['alfa'] ??0),$barLabels),
  ];
}

// Donut: hitung total per jenis per minggu dari barWeeks (3 pekan: minggu ini, lalu, 2 minggu lalu)
$donutWeeks = [];
for ($w=0;$w<=2;$w++){
  $dw = $barWeeks[$w] ?? ['hadir'=>[], 'sakit'=>[], 'izin'=>[], 'alfa'=>[]];
  $sum = fn($arr)=>array_sum($arr ?? []);
  $donutWeeks[$w] = [
    'hadir'=>$sum($dw['hadir']??[]),
    'sakit'=>$sum($dw['sakit']??[]),
    'izin' =>$sum($dw['izin'] ??[]),
    'alfa' =>$sum($dw['alfa'] ??[])
  ];
}
// Persentase awal (minggu ini / index 0)
$dw0 = $donutWeeks[0] ?? ['hadir'=>0,'sakit'=>0,'izin'=>0,'alfa'=>0];
$dw0_total = max(0, (int)$dw0['hadir'] + (int)$dw0['sakit'] + (int)$dw0['izin'] + (int)$dw0['alfa']);
$pct = function($n,$t){ return $t>0 ? round(($n/$t)*100) : 0; };
$pctH = $pct($dw0['hadir']??0, $dw0_total);
$pctS = $pct($dw0['sakit']??0, $dw0_total);
$pctI = $pct($dw0['izin'] ??0, $dw0_total);
$pctA = $pct($dw0['alfa'] ??0, $dw0_total);

ob_start();
?>
<div class="page-title">
  <h1>Halow, <?php echo htmlspecialchars($_SESSION['user']['nama'] ?? ''); ?> <?php echo htmlspecialchars($_SESSION['user']['nama_kelas'] ?? ''); ?>!</h1>
  <div class="subhead">loren ipsum dolor sit amet</div>
  <div class="actions">
    <form method="post" class="inline" style="display:inline-flex; align-items:center; gap:8px; margin-right:8px;">
      <input type="hidden" name="kelas_id" value="<?php echo (int)($selected); ?>" />
      <button type="submit" name="reset_absen" class="reset" title="Reset absen hari ini untuk kelas ini"><i class="ri-refresh-line"></i></button>
    </form>
    <form method="get" class="inline">
      <select name="kelas_id" class="select" onchange="this.form.submit()">
        <?php foreach($kelasDb as $k): ?>
          <option value="<?php echo $k['id']; ?>" <?php if($k['id']===$selected) echo 'selected'; ?>><?php echo htmlspecialchars($k['label']); ?></option>
        <?php endforeach; ?>
      </select>
    </form>
    
  </div>
</div>

<div class="grid-4 grid-absen-row">
  <div class="card card-absen">
    <div class="actions-col">
      <?php if ($sudahAbsenHariIni): ?>
        <div class="disabled-absen" aria-disabled="true" title="Sudah melakukan absensi untuk hari ini">
          Sudah Absen
        </div>
      <?php elseif ($isLiburHariIni): ?>
        <button type="button" class="disabled-absen disabled-libur" onclick="openModal('modalBatalkanLibur')" title="Hari ini tertandai libur">
          Tertandai Libur
        </button>
      <?php else: ?>
        <button class="btn primary grad xl block" onclick="openModal('modalAbsen')">Absen</button>
        <button class="btn weak block" type="button" onclick="openModal('modalLibur')">Libur</button>
      <?php endif; ?>
    </div>
  </div>
  <div class="card span-3">
    <?php 
      $hari = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
      $bulan = [1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
      $ts = time();
      $tglKartu = $hari[(int)date('w',$ts)].', '.date('j',$ts).' '.$bulan[(int)date('n',$ts)].' '.date('Y',$ts);
    ?>
    <div class="section-title center"><?php echo $tglKartu; ?></div>
    <div class="kpis k4">
      <div class="kpi attend" style="cursor:pointer" onclick="openAbsensiList('hadir')"><div class="kpi-value"><?php echo (int)$kpiHariIni['hadir']; ?></div><div class="kpi-label">Hadir</div></div>
      <div class="kpi" style="cursor:pointer" onclick="openAbsensiList('sakit')"><div class="kpi-value"><?php echo (int)$kpiHariIni['sakit']; ?></div><div class="kpi-label">Sakit</div></div>
      <div class="kpi" style="cursor:pointer" onclick="openAbsensiList('izin')"><div class="kpi-value"><?php echo (int)$kpiHariIni['izin']; ?></div><div class="kpi-label">Izin</div></div>
      <div class="kpi" style="cursor:pointer" onclick="openAbsensiList('alfa')"><div class="kpi-value"><?php echo (int)$kpiHariIni['alfa']; ?></div><div class="kpi-label">Alfa</div></div>
    </div>
  </div>
</div>

<div class="chart-grid">
  <!-- Donut Presensi Minggu Ini (kiri) -->
  <div class="card chart-donut">
    <div class="section-title" id="donutTitle">Presensi Minggu Ini</div>
    <div class="chart-canvas">
      <div class="donut-center">
        <div class="donut-value"><?php echo (int)$pctH; ?>%</div>
        <div class="donut-label">Hadir</div>
      </div>
      <canvas id="donutChart"
        data-hadir="<?php echo (int)$pctH; ?>"
        data-sakit="<?php echo (int)$pctS; ?>"
        data-izin="<?php echo (int)$pctI; ?>"
        data-alfa="<?php echo (int)$pctA; ?>"
        data-w0='<?php echo htmlspecialchars(json_encode($donutWeeks[0] ?? ['hadir'=>0,'sakit'=>0,'izin'=>0,'alfa'=>0]), ENT_QUOTES); ?>'
        data-w1='<?php echo htmlspecialchars(json_encode($donutWeeks[1] ?? ['hadir'=>0,'sakit'=>0,'izin'=>0,'alfa'=>0]), ENT_QUOTES); ?>'
        data-w2='<?php echo htmlspecialchars(json_encode($donutWeeks[2] ?? ['hadir'=>0,'sakit'=>0,'izin'=>0,'alfa'=>0]), ENT_QUOTES); ?>'></canvas>
    </div>
    <div class="chart-legend legend-list">
      <div class="row"><span class="legend-color c-hadir"></span><span>Hadir</span><span class="pct"><?php echo (int)$pctH; ?>%</span></div>
      <div class="row"><span class="legend-color c-sakit"></span><span>Sakit</span><span class="pct"><?php echo (int)$pctS; ?>%</span></div>
      <div class="row"><span class="legend-color c-izin"></span><span>Izin</span><span class="pct"><?php echo (int)$pctI; ?>%</span></div>
      <div class="row"><span class="legend-color c-alfa"></span><span>Alfa</span><span class="pct"><?php echo (int)$pctA; ?>%</span></div>
    </div>
  </div>

  <!-- Bar Chart (stackbar) di kanan, mengikuti versi walikelas -->
  <div class="card chart-bar">
    <div class="bar-head">
      <select id="weekSelector" class="select">
        <option value="0">Minggu Ini</option>
        <option value="1">Minggu Lalu</option>
        <option value="2">2 Minggu Lalu</option>
      </select>
    </div>
    <div class="chart-canvas">
      <canvas id="barChart"
        data-kelas-id="<?php echo (int)$selected; ?>"
        data-labels='<?php echo htmlspecialchars(json_encode($barLabels), ENT_QUOTES); ?>'
        data-week0='<?php echo htmlspecialchars(json_encode($barWeeks[0] ?? ['hadir'=>[], 'sakit'=>[], 'izin'=>[], 'alfa'=>[]]), ENT_QUOTES); ?>'
        data-week1='<?php echo htmlspecialchars(json_encode($barWeeks[1] ?? ['hadir'=>[], 'sakit'=>[], 'izin'=>[], 'alfa'=>[]]), ENT_QUOTES); ?>'
        data-week2='<?php echo htmlspecialchars(json_encode($barWeeks[2] ?? ['hadir'=>[], 'sakit'=>[], 'izin'=>[], 'alfa'=>[]]), ENT_QUOTES); ?>'></canvas>
    </div>
  </div>
</div>

<style>
  .chart-grid {
    display: flex;
    gap: var(--gap);
    margin: 20px 0;
  }
  .chart-donut { width: 28%; }
  .chart-bar { width: 70%; }
  .bar-head{ display:flex; justify-content:flex-end; margin-bottom: 8px; }

  .chart-canvas{ height: 220px; position: relative; }
  .donut-center{ position:absolute; inset:0; display:flex; align-items:center; justify-content:center; flex-direction:column; text-align:center; pointer-events:none; }
  .donut-value{ font-size: clamp(24px, 4.6vw, 38px); font-weight: 700; line-height:1; letter-spacing: -0.02em; }
  .donut-label{ font-size: .9rem; color: var(--muted); margin-top: 4px; }

  .chart-legend{ display:flex; flex-wrap:wrap; gap:10px; justify-content:center; margin-top:10px; color: var(--muted); }
  .legend-color{ display:inline-block; width:10px; height:10px; border-radius:999px; margin-right:6px; box-shadow: inset 0 0 0 1px rgba(0,0,0,.06); }
  .legend-color.c-hadir{ background: var(--primary); }
  .legend-color.c-sakit{ background: var(--warn); }
  .legend-color.c-izin{ background: var(--accent); }
  .legend-color.c-alfa{ background: var(--danger); }
  .legend-list{ flex-direction:column; align-items:stretch; gap:6px; }
  .legend-list .row{ display:grid; grid-template-columns: 14px 1fr auto; align-items:center; gap:8px; padding:4px 2px; }
  .legend-list .pct{ color: var(--text); font-weight:600; }

  /* Grid khusus baris Absen + info: desktop buat Absen sedikit lebih lebar */
  .grid-absen-row{ grid-template-columns: 1.6fr 1fr 1fr 1fr; }

  @media (max-width: 980px){
    .chart-grid{ flex-direction:column; }
    .chart-donut, .chart-bar{ width: 100%; }
    /* Di mobile, baris Absen jadi layout blok biasa agar card melebar penuh */
    .grid-absen-row{ display:block; }
    .grid-absen-row > .card{ margin-bottom: var(--gap); }
  }

  /* Page-specific tweaks to remove distracting lines and enlarge the bar chart */
  .chart-grid .card{ border-color: transparent; }
  .grid-4 .card{ border-color: transparent; }
  .chart-grid .chart-canvas{ background: transparent; }
  .chart-bar{ padding-bottom: 6px; }
  .chart-bar .chart-canvas{ height: 370px; margin-bottom: -10px; }
  .chart-grid .section-title::after{ display:none; }
  .section-title{ position: relative; }
  .section-title::after{ display:none !important; }
  body::before, body::after{ display:none; }
  .actions .reset{
    display:inline-flex; align-items:center; justify-content:center; width:42px; height:42px; border-radius:12px; border:1px solid var(--border); background: var(--surface); color: var(--muted); opacity:.5; margin-right:8px;
  }
  .actions .reset:hover{ opacity:.85; }
  html[data-theme="dark"] .actions .reset{ background: rgba(255,255,255,.04); border-color: rgba(148,163,184,.24); color:#9fb1ca; }
  /* Disabled state for Absen (when already submitted today) */
  .disabled-absen{ width:100%; min-height:110px; display:flex; align-items:center; justify-content:center; border-radius:16px; background: rgba(2,6,23,.04); border:1px solid var(--border); color: color-mix(in oklab, var(--text) 46%, transparent); font-weight:800; font-size:18px; letter-spacing:.2px; cursor: not-allowed; box-shadow: inset 0 0 0 1px rgba(148,163,184,.10); }
  html[data-theme="dark"] .disabled-absen{ background: rgba(255,255,255,.06); border-color: rgba(148,163,184,.24); color:#9fb1ca; box-shadow: inset 0 0 0 1px rgba(255,255,255,.04); }
  .disabled-libur{ cursor:pointer; color: var(--danger); border-color: color-mix(in oklab, var(--danger) 60%, var(--border)); background: color-mix(in oklab, var(--danger) 6%, transparent); font-weight:500; }
  html[data-theme="dark"] .disabled-libur{ color:#fecaca; border-color: rgba(248,113,113,.45); background: rgba(248,113,113,.16); }
  .actions-col{ display:flex; flex-direction:column; gap:10px; }
  /* Absensi modal styles */
  .absen-modal { width: min(860px, 96vw); }
  .absen-modal .modal-body { max-height: 48vh; overflow: auto; padding-right: 6px; }
  /* Short modal: compact height with scrollable body */
  .modal-content.short{ max-height: 64vh; display:flex; flex-direction:column; }
  .modal-content.short .modal-body{ overflow:auto; max-height: calc(64vh - 70px); }
  .absen-summary { display:grid; place-items:center; padding-top: 6px; }
  .absen-title{ font-weight:700; color: var(--text); font-size: 1.25rem; }
  .absen-sub{ font-size:.85rem; color: var(--muted); margin-top: 2px; }
  .absen-pills { display:grid; grid-template-columns: repeat(4,1fr); gap:14px; margin-top: 6px; }
  .pill { background: var(--surface-2); border-radius: 14px; padding: 14px 10px; text-align:center; border:1px solid var(--border); }
  .pill .label{ font-size:.9rem; color: var(--muted); margin-top: 2px; }
  .pill .num{ font-weight:700; font-size: 1.2rem; }
  .pill.active{ background:#EAF8F1; border-color: rgba(0,0,0,0.04); box-shadow: inset 0 0 0 1px rgba(0,0,0,0.02); }
  /* Dark theme tweaks */
  html[data-theme="dark"] .pill{ background: rgba(148,163,184,.08); border-color: rgba(148,163,184,.18); }
  html[data-theme="dark"] .pill .label{ color:#9fb1ca; }
  html[data-theme="dark"] .pill.active{ background: rgba(34,197,94,.18); border-color: rgba(34,197,94,.28); box-shadow: none; }
  .absen-table { width:100%; border-collapse: collapse; background: var(--surface); border:1px solid var(--border); border-radius:12px; overflow:hidden; }
  .absen-table th, .absen-table td{ border-bottom:1px solid var(--border); padding:8px 10px; }
  .absen-table th{ background: var(--surface-2); color: var(--muted); font-weight:600; position: sticky; top:0; z-index:1; }
  .absen-table .name{ font-weight:500; }
  .center{ text-align:center; }
  .radio-dot{ appearance:none; -webkit-appearance:none; width:20px; height:20px; border-radius:50%; border:2px solid var(--border); display:inline-block; cursor:pointer; background: #fff; position:relative; transition: box-shadow .15s ease, background-color .15s ease, border-color .15s ease; }
  .radio-dot::after{ display:none; }
  .radio-dot:hover{ box-shadow: 0 0 0 4px rgba(0,0,0,0.04) inset; }
  .radio-dot:focus-visible{ outline:2px solid var(--primary); outline-offset:2px; }
  /* Colors for states */
  .r-h:checked{ background: var(--primary); border-color: var(--primary); }
  .r-s:checked{ background: var(--warn); border-color: var(--warn); }
  .r-i:checked{ background: var(--accent); border-color: var(--accent); }
  .r-a:checked{ background: var(--danger); border-color: var(--danger); }
  .absen-detail{ display:none; background: var(--surface); }
  .absen-detail td{ padding:12px; border-bottom:1px solid var(--border); }
  .absen-detail .detail-wrap{ display:grid; grid-template-columns: 52% 48%; gap:0; }
  .absen-detail .detail-wrap .name-gap{ min-height: 0; }
  .absen-detail .detail-wrap .controls{ padding-left:12px; border-left:1px solid var(--border); }
  .absen-detail .duo{ display:grid; grid-template-columns: 1fr 140px; gap:12px; align-items:center; }
  .absen-detail .duo textarea.input{ width:100%; min-height:44px; }
  @media (max-width: 720px){
    .absen-detail .detail-wrap{ grid-template-columns: 1fr; }
    .absen-detail .detail-wrap .controls{ border-left:none; padding-left:0; }
    .absen-detail .duo{ grid-template-columns: 1fr; }
  }
  .absen-detail label{ display:block; font-size:.86rem; color: var(--muted); margin-bottom:6px; }
  .absen-detail textarea.input{ min-height: 44px; background: var(--surface); }
  .required{ color: var(--danger); margin-left:2px; }
  /* Upload field as full-width button */
  .upload-field{ position: relative; }
  .upload-field input[type="file"].file-hidden{ position:absolute; inset:0; width:1px; height:1px; opacity:0; pointer-events:none; }
  .upload-field .file-box{ display:flex; align-items:center; justify-content:center; gap:8px; width:100%; min-height:44px; border:1px solid var(--border); border-radius:12px; background: var(--surface); color: var(--muted); cursor:pointer; transition: background .15s ease, border-color .15s ease; padding:10px; text-align:center; }
  .upload-field .file-box:hover{ background: var(--surface-3); border-color: var(--border-strong); }
  .upload-field .file-box span{ color: var(--text); font-weight:500; }
  .upload-field .file-box i{ color: var(--muted); font-size: 18px; }
  /* Normalize placeholder within detail fields */
  .absen-detail .input::placeholder{ font-style: normal; color: var(--muted); }
  /* Dark theme for inputs and upload */
  html[data-theme="dark"] .upload-field .file-box{ background: rgba(255,255,255,.05); border-color: rgba(148,163,184,.28); color:#cbd5e1; }
  html[data-theme="dark"] .upload-field .file-box:hover{ background: rgba(255,255,255,.08); border-color: rgba(148,163,184,.40); }
  html[data-theme="dark"] .upload-field .file-box span{ color:#e2e8f0; }
  html[data-theme="dark"] .absen-detail textarea.input{ background: rgba(255,255,255,.05); color:#e2e8f0; }
  html[data-theme="dark"] .absen-detail .input::placeholder{ color:#9fb1ca; }
  .absen-footer{ display:flex; justify-content:flex-end; gap:8px; padding-top:12px; }
  .sticky-header{ position: sticky; top:0; background: var(--surface); padding: 6px 0 10px; z-index:2; }
  /* Optional event section (yellow theme) */
  .event-section{ margin-top:14px; border:1px solid #F4D58A; border-radius:14px; padding:12px; background:#FFF6DB; }
  .event-head{ display:flex; align-items:center; gap:10px; font-weight:700; color:#9A5A00; }
  html[data-theme="dark"] .event-section{ background: rgba(245,158,11,.12); border-color: rgba(245,158,11,.35); }
  html[data-theme="dark"] .event-head{ color:#fbbf24; }
  .event-fields{ display:grid; grid-template-columns: 1fr; gap:10px; margin-top:10px; }
  .event-fields .input{ background: var(--surface); }
</style>

<!-- Modal Absen Harian -->
<div class="modal" id="modalAbsen">
  <div class="modal-content absen-modal">
    <div class="modal-header">
      <h3></h3>
      <button class="ghost" onclick="closeModal('modalAbsen')" title="Tutup"><i class="ri-close-line"></i></button>
    </div>
    <?php
      // Ambil murid dari DB berdasarkan kelas terpilih; fallback ke dummy jika gagal
      $muridList = [];
      mysqli_report(MYSQLI_REPORT_OFF);
      $conn2 = @new mysqli('localhost','root','', 'absensi');
      if ($conn2 && !$conn2->connect_errno) {
        if ($stmt = $conn2->prepare('SELECT id_murid AS id, nama FROM murid WHERE id_kelas = ? ORDER BY CAST(nis AS UNSIGNED), nama')) {
          $stmt->bind_param('i', $selected);
          $stmt->execute();
          $res = $stmt->get_result();
          while ($row = $res->fetch_assoc()) { $muridList[] = ['id'=>(int)$row['id'], 'nama'=>$row['nama']]; }
          $stmt->close();
        }
        $conn2->close();
      }
      if (!$muridList) { $muridList = get_murid_by_kelas($selected); }
    ?>
    <form id="formAbsensi" method="post" enctype="multipart/form-data" onsubmit="return submitAbsensi(event)">
      <div class="sticky-header">
        <?php 
          $kIndex = array_search($selected, array_column($kelasDb,'id')); 
          $kItem = ($kIndex!==false) ? $kelasDb[$kIndex] : null;
          $kNama = '';
          if ($kItem){
            if (isset($kItem['label']) && $kItem['label']!=='') { $kNama = $kItem['label']; }
            else {
              $kNama = trim(($kItem['kelas'] ?? '').' '.($kItem['jurusan'] ?? ''));
              if ($kNama==='') { $kNama = $kItem['nama_kelas'] ?? ''; }
            }
          }
          $hari = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
          $bulan = [1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
          $ts = time();
          $judulTanggal = 'Absensi '.$hari[(int)date('w',$ts)].', '.date('j',$ts).' '.$bulan[(int)date('n',$ts)].' '.date('Y',$ts);
        ?>
        <div class="absen-summary">
          <div class="absen-title"><?php echo $judulTanggal; ?></div>
          <div class="absen-sub"><?php echo htmlspecialchars($kNama); ?></div>
        </div>
        <div class="absen-pills">
          <div class="pill active"><div class="num" id="count-h">0</div><div class="label">Hadir</div></div>
          <div class="pill"><div class="num" id="count-s">0</div><div class="label">Sakit</div></div>
          <div class="pill"><div class="num" id="count-i">0</div><div class="label">Izin</div></div>
          <div class="pill"><div class="num" id="count-a">0</div><div class="label">Alfa</div></div>
        </div>
      </div>
      <div class="modal-body">
        <input type="hidden" name="kelas_id" value="<?php echo (int)$selected; ?>" />
        <input type="hidden" name="submit_absensi" value="1" />
        <table class="absen-table">
          <thead>
            <tr>
              <th style="width:52%">Nama</th>
              <th class="center" title="Hadir">H</th>
              <th class="center" title="Sakit">S</th>
              <th class="center" title="Izin">I</th>
              <th class="center" title="Alfa">A</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach($muridList as $m): $id=$m['id']; ?>
            <tr data-id="<?php echo $id; ?>">
              <td class="name"><?php echo htmlspecialchars($m['nama']); ?></td>
              <td class="center">
                <input class="radio-dot r-h" type="radio" name="status[<?php echo $id; ?>]" value="H" aria-label="Hadir" checked />
              </td>
              <td class="center">
                <input class="radio-dot r-s" type="radio" name="status[<?php echo $id; ?>]" value="S" aria-label="Sakit" />
              </td>
              <td class="center">
                <input class="radio-dot r-i" type="radio" name="status[<?php echo $id; ?>]" value="I" aria-label="Izin" />
              </td>
              <td class="center">
                <input class="radio-dot r-a" type="radio" name="status[<?php echo $id; ?>]" value="A" aria-label="Alfa" />
              </td>
            </tr>
            <tr class="absen-detail" id="detail-<?php echo $id; ?>">
              <td colspan="5">
                <div class="detail-wrap">
                  <div class="spacer"></div>
                  <div class="stack">
                    <div class="duo">
                      <div class="ket">
                        <label>Keterangan<span class="required">*</span></label>
                        <textarea class="input" rows="2" name="ket[<?php echo $id; ?>]" placeholder="Tulis Keterangan.."></textarea>
                      </div>
                      <div class="upload-field">
                        <label>Lampiran (opsional)</label>
                        <input class="file-hidden" type="file" name="lampiran[<?php echo $id; ?>]" id="file-<?php echo $id; ?>" />
                        <div class="file-box" data-file-for="file-<?php echo $id; ?>">
                          <i class="ri-upload-2-line"></i>
                          <span>Upload Lampiran</span>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <div class="event-section" id="eventSection">
          <div class="event-head">
            <label style="display:flex; align-items:center; gap:8px; font-weight:600; color:var(--text);">
              <input type="checkbox" id="eventEnable" name="event_enable" style="transform: translateY(1px);"> Tambahkan Acara (opsional)
            </label>
          </div>
          <div class="event-fields" id="eventFields" style="display:none;">
            <label>Judul Acara
              <input class="input" type="text" id="eventTitle" name="event_title" placeholder="Contoh: Kunjungan Industri" />
            </label>
            <label>Keterangan
              <textarea class="input" rows="2" id="eventNote" name="event_note" placeholder="Detail acara (opsional)"></textarea>
            </label>
          </div>
        </div>
      </div>
      <div class="absen-footer">
        <button type="button" class="btn" onclick="closeModal('modalAbsen')">Batal</button>
        <button class="btn primary" type="submit">Submit</button>
      </div>
    </form>
  </div>
</div>
<!-- Modal Daftar Absensi Harian -->
<div class="modal" id="modalListAbsensi">
  <div class="modal-content short" style="max-width:520px;">
    <div class="modal-header">
      <h3 id="listTitle"></h3>
      <button class="ghost" onclick="closeModal('modalListAbsensi')" title="Tutup"><i class="ri-close-line"></i></button>
    </div>
    <div class="modal-body">
      <div style="position:relative; margin-bottom:10px;">
        <input type="text" class="input" id="searchMurid" placeholder="Cari Murid..." />
        <i class="ri-search-line" style="position:absolute; right:10px; top:50%; transform:translateY(-50%); color:var(--muted);"></i>
      </div>
      <div id="listContainer" style="display:grid; gap:8px;"></div>
      <div id="listEmpty" style="display:none; color:var(--muted); text-align:center; padding:12px;">Tidak ada data</div>
    </div>
  </div>
  <div id="kelasData" data-kelas-id="<?php echo (int)$selected; ?>" style="display:none"></div>
</div>
<!-- Modal Tandai Libur -->
<div class="modal" id="modalLibur">
  <div class="modal-content short" style="max-width:420px;">
    <div class="modal-header">
      <h3>Tandai Libur?</h3>
      <button class="ghost" type="button" onclick="closeModal('modalLibur')" title="Tutup"><i class="ri-close-line"></i></button>
    </div>
    <form method="post">
      <div class="modal-body">
        <label>Judul Libur
          <input class="input" type="text" name="judul_libur" required placeholder="Contoh: Libur Nasional" />
        </label>
        <label style="margin-top:10px;">Keterangan (opsional)
          <textarea class="input" rows="2" name="ket_libur" placeholder="Detail libur, misalnya nama peringatan"></textarea>
        </label>
      </div>
      <div class="absen-footer">
        <button type="button" class="btn" onclick="closeModal('modalLibur')">Batal</button>
        <button type="submit" class="btn danger" name="set_libur" value="1">Tandai</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Batalkan Libur -->
<div class="modal" id="modalBatalkanLibur">
  <div class="modal-content short" style="max-width:400px;">
    <div class="modal-header">
      <h3>Batalkan Libur?</h3>
      <button class="ghost" type="button" onclick="closeModal('modalBatalkanLibur')" title="Tutup"><i class="ri-close-line"></i></button>
    </div>
    <form method="post">
      <div class="modal-body">
        <p>Hari ini sedang tertandai sebagai libur. Yakin ingin membatalkan dan menghapus penandaan libur untuk hari ini?</p>
      </div>
      <div class="absen-footer">
        <button type="button" class="btn" onclick="closeModal('modalBatalkanLibur')">Tutup</button>
        <button type="submit" class="btn danger" name="batal_libur" value="1">Batalkan</button>
      </div>
    </form>
  </div>
</div>

<script>
  (function(){
    const modal = document.getElementById('modalAbsen');
    if (!modal) return;
    const form = modal.querySelector('#formAbsensi');
    const counts = { H:0, S:0, I:0, A:0 };
    function updateCounters(){
      counts.H = counts.S = counts.I = counts.A = 0;
      const groups = {};
      // group by name (status[id])
      form.querySelectorAll('input[type="radio"]').forEach(r=>{
        groups[r.name] = groups[r.name] || [];
        if (r.checked) {
          counts[r.value] = (counts[r.value]||0) + 1;
        }
    // Event toggle
    const evEnable = document.getElementById('eventEnable');
    const evFields = document.getElementById('eventFields');
    const evTitle = document.getElementById('eventTitle');
    if (evEnable) {
      evEnable.addEventListener('change', ()=>{
        const on = evEnable.checked;
        evFields.style.display = on ? 'grid' : 'none';
        evTitle.required = on;
      });
    }
      });
      document.getElementById('count-h').textContent = counts.H;
      document.getElementById('count-s').textContent = counts.S;
      document.getElementById('count-i').textContent = counts.I;
      document.getElementById('count-a').textContent = counts.A;
    }
    function toggleDetail(id, val){
      const row = document.getElementById('detail-'+id);
      if (!row) return;
      const show = (val==='S' || val==='I');
      row.style.display = show ? 'table-row' : 'none';
      // required handling
      const ta = row.querySelector('textarea');
      if (ta) ta.required = show;
    }
    function bindUploads(){
      form.querySelectorAll('.file-box').forEach(box=>{
        const forId = box.getAttribute('data-file-for');
        const input = document.getElementById(forId);
        if (!input) return;
        box.addEventListener('click', ()=> input.click());
        input.addEventListener('change', ()=>{
          const name = input.files && input.files[0] ? input.files[0].name : 'Upload lampiran';
          box.querySelector('span').textContent = name;
        });
      });
    }
    // init: set all to A already checked; show counters
    updateCounters();
    // hide all detail rows initially
    form.querySelectorAll('.absen-detail').forEach(tr=> tr.style.display='none');
    bindUploads();
    // listeners
    form.addEventListener('change', function(e){
      const t = e.target;
      if (t && t.matches('input[type="radio"]')){
        const name = t.name; // status[id]
        const id = (name.match(/\[(\d+)\]/)||[])[1];
        if (id) toggleDetail(id, t.value);
        updateCounters();
      }
    });
    window.submitAbsensi = function(ev){
      // Simple validation: for any S/I, ensure keterangan filled
      let ok = true; let msg='';
      form.querySelectorAll('tr[data-id]').forEach(tr=>{
        const id = tr.getAttribute('data-id');
        const checked = form.querySelector(`input[name="status[${id}]"]:checked`);
        if (!checked) return;
        if (checked.value==='S' || checked.value==='I'){
          const ta = document.querySelector(`#detail-${id} textarea`);
          if (ta && !ta.value.trim()) { ok=false; msg = 'Keterangan wajib diisi untuk Sakit/Izin.'; }
        }
      });
      if (evEnable && evEnable.checked && !evTitle.value.trim()){
        ok=false; msg='Judul Acara wajib diisi saat menambahkan acara.';
      }
      if (!ok){ ev.preventDefault(); showToast(msg||'Periksa isian'); return false; }
      // allow normal submit to server
      return true;
    }
  })();
</script>
<script>
  // Modal list absensi (hadir/sakit/izin/alfa)
  function openAbsensiList(jenis){
    const mapTitle = { hadir:'Murid Hadir', sakit:'Murid Sakit', izin:'Murid Izin', alfa:'Murid Alfa' };
    const hari = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
    const bulan = [,'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    const ts = new Date();
    const tgl = `${hari[ts.getDay()]}, ${ts.getDate()} ${bulan[ts.getMonth()+1]} ${ts.getFullYear()}`;
    document.getElementById('listTitle').textContent = `${mapTitle[jenis]||'Daftar'},  ${tgl}`;

    const kelasEl = document.getElementById('kelasData');
    const kelasId = kelasEl ? parseInt(kelasEl.getAttribute('data-kelas-id')||'0',10) : 0;
    const url = `beranda.php?ajax=absensi_list&kelas_id=${encodeURIComponent(kelasId)}&jenis=${encodeURIComponent(jenis)}`;
    const list = document.getElementById('listContainer');
    const empty = document.getElementById('listEmpty');
    const input = document.getElementById('searchMurid');
    list.innerHTML = '';
    empty.style.display = 'none';
    if (input) input.value = '';
    openModal('modalListAbsensi');
    fetch(url).then(r=>r.json()).then(j=>{
      const data = (j&&j.ok&&Array.isArray(j.data))? j.data : [];
      if (!data.length){ empty.style.display='block'; return; }
      for (const row of data){
        const item = document.createElement('div');
        item.className = 'murid-item';
        item.style.cssText = 'background: var(--surface-2); border:1px solid var(--border); border-radius:12px; padding:10px 12px;';
        item.textContent = row.nama || '-';
        list.appendChild(item);
      }
    }).catch(()=>{ empty.style.display='block'; });

    if (input){
      input.oninput = function(){
        const q = this.value.toLowerCase();
        list.querySelectorAll('.murid-item').forEach(div=>{
          const show = div.textContent.toLowerCase().includes(q);
          div.style.display = show ? '' : 'none';
        });
        const any = Array.from(list.querySelectorAll('.murid-item')).some(el=>el.style.display!== 'none');
        empty.style.display = any ? 'none' : 'block';
      };
    }
  }
</script>
<script>
  // Set default minggu untuk chart: selalu "Minggu Ini" dan selaraskan judul donut
  (function(){
    const sel = document.getElementById('weekSelector');
    const titleEl = document.getElementById('donutTitle');
    if (!sel || !titleEl) return;

    function setTitleByValue(){
      const v = parseInt(sel.value || '0', 10) || 0;
      let label = 'Presensi Minggu Ini';
      if (v === 1) label = 'Presensi Minggu Lalu';
      else if (v === 2) label = 'Presensi 2 Minggu Lalu';
      titleEl.textContent = label;
    }

    // Paksa default ke "Minggu Ini" (index 0)
    sel.value = '0';
    setTitleByValue();
    // Trigger change agar dataset bar & donut mengikuti default
    sel.dispatchEvent(new Event('change'));
    sel.addEventListener('change', setTitleByValue);
  })();
</script>
<?php
$content = ob_get_clean();
render_page('Beranda','beranda',$content);
?>
