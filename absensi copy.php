<?php
// absensimurid.php — Input & monitoring absensi per murid (calendar-like)
require_once __DIR__.'/data_dummy.php';
require_once __DIR__.'/menu.php';

// Process actions
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
  $act = $_POST['action'] ?? '';
  if ($act==='set_absen') {
    $murid_id = (int)($_POST['murid_id'] ?? 0);
    $tanggal = $_POST['tanggal'] ?? date('Y-m-d');
    $status = $_POST['status'] ?? 'Hadir';
    $ket = trim($_POST['ket'] ?? '');
    $lamp = '';
    if (!empty($_FILES['lampiran']['name'] ?? '')){
      $dir = __DIR__.'/uploads';
      if (!is_dir($dir)) @mkdir($dir, 0777, true);
      $ext = pathinfo($_FILES['lampiran']['name'], PATHINFO_EXTENSION);
      $fn = uniqid('lamp_').($ext?('.'.$ext):'');
      $dest = $dir.'/'.$fn;
      if (@move_uploaded_file($_FILES['lampiran']['tmp_name'], $dest)){
        $lamp = 'uploads/'.$fn;
      }
    }
    set_absen($murid_id, $tanggal, $status, $ket, $lamp);
    header('Location: absensi.php?kelas_id='.(int)($_GET['kelas_id'] ?? $_POST['kelas_id'] ?? 0).'&murid_id='.$murid_id);
    exit;
  } else if ($act==='set_libur') {
    $tgl = $_POST['tanggal'] ?? date('Y-m-d');
    add_kegiatan('Libur Sekolah', $tgl, null, 'Libur');
    header('Location: absensi.php?kelas_id='.(int)($_GET['kelas_id'] ?? 0));
    exit;
  } else if ($act==='del_absen') {
    $murid_id = (int)($_POST['murid_id'] ?? 0);
    $tanggal = $_POST['tanggal'] ?? date('Y-m-d');
    del_absen($murid_id, $tanggal);
    header('Location: absensi.php?kelas_id='.(int)($_GET['kelas_id'] ?? $_POST['kelas_id'] ?? 0).'&murid_id='.$murid_id);
    exit;
  } else if ($act==='save_murid_meta') {
    $murid_id = (int)($_POST['murid_id'] ?? 0);
    $kelas_id_post = (int)($_POST['kelas_id'] ?? 0);
    $meta = [
      'telp' => trim($_POST['telp'] ?? ''),
      'alamat' => trim($_POST['alamat'] ?? '')
    ];
    // handle photo
    if (!empty($_FILES['pp']['name'] ?? '')){
      $dir = __DIR__.'/uploads';
      if (!is_dir($dir)) @mkdir($dir, 0777, true);
      $ext = pathinfo($_FILES['pp']['name'], PATHINFO_EXTENSION);
      $fn = uniqid('pp_').($ext?('.'.$ext):'');
      $dest = $dir.'/'.$fn;
      if (@move_uploaded_file($_FILES['pp']['tmp_name'], $dest)){
        $meta['pp'] = 'uploads/'.$fn;
      }
    }
    set_murid_meta($murid_id, $meta);
    header('Location: absensi.php?kelas_id='.(int)($kelas_id_post ?: $kelas_id).'&murid_id='.$murid_id);
    exit;
  }
}

$kelas = get_kelas();
$kelas_id = isset($_GET['kelas_id']) ? (int)$_GET['kelas_id'] : $kelas[0]['id'];
$muridList = get_murid_by_kelas($kelas_id);
$murid_id = isset($_GET['murid_id']) ? (int)$_GET['murid_id'] : ($muridList[0]['id'] ?? 0);
$murid = $murid_id ? get_murid($murid_id) : null;
$muridMeta = $murid_id ? get_murid_meta($murid_id) : ['telp'=>'','alamat'=>'','pp'=>''];
$y = isset($_GET['y']) ? (int)$_GET['y'] : (int)date('Y');
$m = isset($_GET['m']) ? (int)$_GET['m'] : (int)date('n');
$days = month_days($y,$m);
$firstDow = (int)date('N', strtotime("$y-$m-01")); // 1..7

ob_start();
?>
<div class="page-title">
  <h1>Absensi Murid</h1>
  <div class="actions">
    <form method="get" class="inline">
      <select name="kelas_id" class="select" onchange="this.form.submit()">
        <?php foreach($kelas as $k): ?>
          <option value="<?php echo $k['id']; ?>" <?php if($k['id']===$kelas_id) echo 'selected'; ?>><?php echo htmlspecialchars($k['nama_kelas']); ?></option>
        <?php endforeach; ?>
      </select>
      <input type="hidden" name="murid_id" value="<?php echo $murid_id; ?>" />
    </form>
    <form method="post" class="inline">
      <input type="hidden" name="action" value="set_libur" />
      <input type="date" name="tanggal" class="input" value="<?php echo date('Y-m-d'); ?>" />
      <button class="btn" onclick="setTimeout(()=>showToast('Ditandai libur'),10)">Tandai Libur</button>
    </form>
  </div>
</div>

<div class="layout-2 absensi-layout">
  <aside class="card side">
    <div class="section-title">Murid (<?php echo count($muridList); ?>)</div>
    <div class="list">
      <?php foreach($muridList as $mrd): $p = murid_attendance_percentage($mrd['id'], 30); $cls = ($p>=90?'ok':($p>=70?'mid':'low')); ?>
        <a class="list-item student-row <?php echo $mrd['id']===$murid_id?'active':''; ?>" href="?kelas_id=<?php echo $kelas_id; ?>&murid_id=<?php echo $mrd['id']; ?>"> 
          <span class="av sm"><?php echo strtoupper(substr($mrd['nama'],0,1)); ?></span>
          <div class="info">
            <div class="title"><?php echo htmlspecialchars($mrd['nama']); ?></div>
            <div class="sub">NIS <?php echo htmlspecialchars($mrd['nis']); ?></div>
          </div>
          <span class="att-badge <?php echo $cls; ?>"><?php echo (int)$p; ?>% hadir</span>
          <span class="row-actions">
            <button type="button" class="icon-btn more-btn" aria-haspopup="true" aria-expanded="false" title="Aksi" data-id="<?php echo $mrd['id']; ?>">
              <i class="ri-more-2-fill"></i>
            </button>
            <div class="dropdown-menu" role="menu">
              <button type="button" class="dd-item" data-act="edit" data-id="<?php echo $mrd['id']; ?>">Edit</button>
              <button type="button" class="dd-item danger" data-act="hapus" data-id="<?php echo $mrd['id']; ?>">Hapus</button>
            </div>
          </span>
        </a>
      <?php endforeach; ?>
    </div>
    <div class="side-toolbar">
      <button class="icon-btn ghost" title="Sebelumnya"><i class="ri-arrow-left-s-line"></i></button>
      <button class="icon-btn ghost" title="Berikutnya"><i class="ri-arrow-right-s-line"></i></button>
      <div class="sp"></div>
      <button class="btn danger block" onclick="showToast('Hapus kelas (dummy)')">Hapus Kelas</button>
    </div>
  </aside>

  <section class="card">
    <?php if($murid): ?>
    <div class="student-header">
      <div class="stud-avatar">
        <?php if(!empty($muridMeta['pp'])): ?>
          <img src="<?php echo htmlspecialchars($muridMeta['pp']); ?>" alt="Foto" />
        <?php else: ?>
          <div class="ava-ph"><?php echo strtoupper(substr($murid['nama'],0,1)); ?></div>
        <?php endif; ?>
        <form method="post" enctype="multipart/form-data">
          <input type="hidden" name="action" value="save_murid_meta" />
          <input type="hidden" name="kelas_id" value="<?php echo $kelas_id; ?>" />
          <input type="hidden" name="murid_id" value="<?php echo $murid['id']; ?>" />
          <input type="file" id="ppInput" name="pp" accept="image/*" style="display:none" onchange="this.form.submit()" />
          <button type="button" class="btn ghost sm" onclick="document.getElementById('ppInput').click()">Upload Foto</button>
        </form>
      </div>
      <div class="stud-main">
        <div class="stud-name"><?php echo htmlspecialchars($murid['nama']); ?></div>
        <div class="stud-meta">NIS <?php echo htmlspecialchars($murid['nis']); ?></div>
        <?php if(!empty($muridMeta['alamat'])): ?><div class="stud-meta">Alamat: <?php echo htmlspecialchars($muridMeta['alamat']); ?></div><?php endif; ?>
      </div>
      <div class="stud-actions">
        <form method="post" class="inline" enctype="multipart/form-data">
          <input type="hidden" name="action" value="save_murid_meta" />
          <input type="hidden" name="kelas_id" value="<?php echo $kelas_id; ?>" />
          <input type="hidden" name="murid_id" value="<?php echo $murid['id']; ?>" />
          <button type="button" class="btn" onclick="openModal('modalEditMurid')">Edit Data</button>
        </form>
        <?php if(!empty($muridMeta['telp'])): ?>
          <a class="btn weak" href="tel:<?php echo preg_replace('/[^0-9+]/','',$muridMeta['telp']); ?>">Hubungi Orang Tua</a>
        <?php else: ?>
          <button class="btn weak" type="button" onclick="showToast('Nomor orang tua belum diisi')">Hubungi Orang Tua</button>
        <?php endif; ?>
        <button class="btn danger" type="button" onclick="showToast('Hapus Siswa (dummy)')">Hapus Siswa</button>
      </div>
    </div>
    <?php endif; ?>
    <div class="section-title">Kalender <?php echo date('F Y', strtotime("$y-$m-01")); ?> — <span class="muted"><?php echo $murid? htmlspecialchars($murid['nama']) : ''; ?></span></div>

    <div class="calendar">
      <div class="cal-head">Sen</div><div class="cal-head">Sel</div><div class="cal-head">Rab</div><div class="cal-head">Kam</div><div class="cal-head">Jum</div><div class="cal-head">Sab</div><div class="cal-head">Min</div>
      <?php for($i=1;$i<$firstDow;$i++): ?><div class="cal-cell empty"></div><?php endfor; ?>
      <?php for($d=1;$d<=$days;$d++): 
        $tgl = sprintf('%04d-%02d-%02d',$y,$m,$d);
        $a = $murid ? get_absen($murid['id'],$tgl) : null; 
        $st = $a['status_absen'] ?? '—';
      ?>
        <div class="cal-cell">
          <div class="cal-date"><?php echo $d; ?></div>
          <div class="cal-status <?php echo strtolower($st); ?>"><?php echo $st; ?></div>
          <?php if(!empty($a['keterangan']) || !empty($a['lampiran'])): ?>
            <div class="attach-ind" title="<?php echo htmlspecialchars(trim(($a['keterangan']??'').' '.($a['lampiran']?'(lampiran)':''))); ?>">
              <i class="ri-attachment-2"></i>
            </div>
          <?php endif; ?>
          <?php if($murid): ?>
          <form method="post" class="cal-actions">
            <input type="hidden" name="action" value="set_absen" />
            <input type="hidden" name="kelas_id" value="<?php echo $kelas_id; ?>" />
            <input type="hidden" name="murid_id" value="<?php echo $murid['id']; ?>" />
            <input type="hidden" name="tanggal" value="<?php echo $tgl; ?>" />
            <select name="status" class="select sm" data-status-select>
              <?php foreach(['Hadir','Izin','Sakit','Alpa'] as $opt): ?>
                <option <?php if($st===$opt) echo 'selected'; ?>><?php echo $opt; ?></option>
              <?php endforeach; ?>
            </select>
          </form>
          <?php endif; ?>
        </div>
      <?php endfor; ?>
    </div>
  </section>
</div>

<script>
  (function(){
    document.addEventListener('change', function(e){
      const sel = e.target.closest('select[data-status-select]');
      if (!sel) return;
      const form = sel.form;
      const val = sel.value;
      if (val==='Izin' || val==='Sakit'){
        const modal = document.getElementById('modalLampiran');
        modal.querySelector('input[name="kelas_id"]').value = form.querySelector('input[name="kelas_id"]').value;
        modal.querySelector('input[name="murid_id"]').value = form.querySelector('input[name="murid_id"]').value;
        modal.querySelector('input[name="tanggal"]').value  = form.querySelector('input[name="tanggal"]').value;
        modal.querySelector('input[name="status"]').value   = sel.value;
        modal.querySelector('textarea[name="ket"]').value   = '';
        modal.querySelector('input[name="lampiran"]').value = '';
        openModal('modalLampiran');
      } else {
        form.submit();
        showToast('Tersimpan: '+val);
      }
    });
    // Dropdown actions for student rows
    document.addEventListener('click', function(e){
      const btn = e.target.closest('.more-btn');
      if (btn){
        e.preventDefault(); e.stopPropagation();
        const menu = btn.parentElement.querySelector('.dropdown-menu');
        const isOpen = menu?.classList.contains('open');
        // close others first
        document.querySelectorAll('.dropdown-menu.open').forEach(m=>m.classList.remove('open'));
        if (menu){
          if (!isOpen){ menu.classList.add('open'); btn.setAttribute('aria-expanded','true'); }
          else { menu.classList.remove('open'); btn.setAttribute('aria-expanded','false'); }
        }
        return;
      }
      // prevent anchor navigation when clicking inside row actions region
      if (e.target.closest('.row-actions')){ e.preventDefault(); e.stopPropagation(); return; }
      const item = e.target.closest('.dropdown-menu .dd-item');
      if (item){
        e.preventDefault(); e.stopPropagation();
        const act = item.getAttribute('data-act');
        const id  = item.getAttribute('data-id');
        if (act==='edit'){
          showToast('Edit murid #'+id+' (dummy)');
        } else if (act==='hapus'){
          const modal = document.getElementById('modalConfirmHapus');
          if (modal){
            modal.dataset.muridId = id;
            const name = item.closest('.student-row')?.querySelector('.info .title')?.textContent?.trim() || ('Murid #'+id);
            const nameEl = modal.querySelector('.confirm-name'); if (nameEl) nameEl.textContent = name;
            openModal('modalConfirmHapus');
          }
        }
        // close menu
        item.closest('.dropdown-menu')?.classList.remove('open');
        return;
      }
      // click outside closes any open menu
      if (!e.target.closest('.dropdown-menu')){
        document.querySelectorAll('.dropdown-menu.open').forEach(m=>m.classList.remove('open'));
      }
    });
    // Confirm deletion action
    const confirmBtn = document.getElementById('confirmDeleteBtn');
    if (confirmBtn){
      confirmBtn.addEventListener('click', ()=>{
        const modal = document.getElementById('modalConfirmHapus');
        const id = modal?.dataset?.muridId || '';
        closeModal('modalConfirmHapus');
        showToast('Murid #'+id+' dihapus (dummy)');
      });
    }
    // close menus on scroll of list
    const list = document.querySelector('.absensi-layout .list');
    if (list) list.addEventListener('scroll', ()=>{
      document.querySelectorAll('.dropdown-menu.open').forEach(m=>m.classList.remove('open'));
    });
  })();
</script>

<!-- Modal Lampiran untuk Izin/Sakit -->
<div class="modal" id="modalLampiran">
  <div class="modal-content">
    <div class="modal-header">
      <h3>Masukkan Alasan / Lampiran</h3>
      <button class="ghost" onclick="closeModal('modalLampiran')">✕</button>
    </div>
    <form method="post" enctype="multipart/form-data">
      <input type="hidden" name="action" value="set_absen" />
      <input type="hidden" name="kelas_id" />
      <input type="hidden" name="murid_id" />
      <input type="hidden" name="tanggal" />
      <input type="hidden" name="status" />
      <label> Keterangan
        <textarea class="input" name="ket" rows="3" placeholder="Contoh: Sakit flu / Izin acara keluarga..."></textarea>
      </label>
      <label> Lampiran (opsional)
        <input class="input" type="file" name="lampiran" accept="image/*,application/pdf" />
      </label>
      <div class="modal-actions">
        <button type="button" class="btn" onclick="closeModal('modalLampiran')">Batal</button>
        <button class="btn primary" type="submit">Simpan</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Konfirmasi Hapus Murid -->
<div class="modal" id="modalConfirmHapus">
  <div class="modal-content">
    <div class="modal-header">
      <h3>Hapus Murid?</h3>
      <button class="ghost" type="button" onclick="closeModal('modalConfirmHapus')">✕</button>
    </div>
    <p>Anda yakin ingin menghapus <strong class="confirm-name"></strong>? Tindakan ini tidak dapat dibatalkan. (dummy)</p>
    <div class="modal-actions">
      <button class="btn" type="button" onclick="closeModal('modalConfirmHapus')">Batal</button>
      <button class="btn danger" type="button" id="confirmDeleteBtn">Hapus</button>
    </div>
  </div>
</div>

<style>
  .attach-ind{ position:absolute; right:8px; bottom:8px; color: var(--muted); opacity:.85; font-size:16px; }
  .student-header{ display:grid; grid-template-columns: 140px 1fr auto; gap:16px; align-items:center; margin-bottom:12px; padding-bottom:12px; border-bottom:1px solid rgba(148,163,184,.2); }
  .stud-avatar{ display:flex; flex-direction:column; align-items:center; gap:8px; }
  .stud-avatar img{ width:96px; height:96px; border-radius:999px; object-fit:cover; box-shadow: var(--shadow); }
  .stud-avatar .ava-ph{ width:96px; height:96px; border-radius:999px; display:grid; place-items:center; background: rgba(2,6,23,.06); font-weight:800; font-size:28px; color: var(--muted); }
  .stud-name{ font-size:20px; font-weight:800; }
  .stud-meta{ color: var(--muted); }
  .stud-actions{ display:flex; gap:8px; align-items:center; }
  .btn.sm{ padding:6px 10px; border-radius:8px; font-size:12px; }
  @media (max-width: 720px){ .student-header{ grid-template-columns: 1fr; align-items:start; } .stud-actions{ flex-wrap:wrap; } }
</style>

<!-- Modal Edit Data Murid -->
<div class="modal" id="modalEditMurid">
  <div class="modal-content">
    <div class="modal-header"><h3>Edit Data Murid</h3><button class="ghost" onclick="closeModal('modalEditMurid')">✕</button></div>
    <form method="post" enctype="multipart/form-data">
      <input type="hidden" name="action" value="save_murid_meta" />
      <input type="hidden" name="kelas_id" value="<?php echo $kelas_id; ?>" />
      <input type="hidden" name="murid_id" value="<?php echo $murid_id; ?>" />
      <label> No. Telepon Orang Tua
        <input class="input" type="text" name="telp" value="<?php echo htmlspecialchars($muridMeta['telp']); ?>" placeholder="08xxxx" />
      </label>
      <label> Alamat
        <textarea class="input" name="alamat" rows="3" placeholder="Alamat lengkap..."><?php echo htmlspecialchars($muridMeta['alamat']); ?></textarea>
      </label>
      <label> Ganti Foto (opsional)
        <input class="input" type="file" name="pp" accept="image/*" />
      </label>
      <div class="modal-actions">
        <button type="button" class="btn" onclick="closeModal('modalEditMurid')">Batal</button>
        <button class="btn primary" type="submit">Simpan</button>
      </div>
    </form>
  </div>
</div>

<?php
$content = ob_get_clean();
render_page('Absensi Murid','absensi',$content);
?>
