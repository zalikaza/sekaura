<?php
// detail-kelas.php — Detail informasi kelas + daftar murid (ringkas)
require_once __DIR__.'/data_dummy.php';
require_once __DIR__.'/menu.php';

$kelas_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$kelas_list = get_kelas();
$kelas = null;
foreach ($kelas_list as $k){ if ((int)$k['id'] === $kelas_id){ $kelas = $k; break; } }
$murid = $kelas ? get_murid_by_kelas($kelas_id) : [];

ob_start();
?>
<div class="page-title">
  <h1>Detail Kelas</h1>
  <div class="actions">
    <a class="btn" href="kelas.php"><i class="ri-arrow-left-line"></i>&nbsp;Kembali</a>
  </div>
</div>

<?php if(!$kelas): ?>
  <div class="card">
    Data kelas tidak ditemukan.
  </div>
<?php else: ?>
  <div class="card">
    <div class="section-title"><?php echo htmlspecialchars($kelas['nama_kelas']); ?></div>
    <div class="class-meta" style="margin-bottom:10px">
      <span><?php echo (int)($kelas['jumlah_murid'] ?? count($murid)); ?> Murid</span>
      <span>Wali kelas: <?php echo htmlspecialchars($kelas['wali_kelas']); ?></span>
      <span>Status: <?php echo htmlspecialchars($kelas['status'] ?? 'Aktif'); ?></span>
    </div>
    <div class="table">
      <div class="t-row t-head">
        <div>Nama</div><div>NIS</div><div>Gender</div><div></div><div></div>
      </div>
      <?php foreach($murid as $m): ?>
        <div class="t-row">
          <div><?php echo htmlspecialchars($m['nama']); ?></div>
          <div><?php echo htmlspecialchars($m['nis']); ?></div>
          <div><?php echo htmlspecialchars($m['gender']); ?></div>
          <div></div>
          <div></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
<?php endif; ?>
<?php
$content = ob_get_clean();
render_page('Detail Kelas','kelas',$content);
?>
