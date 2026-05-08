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

// Index events by date
$byDate = [];
foreach ($events as $ev) {
  $start = strtotime($ev['tanggal_mulai']);
  $end = strtotime($ev['tanggal_selesai']);
  for ($t = $start; $t <= $end; $t += 86400) {
    $d = date('Y-m-d', $t);
    $byDate[$d][] = $ev;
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
    <a class="btn ghost nav-arrow" href="?m=<?php echo $prevM; ?>&y=<?php echo $prevY; ?><?php echo $kelasId ? '&kelas='.$kelasId : ''; ?>"><span>&lt;</span></a>
    <span><?php echo date('F Y', strtotime("$y-$m-01")); ?></span>
    <a class="btn ghost nav-arrow" href="?m=<?php echo $nextM; ?>&y=<?php echo $nextY; ?><?php echo $kelasId ? '&kelas='.$kelasId : ''; ?>"><span>&gt;</span></a>
  </div>
  <div class="calendar">
    <div class="cal-head">Sen</div><div class="cal-head">Sel</div><div class="cal-head">Rab</div><div class="cal-head">Kam</div><div class="cal-head">Jum</div><div class="cal-head">Sab</div><div class="cal-head">Min</div>
    <?php for($i=1;$i<$firstDow;$i++): ?><div class="cal-cell empty"></div><?php endfor; ?>
    <?php for($d=1;$d<=$days;$d++): $tgl=sprintf('%04d-%02d-%02d',$y,$m,$d); $isToday = ($tgl === $todayYmd); ?>
      <div class="cal-cell<?php echo $isToday ? ' today' : ''; ?>" data-date="<?php echo $tgl; ?>" onclick="openDateModal('<?php echo $tgl; ?>')">
        <div class="cal-date"><?php echo $d; ?></div>
        <?php if (!empty($byDate[$tgl])): foreach ($byDate[$tgl] as $ev): ?>
          <div class="badge" title="<?php echo htmlspecialchars($ev['judul']); ?> (<?php echo $ev['tipe']; ?>)"><?php echo htmlspecialchars($ev['judul']); ?></div>
        <?php endforeach; else: ?>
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
  .calendar .cal-cell.today .cal-date { background:#eef6ff; color:#2563eb; border-radius:6px; padding:2px 6px; }
  .calendar .cal-cell { position: relative; }
  .calendar .cal-empty-plus { color:#cbd5e1; font-size:36px; font-weight:700; position:absolute; top:50%; left:50%; transform:translate(-50%,-50%); line-height:1; pointer-events:none; }
  .section-title .nav-arrow { border:none; outline:none; box-shadow:none; }
  .section-title .nav-arrow:focus { outline:none; box-shadow:none; }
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
render_page('Absensi','absensi',$content);
?>
