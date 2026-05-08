<?php
// debug_pesan.php - list last pesan rows for debugging
@error_reporting(E_ALL);
@ini_set('display_errors',1);
$conn = new mysqli('localhost','root','','absensi');
if ($conn->connect_errno) {
    echo json_encode(['error'=>'db','msg'=>$conn->connect_error]);
    exit;
}
$res = $conn->query("SELECT * FROM pesan ORDER BY waktu_kirim DESC LIMIT 50");
$rows = [];
while ($r = $res->fetch_assoc()) {
    $rows[] = $r;
}
header('Content-Type: application/json');
echo json_encode(['count'=>count($rows),'rows'=>$rows], JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
$conn->close();
?>