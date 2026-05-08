<?php
$c=new mysqli('localhost','root','','absensi');
$contact_id='walikelas-1';
$login_role_id='sekretaris-1';
$qFallback = "SELECT konten, waktu_kirim FROM pesan WHERE (id_pengirim = ? AND id_penerima = ?) OR (id_pengirim = ? AND id_penerima = ?) ORDER BY waktu_kirim DESC LIMIT 1";
$sf = $c->prepare($qFallback);
if (!$sf) { echo "prepare failed: " . $c->error . "\n"; exit; }
$sf->bind_param('ssss', $contact_id, $login_role_id, $login_role_id, $contact_id);
$sf->execute();
$rf = $sf->get_result();
$row = $rf->fetch_assoc();
var_export($row);
$sf->close();
$c->close();
?>