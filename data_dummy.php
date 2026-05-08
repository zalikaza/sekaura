<?php
// data_dummy.php — Dummy data and small helpers for Sekretaris dashboard (session-based)
// This file initializes $_SESSION data only once and exposes helper functions.

if (session_status() === PHP_SESSION_NONE) { session_start(); }
// Dev helper: force reset session data with ?reset=1
if (isset($_GET['reset']) && $_GET['reset'] === '1'){
  session_unset();
  session_destroy();
  session_start();
}
function murid_attendance_percentage($murid_id, $rangeDays=30){
  $start = date('Y-m-d', strtotime('-'.($rangeDays-1).' day'));
  $dates = [];
  for ($i=0; $i<$rangeDays; $i++) { $dates[] = date('Y-m-d', strtotime($start." +{$i} day")); }
  $total=0; $hadir=0;
  foreach ($dates as $tgl){
    $a = get_absen($murid_id, $tgl);
    if ($a){ $total++; if ($a['status_absen']==='Hadir') $hadir++; }
  }
  return $total>0 ? round($hadir/$total*100) : 0;
}
date_default_timezone_set('Asia/Jakarta');

if (empty($_SESSION['initialized'])) {
  $_SESSION['initialized'] = true;

  // Kelas
  $_SESSION['kelas'] = [
    ['id'=>1,'nama_kelas'=>'XI RPL','wali_kelas'=>'Bu Rina','jumlah_murid'=>25,'status'=>'Aktif'],
    ['id'=>2,'nama_kelas'=>'X IPA 2','wali_kelas'=>'Pak Dedi','jumlah_murid'=>10,'status'=>'Aktif'],
    ['id'=>3,'nama_kelas'=>'XI IPS 1','wali_kelas'=>'Bu Maya','jumlah_murid'=>10,'status'=>'Aktif'],
    ['id'=>4,'nama_kelas'=>'XII RPL','wali_kelas'=>'Pak Andri','jumlah_murid'=>10,'status'=>'Aktif'],
  ];

  // Murid: 25 nama untuk kelas id=1 (XI RPL) sesuai urutan yang diberikan, kelas lain 10 murid dummy
  $murid = [];
  $id=1; $nis=1001;
  $namesXiRpl = [
    'Aditya Firdaus Ferdiansyah',
    'Afdal Prama Rahmansyah',
    'Al Fayyadh Dhiaurrahman',
    'Azka Durrul Khisan',
    'Bintang Callista Virjianto',
    'Chico Fauza Dwinirwana',
    'Dani Ello Alhaddi',
    'Dayat Ramadhan',
    'Erika Esa Anjani',
    'Fadhil Illyas Pratama',
    'Fadlan Putra Nugraha',
    'Fadli Ilhami',
    'Febrian Faturahman',
    'Iqbal Febrian Herwansyah',
    'Khaira Zalika Anandhita',
    'Muhammad Veno Raifansyah',
    'Muhammad Wildan Faturrochman',
    'Muhammad Yunus Al Taufiqurrahman',
    'Riza Safara',
    'Rolan Mutolib',
    'Ryanie Fhie Sheza',
    'Tauhidan Kholis Billah',
    'Tery Nijar',
    'Tiara Anisa Larasati',
    'Sulthan Raffael Arkan',
  ];
  foreach ($namesXiRpl as $nm){
    $murid[] = [
      'id'=>$id++,
      'nama'=>$nm,
      'nis'=>(string)$nis++,
      'kelas_id'=>1,
      'status'=>'Aktif'
    ];
  }
  foreach ($_SESSION['kelas'] as $k) {
    if ((int)$k['id']===1) continue;
    for ($i=1; $i<=10; $i++) {
      $murid[] = [
        'id'=>$id++,
        'nama'=>sprintf('Murid %s - %02d', $k['nama_kelas'], $i),
        'nis'=>(string)$nis++,
        'kelas_id'=>$k['id'],
        'status'=>'Aktif'
      ];
    }
  }
  $_SESSION['murid'] = $murid;
  if (!isset($_SESSION['murid_meta'])) $_SESSION['murid_meta'] = [];

  // Absensi: 30 hari ke belakang, dengan bias kehadiran beragam (>= ~80%)
  $absensi = [];
  $others = ['Izin','Sakit','Alpa'];
  foreach ($murid as $m) {
    $biasSet = [1.00, 0.95, 0.90, 0.85, 0.80];
    $bias = $biasSet[($m['id']-1) % count($biasSet)];
    for ($d=0; $d<30; $d++) {
      $tgl = date('Y-m-d', strtotime("-{$d} day"));
      $key = $m['id'].'|'.$tgl;
      $isHadir = (mt_rand() / mt_getrandmax()) < $bias;
      $status = $isHadir ? 'Hadir' : $others[array_rand($others)];
      $absensi[$key] = [
        'id'=>uniqid('ab_'),
        'murid_id'=>$m['id'],
        'tanggal'=>$tgl,
        'status_absen'=>$status,
        'keterangan'=>''
      ];
    }
  }
  $_SESSION['absensi'] = $absensi;

  // Kegiatan (calendar events)
  $_SESSION['kegiatan'] = [
    ['id'=>1,'judul'=>'Rapat OSIS','tanggal_mulai'=>date('Y-m-d', strtotime('+2 day')),'tanggal_selesai'=>date('Y-m-d', strtotime('+2 day')),'kelas_id'=>null,'tipe'=>'Rapat'],
    ['id'=>2,'judul'=>'Class Meeting','tanggal_mulai'=>date('Y-m-d', strtotime('+7 day')),'tanggal_selesai'=>date('Y-m-d', strtotime('+8 day')),'kelas_id'=>null,'tipe'=>'Kegiatan'],
    ['id'=>3,'judul'=>'Praktikum RPL','tanggal_mulai'=>date('Y-m-d', strtotime('+4 day')),'tanggal_selesai'=>date('Y-m-d', strtotime('+4 day')),'kelas_id'=>4,'tipe'=>'Praktikum'],
  ];

  // Chat dummy
  $_SESSION['chat_contacts'] = [
    ['id'=>'walikelas','nama'=>'Wali Kelas','badge'=>'+3','telp'=>'+6281212345678','pp'=>'pp/ppwalikelas.png'],
    ['id'=>'gurupiket','nama'=>'Guru Piket','badge'=>'+1','telp'=>'+6281398765432','pp'=>'pp/ppgurupiket.png'],
    ['id'=>'sekretaris','nama'=>'Grup Sekretaris','badge'=>'+5','telp'=>'+6285276543210','pp'=>''],
  ];
  $_SESSION['chat_threads'] = [
    'walikelas' => [
      ['from'=>'Wali Kelas','text'=>'Besok ada rapat jam 10 ya.','time'=>'09:12'],
      ['from'=>'Saya','text'=>'Siap, Bu.','time'=>'09:13'],
    ],
    'gurupiket' => [
      ['from'=>'Guru Piket','text'=>'Mohon kirim rekap absen hari ini.','time'=>'12:22'],
      ['from'=>'Saya','text'=>'On progress, Pak.','time'=>'12:24'],
    ],
    'sekretaris' => [
      ['from'=>'Dina','text'=>'Template laporan sudah di folder.','time'=>'08:01'],
      ['from'=>'Saya','text'=>'Makasih!','time'=>'08:05'],
    ],
  ];
  // Anggota grup untuk panel sisi chat
  $_SESSION['chat_group_members'] = [
    'sekretaris' => [
      ['nama'=>'Dina','role'=>'Sekretaris','pp'=>'','telp'=>'+6281211122233'],
      ['nama'=>'Rudi','role'=>'Bendahara','pp'=>'','telp'=>'+6281388899977'],
      ['nama'=>'Sinta','role'=>'Wakil','pp'=>'','telp'=>''],
      ['nama'=>'Andi','role'=>'Anggota','pp'=>'','telp'=>''],
    ]
  ];
}

// Ensure group members array exists for older sessions
if (!isset($_SESSION['chat_group_members'])) {
  $_SESSION['chat_group_members'] = [
    'sekretaris' => [
      ['nama'=>'Dina','role'=>'Sekretaris','pp'=>'','telp'=>'+6281211122233'],
      ['nama'=>'Rudi','role'=>'Bendahara','pp'=>'','telp'=>'+6281388899977'],
      ['nama'=>'Sinta','role'=>'Wakil','pp'=>'','telp'=>''],
      ['nama'=>'Andi','role'=>'Anggota','pp'=>'','telp'=>''],
    ]
  ];
}

// ===== Helpers =====
function get_kelas() { return $_SESSION['kelas']; }
function get_murid_by_kelas($kelas_id) {
  return array_values(array_filter($_SESSION['murid'], function($m) use ($kelas_id){ return (int)$m['kelas_id'] === (int)$kelas_id; }));
}
function get_murid($id) {
  foreach ($_SESSION['murid'] as $m) if ((int)$m['id']===(int)$id) return $m; return null;
}
function get_murid_meta($id){
  $d = $_SESSION['murid_meta'][$id] ?? [];
  return [
    'telp'=>$d['telp'] ?? '',
    'alamat'=>$d['alamat'] ?? '',
    'pp'=>$d['pp'] ?? ''
  ];
}
function set_murid_meta($id, $meta){
  if (!isset($_SESSION['murid_meta'])) $_SESSION['murid_meta'] = [];
  $old = $_SESSION['murid_meta'][$id] ?? [];
  $_SESSION['murid_meta'][$id] = array_merge($old, array_filter([
    'telp'=>$meta['telp'] ?? null,
    'alamat'=>$meta['alamat'] ?? null,
    'pp'=>$meta['pp'] ?? null,
  ], function($v){ return $v!==null; }));
}
function set_absen($murid_id, $tanggal, $status, $ket='', $lampiran='') {
  $key = $murid_id.'|'.$tanggal; 
  $_SESSION['absensi'][$key] = [
    'id'=>$_SESSION['absensi'][$key]['id'] ?? uniqid('ab_'),
    'murid_id'=>(int)$murid_id,
    'tanggal'=>$tanggal,
    'status_absen'=>$status,
    'keterangan'=>$ket,
    'lampiran'=>$lampiran
  ];
}
function get_absen($murid_id, $tanggal) {
  $key = $murid_id.'|'.$tanggal; 
  return $_SESSION['absensi'][$key] ?? null;
}
function del_absen($murid_id, $tanggal){
  $key = $murid_id.'|'.$tanggal;
  if (isset($_SESSION['absensi'][$key])) unset($_SESSION['absensi'][$key]);
}
function kelas_attendance_percentage($kelas_id, $rangeDays=7) {
  $murid = get_murid_by_kelas($kelas_id);
  if (!$murid) return 0;
  $start = date('Y-m-d', strtotime('-'.($rangeDays-1).' day'));
  $dates = [];
  for ($i=0; $i<$rangeDays; $i++) { $dates[] = date('Y-m-d', strtotime($start." +{$i} day")); }
  $total=0; $hadir=0;
  foreach ($murid as $m) {
    foreach ($dates as $tgl) {
      $a = get_absen($m['id'],$tgl);
      if ($a) { $total++; if ($a['status_absen']==='Hadir') $hadir++; }
    }
  }
  return $total>0 ? round($hadir/$total*100) : 0;
}
function kelas_status_breakdown_percentages($kelas_id, $rangeDays=7){
  $murid = get_murid_by_kelas($kelas_id);
  $result = ['Hadir'=>0,'Sakit'=>0,'Izin'=>0,'Alfa'=>0];
  if (!$murid) return $result;
  $start = date('Y-m-d', strtotime('-'.($rangeDays-1).' day'));
  $dates = [];
  for ($i=0; $i<$rangeDays; $i++) { $dates[] = date('Y-m-d', strtotime($start." +{$i} day")); }
  $total=0;
  foreach ($murid as $m){
    foreach ($dates as $tgl){
      $a = get_absen($m['id'],$tgl);
      if ($a){
        $s = $a['status_absen'];
        if (isset($result[$s])) $result[$s]++;
        $total++;
      }
    }
  }
  if ($total>0){
    foreach ($result as $k=>$v){ $result[$k] = round($v/$total*100); }
  }
  return $result;
}
function total_murid() { return count($_SESSION['murid']); }
function total_kelas() { return count($_SESSION['kelas']); }
function hadir_hari_ini() {
  $today=date('Y-m-d'); $c=0;
  foreach ($_SESSION['absensi'] as $a) if ($a['tanggal']===$today && $a['status_absen']==='Hadir') $c++;
  return $c;
}
function add_kelas($nama, $wali) {
  $nextId = max(array_column($_SESSION['kelas'],'id')) + 1;
  $_SESSION['kelas'][] = ['id'=>$nextId,'nama_kelas'=>$nama,'wali_kelas'=>$wali,'jumlah_murid'=>0,'status'=>'Aktif'];
}
function add_kegiatan($judul,$tgl,$kelas_id=null,$tipe='Kegiatan'){
  $nextId = (count($_SESSION['kegiatan'])? max(array_column($_SESSION['kegiatan'],'id')):0) + 1;
  $_SESSION['kegiatan'][] = ['id'=>$nextId,'judul'=>$judul,'tanggal_mulai'=>$tgl,'tanggal_selesai'=>$tgl,'kelas_id'=>$kelas_id,'tipe'=>$tipe];
}
function month_days($y,$m){ return cal_days_in_month(CAL_GREGORIAN,$m,$y); }
?>
