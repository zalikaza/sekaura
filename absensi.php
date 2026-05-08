<?php
// kalender.php — Kalender kegiatan & highlight absensi (ringkas)
require_once __DIR__.'/data_dummy.php';
require_once __DIR__.'/menu.php';

$y = isset($_GET['y']) ? (int)$_GET['y'] : (int)date('Y');
$m = isset($_GET['m']) ? (int)$_GET['m'] : (int)date('n');
$days = month_days($y,$m);
$firstDow = (int)date('N', strtotime("$y-$m-01")); // 1..7
// Dropdown kelas & filter kegiatan
$kelasList = get_kelas();
$defaultKelasId = $kelasList ? (int)$kelasList[0]['id'] : 0;
$kelasId = isset($_GET['kelas']) && $_GET['kelas']!=='' ? (int)$_GET['kelas'] : $defaultKelasId;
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

// Karena masih dummy: buat desain konten acak tiap tanggal agar variatif seperti contoh
// Penentuan acak dibuat deterministik per bulan agar konsisten saat refresh
mt_srand(((int)$y)*100 + (int)$m);
$dummyByDate = [];
$sampleAcara = ['Hari Guru','Class Meeting','Studi Kampus','Ujian Tengah','Pentas Seni','Rapat OSIS'];
for ($d=1; $d<=$days; $d++){
  $tgl = sprintf('%04d-%02d-%02d',$y,$m,$d);
  $r = mt_rand(1,100);
  if ($r <= 15){
    // Libur
    $dummyByDate[$tgl] = ['type'=>'libur','title'=>'Libur : '.(['Natal','Tahun Baru','Kenaikan Kelas','Imlek','Idul Fitri'][mt_rand(0,4)])];
  } elseif ($r <= 35){
    // Hanya acara
    $dummyByDate[$tgl] = ['type'=>'acara','title'=>'Acara : '.$sampleAcara[mt_rand(0,count($sampleAcara)-1)]];
  } elseif ($r <= 65){
    // Ringkas hadir saja
    $dummyByDate[$tgl] = [
      'type'=>'hadir',
      'hadir'=>mt_rand(10,35),
      'sakit'=>mt_rand(0,30),
      'izin'=>mt_rand(0,12),
      'alfa'=>mt_rand(0,14)
    ];
  } elseif ($r <= 85){
    // Acara + ringkas hadir
    $dummyByDate[$tgl] = [
      'type'=>'hadir_acara',
      'title'=>'Acara : '.$sampleAcara[mt_rand(0,count($sampleAcara)-1)],
      'hadir'=>mt_rand(10,35),
      'sakit'=>mt_rand(0,30),
      'izin'=>mt_rand(0,12),
      'alfa'=>mt_rand(0,14)
    ];
  } else {
    // Kosong (akan tampil plus)
    $dummyByDate[$tgl] = ['type'=>'empty'];
  }
}

ob_start();
?>
<div class="page-title">
  <h1>Absensi</h1>
  <div class="actions">
    <form method="get" class="inline">
      <select class="input" name="kelas" onchange="this.form.submit()">
        <?php foreach($kelasList as $k): ?>
          <option value="<?php echo $k['id']; ?>" <?php echo ($kelasId === (int)$k['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($k['nama_kelas']); ?></option>
        <?php endforeach; ?>
      </select>
      <input type="hidden" name="m" value="<?php echo $m; ?>" />
      <input type="hidden" name="y" value="<?php echo $y; ?>" />
    </form>
  </div>
</div>

<section class="card">
  <div class="section-title">
    <a class="btn ghost nav-arrow" href="?m=<?php echo $prevM; ?>&y=<?php echo $prevY; ?><?php echo $kelasId ? '&kelas='.$kelasId : ''; ?>" aria-label="Bulan sebelumnya"><i class="ri-arrow-left-s-line"></i></a>
    <span><?php echo date('F Y', strtotime("$y-$m-01")); ?></span>
    <a class="btn ghost nav-arrow" href="?m=<?php echo $nextM; ?>&y=<?php echo $nextY; ?><?php echo $kelasId ? '&kelas='.$kelasId : ''; ?>" aria-label="Bulan berikutnya"><i class="ri-arrow-right-s-line"></i></a>
  </div>
  <div class="calendar">
    <div class="cal-head">Sen</div><div class="cal-head">Sel</div><div class="cal-head">Rab</div><div class="cal-head">Kam</div><div class="cal-head">Jum</div><div class="cal-head">Sab</div><div class="cal-head">Min</div>
    <?php for($i=1;$i<$firstDow;$i++): ?><div class="cal-cell empty"></div><?php endfor; ?>
    <?php for($d=1;$d<=$days;$d++): $tgl=sprintf('%04d-%02d-%02d',$y,$m,$d); $isToday = ($tgl === $todayYmd); $dummy=$dummyByDate[$tgl]??['type'=>'empty']; $extraCls = ($dummy['type']==='libur') ? ' holiday' : ''; ?>
      <div class="cal-cell<?php echo $isToday ? ' today' : ''; ?><?php echo $extraCls; ?>" data-date="<?php echo $tgl; ?>" onclick="openDateModal('<?php echo $tgl; ?>')">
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

<!-- Modal aksi tanggal -->
<div class="modal" id="modalTanggal">
  <div class="modal-content">
    <div class="modal-header">
      <h3 id="dateModalTitle" class="date-title">Aksi Tanggal</h3>
      <button class="ghost" onclick="closeModal('modalTanggal')">✕</button>
    </div>
    <div class="modal-actions vertical">
      <button class="btn action-wide">Tambah Absensi</button>
      <button class="btn action-wide">Tambah Acara</button>
      <button class="btn danger action-wide">Tandai Libur</button>
    </div>
  </div>
</div>
<style>
  .calendar .cal-cell { cursor: pointer; }
  /* Today: badge bulat hijau pada angka tanggal */
  .calendar .cal-cell.today .cal-date{ display:inline-grid; place-items:center; width:28px; height:28px; border-radius:999px; background: var(--primary); color:#fff; box-shadow: 0 0 0 2px var(--surface), inset 0 0 0 1px var(--primary-600); font-weight:800; }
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
  /* Libur: seluruh sel merah & info di tengah */
  .calendar .cal-cell.holiday{ background: #ffe0e0; box-shadow: inset 0 0 0 2px #ff9aa0; display:flex; align-items:center; justify-content:center; }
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
</style>
<script>
  function openDateModal(dateStr){
    var title=document.getElementById('dateModalTitle');
    try{
      var d=new Date(dateStr+'T00:00:00');
      title.textContent=d.toLocaleDateString('id-ID',{weekday:'long',year:'numeric',month:'long',day:'numeric'});
    }catch(e){ title.textContent=dateStr; }
    openModal('modalTanggal');
  }
</script>
<?php
$content = ob_get_clean();
render_page('Kalender','Kalender',$content);
?>
