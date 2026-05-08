<?php
require_once __DIR__.'/data_dummy.php';
require_once __DIR__.'/menu.php';

$kelas = get_kelas();
$kelas_id = isset($_GET['kelas_id']) ? (int)$_GET['kelas_id'] : $kelas[0]['id'];
$muridList = get_murid_by_kelas($kelas_id);

$today = date('Y-m-d');
$summary = ['Hadir'=>0,'Izin'=>0,'Sakit'=>0,'Alpa'=>0];
foreach($muridList as $m){
  $a = get_absen($m['id'],$today);
  $st = $a['status_absen'] ?? null;
  if ($st && isset($summary[$st])) $summary[$st]++;
}

function count_status_last_days($murid_id, $days=30){
  $c = ['Hadir'=>0,'Izin'=>0,'Sakit'=>0,'Alpa'=>0];
  for($i=0;$i<$days;$i++){
    $d = date('Y-m-d', strtotime("-$i day"));
    $a = get_absen($murid_id, $d);
    if (!$a) continue;
    $st = $a['status_absen'] ?? null;
    if ($st && isset($c[$st])) $c[$st]++;
  }
  return $c;
}

ob_start();
?>
<div class="page-title pastel-head">
  <h1>Dashboard Absensi</h1>
  <div class="actions">
    <form method="get" class="inline">
      <select name="kelas_id" class="select" onchange="this.form.submit()">
        <?php foreach($kelas as $k): ?>
          <option value="<?php echo $k['id']; ?>" <?php if($k['id']===$kelas_id) echo 'selected'; ?>><?php echo htmlspecialchars($k['nama_kelas']); ?></option>
        <?php endforeach; ?>
      </select>
    </form>
  </div>
</div>

<div class="section-title">Ringkasan Hari Ini</div>
<div class="kpi-row">
  <div class="kcard k-hadir"><div class="icon"><i class="ri-checkbox-circle-line"></i></div><div class="meta"><div class="label">Hadir</div><div class="val"><?php echo (int)$summary['Hadir']; ?></div></div></div>
  <div class="kcard k-izin"><div class="icon"><i class="ri-calendar-event-line"></i></div><div class="meta"><div class="label">Izin</div><div class="val"><?php echo (int)$summary['Izin']; ?></div></div></div>
  <div class="kcard k-sakit"><div class="icon"><i class="ri-hearts-line"></i></div><div class="meta"><div class="label">Sakit</div><div class="val"><?php echo (int)$summary['Sakit']; ?></div></div></div>
  <div class="kcard k-alpa"><div class="icon"><i class="ri-close-circle-line"></i></div><div class="meta"><div class="label">Alfa</div><div class="val"><?php echo (int)$summary['Alpa']; ?></div></div></div>
</div>

<div class="section-title">Data Absensi</div>
<div class="card soft">
  <div class="table pastel">
    <div class="t-row t-head">
      <div>Nama</div>
      <div>NIS</div>
      <div>Hadir</div>
      <div>Izin</div>
      <div>Sakit</div>
      <div>Alfa</div>
      <div>Persentase</div>
    </div>
    <?php foreach($muridList as $m): $cnt = count_status_last_days($m['id'],30); $pct = (int)murid_attendance_percentage($m['id'], 30); ?>
      <div class="t-row t-body">
        <div class="nm"><span class="dot"></span><?php echo htmlspecialchars($m['nama']); ?></div>
        <div><?php echo htmlspecialchars($m['nis']); ?></div>
        <div><?php echo (int)$cnt['Hadir']; ?></div>
        <div><?php echo (int)$cnt['Izin']; ?></div>
        <div><?php echo (int)$cnt['Sakit']; ?></div>
        <div><?php echo (int)$cnt['Alpa']; ?></div>
        <div>
          <span class="pct <?php echo $pct>=90?'ok':($pct>=70?'mid':'low'); ?>"><?php echo $pct; ?>%</span>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<style>
  /* Pastel palette */
  .pastel-head h1{ color:#4a44e3; }
  :root{ --p-soft:#6C63FF; --p-lav:#A393FF; --p-bg:#F7F7FB; --p-white:#FFFFFF; --p-pink:#FFD7E5; --p-mint:#CFFAE0; }

  /* Sidebar accent only on this page */
  .menu .item.active{ background: rgba(108,99,255,.12); box-shadow: inset 0 0 0 1px rgba(108,99,255,.28); }
  .menu .item:hover{ background: rgba(108,99,255,.06); }
  html[data-theme="dark"] .menu .item:hover{ background: rgba(255,255,255,.06); }

  .kpi-row{ display:grid; grid-template-columns: repeat(4,1fr); gap:16px; margin-bottom:16px; }
  .kcard{ display:flex; align-items:center; gap:12px; padding:18px; border-radius:24px; background: var(--p-white); box-shadow: 0 10px 28px rgba(108,99,255,.10); border:1px solid rgba(108,99,255,.18); }
  .kcard .icon{ width:44px; height:44px; border-radius:14px; display:grid; place-items:center; font-size:22px; background:#F0EEFF; color:#5b54ff; }
  .kcard .meta .label{ color:#7c88b0; font-weight:600; font-size:12px; }
  .kcard .meta .val{ font-weight:800; font-size:22px; color:#2c2d4a; }
  .kcard.k-izin .icon{ background:#FFE9F3; color:#FF5CA8; }
  .kcard.k-sakit .icon{ background:#EAF7FF; color:#4CB6FF; }
  .kcard.k-alpa .icon{ background:#FFEDEA; color:#FF6B6B; }

  .card.soft{ border-radius:26px; box-shadow: 0 14px 34px rgba(108,99,255,.12); border:1px solid rgba(108,99,255,.16); background: var(--p-white); }
  .table.pastel{ display:grid; }
  .table.pastel .t-row{ display:grid; grid-template-columns: 2.2fr 1fr .8fr .8fr .8fr .8fr 1fr; align-items:center; padding:14px 16px; }
  .table.pastel .t-head{ background:#F1F0FF; color:#4a44e3; border-top-left-radius:22px; border-top-right-radius:22px; font-weight:700; }
  .table.pastel .t-body{ border-bottom:1px solid #ecebff; background:#fff; }
  .table.pastel .t-body:nth-child(even){ background:#FAF9FF; }
  .table.pastel .t-body:hover{ background:#F3F2FF; }
  .table.pastel .nm{ display:flex; align-items:center; gap:10px; }
  .table.pastel .nm .dot{ width:8px; height:8px; background:#6C63FF; border-radius:999px; display:inline-block; }

  .pct{ padding:4px 10px; border-radius:999px; font-weight:700; }
  .pct.ok{ background:#E9FBF2; color:#1c9f6b; border:1px solid #c9f2de; }
  .pct.mid{ background:#FFF5E7; color:#b46300; border:1px solid #ffe2bb; }
  .pct.low{ background:#FFEAEA; color:#d43d3d; border:1px solid #ffd2d2; }

  @media (max-width: 980px){ .kpi-row{ grid-template-columns: 1fr 1fr; } .table.pastel .t-row{ grid-template-columns: 1.8fr 1fr .8fr .8fr .8fr .8fr 1fr; } }
  @media (max-width: 640px){ .kpi-row{ grid-template-columns: 1fr; } .table.pastel .t-head{ display:none; } .table.pastel .t-row{ grid-template-columns: 1.4fr 1fr 1fr; row-gap:8px; } .table.pastel .t-row > div:nth-child(n+3):not(:last-child){ display:none; } }
</style>
<?php
$content = ob_get_clean();
render_page('Dashboard Absensi','dash-absensi',$content);
?>
