<?php
// absensimurid.php — Input & monitoring absensi per murid (calendar-like)
require_once __DIR__.'/data_dummy.php';
require_once __DIR__.'/menu.php';
// Optional local config (e.g., define('GEMINI_API_KEY','...'))
@include_once __DIR__.'/config.local.php';

// Process actions
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
  $act = $_POST['action'] ?? '';
  if ($act==='ai_ask') {
    header('Content-Type: application/json');
    $kelas_id_post = (int)($_POST['kelas_id'] ?? 0);
    $murid_id_post = (int)($_POST['murid_id'] ?? 0);
    $query = trim($_POST['query'] ?? '');
    $resp = ['ok'=>false,'answer'=>''];
    if ($murid_id_post>0 && $query!==''){
      mysqli_report(MYSQLI_REPORT_OFF);
      $conn = @new mysqli('localhost','root','', 'absensi');
      if ($conn && !$conn->connect_errno) {
        $muridRow = null; $kelasRow = null;
        if ($st = $conn->prepare('SELECT m.id_murid, m.nama, m.nis, m.id_kelas, m.id_walikelas, m.alamat, m.no_ortu FROM murid m WHERE m.id_murid = ? LIMIT 1')){
          $st->bind_param('i', $murid_id_post); $st->execute(); $muridRow = $st->get_result()->fetch_assoc() ?: null; $st->close();
        }
        $kelasIdFor = $kelas_id_post>0? $kelas_id_post : (int)($muridRow['id_kelas'] ?? 0);
        if ($kelasIdFor>0 && ($st2 = $conn->prepare('SELECT id_kelas, kelas, jurusan, jenis, organisasi, nama_walikelas, kode_kelas, hari_masuk FROM kelas WHERE id_kelas = ? LIMIT 1'))){
          $st2->bind_param('i', $kelasIdFor); $st2->execute(); $kelasRow = $st2->get_result()->fetch_assoc() ?: null; $st2->close();
        }
        $sumTotal = ['hadir'=>0,'sakit'=>0,'izin'=>0,'alfa'=>0];
        if ($st3 = $conn->prepare('SELECT LOWER(jenis) AS j, COUNT(*) AS n FROM absensi WHERE id_murid = ? GROUP BY LOWER(jenis)')){
          $st3->bind_param('i', $murid_id_post); $st3->execute(); $r3=$st3->get_result(); while($row=$r3->fetch_assoc()){ $j=strtolower($row['j']??''); $n=(int)($row['n']??0); if(isset($sumTotal[$j])) $sumTotal[$j]+=$n; } $st3->close();
        }
        $year = (int)date('Y'); $sumYear = ['hadir'=>0,'sakit'=>0,'izin'=>0,'alfa'=>0];
        if ($st4 = $conn->prepare('SELECT LOWER(jenis) AS j, COUNT(*) AS n FROM absensi WHERE id_murid = ? AND YEAR(tanggal)=? GROUP BY LOWER(jenis)')){
          $st4->bind_param('ii', $murid_id_post,$year); $st4->execute(); $r4=$st4->get_result(); while($row=$r4->fetch_assoc()){ $j=strtolower($row['j']??''); $n=(int)($row['n']??0); if(isset($sumYear[$j])) $sumYear[$j]+=$n; } $st4->close();
        }
        $ym = [ (int)date('Y'), (int)date('n') ]; $sumMonth=['hadir'=>0,'sakit'=>0,'izin'=>0,'alfa'=>0];
        if ($st5 = $conn->prepare('SELECT LOWER(jenis) AS j, COUNT(*) AS n FROM absensi WHERE id_murid = ? AND YEAR(tanggal)=? AND MONTH(tanggal)=? GROUP BY LOWER(jenis)')){
          $st5->bind_param('iii', $murid_id_post,$ym[0],$ym[1]); $st5->execute(); $r5=$st5->get_result(); while($row=$r5->fetch_assoc()){ $j=strtolower($row['j']??''); $n=(int)($row['n']??0); if(isset($sumMonth[$j])) $sumMonth[$j]+=$n; } $st5->close();
        }
        $recent = [];
        if ($st6 = $conn->prepare('SELECT tanggal, LOWER(jenis) AS jenis, keterangan FROM absensi WHERE id_murid = ? AND tanggal >= DATE_SUB(CURDATE(), INTERVAL 365 DAY) ORDER BY tanggal DESC LIMIT 400')){
          $st6->bind_param('i', $murid_id_post); $st6->execute(); $r6=$st6->get_result(); while($row=$r6->fetch_assoc()){ $recent[] = ['tanggal'=>$row['tanggal'],'jenis'=>$row['jenis'],'keterangan'=>$row['keterangan']]; } $st6->close();
        }
        $conn->close();
        $profile = [
          'nama'=>$muridRow['nama'] ?? '',
          'nis'=>$muridRow['nis'] ?? '',
          'kelas'=>$kelasRow['kelas'] ?? '',
          'jurusan'=>$kelasRow['jurusan'] ?? ''
        ];
        $rules = [
          'peringatan_bulanan_tidak_hadir'=>3,
          'risiko_tidak_naik_kelas_alfa_bulanan'=>15
        ];
        $payloadText = 'Peran: asisten monitoring absensi yang ramah dan membantu. Jawab ringkas, to-the-point, tapi komunikatif. Dasarkan SEMUA jawaban pada data di bawah; jika data tidak ada, katakan tidak ada datanya dan jangan mengarang. Sertakan ringkasan kesimpulan dan saran singkat yang bisa ditindaklanjuti.
Aturan evaluasi: beri peringatan jika total tidak hadir (sakit+izin+alfa) dalam 1 bulan > '.$rules['peringatan_bulanan_tidak_hadir'].'. Tandai risiko tidak naik kelas jika alfa >= '.$rules['risiko_tidak_naik_kelas_alfa_bulanan'].' dalam 1 bulan.
Format keluaran: gunakan HTML ringan saja (bukan Markdown). Pakai <strong> untuk penekanan, <em> untuk penjelasan tambahan, <ul><li> untuk daftar, dan pisahkan paragraf dengan <br>. Jangan keluarkan tag lain. Jangan menyapa atau menyebut nama/role penanya (seperti wali kelas/sekretaris/guru). Fokus langsung pada jawaban tanpa sapaan pembuka.'
          ."\n\nKonteks siswa:".json_encode($profile, JSON_UNESCAPED_UNICODE)
          ."\nRingkasan total:".json_encode($sumTotal, JSON_UNESCAPED_UNICODE)
          ."\nRingkasan tahun $year:".json_encode($sumYear, JSON_UNESCAPED_UNICODE)
          ."\nRingkasan bulan ini:".json_encode($sumMonth, JSON_UNESCAPED_UNICODE)
          ."\nDaftar absensi 12 bulan (urut terbaru):".json_encode($recent, JSON_UNESCAPED_UNICODE)
          ."\n\nPertanyaan pengguna:".$query
          ."\n\nInstruksi keluaran: jawab faktual sesuai data; untuk rentang tanggal, hitung dari daftar; tampilkan angka yang relevan; jika menyimpulkan, jelaskan singkat dasar kesimpulan; gunakan HTML ringan sesuai format di atas.";
        $apiKey = defined('GEMINI_API_KEY') ? constant('GEMINI_API_KEY') : getenv('GEMINI_API_KEY');
        if (!$apiKey) {
          echo json_encode(['ok'=>false,'answer'=>'API key belum dikonfigurasi. Set GEMINI_API_KEY di environment atau buat config.local.php dengan define(\'GEMINI_API_KEY\',\'...\').']);
          exit;
        }
        $model = 'gemini-2.5-flash';
        $url = 'https://generativelanguage.googleapis.com/v1beta/models/'.rawurlencode($model).':generateContent?key='.rawurlencode($apiKey);
        $req = [ 'contents' => [ [ 'role'=>'user', 'parts' => [ ['text'=>$payloadText] ] ] ] ];
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($req));
        $out = curl_exec($ch);
        $err = curl_error($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($err){ echo json_encode(['ok'=>false,'answer'=>'Gagal terhubung ke AI']); exit; }
        $js = json_decode($out,true);
        $ans = '';
        if (isset($js['candidates'][0]['content']['parts'][0]['text'])){
          $ans = (string)$js['candidates'][0]['content']['parts'][0]['text'];
        } elseif (!empty($js['candidates'][0]['content']['parts'])) {
          // Concatenate parts if multiple
          $parts = array_map(function($p){ return (string)($p['text'] ?? ''); }, $js['candidates'][0]['content']['parts']);
          $ans = trim(implode("\n", array_filter($parts)));
        } elseif (!empty($js['promptFeedback']['blockReason'])) {
          $ans = 'Permintaan diblokir oleh safety filter: '.(string)$js['promptFeedback']['blockReason'];
        }
        if ($ans==='') $ans = 'Tidak ada jawaban dari model (HTTP '.$status.').';
        $resp = ['ok'=>true,'answer'=>$ans];
      } else {
        $resp = ['ok'=>false,'answer'=>'DB tidak tersedia'];
      }
    } else {
      $resp = ['ok'=>false,'answer'=>'Input tidak lengkap'];
    }
    echo json_encode($resp);
    exit;
  }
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
    $jenisMap = [
      'Hadir'=>'hadir',
      'Sakit'=>'sakit',
      'Izin' =>'izin',
      'Alpa' =>'alfa'
    ];
    $jenis = strtolower($jenisMap[$status] ?? '');
    mysqli_report(MYSQLI_REPORT_OFF);
    $conn = @new mysqli('localhost','root','', 'absensi');
    if ($conn && !$conn->connect_errno) {
      $existingId = 0;
      if ($st0 = $conn->prepare('SELECT id_absensi FROM absensi WHERE id_murid = ? AND tanggal = ? LIMIT 1')) {
        $st0->bind_param('is', $murid_id, $tanggal);
        $st0->execute();
        $res0 = $st0->get_result();
        $row0 = $res0->fetch_assoc();
        $existingId = (int)($row0['id_absensi'] ?? 0);
        $st0->close();
      }
      if ($status==='Kosong' || $status==='Libur' || $jenis==='') {
        if ($existingId>0) {
          if ($stD = $conn->prepare('DELETE FROM absensi WHERE id_absensi = ?')) {
            $stD->bind_param('i', $existingId);
            $stD->execute();
            $stD->close();
          }
        }
      } else {
        $dbStat = in_array($jenis, ['izin','sakit'], true) ? 'menunggu' : null;
        $ketVal = ($ket!=='') ? $ket : null;
        $lampVal = ($lamp!=='') ? $lamp : null;
        if ($existingId>0) {
          if ($stU = $conn->prepare('UPDATE absensi SET jenis = ?, keterangan = ?, lampiran = ?, status = ? WHERE id_absensi = ?')) {
            $stU->bind_param('ssssi', $jenis, $ketVal, $lampVal, $dbStat, $existingId);
            $stU->execute();
            $stU->close();
          }
        } else {
          if ($stI = $conn->prepare('INSERT INTO absensi (id_murid, jenis, tanggal, keterangan, lampiran, status) VALUES (?,?,?,?,?,?)')) {
            $stI->bind_param('isssss', $murid_id, $jenis, $tanggal, $ketVal, $lampVal, $dbStat);
            $stI->execute();
            $stI->close();
          }
        }
      }
      $conn->close();
    }
    header('Location: detail-kelas.php?kelas_id='.(int)($_GET['kelas_id'] ?? $_POST['kelas_id'] ?? 0).'&murid_id='.$murid_id);
    exit;
  } else if ($act==='set_libur') {
    $tgl = $_POST['tanggal'] ?? date('Y-m-d');
    $kelas_id_post = (int)($_POST['kelas_id'] ?? ($_GET['kelas_id'] ?? 0));
    mysqli_report(MYSQLI_REPORT_OFF);
    $connE = @new mysqli('localhost','root','', 'absensi');
    if ($connE && !$connE->connect_errno) {
      if ($st = $connE->prepare('INSERT INTO kalender (jenis, tanggal, keterangan, id_kelas) VALUES ("libur", ?, ?, ?)')) {
        $ket = 'Libur Sekolah';
        $st->bind_param('ssi', $tgl, $ket, $kelas_id_post);
        $st->execute();
        $st->close();
      }
      $connE->close();
    }
    header('Location: detail-kelas.php?kelas_id='.(int)$kelas_id_post);
    exit;
  } else if ($act==='del_absen') {
    $murid_id = (int)($_POST['murid_id'] ?? 0);
    $tanggal = $_POST['tanggal'] ?? date('Y-m-d');
    mysqli_report(MYSQLI_REPORT_OFF);
    $conn = @new mysqli('localhost','root','', 'absensi');
    if ($conn && !$conn->connect_errno) {
      if ($stD = $conn->prepare('DELETE FROM absensi WHERE id_murid = ? AND tanggal = ?')) {
        $stD->bind_param('is', $murid_id, $tanggal);
        $stD->execute();
        $stD->close();
      }
      $conn->close();
    }
    header('Location: detail-kelas.php?kelas_id='.(int)($_GET['kelas_id'] ?? $_POST['kelas_id'] ?? 0).'&murid_id='.$murid_id);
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
    // simpan alamat dan nomor orang tua ke tabel murid
    if ($murid_id > 0) {
      mysqli_report(MYSQLI_REPORT_OFF);
      $connMeta = @new mysqli('localhost','root','', 'absensi');
      if ($connMeta && !$connMeta->connect_errno) {
        if ($stMeta = $connMeta->prepare('UPDATE murid SET alamat = ?, no_ortu = ? WHERE id_murid = ?')) {
          $alamatParam = ($meta['alamat'] !== '') ? $meta['alamat'] : null;
          $ortuParam   = ($meta['telp']   !== '') ? $meta['telp']   : null;
          $stMeta->bind_param('ssi', $alamatParam, $ortuParam, $murid_id);
          $stMeta->execute();
          $stMeta->close();
        }
        $connMeta->close();
      }
    }
    set_murid_meta($murid_id, $meta);
    header('Location: detail-kelas.php?kelas_id='.(int)($kelas_id_post ?: $kelas_id).'&murid_id='.$murid_id);
    exit;
  } else if ($act==='add_murid_bulk') {
    $kelas_id_post = (int)($_POST['kelas_id'] ?? 0);
    if ($kelas_id_post <= 0) {
      header('Location: detail-kelas.php');
      exit;
    }

    $nisArr   = isset($_POST['nis'])   && is_array($_POST['nis'])   ? $_POST['nis']   : [];
    $namaArr  = isset($_POST['nama'])  && is_array($_POST['nama'])  ? $_POST['nama']  : [];
    $ortuArr  = isset($_POST['ortu'])  && is_array($_POST['ortu'])  ? $_POST['ortu']  : [];

    if ($namaArr) {
      mysqli_report(MYSQLI_REPORT_OFF);
      $connAdd = @new mysqli('localhost','root','', 'absensi');
      if ($connAdd && !$connAdd->connect_errno) {
        if ($stAdd = $connAdd->prepare('INSERT INTO murid (nama, nis, id_kelas, no_ortu) VALUES (?,?,?,?)')) {
          $n = max(count($namaArr), count($nisArr), count($ortuArr));
          for ($i=0; $i<$n; $i++) {
            $nama = trim((string)($namaArr[$i] ?? ''));
            $nis  = trim((string)($nisArr[$i]  ?? ''));
            $ortu = trim((string)($ortuArr[$i] ?? ''));
            if ($nama === '') continue;
            $nisParam  = $nis  !== '' ? $nis  : null;
            $ortuParam = $ortu !== '' ? $ortu : null;
            $stAdd->bind_param('ssis', $nama, $nisParam, $kelas_id_post, $ortuParam);
            $stAdd->execute();
          }
          $stAdd->close();
        }
        $connAdd->close();
      }
    }

    header('Location: detail-kelas.php?kelas_id='.$kelas_id_post);
    exit;
  } else if ($act==='delete_murid') {
    $murid_id = (int)($_POST['murid_id'] ?? 0);
    $kelas_id_post = (int)($_POST['kelas_id'] ?? 0);
    if ($murid_id > 0) {
      mysqli_report(MYSQLI_REPORT_OFF);
      $connDel = @new mysqli('localhost','root','', 'absensi');
      if ($connDel && !$connDel->connect_errno) {
        // Hapus absensi terkait murid ini dulu
        if ($stA = $connDel->prepare('DELETE FROM absensi WHERE id_murid = ?')) {
          $stA->bind_param('i', $murid_id);
          $stA->execute();
          $stA->close();
        }
        // Lalu hapus data murid
        if ($stM = $connDel->prepare('DELETE FROM murid WHERE id_murid = ?')) {
          $stM->bind_param('i', $murid_id);
          $stM->execute();
          $stM->close();
        }
        $connDel->close();
      }
    }

    if ($kelas_id_post > 0) {
      header('Location: detail-kelas.php?kelas_id='.$kelas_id_post);
    } else {
      header('Location: detail-kelas.php');
    }
    exit;
  }
}

$kelasDetail = null;
$kelas_id = 0;
// Ambil detail kelas dari database utama berdasarkan parameter id / kelas_id
mysqli_report(MYSQLI_REPORT_OFF);
$connK = @new mysqli('localhost','root','', 'absensi');
if ($connK && !$connK->connect_errno) {
  $qid = isset($_GET['id']) ? (int)$_GET['id'] : (isset($_GET['kelas_id']) ? (int)$_GET['kelas_id'] : 0);
  if ($qid > 0 && ($st = $connK->prepare('SELECT id_kelas, kelas, jurusan, jenis, organisasi, nama_walikelas, kode_kelas FROM kelas WHERE id_kelas = ? LIMIT 1'))) {
    $st->bind_param('i', $qid);
    $st->execute();
    $res = $st->get_result();
    $kelasDetail = $res->fetch_assoc() ?: null;
    $st->close();
  }
  $connK->close();
}
if ($kelasDetail) {
  $kelas_id = (int)$kelasDetail['id_kelas'];
} else {
  // Fallback ke data_dummy jika query DB gagal
  $kelas = get_kelas();
  $kelas_id = isset($_GET['kelas_id']) ? (int)$_GET['kelas_id'] : $kelas[0]['id'];
}
$muridList = [];
// Ambil murid real dari tabel murid berdasarkan kelas terpilih
mysqli_report(MYSQLI_REPORT_OFF);
$connM = @new mysqli('localhost','root','', 'absensi');
if ($connM && !$connM->connect_errno) {
  if ($stM = $connM->prepare('SELECT id_murid AS id, nama, nis FROM murid WHERE id_kelas = ? ORDER BY CAST(nis AS UNSIGNED), nama')) {
    $stM->bind_param('i', $kelas_id);
    $stM->execute();
    $resM = $stM->get_result();
    while ($row = $resM->fetch_assoc()) {
      $muridList[] = [
        'id'  => (int)($row['id'] ?? 0),
        'nama'=> $row['nama'] ?? '',
        'nis' => (string)($row['nis'] ?? '')
      ];
    }
    $stM->close();
  }
  $connM->close();
}
// Fallback ke dummy session jika query DB gagal/kosong
if (!$muridList) { $muridList = get_murid_by_kelas($kelas_id); }

$murid_id = isset($_GET['murid_id']) ? (int)$_GET['murid_id'] : ($muridList[0]['id'] ?? 0);

// Ambil detail murid terpilih dari DB agar nama + NIS konsisten dengan list kiri
$murid = null;
if ($murid_id > 0) {
  mysqli_report(MYSQLI_REPORT_OFF);
  $connSel = @new mysqli('localhost','root','', 'absensi');
  if ($connSel && !$connSel->connect_errno) {
    if ($stSel = $connSel->prepare('SELECT id_murid AS id, nama, nis, alamat, no_ortu FROM murid WHERE id_murid = ? LIMIT 1')) {
      $stSel->bind_param('i', $murid_id);
      $stSel->execute();
      $resSel = $stSel->get_result();
      $murid = $resSel->fetch_assoc() ?: null;
      $stSel->close();
    }
    $connSel->close();
  }
}
// Fallback ke data_dummy bila query DB gagal
if (!$murid && $murid_id) {
  $murid = get_murid($murid_id);
}
$muridMeta = $murid_id ? get_murid_meta($murid_id) : ['telp'=>'','alamat'=>'','pp'=>''];
if ($murid) {
  if (!empty($murid['no_ortu'])) {
    $muridMeta['telp'] = $murid['no_ortu'];
  }
  if (!empty($murid['alamat'])) {
    $muridMeta['alamat'] = $murid['alamat'];
  }
}

// Nama tampilan murid aktif (pakai nama asli murid dari DB jika ada)
$muridDisplayName = $murid['nama'] ?? '';

// Hitung persentase kehadiran setiap murid berdasarkan tabel absensi
$muridPct = [];
if ($muridList) {
  $ids = array_column($muridList, 'id');
  $ids = array_filter(array_map('intval', $ids), function($v){ return $v>0; });
  if ($ids) {
    $idList = implode(',', $ids);
    mysqli_report(MYSQLI_REPORT_OFF);
    $connP = @new mysqli('localhost','root','', 'absensi');
    if ($connP && !$connP->connect_errno) {
      $sql = "SELECT id_murid, SUM(CASE WHEN LOWER(jenis)='hadir' THEN 1 ELSE 0 END) AS h, COUNT(*) AS t FROM absensi WHERE id_murid IN ($idList) GROUP BY id_murid";
      if ($resP = $connP->query($sql)) {
        while ($row = $resP->fetch_assoc()) {
          $t = (int)($row['t'] ?? 0);
          $h = (int)($row['h'] ?? 0);
          $muridPct[(int)$row['id_murid']] = $t>0 ? (int)round(($h/$t)*100) : 0;
        }
        $resP->free();
      }
      $connP->close();
    }
  }
}

$y = isset($_GET['y']) ? (int)$_GET['y'] : (int)date('Y');
$m = isset($_GET['m']) ? (int)$_GET['m'] : (int)date('n');
$days = month_days($y,$m);
$firstDow = (int)date('N', strtotime("$y-$m-01")); // 1..7

ob_start();
?>
<div class="page-title">
  <h1>
    <?php
      $namaKelas   = isset($kelasDetail['kelas']) ? trim((string)$kelasDetail['kelas']) : '';
      $namaJurusan = isset($kelasDetail['jurusan']) ? trim((string)$kelasDetail['jurusan']) : '';
      echo htmlspecialchars(trim($namaKelas.' '.$namaJurusan));
    ?>
  </h1>
  <div class="actions">
    <!-- actions intentionally left empty per request -->
  </div>
</div>

<!-- Modal Lapor Orang Tua -->
<div class="modal" id="modalLaporOrtu">
  <div class="modal-content">
    <div class="modal-header">
      <h3>Lapor Orang Tua</h3>
      <button class="ghost" type="button" onclick="closeModal('modalLaporOrtu')">✕</button>
    </div>
    <div class="modal-body">
      <div style="color:var(--muted); margin-bottom:8px;">Salin pesan di bawah dan kirim ke orang tua.</div>
      <textarea id="ortuReportText" class="input" rows="8" style="min-height:140px;"></textarea>
    </div>
    <div class="modal-actions" style="display:flex; justify-content:flex-end; gap:8px;">
      <a class="btn" id="btnOpenWA" target="_blank" rel="noopener">Buka WhatsApp</a>
      <button class="btn primary" type="button" id="btnCopyReport">Salin</button>
    </div>
  </div>
  </div>

<div class="layout-2 absensi-layout">
  <aside class="side">
    <div class="card mini-card">
      <div class="info-row">
        <span class="info-label"><?php echo htmlspecialchars($kelasDetail['jenis'] ?? '[jenis]'); ?></span>
        <span class="info-value"><?php echo htmlspecialchars($kelasDetail['organisasi'] ?? '[organisasi]'); ?></span>
      </div>
      <div class="info-row">
        <span class="info-label">Wali Kelas</span>
        <span class="info-value"><?php echo htmlspecialchars($kelasDetail['nama_walikelas'] ?? '-'); ?></span>
      </div>
      <div class="info-row">
        <span class="info-label">Kode Kelas</span>
        <span class="info-value">
          <?php $kodeKelas = (string)($kelasDetail['kode_kelas'] ?? '[kode_kelas]'); ?>
          <span class="kode-pill" role="group" aria-label="Kode Kelas">
            <span id="kodeKelas" class="kode-text"><?php echo htmlspecialchars($kodeKelas); ?></span>
            <button type="button" class="copy-ico" id="copyKodeKelas" aria-label="Salin Kode" title="Salin" data-kode="<?php echo htmlspecialchars($kodeKelas); ?>">
              <i class="ri-file-copy-line" aria-hidden="true"></i>
            </button>
          </span>
        </span>
      </div>
    </div>
    <div class="card">
      <div class="section-title">Murid (<span id="muridCount"><?php echo count($muridList); ?></span>)</div>
      <div class="murid-search">
        <input type="text" class="input" id="searchMurid" placeholder="Cari murid..." autocomplete="off" />
        <button type="button" class="icon-btn add-btn" id="btnOpenTambahMurid" title="Tambah Siswa" aria-label="Tambah Siswa">
          <i class="ri-add-line"></i>
        </button>
      </div>
      <div class="list" id="muridList" data-kelas-id="<?php echo (int)$kelas_id; ?>">
      <?php foreach($muridList as $mrd): 
        $id  = (int)($mrd['id'] ?? 0);
        $name = $mrd['nama'] ?? '';
        $nis  = $mrd['nis'] ?? '';
        $p = $muridPct[$id] ?? 0;
        $cls = ($p>=90?'ok':($p>=70?'mid':'low'));
        $href = $id>0 ? "?kelas_id={$kelas_id}&murid_id={$id}" : '#';
        $active = ($id>0 && $id===$murid_id)?'active':'';
      ?>
        <a class="list-item student-row <?php echo $active; ?>" href="<?php echo $href; ?>"> 
          <span class="av sm"><?php echo strtoupper(substr($name,0,1)); ?></span>
          <div class="info">
            <div class="title"><?php echo htmlspecialchars($name); ?></div>
            <div class="sub">NIS <?php echo htmlspecialchars($nis); ?></div>
          </div>
          <span class="att-badge <?php echo $cls; ?>"><?php echo (int)$p; ?>% hadir</span>
          <span class="row-actions">
            <button type="button" class="icon-btn more-btn" aria-haspopup="true" aria-expanded="false" title="Aksi" data-id="<?php echo $id; ?>">
              <i class="ri-more-2-fill"></i>
            </button>
            <div class="dropdown-menu" role="menu">
              <button type="button" class="dd-item" data-act="edit" data-id="<?php echo $id; ?>">Edit</button>
              <button type="button" class="dd-item danger" data-act="hapus" data-id="<?php echo $id; ?>">Hapus</button>
            </div>
          </span>
        </a>
      <?php endforeach; ?>
      </div>
      <div class="side-toolbar">
        <button class="btn danger block" onclick="showToast('Hapus kelas (dummy)')">Hapus Kelas</button>
      </div>
    </div>
  </aside>

  <section class="card">
    <?php if($murid): ?>
    <div class="student-header">
      <div class="stud-avatar">
        <?php if(!empty($muridMeta['pp'])): ?>
          <img src="<?php echo htmlspecialchars($muridMeta['pp']); ?>" alt="Foto" />
        <?php else: ?>
          <div class="ava-ph"><?php echo strtoupper(substr($muridDisplayName,0,1)); ?></div>
        <?php endif; ?>
        <form method="post" enctype="multipart/form-data">
          <input type="hidden" name="action" value="save_murid_meta" />
          <input type="hidden" name="kelas_id" value="<?php echo $kelas_id; ?>" />
          <input type="hidden" name="murid_id" value="<?php echo $murid['id']; ?>" />
          <input type="file" id="ppInput" name="pp" accept="image/*" style="display:none" onchange="this.form.submit()" />
          <button type="button" class="btn ghost sm upload-btn" onclick="document.getElementById('ppInput').click()">Upload Foto</button>
        </form>
      </div>
      <div class="stud-main">
        <div class="stud-name"><?php echo htmlspecialchars($muridDisplayName); ?></div>
        <div class="stud-meta">NIS <?php echo htmlspecialchars($murid['nis']); ?></div>
        <?php if(!empty($murid['no_ortu'])): ?><div class="stud-meta">Nomor Orang Tua <?php echo htmlspecialchars($murid['no_ortu']); ?></div><?php endif; ?>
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
        <button class="btn danger" type="button" onclick="openHapusMuridModal(<?php echo (int)($murid['id']??0); ?>,'<?php echo htmlspecialchars((string)($murid['nama']??('Murid #'.(int)($murid['id']??0))), ENT_QUOTES); ?>')">Hapus Siswa</button>
      </div>
      <?php 
        // Total absensi per murid (berdasarkan tabel absensi)
        $tot = ['Hadir'=>0,'Sakit'=>0,'Izin'=>0,'Alpa'=>0];
        mysqli_report(MYSQLI_REPORT_OFF);
        $connT = @new mysqli('localhost','root','', 'absensi');
        if ($connT && !$connT->connect_errno) {
          if ($stT = $connT->prepare('SELECT LOWER(jenis) AS j, COUNT(*) AS n FROM absensi WHERE id_murid = ? GROUP BY LOWER(jenis)')) {
            $mid = (int)$murid['id'];
            $stT->bind_param('i', $mid);
            $stT->execute();
            $resT = $stT->get_result();
            while ($row = $resT->fetch_assoc()) {
              $j = strtolower($row['j'] ?? '');
              $n = (int)($row['n'] ?? 0);
              if ($j==='hadir') $tot['Hadir'] += $n;
              elseif ($j==='sakit') $tot['Sakit'] += $n;
              elseif ($j==='izin') $tot['Izin'] += $n;
              elseif ($j==='alfa') $tot['Alpa'] += $n;
            }
            $stT->close();
          }
          $connT->close();
        }
      ?>
      <div class="att-summary">
        <div class="att-box">
          <div class="att-head">Total Absensi</div>
          <div class="att-grid">
            <div class="att-item">
              <div class="att-label">Hadir</div>
              <div class="att-value"><?php echo (int)$tot['Hadir']; ?></div>
            </div>
            <div class="att-item">
              <div class="att-label">Sakit</div>
              <div class="att-value"><?php echo (int)$tot['Sakit']; ?></div>
            </div>
            <div class="att-item">
              <div class="att-label">Izin</div>
              <div class="att-value"><?php echo (int)$tot['Izin']; ?></div>
            </div>
            <div class="att-item">
              <div class="att-label">Alfa</div>
              <div class="att-value"><?php echo (int)$tot['Alpa']; ?></div>
            </div>
          </div>
        </div>
      </div>
    </div>
    <?php endif; ?>
    <div class="cal-toolbar" data-y="<?php echo (int)$y; ?>" data-m="<?php echo (int)$m; ?>" data-kelas-id="<?php echo (int)$kelas_id; ?>" data-murid-id="<?php echo (int)$murid_id; ?>">
      <button class="icon-btn ghost cal-prev" type="button" aria-label="Bulan sebelumnya"><i class="ri-arrow-left-s-line"></i></button>
      <div class="cal-title"><?php echo date('F Y', strtotime("$y-$m-01")); ?></div>
      <button class="icon-btn ghost cal-next" type="button" aria-label="Bulan berikutnya"><i class="ri-arrow-right-s-line"></i></button>
      <div class="cal-filters" role="group" aria-label="Filter status">
        <button type="button" class="pill filter-btn" data-filter="Hadir">Hadir: <span class="count" data-for="Hadir">0</span></button>
        <button type="button" class="pill filter-btn" data-filter="Sakit">Sakit: <span class="count" data-for="Sakit">0</span></button>
        <button type="button" class="pill filter-btn" data-filter="Izin">Izin: <span class="count" data-for="Izin">0</span></button>
        <button type="button" class="pill filter-btn" data-filter="Alpa">Alfa: <span class="count" data-for="Alpa">0</span></button>
      </div>
    </div>

    <?php
      // Ambil absensi per hari untuk bulan yang sedang ditampilkan dari tabel absensi
      $absensiByDate = [];
      $liburByDate = [];
      if ($murid) {
        mysqli_report(MYSQLI_REPORT_OFF);
        $connCal = @new mysqli('localhost','root','', 'absensi');
        if ($connCal && !$connCal->connect_errno) {
          if ($stC = $connCal->prepare('SELECT tanggal, jenis, keterangan, lampiran FROM absensi WHERE id_murid = ? AND YEAR(tanggal) = ? AND MONTH(tanggal) = ?')) {
            $mid = (int)$murid['id'];
            $stC->bind_param('iii', $mid, $y, $m);
            $stC->execute();
            $resC = $stC->get_result();
            while ($row = $resC->fetch_assoc()) {
              $tgl = $row['tanggal'] ?? '';
              if ($tgl) { $absensiByDate[$tgl] = $row; }
            }
            $stC->close();
          }
          // Data kalender (libur/acara) untuk bulan ini khusus kelas ini saja
          if ($stK = $connCal->prepare('SELECT tanggal, jenis, keterangan FROM kalender WHERE YEAR(tanggal) = ? AND MONTH(tanggal) = ? AND id_kelas = ?')) {
            $stK->bind_param('iii', $y, $m, $kelas_id);
            $stK->execute();
            $resK = $stK->get_result();
            while ($row = $resK->fetch_assoc()) {
              $tgl = $row['tanggal'] ?? '';
              if ($tgl) { $liburByDate[$tgl] = $row; }
            }
            $stK->close();
          }
          $connCal->close();
        }
      }
    ?>

    <div class="calendar">
      <div class="cal-head">Sen</div><div class="cal-head">Sel</div><div class="cal-head">Rab</div><div class="cal-head">Kam</div><div class="cal-head">Jum</div><div class="cal-head">Sab</div><div class="cal-head">Min</div>
      <?php for($i=1;$i<$firstDow;$i++): ?><div class="cal-cell empty"></div><?php endfor; ?>
      <?php for($d=1;$d<=$days;$d++): 
        $tgl = sprintf('%04d-%02d-%02d',$y,$m,$d);
        $a = $murid ? ($absensiByDate[$tgl] ?? null) : null;
        $jenisDb = strtolower($a['jenis'] ?? '');
        if ($jenisDb==='hadir') $raw = 'Hadir';
        elseif ($jenisDb==='sakit') $raw = 'Sakit';
        elseif ($jenisDb==='izin') $raw = 'Izin';
        elseif ($jenisDb==='alfa') $raw = 'Alpa';
        else $raw = '—';
        // Libur dari tabel kalender jika tidak ada absensi
        $isLibur = false;
        if (!$a && isset($liburByDate[$tgl]) && strtolower($liburByDate[$tgl]['jenis'] ?? '')==='libur') {
          $raw = 'Libur';
          $isLibur = true;
        }
        $isFuture = (strtotime($tgl) > strtotime('today'));
        $st = ($raw==='—' || $raw==='') ? 'Kosong' : $raw;
        if ($isFuture && ($raw==='—' || $raw==='')) { $st = 'Kosong'; }
        $dow = (int)date('N', strtotime($tgl));
        $isWeekend = ($dow>=6);
        $isToday = ($tgl === date('Y-m-d'));
      ?>
        <div class="cal-cell<?php echo $isToday ? ' today' : ''; ?> <?php echo (($isWeekend && empty($a)) || $isLibur) ? 'weekend' : ''; ?>" data-status="<?php echo htmlspecialchars((($isWeekend && empty($a)) || $isLibur) ? 'Libur' : $st); ?>" title="<?php echo (($isWeekend && empty($a)) || $isLibur) ? 'Libur' : ''; ?>">
          <div class="cal-date"><?php echo $d; ?></div>
          <?php if(($isWeekend && empty($a)) || $isLibur): ?>
            <?php if($isLibur): ?>
              <?php $judulLibur = trim($liburByDate[$tgl]['keterangan'] ?? 'Libur'); ?>
              <div class="cal-libur-label">Libur: <?php echo htmlspecialchars($judulLibur); ?></div>
            <?php endif; ?>
          <?php else: ?>
            <!-- Hapus label status di atas dropdown -->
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
                <?php
                  $opts = [
                    'Kosong' => ' ',
                    'Hadir'  => 'Hadir',
                    'Izin'   => 'Izin',
                    'Sakit'  => 'Sakit',
                    'Alpa'   => 'Alfa',
                  ];
                  foreach($opts as $val=>$label): ?>
                    <option value="<?php echo $val; ?>" <?php if($st===$val) echo 'selected'; ?>><?php echo $label; ?></option>
                <?php endforeach; ?>
              </select>
            </form>
            <?php endif; ?>
          <?php endif; ?>
        </div>
      <?php endfor; ?>
    </div>
  </section>
</div>

<?php 
  // Siapkan data awal untuk card bawah
  $curY = isset($_GET['y']) ? (int)$_GET['y'] : (int)date('Y');
  $curM = isset($_GET['m']) ? (int)$_GET['m'] : (int)date('n');
  $monthTs = strtotime(sprintf('%04d-%02d-01',$curY,$curM));
  // Ambil label kelas (kelas + jurusan) untuk kebutuhan laporan orang tua
  $kelasLabel = '';
  mysqli_report(MYSQLI_REPORT_OFF);
  $connDL = @new mysqli('localhost','root','', 'absensi');
  if ($connDL && !$connDL->connect_errno) {
    if ($stK = $connDL->prepare('SELECT kelas, jurusan FROM kelas WHERE id_kelas=? LIMIT 1')){
      $stK->bind_param('i', $kelas_id); $stK->execute(); $r=$stK->get_result()->fetch_assoc();
      if ($r){ $kelasLabel = trim(($r['kelas']??'').' '.($r['jurusan']??'')); }
      $stK->close();
    }
    $connDL->close();
  }
  // Hitung ringkasan dari data yang sama dengan kalender agar selaras visual
  $monSum = ['Sakit'=>0,'Izin'=>0,'Alpa'=>0];
  if (!empty($absensiByDate)){
    foreach ($absensiByDate as $row){
      $j = strtolower($row['jenis'] ?? '');
      if ($j==='sakit') $monSum['Sakit']++;
      elseif ($j==='izin') $monSum['Izin']++;
      elseif ($j==='alfa') $monSum['Alpa']++;
    }
  }
?>

<div class="absensi-bottom" style="display:grid; grid-template-columns: 360px 1fr; gap: var(--gap,16px); margin-top: 12px;">
  <!-- Card Kiri: Ringkasan Bulanan -->
  <div class="card">
    <div class="cal-toolbar" id="monNav" data-y="<?php echo (int)$curY; ?>" data-m="<?php echo (int)$curM; ?>" data-kelas-id="<?php echo (int)$kelas_id; ?>" data-murid-id="<?php echo (int)($murid['id']??0); ?>" data-kelas-label="<?php echo htmlspecialchars($kelasLabel); ?>">
      <button class="icon-btn ghost" type="button" id="monPrev" aria-label="Bulan sebelumnya"><i class="ri-arrow-left-s-line"></i></button>
      <div class="cal-title" id="monTitle"><?php echo date('F Y', $monthTs); ?></div>
      <button class="icon-btn ghost" type="button" id="monNext" aria-label="Bulan berikutnya"><i class="ri-arrow-right-s-line"></i></button>
    </div>
    <div class="t-list">
      <div class="t-row" style="grid-template-columns: 1fr auto;">
        <div>Sakit</div><div id="monSakit"><?php echo (int)$monSum['Sakit']; ?></div>
      </div>
      <div class="t-row" style="grid-template-columns: 1fr auto;">
        <div>Izin</div><div id="monIzin"><?php echo (int)$monSum['Izin']; ?></div>
      </div>
      <div class="t-row" style="grid-template-columns: 1fr auto;">
        <div>Alfa</div><div id="monAlpa"><?php echo (int)$monSum['Alpa']; ?></div>
      </div>
    </div>
    <div class="actions-col">
      <button class="btn primary block" type="button" onclick="showToast('Lapor wali kelas (dummy)')">Lapor Wali Kelas</button>
      <button class="btn primary block" type="button" id="btnLaporOrtu" style="background:#16a34a; border-color:#16a34a;">Lapor Orang Tua Murid</button>
    </div>
  </div>

  <!-- Card Kanan: Tanya AI -->
  <div class="card" id="aiCard">
    <div class="section-title">Tanya AI</div>
    <div class="ai-chat" id="aiChat" aria-live="polite">
      <div class="msg left">Ada yang perlu ditanyakan mengenai absensi <?php echo $muridDisplayName? ('<strong>'.htmlspecialchars($muridDisplayName).'</strong>') : 'siswa ini'; ?>?</div>
    </div>
    <form class="ai-input" id="aiForm" onsubmit="return false;">
      <input class="input" id="aiText" type="text" placeholder="Tulis pesan..." autocomplete="off" />
      <button class="btn primary" id="aiSend" type="submit">Kirim</button>
    </form>
  </div>
</div>

<script>
  (function(){
    // Copy kode kelas
    const copyBtn = document.getElementById('copyKodeKelas');
    if (copyBtn){
      copyBtn.addEventListener('click', function(){
        const code = this.dataset.kode || (document.getElementById('kodeKelas')?.textContent || '');
        if (!code) return;
        if (navigator.clipboard && navigator.clipboard.writeText){
          navigator.clipboard.writeText(code).then(()=>showToast('Kode kelas disalin'))
          .catch(()=>{
            try{ const ta=document.createElement('textarea'); ta.value=code; document.body.appendChild(ta); ta.select(); document.execCommand('copy'); document.body.removeChild(ta); showToast('Kode kelas disalin'); }catch(e){ showToast('Gagal menyalin'); }
          });
        } else {
          try{ const ta=document.createElement('textarea'); ta.value=code; document.body.appendChild(ta); ta.select(); document.execCommand('copy'); document.body.removeChild(ta); showToast('Kode kelas disalin'); }catch(e){ showToast('Gagal menyalin'); }
        }
      });
    }
    document.addEventListener('change', function(e){
      const sel = e.target.closest('select[data-status-select]');
      if (!sel) return;
      applySelectColor(sel);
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
    // Pewarnaan select sesuai status
    function applySelectColor(sel){
      const map = {Hadir:'status-hadir', Sakit:'status-sakit', Izin:'status-izin', Alpa:'status-alpa', Kosong:'status-kosong'};
      sel.classList.remove('status-hadir','status-sakit','status-izin','status-alpa','status-kosong');
      const cls = map[sel.value] || 'status-kosong';
      sel.classList.add(cls);
    }
    document.querySelectorAll('select[data-status-select]').forEach(applySelectColor);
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
            const listWrap = document.getElementById('muridList');
            const kelasId = listWrap?.dataset?.kelasId || '';
            const inpMurid = modal.querySelector('input[name="murid_id"]');
            const inpKelas = modal.querySelector('input[name="kelas_id"]');
            if (inpMurid) inpMurid.value = id;
            if (inpKelas) inpKelas.value = kelasId;
            openModal('modalConfirmHapus');
          }
        }
        // close menu
        item.closest('.dropdown-menu')?.classList.remove('open');
        return;
      }
      // prevent anchor navigation ketika klik di area row-actions (kecuali di dalam dropdown menu yang sudah ditangani di atas)
      if (e.target.closest('.row-actions')){ e.preventDefault(); e.stopPropagation(); return; }
      // click outside closes any open menu
      if (!e.target.closest('.dropdown-menu')){
        document.querySelectorAll('.dropdown-menu.open').forEach(m=>m.classList.remove('open'));
      }
    });
    // Confirm deletion action
    const confirmBtn = document.getElementById('confirmDeleteBtn');
    if (confirmBtn){
      confirmBtn.addEventListener('click', ()=>{
        const form = document.getElementById('formDeleteMurid');
        if (form) form.submit();
      });
    }
    // close menus on scroll of list
    const list = document.querySelector('.absensi-layout .list');
    if (list) list.addEventListener('scroll', ()=>{
      document.querySelectorAll('.dropdown-menu.open').forEach(m=>m.classList.remove('open'));
    });
    // Layout: samakan lebar kotak ringkasan dengan total lebar tombol aksi
    // dan hilangkan gap kosong di bawahnya dengan padding-bottom dinamis
    function layoutSummary(){
      const header = document.querySelector('.student-header');
      const actions = document.querySelector('.stud-actions');
      const summary = document.querySelector('.att-summary');
      const box = summary?.querySelector('.att-box');
      const avatar = document.querySelector('.stud-avatar');
      if (!header || !actions || !summary || !box) return;
      const aw = Math.round(actions.getBoundingClientRect().width);
      if (aw > 0) box.style.width = aw + 'px';
      const gap = 12; // jarak konsisten tombol <-> kotak dan kotak <-> garis bawah
      summary.style.top = (actions.offsetHeight + gap) + 'px';
      // Hitung padding-bottom minimum agar tepat di bawah kotak, tanpa ruang berlebih
      const prev = header.style.paddingBottom;
      header.style.paddingBottom = '0px';
      const baseH = header.getBoundingClientRect().height; // tinggi header tanpa padding bawah
      const top = parseFloat(getComputedStyle(summary).top) || (actions.offsetHeight + gap);
      const needed = Math.max(0, Math.ceil(top + box.offsetHeight + gap - baseH));
      header.style.paddingBottom = needed + 'px';
      // Pusatkan kolom avatar secara visual dengan membagi ekstra ruang ke atas
      if (avatar){
        const shift = Math.max(0, Math.floor((needed - gap) / 2));
        avatar.style.marginTop = shift + 'px';
      }
    }
    layoutSummary();
    window.addEventListener('resize', layoutSummary);
    window.addEventListener('load', layoutSummary);
    // Calendar month navigation
    function navigateCalendar(dir){
      const tb = document.querySelector('.cal-toolbar');
      if (!tb) return;
      let y = parseInt(tb.dataset.y || '0', 10);
      let m = parseInt(tb.dataset.m || '1', 10);
      m += dir; // dir = -1 atau +1
      if (m < 1){ m = 12; y--; }
      if (m > 12){ m = 1; y++; }
      const params = new URLSearchParams(window.location.search);
      params.set('kelas_id', tb.dataset.kelasId || '');
      params.set('murid_id', tb.dataset.muridId || '');
      params.set('y', String(y));
      params.set('m', String(m));
      window.location.search = params.toString();
    }
    const prevBtn = document.querySelector('.cal-prev');
    const nextBtn = document.querySelector('.cal-next');
    if (prevBtn) prevBtn.addEventListener('click', ()=>navigateCalendar(-1));
    if (nextBtn) nextBtn.addEventListener('click', ()=>navigateCalendar(1));
    // Filter buttons: toggle highlight on matching cells and show counts
    function updateFilterCounts(){
      const cells = Array.from(document.querySelectorAll('.calendar .cal-cell[data-status]'));
      const map = {Hadir:0, Sakit:0, Izin:0, Alpa:0};
      cells.forEach(c=>{ const s=c.getAttribute('data-status'); if (map[s]!==undefined) map[s]++; });
      document.querySelectorAll('.cal-filters .count').forEach(span=>{
        const key = span.getAttribute('data-for');
        if (key && map[key]!==undefined) span.textContent = map[key];
      });
    }
    function applyFilter(status){
      const btn = document.querySelector(`.cal-filters .filter-btn[data-filter="${status}"]`);
      if (!btn) return;
      const active = btn.classList.toggle('active');
      const cells = Array.from(document.querySelectorAll('.calendar .cal-cell[data-status]'));
      if (active){
        // sorot yang cocok, redupkan lainnya
        cells.forEach(c=>{
          const match = c.getAttribute('data-status')===status;
          c.classList.toggle('highlight', match);
          c.style.opacity = match? '1' : '.45';
        });
      } else {
        // kembalikan normal
        cells.forEach(c=>{ c.classList.remove('highlight'); c.style.opacity=''; });
      }
    }
    document.querySelectorAll('.cal-filters .filter-btn').forEach(b=>{
      b.addEventListener('click', ()=>applyFilter(b.dataset.filter));
    });
    updateFilterCounts();
    // Search murid by name (client-side)
    const searchInput = document.getElementById('searchMurid');
    const listEl = document.getElementById('muridList');
    const countEl = document.getElementById('muridCount');
    if (searchInput && listEl && countEl){
      function doSearch(){
        const q = searchInput.value.trim().toLowerCase();
        let shown = 0;
        listEl.querySelectorAll('.student-row').forEach(row=>{
          const name = row.querySelector('.info .title')?.textContent?.toLowerCase() || '';
          const ok = !q || name.includes(q);
          row.style.display = ok? '' : 'none';
          if (ok) shown++;
        });
        countEl.textContent = String(shown);
      }
      searchInput.addEventListener('input', doSearch);
    }
  })();

  // Navigasi ringkasan bulanan (card kiri bawah)
  (function(){
    const wrap = document.getElementById('monNav');
    if (!wrap) return;
    const tTitle = document.getElementById('monTitle');
    const elS = document.getElementById('monSakit');
    const elI = document.getElementById('monIzin');
    const elA = document.getElementById('monAlpa');
    function fmt(y,m){ return new Date(y, m-1, 1).toLocaleString('id-ID',{month:'long', year:'numeric'}); }
    function sumMonth(y,m){
      const muridId = parseInt(wrap.dataset.muridId||'0',10);
      let S=0,I=0,A=0;
      try{
        const data = (window.__ABSENSI__ || <?php echo json_encode($_SESSION['absensi'] ?? []); ?>);
        data.forEach(r=>{
          if (parseInt(r.murid_id||0,10)!==muridId) return;
          const d = new Date(r.tanggal);
          if (d.getFullYear()===y && (d.getMonth()+1)===m){
            if (r.status_absen==='Sakit') S++;
            else if (r.status_absen==='Izin') I++;
            else if (r.status_absen==='Alpa') A++;
          }
        });
      }catch(e){}
      return {S,I,A};
    }
    function setYM(y,m){
      wrap.dataset.y=String(y); wrap.dataset.m=String(m);
      tTitle.textContent = fmt(y,m);
      const s = sumMonth(y,m);
      elS.textContent = s.S; elI.textContent = s.I; elA.textContent = s.A;
    }
    document.getElementById('monPrev')?.addEventListener('click',()=>{
      let y=parseInt(wrap.dataset.y,10), m=parseInt(wrap.dataset.m,10); m--; if(m<1){m=12;y--;} setYM(y,m);
    });
    document.getElementById('monNext')?.addEventListener('click',()=>{
      let y=parseInt(wrap.dataset.y,10), m=parseInt(wrap.dataset.m,10); m++; if(m>12){m=1;y++;} setYM(y,m);
    });
  })();

  // Tanya AI (Gemini via backend endpoint)
  (function(){
    const form = document.getElementById('aiForm');
    const input = document.getElementById('aiText');
    const chat = document.getElementById('aiChat');
    const tb = document.querySelector('.cal-toolbar');
    if (!form || !input || !chat || !tb) return;
    function addMsg(text, side){
      const div = document.createElement('div');
      div.className = 'msg '+(side==='right'?'right':'left');
      div.innerHTML = text.replace(/\n/g,'<br>');
      chat.appendChild(div);
      chat.scrollTop = chat.scrollHeight;
      return div;
    }
    function toHtml(s){
      if (!s) return '';
      // Convert markdown-like **bold** and *italic* to HTML
      let t = String(s);
      t = t.replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>');
      t = t.replace(/\*([^*]+)\*/g, '<em>$1</em>');
      t = t.replace(/\n/g,'<br>');
      return t;
    }
    function loading(){
      return addMsg('<em>Sedang menganalisis data...</em>','left');
    }
    form.addEventListener('submit', async function(){
      const v = input.value.trim(); if(!v) return;
      addMsg(v,'right'); input.value='';
      const holder = loading();
      try{
        const fd = new FormData();
        fd.append('action','ai_ask');
        fd.append('kelas_id', tb.dataset.kelasId || '');
        fd.append('murid_id', tb.dataset.muridId || '');
        fd.append('query', v);
        const res = await fetch(window.location.href, { method:'POST', body: fd });
        const js = await res.json().catch(()=>({ok:false,answer:'Gagal membaca jawaban'}));
        holder.innerHTML = js.ok ? toHtml(js.answer) : ('<span style="color:#ef4444">'+(js.answer||'Gagal meminta AI')+'</span>');
      }catch(e){
        holder.innerHTML = '<span style="color:#ef4444">Terjadi kesalahan jaringan</span>';
      }
      chat.scrollTop = chat.scrollHeight;
    });
  })();

  (function(){
    const openBtn = document.getElementById('btnOpenTambahMurid');
    if (!openBtn) return;

    openBtn.addEventListener('click', function(){
      const modal = document.getElementById('modalTambahMurid');
      if (!modal) return;

      const rowsWrap = modal.querySelector('#muridAddRows');
      if (!rowsWrap) return;

      const fileInfo = null;

      function createRow(){
        const row = document.createElement('div');
        row.className = 'murid-add-row';
        row.innerHTML = '<input type="text" class="input" name="nis[]" placeholder="NIS" />'
          + '<input type="text" class="input" name="nama[]" placeholder="Masukkan Nama Murid.." />'
          + '<input type="text" class="input" name="ortu[]" placeholder="No. Ortu (opsional)" />'
          + '<button type="button" class="murid-add-addbtn" data-add-row><i class="ri-add-line"></i></button>';
        return row;
      }

      function resetRows(){
        rowsWrap.innerHTML = '';
        addRow();
      }

      function addRow(){
        rowsWrap.appendChild(createRow());
      }

      // Event delegation untuk tombol + di dalam modal
      if (!rowsWrap.dataset.bound){
        rowsWrap.addEventListener('click', function(e){
          const btn = e.target.closest('[data-add-row]');
          if (!btn) return;
          e.preventDefault();
          addRow();
        });
        rowsWrap.dataset.bound = '1';
      }

      const uploadBtn = modal.querySelector('#btnUploadExcel');
      const uploadInput = modal.querySelector('#inputUploadExcel');
      if (uploadBtn && uploadInput && !uploadBtn.dataset.bound){
        uploadBtn.addEventListener('click', function(e){
          e.preventDefault();
          uploadInput.click();
        });
        uploadBtn.dataset.bound = '1';
      }

      if (uploadInput && !uploadInput.dataset.bound){
        uploadInput.addEventListener('change', function(){
          const file = this.files && this.files[0];
          if (!file) return;
          if (typeof XLSX === 'undefined') return;

          const reader = new FileReader();
          reader.onload = function(e){
            try {
              const data = new Uint8Array(e.target.result);
              const wb = XLSX.read(data, {type:'array'});
              const wsName = wb.SheetNames[0];
              const ws = wb.Sheets[wsName];
              const json = XLSX.utils.sheet_to_json(ws, {header:1, defval:''});

              // json adalah array of rows; kolom 0 = NIS, kolom 1 = Nama, kolom 2 = No. Ortu (opsional)
              const rows = [];
              for (let i=0; i<json.length; i++){
                const row = json[i];
                const nis  = String(row[0] ?? '').trim();
                const nama = String(row[1] ?? '').trim();
                const ortu = String((row.length>=3 ? row[2] : '') ?? '').trim();
                if (!nama && !nis) continue; // skip baris kosong
                rows.push({nis, nama, ortu});
              }

              // isi form berdasarkan rows
              rowsWrap.innerHTML = '';
              if (rows.length){
                rows.forEach(r=>{
                  const el = createRow();
                  const nisInp = el.querySelector('input[name="nis[]"]');
                  const namaInp = el.querySelector('input[name="nama[]"]');
                  const ortuInp = el.querySelector('input[name="ortu[]"]');
                  if (nisInp) nisInp.value = r.nis;
                  if (namaInp) namaInp.value = r.nama;
                  if (ortuInp) ortuInp.value = r.ortu || '';
                  rowsWrap.appendChild(el);
                });
              } else {
                resetRows();
              }

            } catch(err){
              // gagal baca file, tapi kita tidak tampilkan pesan di UI sini
            }
          };
          reader.readAsArrayBuffer(file);
        });
        uploadInput.dataset.bound = '1';
      }

      resetRows();
      if (typeof openModal === 'function') openModal('modalTambahMurid');
    });
  })();
</script>
<script>
  function openHapusMuridModal(id, name){
    var modal = document.getElementById('modalConfirmHapus');
    if (!modal) return;
    var nameEl = modal.querySelector('.confirm-name');
    if (nameEl) nameEl.textContent = name || ('Murid #'+id);
    var inpMurid = modal.querySelector('input[name="murid_id"]');
    if (inpMurid) inpMurid.value = id;
    var inpKelas = modal.querySelector('input[name="kelas_id"]');
    if (inpKelas) inpKelas.value = '<?php echo (int)$kelas_id; ?>';
    if (typeof openModal === 'function') openModal('modalConfirmHapus');
  }
</script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>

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
    <form method="post" id="formDeleteMurid">
      <input type="hidden" name="action" value="delete_murid" />
      <input type="hidden" name="murid_id" value="" />
      <input type="hidden" name="kelas_id" value="" />
      <p>Anda yakin ingin menghapus <strong class="confirm-name"></strong>? Tindakan ini tidak dapat dibatalkan.</p>
      <div class="modal-actions">
        <button class="btn" type="button" onclick="closeModal('modalConfirmHapus')">Batal</button>
        <button class="btn danger" type="submit">Hapus</button>
      </div>
    </form>
  </div>
</div>

<style>
  .attach-ind{ position:absolute; right:8px; bottom:8px; color: var(--muted); opacity:.85; font-size:16px; }
  .student-header{ position: relative; display:grid; grid-template-columns: 140px 1fr; gap:16px; align-items:center; margin-bottom:8px; padding-bottom:140px; border-bottom:1px solid rgba(148,163,184,.2); padding-right: 420px; min-height: 120px; }
  .mini-card{ background: var(--surface); border: 1px solid rgba(148,163,184,.25); border-radius: 12px; padding: 12px; margin-bottom: var(--gap, 12px); line-height: 1.5; }
  .mini-card .info-row{ display:flex; align-items:center; justify-content:space-between; gap:12px; margin: 4px 0; }
  .mini-card .info-label{ color: var(--muted); font-size:13px; }
  .mini-card .info-value{ color: var(--text); font-weight:500; font-size:13px; }
  .kode-wrap{ display:flex; align-items:center; gap:6px; margin-top: 2px; }
  .kode-wrap .lbl{ color: var(--muted); }
  /* Make left panel fill height and list stick to bottom */
  .absensi-layout{ display:grid; grid-template-columns: 360px 1fr; gap: var(--gap,16px); align-items: stretch; }
  .absensi-layout .side{ align-self: stretch; display:flex; flex-direction: column; min-height:0; }
  .absensi-layout .side > .card:not(.mini-card){ flex: 1; min-height:0; display:flex; flex-direction: column; row-gap: 12px; }
  .absensi-layout .side .murid-search{ margin-bottom:10px; }
  .absensi-layout .side .list{ flex:1; min-height:0; overflow:auto; padding-bottom: 0; }
  /* Push toolbar to strict bottom and create full-width gap above using padding */
  .absensi-layout .side .side-toolbar{ margin-top: auto; padding-top: 18px; border-top:1px solid var(--border); }
  .kode-pill{ display:inline-flex; align-items:center; gap:6px; background: rgba(148,163,184,.12); border:1px solid rgba(100,116,139,.45); border-radius: 999px; padding: 2px 8px; }
  .kode-text{ font-size: inherit; letter-spacing: 0; color: var(--muted); line-height: 1.2; }
  .copy-ico{ display:inline-grid; place-items:center; width:18px; height:18px; border:0; background:transparent; padding:0; margin:0; color: rgba(71,85,105,.95); cursor:pointer; }
  .copy-ico i{ font-size:14px; line-height:1; }
  .copy-ico:hover{ color: var(--text); }
  .stud-avatar{ position:relative; display:flex; flex-direction:column; align-items:center; gap:8px; padding-bottom: 18px; }
  .stud-avatar img{ width:96px; height:96px; border-radius:999px; object-fit:cover; box-shadow: var(--shadow); border:3px solid #fff; }
  .stud-avatar .ava-ph{ width:96px; height:96px; border-radius:999px; display:grid; place-items:center; background: rgba(2,6,23,.06); font-weight:800; font-size:28px; color: var(--muted); }
  .stud-avatar .upload-btn{ position:absolute; left:50%; transform:translateX(-50%); bottom:-6px; margin-top:0; border:1.5px dashed rgba(100,116,139,.5); border-radius:999px; padding:6px 10px; font-size:12px; color: var(--muted); background: rgba(148,163,184,.08); width:96px; display:inline-flex; align-items:center; justify-content:center; }
  .stud-avatar .upload-btn:hover{ background: rgba(148,163,184,.14); color: var(--text); }
  .stud-name{ font-size:20px; font-weight:800; }
  .stud-meta{ color: var(--muted); }
  .stud-actions{ display:flex; gap:8px; align-items:center; position:absolute; top:0; right:0; height: 44px; z-index: 3; }
  /* Match action menu (three-dots) color to text color in both themes */
  .student-row .row-actions .more-btn{ color: var(--text); }
  .student-row .row-actions .more-btn:hover{ color: var(--text); opacity:.85; }
  /* Layout: make left student list card match right calendar card height */
  .absensi-layout{ display:grid; grid-template-columns: 360px 1fr; align-items: stretch; gap: var(--gap,16px); }
  .absensi-layout .side{ display:flex; flex-direction:column; min-height: 100%; }
  .absensi-layout .side .card:last-child{ flex:1; display:flex; flex-direction:column; row-gap: 0; padding-bottom: 16px; }
  /* List murid di kartu kiri: stretch ke bawah tapi tetap scrollable dan dibatasi tinggi */
  .absensi-layout .side .card:last-child .list{ flex:1 1 auto; min-height:0; overflow:auto; padding-bottom: 0; margin-bottom: 0; max-height: 600px; }
  /* Toolbar + tombol selalu menempel di bawah card dengan padding normal */
  .absensi-layout .side .card:last-child .side-toolbar{ margin-top: auto; margin-bottom:0; display:flex; align-items:center; gap:8px; padding-top: 12px; border-top: none; background: inherit; }
  .absensi-layout .side .card:last-child .list + .side-toolbar{ margin-top: 0; }
  .absensi-layout .side .card:last-child .side-toolbar .btn.block{ width:100%; margin-top: 0; }
  /* Attendance summary box (right column under actions) */
  .att-summary{ position:absolute; right:0; top: 56px; transform: none; margin-top: 0; display:flex; pointer-events:none; z-index: 1; }
  .att-box{ background: var(--surface); border:1px solid rgba(148,163,184,.35); border-radius: 12px; width: 380px; overflow:hidden; box-shadow: 0 1px 0 rgba(0,0,0,.02); pointer-events:auto; }
  .att-head{ text-align:center; padding: 6px 12px; font-weight:600; color: var(--muted); border-bottom:1px solid rgba(148,163,184,.35); }
  .att-grid{ display:grid; grid-template-columns: repeat(4, 1fr); }
  .att-item{ padding: 10px 12px; text-align:center; }
  .att-item + .att-item{ border-left:1px solid rgba(148,163,184,.35); }
  .att-label{ color: var(--muted); font-size: 12px; margin-bottom: 4px; }
  .att-value{ font-size: 20px; font-weight: 700; color: var(--text); }
  /* Responsive tweaks to avoid cut-offs and keep layout tidy */
  @media (max-width: 1280px){
    .student-header{ padding-right: 300px; }
    .att-box{ width: 280px; }
  }
  @media (max-width: 1100px){
    .absensi-layout{ grid-template-columns: 320px 1fr; }
    .student-header{ padding-right: 0; }
    .att-summary{ position: static; transform:none; margin-top:8px; }
    .stud-actions{ position: static; flex-wrap: wrap; }
  }
  @media (max-width: 820px){
    .absensi-layout{ grid-template-columns: 1fr; }
    .stud-actions{ position: static; flex-wrap:wrap; }
    .absensi-layout .side .card:last-child .list{ max-height: none; }
    .absensi-bottom{ grid-template-columns: 1fr !important; }
  }
  /* Ensure bottom grid respects screen width even with inline template */
  .absensi-bottom{ grid-template-columns: 360px 1fr !important; }
  /* Calendar toolbar */
  .cal-toolbar{ display:flex; align-items:center; justify-content:flex-start; gap:8px; margin: 8px 0 6px; color: var(--muted); }
  .cal-toolbar .cal-title{ font-weight:700; color: var(--text); }
  .cal-toolbar .cal-prev, .cal-toolbar .cal-next{ position:static; transform: none; }
  .murid-search{ margin: 6px 0 8px; display:flex; align-items:center; gap:8px; }
  .murid-search .add-btn{ background:#16a34a; border:1px solid #16a34a; color:#fff; border-radius:10px; }
  .murid-search .add-btn i{ color:inherit; }
  .murid-search .add-btn:hover{ background:#15803d; border-color:#15803d; color:#fff; }
  .cal-filters{ display:flex; align-items:center; gap:8px; margin-left: 12px; }
  .cal-filters .pill{ background: var(--surface); border:1px solid rgba(148,163,184,.45); color: var(--text); padding:6px 10px; border-radius: 999px; font-size: 12px; }
  .cal-filters .pill.active{ background: rgba(59,130,246,.08); border-color: rgba(59,130,246,.35); }
  .cal-filters .pill .count{ color: var(--muted); }
  .calendar .cal-cell.highlight{ outline: 2px solid rgba(59,130,246,.55); box-shadow: 0 0 0 3px rgba(59,130,246,.18) inset; }
  /* Weekend cells (default libur) */
  .calendar .cal-cell.weekend{ opacity: .5; position: relative; }
  .calendar .cal-cell .cal-status.libur{ color: var(--muted); font-style: italic; }
  .calendar .cal-cell .cal-libur-label{ margin-top: 8px; font-size: .8rem; text-align: center; color: var(--muted); }
  .calendar .cal-cell.today .cal-date{ display:inline-grid; place-items:center; width:28px; height:28px; border-radius:999px; background: var(--primary); color:#fff; box-shadow: 0 10px 24px rgba(34,197,94,.30), 0 0 22px rgba(34,197,94,.24); font-weight:800; }
  /* Status pill di atas (label) */
  .calendar .cal-cell .cal-status.kosong{ background: rgba(148,163,184,.18); color: var(--muted); }
  /* Dropdown status berwarna seperti contoh */
  .select.sm.status-hadir{ background: rgba(34,197,94,.18); color: var(--primary-600); border-color: rgba(34,197,94,.35); }
  .select.sm.status-sakit{ background: rgba(245,158,11,.22); color:#b45309; border-color: rgba(245,158,11,.38); }
  .select.sm.status-izin{ background: rgba(6,182,212,.20); color:#0e7490; border-color: rgba(6,182,212,.35); }
  .select.sm.status-alpa{ background: rgba(239,68,68,.20); color:#dc2626; border-color: rgba(239,68,68,.38); }
  .select.sm.status-kosong{ background: rgba(148,163,184,.18); color: var(--muted); border-color: rgba(148,163,184,.35); }
  /* Bottom cards */
  .absensi-bottom .t-list .t-row{ background: rgba(2,6,23,.03); border-radius:12px; margin:6px 0; padding:10px 12px; }
  html[data-theme="dark"] .absensi-bottom .t-list .t-row{ background: rgba(255,255,255,.04); }
  .absensi-bottom .ai-chat{ height: 220px; overflow:auto; display:flex; flex-direction:column; align-items:flex-start; gap:6px; padding:6px; border:1px solid var(--border); border-radius:12px; background: var(--surface); }
  .absensi-bottom .ai-chat .msg{ display:inline-block; padding:6px 10px; margin:2px 0; line-height:1.35; font-size:13px; max-width:60%; width:fit-content; word-break:break-word; overflow-wrap:anywhere; }
  .absensi-bottom .ai-chat .msg.left{ align-self:flex-start; }
  .absensi-bottom .ai-chat .msg.right{ align-self:flex-end; }
  .absensi-bottom .ai-chat .msg ul{ margin:4px 0 4px 16px; padding:0; }
  .absensi-bottom .ai-chat .msg li{ margin:4px 0; }
  .absensi-bottom .ai-chat .msg p{ margin:4px 0; }
  .absensi-bottom .ai-input{ display:flex; gap:6px; margin-top:8px; }
  .absensi-bottom .ai-input .input{ flex:1; }
  /* Pusatkan judul bulan dan rapikan gap */
  .absensi-bottom #monNav{ display:grid; grid-template-columns: 32px 1fr 32px; align-items:center; column-gap:8px; margin: 0 0 8px; transform: translateY(-2px); }
  .absensi-bottom #monNav #monTitle{ text-align:center; }
  /* Samakan gap bawah tombol dengan padding card */
  .absensi-bottom .actions-col{ gap:8px; margin-top:22px !important; margin-bottom:0 !important; }
  .absensi-bottom > .card{ padding-bottom: 16px; }
  .absensi-bottom .actions-col .btn{ margin:0; }
  .murid-add-modal .modal-content{ max-width:640px; width:100%; max-height:80vh; overflow:auto; }
  .murid-add-head{ display:grid; grid-template-columns: 1fr 2.2fr 1.2fr auto; column-gap:12px; font-size:13px; font-weight:600; margin-bottom:6px; }
  .murid-add-head div:nth-child(4){ text-align:center; opacity:0; }
  .murid-add-rows{ display:flex; flex-direction:column; gap:10px; }
  .murid-add-row{ display:grid; grid-template-columns: 1fr 2.2fr 1.2fr auto; column-gap:12px; align-items:center; }
  .murid-add-row .input{ width:100%; }
  .murid-add-addbtn{ width:32px; height:32px; border-radius:999px; border:1px solid var(--border); display:grid; place-items:center; background:transparent; color:var(--muted); cursor:pointer; }
  .murid-add-addbtn i{ font-size:16px; }
  .murid-add-addbtn:hover{ background:rgba(148,163,184,.12); color:var(--text); }
  .btn-upload-excel{ width:100%; margin-top:18px; display:flex; align-items:center; justify-content:center; gap:8px; background:#9ca3af; border-color:#9ca3af; color:#fff; }
  .btn-upload-excel i{ font-size:16px; }
  .btn-upload-excel:hover{ background:#6b7280; border-color:#6b7280; }
</style>

<div class="modal murid-add-modal" id="modalTambahMurid">
  <div class="modal-content">
    <div class="modal-header">
      <h3>Tambah Murid</h3>
      <button class="ghost" type="button" onclick="closeModal('modalTambahMurid')">✕</button>
    </div>
    <form method="post">
      <input type="hidden" name="action" value="add_murid_bulk" />
      <input type="hidden" name="kelas_id" value="<?php echo (int)$kelas_id; ?>" />
      <div class="murid-add-head">
        <div>NIS</div>
        <div>Nama Murid</div>
        <div>No. Ortu</div>
        <div></div>
      </div>
      <div class="murid-add-rows" id="muridAddRows"></div>
      <button type="button" class="btn btn-upload-excel" id="btnUploadExcel">
        <i class="ri-upload-2-line"></i>
        <span>Upload File Excel</span>
      </button>
      <input type="file" id="inputUploadExcel" accept=".xls,.xlsx" style="display:none" />
      <div class="modal-actions" style="margin-top:18px;">
        <button type="button" class="btn" onclick="closeModal('modalTambahMurid')">Batal</button>
        <button type="submit" class="btn primary">Tambah</button>
      </div>
    </form>
  </div>
</div>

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
render_page('Absensi Murid','kelas',$content);
?>

<script>
// Parent report modal handler
(function(){
  const btn = document.getElementById('btnLaporOrtu');
  if (!btn) return;
  function buildAndOpen(){
    const tb = document.getElementById('monNav');
    const kelasLabel = tb ? (tb.getAttribute('data-kelas-label') || '') : '';
    const y = tb ? parseInt(tb.getAttribute('data-y')||'0',10) : 0;
    const m = tb ? parseInt(tb.getAttribute('data-m')||'1',10) : 1;
    const bulan = new Date(y, m-1, 1).toLocaleString('id-ID',{month:'long', year:'numeric'});
    const sakit = parseInt((document.getElementById('monSakit')||{}).textContent||'0',10);
    const izin  = parseInt((document.getElementById('monIzin')||{}).textContent||'0',10);
    const alfa  = parseInt((document.getElementById('monAlpa')||{}).textContent||'0',10);
    const total = sakit + izin + alfa;
    const namaMurid = (document.querySelector('.stud-name') && document.querySelector('.stud-name').textContent || '').trim();
    const text = 'Permisi Bapak/Ibu Wali '+namaMurid+' '+kelasLabel+'.\n\n'
      + 'Saya sebagai Sekretaris '+kelasLabel+' dari *Aplikasi Monitoring Absensi: Sekaura*, ingin mengabarkan bahwa '+namaMurid+' dalam 1 bulan terakhir tercatat memiliki '+total+' hari ketidakhadiran, dengan rincian:\n'
      + '• '+sakit+' hari Sakit\n'
      + '• '+izin+' hari Izin\n'
      + '• '+alfa+' hari Alfa\n\n'
      + 'Diharapkan Bapak/Ibu senantiasa memberikan tindakan dan arahan lebih lanjut mengenai laporan ini. Terima kasih.';
    const ta = document.getElementById('ortuReportText');
    if (ta) ta.value = text;
    const wa = document.getElementById('btnOpenWA');
    if (wa) wa.href = 'https://wa.me/?text='+encodeURIComponent(text);
    if (typeof openModal === 'function') openModal('modalLaporOrtu');
  }
  btn.addEventListener('click', function(e){ e.preventDefault(); buildAndOpen(); });
  const copyBtn = document.getElementById('btnCopyReport');
  if (copyBtn){
    copyBtn.addEventListener('click', function(){
      const ta = document.getElementById('ortuReportText');
      if (!ta) return;
      try{
        if (navigator.clipboard && navigator.clipboard.writeText){
          navigator.clipboard.writeText(ta.value).then(()=> window.showToast && showToast('Tersalin'));
        } else {
          ta.select(); document.execCommand('copy'); window.showToast && showToast('Tersalin');
        }
      }catch(_){ }
    });
  }
})();
</script>
