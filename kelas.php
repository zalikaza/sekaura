<?php
// kelas.php — Manajemen daftar kelas (search + modal tambah)
require_once __DIR__.'/data_dummy.php';
require_once __DIR__.'/menu.php';

// Handle add class: simpan ke DB jika tersedia, fallback ke session dummy
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['action'] ?? '') === 'add_class') {
  $organisasiType = trim($_POST['organisasi'] ?? ''); // sekolah / lainnya / ''
  $namaSekolah   = trim($_POST['nama_sekolah'] ?? '');
  $namaOrg       = trim($_POST['nama_organisasi'] ?? '');
  $namaKelas     = trim($_POST['nama'] ?? '');
  $jurusan       = trim($_POST['jurusan'] ?? '');
  $wali          = trim($_POST['wali'] ?? '');
  $hariArr       = isset($_POST['hari']) && is_array($_POST['hari']) ? $_POST['hari'] : [];

  // Map ke kolom tabel kelas
  $jenis       = $organisasiType === 'sekolah' ? 'Sekolah' : ($organisasiType === 'lainnya' ? 'Umum' : null);
  $organisasi  = $organisasiType === 'sekolah' ? $namaSekolah : ($organisasiType === 'lainnya' ? $namaOrg : '');
  $hariMasuk   = $hariArr ? implode(', ', array_map(function($h){ return ucfirst($h); }, $hariArr)) : null;

  // kode_kelas harus selalu terisi: random 6 digit
  $kodeKelas = null;
  mysqli_report(MYSQLI_REPORT_OFF);
  $connInsert = @new mysqli('localhost','root','', 'absensi');
  if ($connInsert && !$connInsert->connect_errno) {
    // generate kode unik sederhana
    for ($i = 0; $i < 5; $i++) {
      $candidate = str_pad((string)mt_rand(0, 999999), 6, '0', STR_PAD_LEFT);
      $check = $connInsert->prepare('SELECT 1 FROM kelas WHERE kode_kelas = ? LIMIT 1');
      if ($check) {
        $check->bind_param('s', $candidate);
        $check->execute();
        $resCheck = $check->get_result();
        if ($resCheck && $resCheck->num_rows === 0) {
          $kodeKelas = $candidate;
          $check->close();
          break;
        }
        $check->close();
      }
    }
    if ($kodeKelas === null) {
      $kodeKelas = str_pad((string)mt_rand(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    if ($namaKelas !== '') {
      if ($stmt = $connInsert->prepare('INSERT INTO kelas (kelas, jurusan, jenis, organisasi, nama_walikelas, kode_kelas, hari_masuk) VALUES (?,?,?,?,?,?,?)')) {
        $jurusanParam = $jurusan !== '' ? $jurusan : null;
        $jenisParam   = $jenis !== null ? $jenis : null;
        $orgParam     = $organisasi !== '' ? $organisasi : null;
        $waliParam    = $wali !== '' ? $wali : null;
        $hariParam    = $hariMasuk !== null ? $hariMasuk : null;

        $stmt->bind_param('sssssss', $namaKelas, $jurusanParam, $jenisParam, $orgParam, $waliParam, $kodeKelas, $hariParam);
        if ($stmt->execute()) {
          $newKelasId = $stmt->insert_id;
          $stmt->close();

          // Kaitkan ke user saat ini jika tabel user_kelas tersedia
          $uid = (int)($_SESSION['user']['id'] ?? 0);
          if ($uid > 0) {
            if ($stmtUk = $connInsert->prepare('INSERT IGNORE INTO user_kelas (id_user, id_kelas) VALUES (?,?)')) {
              $stmtUk->bind_param('ii', $uid, $newKelasId);
              $stmtUk->execute();
              $stmtUk->close();
            }
          }
        } else {
          $stmt->close();
        }
      }
    }
    $connInsert->close();
  } else {
    // Fallback ke session dummy jika DB tidak tersedia
    if ($namaKelas !== '') {
      add_kelas($namaKelas, $wali !== '' ? $wali : 'Wali Kelas');
    }
  }

  header('Location: kelas.php');
  exit;
}
// Handle join existing class by kode_kelas -> insert into user_kelas
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['action'] ?? '') === 'join_class') {
  $kode = trim($_POST['kode'] ?? '');
  $uid = (int)($_SESSION['user']['id'] ?? 0);
  if ($kode !== '' && $uid > 0) {
    mysqli_report(MYSQLI_REPORT_OFF);
    $connJ = @new mysqli('localhost','root','', 'absensi');
    if ($connJ && !$connJ->connect_errno) {
      if ($st = $connJ->prepare('SELECT id_kelas FROM kelas WHERE kode_kelas = ? LIMIT 1')) {
        $st->bind_param('s', $kode);
        if ($st->execute()) {
          $st->bind_result($idKelas);
          if ($st->fetch()) {
            $st->close();
            if ($ins = $connJ->prepare('INSERT IGNORE INTO user_kelas (id_user, id_kelas) VALUES (?,?)')) {
              $ins->bind_param('ii', $uid, $idKelas);
              $ins->execute();
              $ins->close();
            }
          } else { $st->close(); }
        } else { $st->close(); }
      }
      $connJ->close();
    }
  }
  header('Location: kelas.php');
  exit;
}
// Ambil daftar kelas milik user dari DB: user_kelas -> kelas, plus jumlah murid
$kelas = [];
mysqli_report(MYSQLI_REPORT_OFF);
$conn = @new mysqli('localhost','root','', 'absensi');
if ($conn && !$conn->connect_errno) {
  if ($stmt = $conn->prepare('SELECT k.id_kelas AS id, k.kelas, k.jurusan, k.nama_walikelas, COUNT(m.id_murid) AS jumlah_murid FROM user_kelas uk JOIN kelas k ON k.id_kelas = uk.id_kelas LEFT JOIN murid m ON m.id_kelas = k.id_kelas WHERE uk.id_user = ? GROUP BY k.id_kelas, k.kelas, k.jurusan, k.nama_walikelas ORDER BY k.kelas, k.jurusan')) {
    $uid = (int)($_SESSION['user']['id'] ?? 0);
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
      $kelas[] = [
        'id' => (int)$row['id'],
        'nama_kelas' => trim(($row['kelas'] ?? '').' '.($row['jurusan'] ?? '')),
        'jumlah_murid' => (int)$row['jumlah_murid'],
        'wali_kelas' => $row['nama_walikelas'] ?? ''
      ];
    }
    $stmt->close();
  }
  $conn->close();
}
// Fallback jika DB kosong/tidak tersedia agar halaman tetap jalan:
// hanya gunakan data dummy jika belum ada user login sama sekali.
if (!$kelas) {
  $uidFallback = (int)($_SESSION['user']['id'] ?? 0);
  if ($uidFallback === 0) {
    $kelas = get_kelas();
  }
}

ob_start();
?>
<div class="page-title">
  <h1>Kelas</h1>
  <div class="actions">
    <button class="btn" onclick="openModalKelasExisting()">+ Kelas</button>
    <button class="btn primary" onclick="openModalKelas()">+ Kelas Baru</button>
  </div>
</div>

<div class="class-cards" id="kelasCards">
  <?php if (empty($kelas)): ?>
    <div class="empty-state">
      <div class="empty-title">Belum ada kelas</div>
      <div class="empty-sub">Akun ini belum terhubung ke kelas mana pun. Gunakan tombol di atas untuk bergabung ke kelas yang sudah ada atau membuat kelas baru.</div>
    </div>
  <?php else: ?>
    <?php foreach ($kelas as $k): ?>
      <a class="class-card" href="detail-kelas.php?id=<?php echo (int)$k['id']; ?>">
        <div class="class-title"><?php echo htmlspecialchars($k['nama_kelas']); ?></div>
        <div class="class-meta">
          <span><?php echo (int)($k['jumlah_murid'] ?? 0); ?> Murid</span>
          <span>Wali kelas: <?php echo htmlspecialchars($k['wali_kelas'] ?? ''); ?></span>
        </div>
      </a>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<!-- Modal Tambah Kelas yang Sudah Ada -->
<div class="modal" id="modalKelasExisting">
  <div class="modal-content">
    <div class="modal-header">
      <h3>Tambah Kelas yang Sudah Ada</h3>
      <button class="ghost" onclick="closeModal('modalKelasExisting')">✕</button>
    </div>
    <form method="post" class="modal-form-kelas" id="formKelasExisting">
      <input type="hidden" name="action" value="join_class" />
      <div class="form-group">
        <label>Kode</label>
        <input name="kode" class="input" placeholder="Masukkan kode kelas" />
      </div>
      <div class="modal-actions modal-actions-right">
        <button type="button" class="btn ghost" onclick="closeModal('modalKelasExisting')">Batal</button>
        <button class="btn primary" type="submit">Tambahkan</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Tambah Kelas Baru -->
<!-- Modal Tambah Kelas -->
<div class="modal" id="modalKelas">
  <div class="modal-content">
    <div class="modal-header">
      <h3>Tambah Kelas Baru</h3>
      <button class="ghost" onclick="closeModal('modalKelas')">✕</button>
    </div>
    <form method="post" class="modal-form-kelas" id="formKelasBaru">
      <input type="hidden" name="action" value="add_class" />

      <div class="form-group">
        <label>Organisasi</label>
        <select name="organisasi" class="input" id="organisasiSelect">
          <option value="">Pilih Organisasi</option>
          <option value="sekolah">Sekolah</option>
          <option value="lainnya">Umum</option>
        </select>
      </div>

      <div class="form-group" id="groupNamaSekolah" style="display:none;">
        <label>Nama Sekolah</label>
        <input name="nama_sekolah" class="input" placeholder="Masukkan Nama Sekolah.." />
      </div>

      <div class="form-group" id="groupNamaOrganisasi" style="display:none;">
        <label>Nama Organisasi</label>
        <input name="nama_organisasi" class="input" placeholder="Masukkan Nama Organisasi.." />
      </div>

      <div class="form-group" id="groupNamaKelas" style="display:none;">
        <label>Kelas</label>
        <input required name="nama" class="input" placeholder="Masukkan Nama Kelas.." />
      </div>

      <div class="form-group" id="groupJurusan" style="display:none;">
        <label>Jurusan</label>
        <input name="jurusan" class="input" placeholder="Masukkan Jurusan.." />
      </div>

      <div class="form-group" id="groupWali" style="display:none;">
        <label>Nama Walikelas</label>
        <input name="wali" class="input" placeholder="Masukkan Nama Walikelas.." />
      </div>

      <div class="form-group hari-masuk-group" id="groupHariMasuk" style="display:none;">
        <label>Hari Masuk</label>
        <div class="hari-masuk-labels">
          <span>S</span>
          <span>S</span>
          <span>R</span>
          <span>K</span>
          <span>J</span>
          <span>S</span>
          <span>M</span>
        </div>
        <div class="hari-masuk-checkboxes">
          <label><input type="checkbox" name="hari[]" value="minggu" data-day="minggu"><span></span></label>
          <label><input type="checkbox" name="hari[]" value="senin" data-day="senin"><span></span></label>
          <label><input type="checkbox" name="hari[]" value="selasa" data-day="selasa"><span></span></label>
          <label><input type="checkbox" name="hari[]" value="rabu" data-day="rabu"><span></span></label>
          <label><input type="checkbox" name="hari[]" value="kamis" data-day="kamis"><span></span></label>
          <label><input type="checkbox" name="hari[]" value="jumat" data-day="jumat"><span></span></label>
          <label><input type="checkbox" name="hari[]" value="sabtu" data-day="sabtu"><span></span></label>
        </div>
      </div>

      <div class="modal-actions modal-actions-right">
        <button type="button" class="btn ghost" onclick="closeModal('modalKelas')">Batal</button>
        <button class="btn primary" type="submit" onclick="setTimeout(()=>showToast('Kelas ditambahkan'), 50)">Tambah</button>
      </div>
    </form>
  </div>
</div>

<script>
  function resetFormKelas() {
    var form = document.getElementById('formKelasBaru');
    if (!form) return;
    form.reset();

    var organisasiSelect = document.getElementById('organisasiSelect');
    if (organisasiSelect) organisasiSelect.value = '';

    var groups = ['groupNamaSekolah','groupNamaOrganisasi','groupNamaKelas','groupJurusan','groupWali','groupHariMasuk'];
    groups.forEach(function(id){
      var el = document.getElementById(id);
      if (el) el.style.display = 'none';
    });

    var hariInputs = form.querySelectorAll('.hari-masuk-checkboxes input[type="checkbox"]');
    hariInputs.forEach(function(cb){ cb.checked = false; });
  }

  function applyOrganisasiState(value) {
    var showSekolah = (value === 'sekolah');
    var showLainnya = (value === 'lainnya');

    var namaSekolah = document.getElementById('groupNamaSekolah');
    var namaOrg = document.getElementById('groupNamaOrganisasi');
    var namaKelas = document.getElementById('groupNamaKelas');
    var jurusan = document.getElementById('groupJurusan');
    var wali = document.getElementById('groupWali');
    var hari = document.getElementById('groupHariMasuk');

    if (namaSekolah) namaSekolah.style.display = showSekolah ? 'block' : 'none';
    if (namaOrg) namaOrg.style.display = showLainnya ? 'block' : 'none';
    if (namaKelas) namaKelas.style.display = (showSekolah || showLainnya) ? 'block' : 'none';
    if (jurusan) jurusan.style.display = showSekolah ? 'block' : 'none';
    if (wali) wali.style.display = showSekolah ? 'block' : 'none';
    if (hari) hari.style.display = (showSekolah || showLainnya) ? 'block' : 'none';

    var form = document.getElementById('formKelasBaru');
    if (!form) return;
    var hariInputs = form.querySelectorAll('.hari-masuk-checkboxes input[type="checkbox"]');
    hariInputs.forEach(function(cb){ cb.checked = false; });

    if (showSekolah) {
      var aktif = ['minggu','senin','selasa','rabu','kamis'];
      aktif.forEach(function(h){
        var cb = form.querySelector('.hari-masuk-checkboxes input[data-day="'+h+'"]');
        if (cb) cb.checked = true;
      });
    }
  }

  function openModalKelas() {
    resetFormKelas();
    if (typeof openModal === 'function') {
      openModal('modalKelas');
    } else {
      var modal = document.getElementById('modalKelas');
      if (modal) modal.classList.add('show');
    }
  }

  function openModalKelasExisting() {
    var form = document.getElementById('formKelasExisting');
    if (form) form.reset();
    if (typeof openModal === 'function') {
      openModal('modalKelasExisting');
    } else {
      var modal = document.getElementById('modalKelasExisting');
      if (modal) modal.classList.add('show');
    }
  }

  document.addEventListener('DOMContentLoaded', function(){
    var organisasiSelect = document.getElementById('organisasiSelect');
    if (organisasiSelect) {
      organisasiSelect.addEventListener('change', function(){
        applyOrganisasiState(this.value || '');
      });
    }
  });
</script>
<style>
  .empty-state {
    width: 100%;
    padding: 32px 20px;
    border-radius: 18px;
    border: 1px dashed var(--border);
    background: color-mix(in oklab, var(--surface) 80%, transparent);
    text-align: center;
    color: var(--muted);
    margin-top: 8px;
  }
  .empty-state .empty-title {
    font-weight: 600;
    color: var(--text);
    margin-bottom: 4px;
  }
  .empty-state .empty-sub {
    font-size: .9rem;
    max-width: 420px;
    margin: 0 auto;
  }
</style>
<?php
$content = ob_get_clean();
render_page('Kelas','kelas',$content);
?>
