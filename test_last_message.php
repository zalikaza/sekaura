<?php
$c=new mysqli('localhost','root','','absensi');
$q="SELECT konten,waktu_kirim,id_pengirim,id_penerima FROM pesan WHERE (id_pengirim='walikelas-1' AND id_penerima='sekretaris-1') OR (id_pengirim='sekretaris-1' AND id_penerima='walikelas-1') ORDER BY waktu_kirim DESC LIMIT 1";
$r=$c->query($q);
if (!$r) { echo json_encode(['error'=>$c->error]); $c->close(); exit; }
$row = $r->fetch_assoc();
header('Content-Type: application/json'); echo json_encode($row, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
$c->close();
?>