<?php
@error_reporting(E_ALL); ini_set('display_errors',1);
$conn = new mysqli('localhost','root','','absensi');
if ($conn->connect_errno) { echo json_encode(['error'=>$conn->connect_error]); exit; }
$res = $conn->query("SELECT * FROM percakapan ORDER BY waktu_update DESC LIMIT 50");
$rows = [];
if ($res === false) {
	header('Content-Type: application/json');
	echo json_encode(['error' => $conn->error], JSON_PRETTY_PRINT);
	$conn->close();
	exit;
}
while($r = $res->fetch_assoc()) $rows[] = $r;
header('Content-Type: application/json'); echo json_encode(['count'=>count($rows),'rows'=>$rows], JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
$conn->close();
?>