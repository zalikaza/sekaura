<?php
// kalender.php — Kalender kegiatan & highlight absensi (ringkas)
require_once __DIR__.'/data_dummy.php';
require_once __DIR__.'/menu.php';

// Lightweight API: return absensi detail for a given date and class
if (($_GET['api'] ?? '') === 'absen_detail') {
  $kelasId = (int)($_GET['kelas_id'] ?? 0);
  $tanggal = $_GET['date'] ?? '';
  header('Content-Type: application/json');
  if (!$kelasId || !$tanggal) { echo json_encode(['ok'=>false,'error'=>'param']); exit; }
  mysqli_report(MYSQLI_REPORT_OFF);
  $connD = @new mysqli('localhost','root','', 'absensi');
  $rows = [];
  if ($connD && !$connD->connect_errno) {
    if ($st = $connD->prepare('SELECT m.nama, a.jenis, a.keterangan FROM absensi a JOIN murid m ON m.id_murid = a.id_murid WHERE m.id_kelas = ? AND a.tanggal = ? ORDER BY m.nama')){
      $st->bind_param('is', $kelasId, $tanggal);
      $st->execute();
      $rs = $st->get_result();
      while ($r = $rs->fetch_assoc()) { $rows[] = ['nama'=>$r['nama']??'', 'jenis'=>strtolower($r['jenis']??''), 'keterangan'=>$r['keterangan']??'']; }
      $st->close();
    }
    $connD->close();
  }
  echo json_encode(['ok'=>true,'items'=>$rows]);
  exit;
}

// Handle submit absensi dari kalender (multi-insert) + optional event (kalender)
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['submit_absensi'])) {
  $kelasId = (int)($_POST['kelas_id'] ?? 0);
  $statuses = $_POST['status'] ?? [];
  $kets = $_POST['ket'] ?? [];
  $tanggal = $_POST['tanggal_absen'] ?? date('Y-m-d');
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
      $uploadDir = __DIR__ . '/uploads/absen';
      if (!is_dir($uploadDir)) { @mkdir($uploadDir, 0777, true); }

      foreach ($statuses as $muridId => $jenis) {
        $muridId = (int)$muridId;
        $jenis = strtoupper(trim($jenis));
        $ketVal = null; $lampVal = null; $statusVal = null;
        if ($jenis==='S' || $jenis==='I') {
          $ketVal = trim($kets[$muridId] ?? '');
          if ($ketVal==='') { $ketVal = null; }
          if (!empty($_FILES['lampiran']) && isset($_FILES['lampiran']['name'][$muridId]) && $_FILES['lampiran']['error'][$muridId] === UPLOAD_ERR_OK) {
            $tmp = $_FILES['lampiran']['tmp_name'][$muridId];
            $name = basename($_FILES['lampiran']['name'][$muridId]);
            $ext = pathinfo($name, PATHINFO_EXTENSION);
            $safe = 'murid_'.$muridId.'_'.$tanggal.'_'.uniqid().($ext?('.'.strtolower($ext)):'');
            $dest = $uploadDir . '/' . $safe;
            if (@move_uploaded_file($tmp, $dest)) {
              $lampVal = 'uploads/absen/'.$safe;
            }
          }
          $statusVal = 'menunggu';
        }
        $jenisFull = ($jenis==='H'?'hadir':($jenis==='S'?'sakit':($jenis==='I'?'izin':'alfa')));
        $stmt->bind_param('isssss', $muridId, $jenisFull, $tanggal, $ketVal, $lampVal, $statusVal);
        if (!$stmt->execute()) { $err = 'Gagal menyimpan data.'; break; }
        $saved++;
      }

      // Simpan acara ke tabel kalender jika diisi dan belum ada error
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

  $ry = isset($_POST['y']) ? (int)$_POST['y'] : 0;
  $rm = isset($_POST['m']) ? (int)$_POST['m'] : 0;
  if ($ry<=0 || $rm<=0){
    // fallback dari tanggal absen
    $ts = strtotime($tanggal);
    if ($ts){ $ry = (int)date('Y',$ts); $rm = (int)date('n',$ts); }
    else { $ry = (int)date('Y'); $rm = (int)date('n'); }
  }
  $qs = http_build_query(['kelas_id'=>$kelasId, 'y'=>$ry, 'm'=>$rm, 'saved'=>$saved, 'err'=>$err]);
  header('Location: kalender.php?'.$qs);
  exit;
}

$y = isset($_GET['y']) ? (int)$_GET['y'] : (int)date('Y');
$m = isset($_GET['m']) ? (int)$_GET['m'] : (int)date('n');

// Handle tandai libur dari modalTandaiLibur (langsung ke tabel kalender)
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['action'] ?? '') === 'add_libur') {
  $kelasId = (int)($_POST['kelas_id'] ?? 0);
  $tanggal = trim($_POST['tanggal_libur'] ?? date('Y-m-d'));
  $judul   = trim($_POST['judul_libur'] ?? '');
  $ket2    = trim($_POST['keterangan_libur'] ?? '');
  $err = '';
  if ($judul === '') { $err = 'Judul libur wajib diisi.'; }
  if (!$err){
    $ketFinal = $judul . ($ket2 !== '' ? (' - '.$ket2) : '');
    mysqli_report(MYSQLI_REPORT_OFF);
    $connE = @new mysqli('localhost','root','', 'absensi');
    if ($connE && !$connE->connect_errno) {
      if ($st = $connE->prepare('INSERT INTO kalender (jenis, tanggal, keterangan) VALUES (?,?,?)')){
        $jenis = 'libur';
        $st->bind_param('sss', $jenis, $tanggal, $ketFinal);
        if (!$st->execute()) { $err = 'Gagal menyimpan libur.'; }
        $st->close();
      } else { $err = 'Gagal menyiapkan penyimpanan libur.'; }
      $connE->close();
    } else { $err = 'Tidak dapat terhubung ke database.'; }
  }
  $ry = isset($_POST['y']) ? (int)$_POST['y'] : 0;
  $rm = isset($_POST['m']) ? (int)$_POST['m'] : 0;
  if ($ry<=0 || $rm<=0){ $ts=strtotime($tanggal); if($ts){ $ry=(int)date('Y',$ts); $rm=(int)date('n',$ts);} else { $ry=(int)date('Y'); $rm=(int)date('n'); } }
  $qs = http_build_query(['kelas_id'=>$kelasId, 'y'=>$ry, 'm'=>$rm, 'err'=>$err]);
  header('Location: kalender.php?'.$qs);
  exit;
}

// Handle tambah acara dari modalTambahAcara (langsung ke tabel kalender)
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['action'] ?? '') === 'add_kalender') {
  $kelasId = (int)($_POST['kelas_id'] ?? 0);
  $tanggal = trim($_POST['tanggal_acara'] ?? date('Y-m-d'));
  $judul   = trim($_POST['judul_acara'] ?? '');
  $ket2    = trim($_POST['keterangan_acara'] ?? '');
  $err = '';
  if ($judul === '') { $err = 'Judul acara wajib diisi.'; }
  if (!$err){
    $ketFinal = $judul . ($ket2 !== '' ? (' - '.$ket2) : '');
    mysqli_report(MYSQLI_REPORT_OFF);
    $connE = @new mysqli('localhost','root','', 'absensi');
    if ($connE && !$connE->connect_errno) {
      if ($st = $connE->prepare('INSERT INTO kalender (jenis, tanggal, keterangan) VALUES (?,?,?)')){
        $jenis = 'acara';
        $st->bind_param('sss', $jenis, $tanggal, $ketFinal);
        if (!$st->execute()) { $err = 'Gagal menyimpan acara.'; }
        $st->close();
      } else { $err = 'Gagal menyiapkan penyimpanan acara.'; }
      $connE->close();
    } else { $err = 'Tidak dapat terhubung ke database.'; }
  }
  $ry = isset($_POST['y']) ? (int)$_POST['y'] : (int)date('Y');
  $rm = isset($_POST['m']) ? (int)$_POST['m'] : (int)date('n');
  $qs = http_build_query(['kelas_id'=>$kelasId, 'y'=>$ry, 'm'=>$rm, 'err'=>$err]);
  header('Location: kalender.php?'.$qs);
  exit;
}

$y = isset($_GET['y']) ? (int)$_GET['y'] : (int)date('Y');
$m = isset($_GET['m']) ? (int)$_GET['m'] : (int)date('n');
$days = month_days($y,$m);
$firstDow = (int)date('N', strtotime("$y-$m-01")); // 1..7
// Dropdown kelas & filter kegiatan (ikuti sistem di beranda.php)
$kelasDb = [];
mysqli_report(MYSQLI_REPORT_OFF);
$conn = @new mysqli('localhost','root','', 'absensi');
if ($conn && !$conn->connect_errno) {
  $uid = (int)($_SESSION['user']['id'] ?? 0);
  $hasUserMap = false;

  // 1) Jika user sudah login, ambil hanya kelas yang ada di user_kelas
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

  // 2) Fallback: jika BELUM ada user login (uid == 0), boleh ambil semua kelas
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

// 3) Fallback terakhir: pakai data_dummy HANYA kalau belum ada user login sama sekali
if (!$kelasDb) {
  $uidFallback = (int)($_SESSION['user']['id'] ?? 0);
  if ($uidFallback === 0) {
    foreach (get_kelas() as $k){
      $kelasDb[] = ['id'=>$k['id'], 'kelas'=>'', 'jurusan'=>'', 'hari_masuk'=>'', 'label'=>$k['nama_kelas']];
    }
  }
}

// Persist & pilih kelas: jika user tidak punya kelas sama sekali, biarkan $kelasId = 0
if (isset($_GET['kelas_id'])) { $_SESSION['last_kelas_id'] = (int)$_GET['kelas_id']; }
$kelasId = 0;
if (!empty($kelasDb)) {
  $kelasId = isset($_SESSION['last_kelas_id']) ? (int)$_SESSION['last_kelas_id'] : (int)$kelasDb[0]['id'];
}
$events = $_SESSION['kegiatan'];
// Tampilkan hanya event milik kelas terpilih agar isi berbeda per kelas
$events = array_values(array_filter($events, function($e) use ($kelasId){
  return isset($e['kelas_id']) && (int)$e['kelas_id'] === (int)$kelasId;
}));
// Navigasi bulan
$baseTs = strtotime("$y-$m-01");
$prevTs = strtotime('-1 month', $baseTs);
$nextTs = strtotime('+1 month', $baseTs);
$prevY = (int)date('Y', $prevTs); $prevM = (int)date('n', $prevTs);
$nextY = (int)date('Y', $nextTs); $nextM = (int)date('n', $nextTs);
$todayYmd = date('Y-m-d');

// Index events by date (tetap disiapkan jika diperlukan)
$byDate = [];
foreach ($events as $ev) {
  $start = strtotime($ev['tanggal_mulai']);
  $end = strtotime($ev['tanggal_selesai']);
  for ($t = $start; $t <= $end; $t += 86400) {
    $d = date('Y-m-d', $t);
    $byDate[$d][] = $ev;
  }
}

// Data kalender dari DB per bulan & kelas: libur/acara (tabel kalender) dan absensi (tabel absensi)
$dummyByDate = [];
$monthStart = sprintf('%04d-%02d-01',$y,$m);
$monthEnd = date('Y-m-t', strtotime($monthStart));

$libur = [];
$acara = [];
$attMap = [];

// Jika sudah ada kelas terpilih, baru ambil data libur/acara/absensi
if ($kelasId > 0) {
  mysqli_report(MYSQLI_REPORT_OFF);
  $connKal = @new mysqli('localhost','root','', 'absensi');
  if ($connKal && !$connKal->connect_errno){
    // Kalender untuk kelas terpilih + event global (id_kelas IS NULL)
    if ($stK = $connKal->prepare('SELECT jenis, tanggal, keterangan FROM kalender WHERE tanggal BETWEEN ? AND ? AND (id_kelas IS NULL OR id_kelas = ?)')){
      $stK->bind_param('ssi', $monthStart, $monthEnd, $kelasId);
      $stK->execute();
      $rsK = $stK->get_result();
      while ($r = $rsK->fetch_assoc()){
        $tgl = $r['tanggal'];
        $j = strtolower(trim($r['jenis'] ?? ''));
        $ket = trim($r['keterangan'] ?? '');
        if ($j==='libur') { $libur[$tgl] = $ket!=='' ? $ket : 'Libur'; }
        elseif ($j==='acara') { $acara[$tgl] = $ket!=='' ? $ket : 'Acara'; }
      }
      $stK->close();
    }
    // Absensi per kelas: count by jenis per tanggal
    if ($stA = $connKal->prepare('SELECT a.tanggal, a.jenis, COUNT(*) AS n FROM absensi a JOIN murid m ON m.id_murid=a.id_murid WHERE m.id_kelas = ? AND a.tanggal BETWEEN ? AND ? GROUP BY a.tanggal, a.jenis')){
      $stA->bind_param('iss', $kelasId, $monthStart, $monthEnd);
      $stA->execute();
      $rsA = $stA->get_result();
      while ($r = $rsA->fetch_assoc()){
        $tgl = $r['tanggal'];
        $jenis = strtolower($r['jenis'] ?? '');
        $n = (int)$r['n'];
        if (!isset($attMap[$tgl])){ $attMap[$tgl] = ['hadir'=>0,'sakit'=>0,'izin'=>0,'alfa'=>0]; }
        if (isset($attMap[$tgl][$jenis])){ $attMap[$tgl][$jenis] += $n; }
      }
      $stA->close();
    }
    $connKal->close();
  }
}

// Bangun struktur tampilan per hari
for ($d=1; $d<=$days; $d++){
  $tgl = sprintf('%04d-%02d-%02d',$y,$m,$d);

  // Jika belum ada kelas sama sekali, paksa semua tanggal menjadi kosong (+ saja)
  if ($kelasId <= 0) {
    $dummyByDate[$tgl] = ['type'=>'empty'];
    continue;
  }

  if (isset($libur[$tgl])){
    $dummyByDate[$tgl] = ['type'=>'libur','title'=>'Libur : '.$libur[$tgl]];
    continue;
  }
  $hasAcara = isset($acara[$tgl]);
  $att = $attMap[$tgl] ?? null;
  if ($att){
    $row = [
      'hadir'=>(int)($att['hadir']??0),
      'sakit'=>(int)($att['sakit']??0),
      'izin' =>(int)($att['izin'] ??0),
      'alfa' =>(int)($att['alfa'] ??0)
    ];
    if ($hasAcara){ $row['type']='hadir_acara'; $row['title']='Acara : '.$acara[$tgl]; }
    else { $row['type']='hadir'; }
    $dummyByDate[$tgl] = $row;
  } elseif ($hasAcara){
    $dummyByDate[$tgl] = ['type'=>'acara','title'=>'Acara : '.$acara[$tgl]];
  } else {
    $dummyByDate[$tgl] = ['type'=>'empty'];
  }
}

ob_start();
?>
<div class="page-title">
  <h1>Absensi</h1>
  <div class="actions">
    <form method="get" class="inline">
      <select name="kelas_id" class="select" onchange="this.form.submit()">
        <?php foreach($kelasDb as $k): ?>
          <option value="<?php echo $k['id']; ?>" <?php if($k['id']===$kelasId) echo 'selected'; ?>><?php echo htmlspecialchars($k['label']); ?></option>
        <?php endforeach; ?>
      </select>
      <input type="hidden" name="m" value="<?php echo $m; ?>" />
      <input type="hidden" name="y" value="<?php echo $y; ?>" />
    </form>
  </div>
</div>

<!-- Modal Tandai Libur (dari Kalender) -->
<div class="modal" id="modalTandaiLibur">
  <div class="modal-content">
    <div class="modal-header">
      <h3 id="tandaiLiburTitle" class="date-title">Tandai Libur</h3>
      <button class="ghost" onclick="closeModal('modalTandaiLibur')">✕</button>
    </div>
    <form class="modal-form-kelas" id="formTandaiLiburKalender" method="post">
      <input type="hidden" name="action" value="add_libur" />
      <input type="hidden" name="kelas_id" value="<?php echo (int)$kelasId; ?>" />
      <input type="hidden" name="tanggal_libur" id="tanggalLiburInput" />
      <input type="hidden" name="y" value="<?php echo (int)$y; ?>" />
      <input type="hidden" name="m" value="<?php echo (int)$m; ?>" />
      <div class="form-group">
        <label>Judul Libur</label>
        <input class="input" type="text" name="judul_libur" placeholder="Masukkan Judul Libur.." />
      </div>
      <div class="form-group">
        <label>Keterangan</label>
        <textarea class="input" name="keterangan_libur" rows="3" placeholder="Detail Libur (opsional)"></textarea>
      </div>
      <div class="modal-actions">
        <button type="button" class="btn" onclick="closeModal('modalTandaiLibur')">Batal</button>
        <button class="btn primary" type="submit">Tandai</button>
      </div>
    </form>
  </div>
  </div>

<section class="card">
  <div class="section-title">
    <a class="btn ghost nav-arrow" href="?m=<?php echo $prevM; ?>&y=<?php echo $prevY; ?><?php echo $kelasId ? '&kelas_id='.$kelasId : ''; ?>" aria-label="Bulan sebelumnya"><i class="ri-arrow-left-s-line"></i></a>
    <span><?php echo date('F Y', strtotime("$y-$m-01")); ?></span>
    <a class="btn ghost nav-arrow" href="?m=<?php echo $nextM; ?>&y=<?php echo $nextY; ?><?php echo $kelasId ? '&kelas_id='.$kelasId : ''; ?>" aria-label="Bulan berikutnya"><i class="ri-arrow-right-s-line"></i></a>
  </div>
  <div class="calendar">
    <div class="cal-head">Sen</div><div class="cal-head">Sel</div><div class="cal-head">Rab</div><div class="cal-head">Kam</div><div class="cal-head">Jum</div><div class="cal-head">Sab</div><div class="cal-head">Min</div>
    <?php for($i=1;$i<$firstDow;$i++): ?><div class="cal-cell empty"></div><?php endfor; ?>
    <?php for($d=1;$d<=$days;$d++): $tgl=sprintf('%04d-%02d-%02d',$y,$m,$d); $isToday = ($tgl === $todayYmd); $dummy=$dummyByDate[$tgl]??['type'=>'empty']; $extraCls = ($dummy['type']==='libur') ? ' holiday' : ''; ?>
      <div class="cal-cell<?php echo $isToday ? ' today' : ''; ?><?php echo $extraCls; ?>" data-date="<?php echo $tgl; ?>" data-type="<?php echo htmlspecialchars($dummy['type']); ?>" data-title="<?php echo htmlspecialchars($dummy['title'] ?? ''); ?>" onclick="openDateModal('<?php echo $tgl; ?>', this)">
        <div class="cal-date"><?php echo $d; ?></div>
        <?php if ($dummy['type']==='libur'): ?>
          <div class="holiday-note"><?php echo htmlspecialchars($dummy['title']); ?></div>
        <?php elseif ($dummy['type']==='acara'): ?>
          <div class="pill acara"><?php echo htmlspecialchars($dummy['title']); ?></div>
        <?php elseif ($dummy['type']==='hadir'): ?>
          <div class="att-mini">
            <div class="head ok">Hadir : <?php echo (int)$dummy['hadir']; ?></div>
            <div class="mini-grid">
              <div>Sakit<br><strong><?php echo (int)$dummy['sakit']; ?></strong></div>
              <div>Izin<br><strong><?php echo (int)$dummy['izin']; ?></strong></div>
              <div>Alfa<br><strong><?php echo (int)$dummy['alfa']; ?></strong></div>
            </div>
          </div>
        <?php elseif ($dummy['type']==='hadir_acara'): ?>
          <div class="att-mini">
            <div class="head ok">Hadir : <?php echo (int)$dummy['hadir']; ?></div>
            <div class="mini-grid">
              <div>Sakit<br><strong><?php echo (int)$dummy['sakit']; ?></strong></div>
              <div>Izin<br><strong><?php echo (int)$dummy['izin']; ?></strong></div>
              <div>Alfa<br><strong><?php echo (int)$dummy['alfa']; ?></strong></div>
            </div>
          </div>
          <div class="pill acara"><?php echo htmlspecialchars($dummy['title']); ?></div>
        <?php else: ?>
          <div class="cal-empty-plus">+</div>
        <?php endif; ?>
      </div>
    <?php endfor; ?>
  </div>
</section>

<!-- Modal: Lihat Absensi per Tanggal -->
<div class="modal" id="modalAbsenView">
  <div class="modal-content" style="width:min(760px,96vw)">
    <div class="modal-header">
      <h3 id="absenViewTitle">Absensi</h3>
      <button class="ghost" onclick="closeModal('modalAbsenView')" title="Tutup"><i class="ri-close-line"></i></button>
    </div>
    <div class="modal-body">
      <div class="abs-view-head">
        <div class="search">
          <i class="ri-search-line"></i>
          <input id="absViewSearch" class="input" placeholder="Cari Siswa…" />
        </div>
        <div id="absViewEvent" class="abs-view-event" style="display:none"></div>
      </div>
      <div id="absViewList" class="abs-view-list"></div>
    </div>
  </div>
  </div>

<!-- Modal: Info Acara/Libur -->
<div class="modal" id="modalEventInfo">
  <div class="modal-content" style="width:min(520px,92vw)">
    <div class="modal-header">
      <h3 id="eventInfoTitle">Acara</h3>
      <button class="ghost" onclick="closeModal('modalEventInfo')" title="Tutup"><i class="ri-close-line"></i></button>
    </div>
    <div class="modal-body">
      <div id="eventInfoBody" class="event-info-body box"></div>
    </div>
  </div>
  </div>

<!-- Modal Absen Harian dari Kalender -->
<div class="modal" id="modalAbsen">
  <div class="modal-content absen-modal">
    <div class="modal-header">
      <h3></h3>
      <button class="ghost" onclick="closeModal('modalAbsen')" title="Tutup"><i class="ri-close-line"></i></button>
    </div>
    <?php
      // Ambil murid dari DB berdasarkan kelas terpilih di kalender; fallback ke dummy jika gagal
      $muridList = [];
      mysqli_report(MYSQLI_REPORT_OFF);
      $conn2 = @new mysqli('localhost','root','', 'absensi');
      if ($conn2 && !$conn2->connect_errno) {
        if ($stmt = $conn2->prepare('SELECT id_murid AS id, nama FROM murid WHERE id_kelas = ? ORDER BY CAST(nis AS UNSIGNED), nama')) {
          $stmt->bind_param('i', $kelasId);
          $stmt->execute();
          $res = $stmt->get_result();
          while ($row = $res->fetch_assoc()) { $muridList[] = ['id'=>(int)$row['id'], 'nama'=>$row['nama']]; }
          $stmt->close();
        }
        $conn2->close();
      }
      if (!$muridList) { $muridList = get_murid_by_kelas($kelasId); }
      $kelasLabel = '';
      foreach ($kelasDb as $k){ if ((int)$k['id']===$kelasId){ $kelasLabel = $k['label']; break; } }
    ?>
    <form id="formAbsensiKal" method="post" enctype="multipart/form-data">
      <div class="sticky-header">
        <div class="absen-summary">
          <div class="absen-title" id="absenKalSubtitle"></div>
          <div class="absen-sub"><?php echo htmlspecialchars($kelasLabel); ?></div>
        </div>
        <div class="absen-pills">
          <div class="pill active"><div class="num" id="kal-count-h">0</div><div class="label">Hadir</div></div>
          <div class="pill"><div class="num" id="kal-count-s">0</div><div class="label">Sakit</div></div>
          <div class="pill"><div class="num" id="kal-count-i">0</div><div class="label">Izin</div></div>
          <div class="pill"><div class="num" id="kal-count-a">0</div><div class="label">Alfa</div></div>
        </div>
      </div>
      <div class="modal-body">
        <input type="hidden" name="kelas_id" value="<?php echo (int)$kelasId; ?>" />
        <input type="hidden" name="submit_absensi" value="1" />
        <input type="hidden" name="tanggal_absen" id="tanggalAbsenInput" />
        <input type="hidden" name="y" value="<?php echo (int)$y; ?>" />
        <input type="hidden" name="m" value="<?php echo (int)$m; ?>" />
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
            <tr class="absen-detail" id="kal-detail-<?php echo $id; ?>">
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
                        <input class="file-hidden" type="file" name="lampiran[<?php echo $id; ?>]" id="kal-file-<?php echo $id; ?>" />
                        <div class="file-box" data-file-for="kal-file-<?php echo $id; ?>">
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
        <div class="event-section" id="kal-eventSection">
          <div class="event-head">
            <label style="display:flex; align-items:center; gap:8px; font-weight:600; color:var(--text);">
              <input type="checkbox" id="kal-eventEnable" name="event_enable" style="transform: translateY(1px);"> Tambahkan Acara (opsional)
            </label>
          </div>
          <div class="event-fields" id="kal-eventFields" style="display:none;">
            <label>Judul Acara
              <input class="input" type="text" id="kal-eventTitle" name="event_title" placeholder="Contoh: Kunjungan Industri" />
            </label>
            <label>Keterangan
              <textarea class="input" rows="2" id="kal-eventNote" name="event_note" placeholder="Detail acara (opsional)"></textarea>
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

<!-- Modal aksi tanggal -->
<div class="modal" id="modalTanggal">
  <div class="modal-content">
    <div class="modal-header">
      <h3 id="dateModalTitle" class="date-title">Aksi Tanggal</h3>
      <button class="ghost" onclick="closeModal('modalTanggal')">✕</button>
    </div>
    <div class="modal-actions vertical">
      <button class="btn action-wide" id="btnTambahAbsensi">Tambah Absensi</button>
      <button class="btn action-wide" id="btnTambahAcara">Tambah Acara</button>
      <button class="btn danger action-wide" id="btnTandaiLibur">Tandai Libur</button>
    </div>
  </div>
</div>

<!-- Modal Tambah Acara (dari Kalender) -->
<div class="modal" id="modalTambahAcara">
  <div class="modal-content">
    <div class="modal-header">
      <h3 id="tambahAcaraTitle" class="date-title">Tambah Acara</h3>
      <button class="ghost" onclick="closeModal('modalTambahAcara')">✕</button>
    </div>
    <form class="modal-form-kelas" id="formTambahAcaraKalender" method="post">
      <input type="hidden" name="action" value="add_kalender" />
      <input type="hidden" name="kelas_id" value="<?php echo (int)$kelasId; ?>" />
      <input type="hidden" name="tanggal_acara" id="tanggalAcaraInput" />
      <input type="hidden" name="y" value="<?php echo (int)$y; ?>" />
      <input type="hidden" name="m" value="<?php echo (int)$m; ?>" />
      <div class="form-group">
        <label>Judul Acara</label>
        <input class="input" type="text" name="judul_acara" placeholder="Masukkan Judul Acara.." />
      </div>
      <div class="form-group">
        <label>Keterangan</label>
        <textarea class="input" name="keterangan_acara" rows="3" placeholder="Detail Acara (opsional)"></textarea>
      </div>
      <div class="modal-actions">
        <button type="button" class="btn" onclick="closeModal('modalTambahAcara')">Batal</button>
        <button class="btn primary" type="submit">Tambah</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal info: tidak ada kelas -->
<div class="modal" id="modalNoClass">
  <div class="modal-content" style="max-width:420px">
    <div class="modal-header">
      <h3>Belum ada kelas</h3>
      <button class="ghost" onclick="closeModal('modalNoClass')">✕</button>
    </div>
    <div class="modal-body">
      <p style="font-size:.9rem; color:var(--muted);">
        Akun ini belum terhubung ke kelas mana pun. Tambahkan atau gabung ke kelas terlebih dahulu di menu <strong>Kelas</strong> untuk mulai mencatat absensi dan acara pada kalender.
      </p>
    </div>
    <div class="modal-actions" style="justify-content:flex-end;">
      <button type="button" class="btn primary" onclick="closeModal('modalNoClass')">Mengerti</button>
    </div>
  </div>
</div>

<style>
  .calendar .cal-cell { cursor: pointer; }
  /* Today: badge bulat hijau pada angka tanggal */
  .calendar .cal-cell.today .cal-date{
    display:inline-grid; place-items:center; width:28px; height:28px; border-radius:999px;
    background: var(--primary); color:#fff;
    /* Green glow only (tanpa ring/garis) */
    box-shadow:
      0 10px 24px rgba(34,197,94,.30),
      0 0 22px rgba(34,197,94,.24);
    font-weight:800;
  }
  .calendar .cal-cell { position: relative; font-size:13px; }
  .calendar .cal-empty-plus { color:#cbd5e1; font-size:36px; font-weight:700; position:absolute; top:50%; left:50%; transform:translate(-50%,-50%); line-height:1; pointer-events:none; }
  /* Badge/pill kecil untuk libur & acara */
  .pill{ display:block; padding:8px 10px; border-radius:10px; font-size:inherit; font-weight:700; align-self:stretch; width:100%; text-align:center; margin-top:6px; }
  .pill.libur{ background: rgba(239,68,68,.12); color:#dc2626; box-shadow: inset 0 0 0 1px rgba(239,68,68,.25); }
  .pill.acara{ background: rgba(245,158,11,.16); color:#b45309; box-shadow: inset 0 0 0 1px rgba(245,158,11,.28); }
  /* Kartu ringkas hadir mini */
  .att-mini{ background: rgba(34,197,94,.12); border-radius:12px; box-shadow: inset 0 0 0 1px rgba(34,197,94,.28); overflow:hidden; width:100%; margin-top:6px; }
  .att-mini .head{ padding:6px 10px; font-weight:700; color: var(--primary-600); font-size:inherit; text-align:center; }
  .att-mini .mini-grid{ display:grid; grid-template-columns: repeat(3,1fr); }
  .att-mini .mini-grid > div{ text-align:center; padding:8px 6px; color: var(--muted); font-size:inherit; border-top:1px solid rgba(34,197,94,.25); }
  .att-mini .mini-grid > div + div{ border-left:1px solid rgba(34,197,94,.25); }
  .att-mini .mini-grid strong{ color:#334155; font-size:14px; }
  html[data-theme="dark"] .att-mini .mini-grid strong{ color:#e2e8f0; }
  /* Libur: seluruh sel merah transparan & info di tengah */
  .calendar .cal-cell.holiday{ background: rgba(239,68,68,.12); box-shadow: inset 0 0 0 2px rgba(239,68,68,.32); display:flex; align-items:center; justify-content:center; }
  html[data-theme="dark"] .calendar .cal-cell.holiday{ background: rgba(239,68,68,.16); box-shadow: inset 0 0 0 2px rgba(239,68,68,.42); }
  .calendar .cal-cell.holiday .cal-date{ position:absolute; top:8px; left:10px; color:#a00000; font-weight:700; }
  .calendar .cal-cell .holiday-note{ background:transparent; color:#dc2626; padding:0; border-radius:0; font-weight:700; text-align:center; }
  .section-title .nav-arrow { border:none; outline:none; box-shadow:none; text-decoration:none; border-bottom:none !important; padding:4px; }
  .section-title .nav-arrow:hover,
  .section-title .nav-arrow:focus,
  .section-title .nav-arrow:active { text-decoration:none; border-bottom:none !important; outline:none; box-shadow:none; }
  .section-title .nav-arrow i { font-size:18px; line-height:1; }
  .section-title .nav-arrow span { font-weight:700; font-size:18px; }
  /* Modal tidy */
  #modalTanggal .modal-header { justify-content:center; }
  #modalTanggal .date-title { font-size:14px; font-weight:600; text-align:center; margin:auto; }
  #modalTanggal .modal-actions.vertical { display:flex; flex-direction:column; align-items:center; gap:10px; justify-content:center; padding:12px 0 8px; }
  #modalTanggal .action-wide { min-width:200px; max-width:260px; width:100%; }
  #modalTanggal .btn.danger { background:#ef4444; color:#fff; border-color:#ef4444; }
  /* Absensi modal styles (reused from beranda) */
  .absen-modal { width: min(860px, 96vw); }
  .absen-modal .modal-body { max-height: 58vh; overflow: auto; padding-right: 6px; }
  .absen-summary { display:grid; place-items:center; padding-top: 6px; }
  .absen-title{ font-weight:700; color: var(--text); font-size: 1.25rem; }
  .absen-sub{ font-size:.85rem; color: var(--muted); margin-top: 2px; }
  .absen-pills { display:grid; grid-template-columns: repeat(4,1fr); gap:14px; margin-top: 6px; }
  .absen-pills .pill { background: var(--surface-2); border-radius: 14px; padding: 14px 10px; text-align:center; border:1px solid var(--border); }
  .absen-pills .pill .label{ font-size:.9rem; color: var(--muted); margin-top: 2px; }
  .absen-pills .pill .num{ font-weight:700; font-size: 1.2rem; }
  .absen-pills .pill.active{ background:#EAF8F1; border-color: rgba(0,0,0,0.04); box-shadow: inset 0 0 0 1px rgba(0,0,0,0.02); }
  html[data-theme="dark"] .absen-pills .pill{ background: rgba(148,163,184,.08); border-color: rgba(148,163,184,.18); }
  html[data-theme="dark"] .absen-pills .pill .label{ color:#9fb1ca; }
  html[data-theme="dark"] .absen-pills .pill.active{ background: rgba(34,197,94,.18); border-color: rgba(34,197,94,.28); box-shadow: none; }
  .absen-table { width:100%; border-collapse: collapse; background: var(--surface); border:1px solid var(--border); border-radius:12px; overflow:hidden; margin-top:10px; }
  .absen-table th, .absen-table td{ border-bottom:1px solid var(--border); padding:8px 10px; }
  .absen-table th{ background: var(--surface-2); color: var(--muted); font-weight:600; position: sticky; top:0; z-index:1; }
  .absen-table .name{ font-weight:500; }
  .center{ text-align:center; }
  .radio-dot{ appearance:none; -webkit-appearance:none; width:20px; height:20px; border-radius:50%; border:2px solid var(--border); display:inline-block; cursor:pointer; background: #fff; position:relative; transition: box-shadow .15s ease, background-color .15s ease, border-color .15s ease; }
  .radio-dot::after{ display:none; }
  .radio-dot:hover{ box-shadow: 0 0 0 4px rgba(0,0,0,0.04) inset; }
  .radio-dot:focus-visible{ outline:2px solid var(--primary); outline-offset:2px; }
  .r-h:checked{ background: var(--primary); border-color: var(--primary); }
  .r-s:checked{ background: var(--warn); border-color: var(--warn); }
  .r-i:checked{ background: var(--accent); border-color: var(--accent); }
  .r-a:checked{ background: var(--danger); border-color: var(--danger); }
  .absen-detail{ display:none; background: var(--surface); }
  .absen-detail td{ padding:12px; border-bottom:1px solid var(--border); }
  .absen-detail .detail-wrap{ display:grid; grid-template-columns: 52% 48%; gap:0; }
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
  .upload-field{ position: relative; }
  .upload-field input[type="file"].file-hidden{ position:absolute; inset:0; width:1px; height:1px; opacity:0; pointer-events:none; }
  .upload-field .file-box{ display:flex; align-items:center; justify-content:center; gap:8px; width:100%; min-height:44px; border:1px solid var(--border); border-radius:12px; background: var(--surface); color: var(--muted); cursor:pointer; transition: background .15s ease, border-color .15s ease; padding:10px; text-align:center; }
  .upload-field .file-box:hover{ background: var(--surface-3); border-color: var(--border-strong); }
  .upload-field .file-box span{ color: var(--text); font-weight:500; }
  .upload-field .file-box i{ color: var(--muted); font-size: 18px; }
  html[data-theme="dark"] .upload-field .file-box{ background: rgba(255,255,255,.05); border-color: rgba(148,163,184,.28); color:#cbd5e1; }
  html[data-theme="dark"] .upload-field .file-box:hover{ background: rgba(255,255,255,.08); border-color: rgba(148,163,184,.40); }
  html[data-theme="dark"] .upload-field .file-box span{ color:#e2e8f0; }
  html[data-theme="dark"] .absen-detail textarea.input{ background: rgba(255,255,255,.05); color:#e2e8f0; }
  /* Absensi view modal */
  .abs-view-head{ display:flex; align-items:center; gap:10px; margin-bottom:10px; }
  .abs-view-head .search{ flex:1; display:flex; align-items:center; gap:8px; border:1px solid var(--border); border-radius:12px; padding:6px 10px; background: var(--surface); }
  .abs-view-head .search i{ color: var(--muted); }
  .abs-view-head .search .input{ border:0; outline:0; background:transparent; box-shadow:none; }
  .abs-view-event{ padding:8px 10px; border-radius:10px; background: rgba(245,158,11,.12); color:#b45309; border:1px solid rgba(245,158,11,.28); font-weight:600; }
  .abs-view-list{ max-height: 58vh; overflow:auto; display:flex; flex-direction:column; gap:8px; }
  .abs-item{ display:grid; grid-template-columns: 1fr auto; align-items:center; border:1px solid var(--border); border-radius:12px; padding:10px 12px; background: var(--surface); }
  .abs-item .nm{ font-weight:600; }
  .abs-item .st{ font-weight:700; text-transform:capitalize; padding:4px 12px; border-radius:999px; font-size:.9rem; border:1px solid transparent; }
  /* Light mode: badge terang tapi lembut */
  .abs-item .st-hadir{ background:#dcfce7; color:#15803d; border-color:#bbf7d0; }
  .abs-item .st-sakit{ background:#ffedd5; color:#c2410c; border-color:#fed7aa; }
  .abs-item .st-izin{ background:#dbeafe; color:#1d4ed8; border-color:#bfdbfe; }
  .abs-item .st-alfa{ background:#fee2e2; color:#b91c1c; border-color:#fecaca; }
  html[data-theme="dark"] .abs-item{ border-color: rgba(148,163,184,.35); background: rgba(15,23,42,.98); }
  /* Dark mode: badge gelap dengan hint warna & teks kontras */
  html[data-theme="dark"] .abs-item .st-hadir{ background:rgba(22,163,74,.16); color:#6ee7b7; border-color:rgba(22,163,74,.55); }
  html[data-theme="dark"] .abs-item .st-sakit{ background:rgba(249,115,22,.16); color:#fed7aa; border-color:rgba(249,115,22,.55); }
  html[data-theme="dark"] .abs-item .st-izin{ background:rgba(37,99,235,.16); color:#bfdbfe; border-color:rgba(37,99,235,.55); }
  html[data-theme="dark"] .abs-item .st-alfa{ background:rgba(239,68,68,.18); color:#fecaca; border-color:rgba(239,68,68,.6); }
  .abs-item .ket{ color: var(--muted); font-size:.9rem; margin-top:4px; }
  .event-info-body{ white-space:pre-wrap; line-height:1.5; }
  .event-info-body.box{ border:1px solid var(--border); border-radius:12px; padding:12px; }
  .event-info-body.box.acara{ background:#FFF6DB; border-color:#F4D58A; color:#9A5A00; }
  .event-info-body.box.libur{ background: rgba(239,68,68,.12); border-color: rgba(239,68,68,.32); color:#7f1d1d; }
  html[data-theme="dark"] .absen-detail .input::placeholder{ color:#9fb1ca; }
  .absen-footer{ display:flex; justify-content:flex-end; gap:8px; padding-top:12px; }
  .sticky-header{ position: sticky; top:0; background: var(--surface); padding: 6px 0 10px; z-index:2; }
  .event-section{ margin-top:14px; border:1px solid #F4D58A; border-radius:14px; padding:12px; background:#FFF6DB; }
  .event-head{ display:flex; align-items:center; gap:10px; font-weight:700; color:#9A5A00; }
  html[data-theme="dark"] .event-section{ background: rgba(245,158,11,.12); border-color: rgba(245,158,11,.35); }
  html[data-theme="dark"] .event-head{ color:#fbbf24; }
  .event-fields{ display:grid; grid-template-columns: 1fr; gap:10px; margin-top:10px; }
  .event-fields .input{ background: var(--surface); }
</style>
<script>
  const KAL_KELAS_ID = <?php echo (int)$kelasId; ?>;
  let currentDateStr = null;
  function openDateModal(dateStr, el){
    currentDateStr = dateStr;
    // Jika belum ada kelas sama sekali, tampilkan modal informasi saja
    if (!KAL_KELAS_ID || KAL_KELAS_ID === 0) {
      openModal('modalNoClass');
      return;
    }
    const type = el?.dataset?.type || 'empty';
    const extra = el?.dataset?.title || '';
    const d = new Date((dateStr||'')+'T00:00:00');
    const dFmt = isNaN(d) ? dateStr : d.toLocaleDateString('id-ID',{weekday:'long',day:'numeric',month:'long',year:'numeric'});
    if (type === 'empty'){
      var title=document.getElementById('dateModalTitle');
      if (title) title.textContent = dFmt;
      openModal('modalTanggal');
      return;
    }
    if (type === 'libur' || type === 'acara'){
      const tit = (type==='libur'?'Libur ':'Acara ')+dFmt;
      const h = document.getElementById('eventInfoTitle');
      const body = document.getElementById('eventInfoBody');
      if (h) h.textContent = tit;
      if (body){
        body.classList.remove('acara','libur');
        body.classList.add(type);
        body.textContent = (extra||'').replace(/^\s+|\s+$/g,'');
      }
      openModal('modalEventInfo');
      return;
    }
    if (type === 'hadir' || type === 'hadir_acara'){
      const h = document.getElementById('absenViewTitle');
      if (h) h.textContent = 'Absensi '+dFmt;
      const ev = document.getElementById('absViewEvent');
      if (ev){ if (type==='hadir_acara' && extra){ ev.style.display='block'; ev.textContent = extra; } else { ev.style.display='none'; ev.textContent=''; } }
      const list = document.getElementById('absViewList');
      if (list){ list.innerHTML = '<div class="muted">Memuat...</div>'; }
      fetch(`?api=absen_detail&kelas_id=${encodeURIComponent(KAL_KELAS_ID)}&date=${encodeURIComponent(dateStr)}`)
        .then(r=>r.json()).then(data=>{
          if (!list) return;
          if (!data || !data.ok){ list.innerHTML = '<div class="muted">Gagal memuat data</div>'; return; }
          const items = Array.isArray(data.items)?data.items:[];
          if (items.length===0){ list.innerHTML = '<div class="muted">Belum ada data absensi pada tanggal ini</div>'; return; }
          list.innerHTML = items.map(it=>{
            const st = (it.jenis||'').toLowerCase();
            const label = st.charAt(0).toUpperCase()+st.slice(1);
            const ket = (it.keterangan||'').trim();
            let stClass = 'st-hadir';
            if (st === 'sakit') stClass = 'st-sakit';
            else if (st === 'izin') stClass = 'st-izin';
            else if (st === 'alfa') stClass = 'st-alfa';
            return `<div class="abs-item"><div><div class="nm">${escapeHtml(it.nama||'')}</div>${ket?`<div class="ket">${escapeHtml(ket)}</div>`:''}</div><div class="st ${stClass}">${escapeHtml(label)}</div></div>`;
          }).join('');
          const inp = document.getElementById('absViewSearch');
          if (inp){
            inp.value='';
            inp.oninput = function(){
              const q = this.value.toLowerCase();
              Array.from(list.children).forEach(row=>{
                const nm = row.querySelector('.nm')?.textContent?.toLowerCase()||'';
                row.style.display = nm.includes(q) ? '' : 'none';
              });
            };
          }
        }).catch(()=>{ if(list) list.innerHTML = '<div class="muted">Gagal memuat data</div>'; });
      openModal('modalAbsenView');
      return;
    }
    // fallback
    var title=document.getElementById('dateModalTitle');
    if (title) title.textContent = dFmt;
    openModal('modalTanggal');
  }

  function escapeHtml(s){ return (s||'').replace(/[&<>"']/g, c=>({"&":"&amp;","<":"&lt;",">":"&gt;","\"":"&quot;","'":"&#39;"}[c])); }

  function openAbsenFromCalendar(){
    if (!currentDateStr) return;
    closeModal('modalTanggal');
    var inputTgl = document.getElementById('tanggalAbsenInput');
    if (inputTgl) inputTgl.value = currentDateStr;
    var title = document.getElementById('absenKalSubtitle');
    try{
      var d=new Date(currentDateStr+'T00:00:00');
      if (title) title.textContent = 'Absensi '+d.toLocaleDateString('id-ID',{weekday:'long',day:'numeric',month:'long',year:'numeric'});
    }catch(e){ if (title) title.textContent = 'Absensi '+currentDateStr; }
    openModal('modalAbsen');
  }

  document.addEventListener('DOMContentLoaded', function(){
    var btnAbs = document.getElementById('btnTambahAbsensi');
    if (btnAbs) btnAbs.addEventListener('click', function(e){ e.preventDefault(); openAbsenFromCalendar(); });

    var btnAcara = document.getElementById('btnTambahAcara');
    if (btnAcara) btnAcara.addEventListener('click', function(e){
      e.preventDefault();
      if (!currentDateStr) return;
      closeModal('modalTanggal');

      var titleSrc = document.getElementById('dateModalTitle');
      var titleDest = document.getElementById('tambahAcaraTitle');
      if (titleSrc && titleDest) {
        titleDest.textContent = titleSrc.textContent;
      }

      var formAcara = document.getElementById('formTambahAcaraKalender');
      if (formAcara){
        formAcara.reset();
        var hid = document.getElementById('tanggalAcaraInput');
        if (hid) hid.value = currentDateStr; // set YYYY-MM-DD dari sel yang diklik
        // sinkronkan y/m hidden berdasarkan tanggal klik agar redirect tepat
        try{
          var d = new Date(currentDateStr+'T00:00:00');
          var yEl = formAcara.querySelector('input[name="y"]');
          var mEl = formAcara.querySelector('input[name="m"]');
          if (yEl) yEl.value = d.getFullYear();
          if (mEl) mEl.value = (d.getMonth()+1);
        }catch(_){/* ignore */}
      }

      openModal('modalTambahAcara');
    });

    var btnLibur = document.getElementById('btnTandaiLibur');
    if (btnLibur) btnLibur.addEventListener('click', function(e){
      e.preventDefault();
      if (!currentDateStr) return;
      closeModal('modalTanggal');

      var titleSrc = document.getElementById('dateModalTitle');
      var titleDest = document.getElementById('tandaiLiburTitle');
      if (titleSrc && titleDest) {
        titleDest.textContent = titleSrc.textContent;
      }

      var formLibur = document.getElementById('formTandaiLiburKalender');
      if (formLibur){
        formLibur.reset();
        var hid = document.getElementById('tanggalLiburInput');
        if (hid) hid.value = currentDateStr;
        try{
          var d = new Date(currentDateStr+'T00:00:00');
          var yEl = formLibur.querySelector('input[name="y"]');
          var mEl = formLibur.querySelector('input[name="m"]');
          if (yEl) yEl.value = d.getFullYear();
          if (mEl) mEl.value = (d.getMonth()+1);
        }catch(_){/* ignore */}
      }

      openModal('modalTandaiLibur');
    });

    // Guard submit libur
    var formTandaiLibur = document.getElementById('formTandaiLiburKalender');
    if (formTandaiLibur){
      formTandaiLibur.addEventListener('submit', function(){
        var hid = document.getElementById('tanggalLiburInput');
        if (hid && !hid.value && currentDateStr){ hid.value = currentDateStr; }
        try{
          var d = new Date((hid?.value || currentDateStr || '')+'T00:00:00');
          var yEl = formTandaiLibur.querySelector('input[name="y"]');
          var mEl = formTandaiLibur.querySelector('input[name="m"]');
          if (d && !isNaN(d)){
            if (yEl) yEl.value = d.getFullYear();
            if (mEl) mEl.value = (d.getMonth()+1);
          }
        }catch(_){/* ignore */}
      });
    }

    // Event toggle untuk bagian acara opsional
    var evEnable = document.getElementById('kal-eventEnable');
    var evFields = document.getElementById('kal-eventFields');
    var evTitle = document.getElementById('kal-eventTitle');
    if (evEnable){
      evEnable.addEventListener('change', function(){
        var on = evEnable.checked;
        if (evFields) evFields.style.display = on ? 'grid' : 'none';
        if (evTitle) evTitle.required = on;
      });
    }

    // Toggle detail & counter untuk setiap radio
    var form = document.getElementById('formAbsensiKal');
    if (!form) return;
    var counts = {H:0,S:0,I:0,A:0};
    function updateCounts(){
      counts = {H:0,S:0,I:0,A:0};
      form.querySelectorAll('input[type="radio"]').forEach(function(r){ if (r.checked){ counts[r.value] = (counts[r.value]||0)+1; }});
      var map = {H:'kal-count-h', S:'kal-count-s', I:'kal-count-i', A:'kal-count-a'};
      Object.keys(map).forEach(function(k){ var el=document.getElementById(map[k]); if (el) el.textContent = counts[k] || 0; });
    }
    form.addEventListener('change', function(e){
      var r = e.target.closest('input[type="radio"]');
      if (!r) return;
      var tr = r.closest('tr[data-id]');
      if (tr){
        var id = tr.getAttribute('data-id');
        var detail = document.getElementById('kal-detail-'+id);
        if (detail){ detail.style.display = (r.value==='S' || r.value==='I') ? 'table-row' : 'none'; }
      }
      updateCounts();
    });
    // File box click -> trigger file input
    form.querySelectorAll('.file-box').forEach(function(box){
      var tid = box.getAttribute('data-file-for');
      var input = tid ? document.getElementById(tid) : null;
      if (input){
        box.addEventListener('click', function(){ input.click(); });
      }
    });
    updateCounts();
  });
</script>
<?php
$content = ob_get_clean();
render_page('Kalender','kalender',$content);
?>
