<?php
$conn = new mysqli('localhost','root','','absensi');
if ($conn->connect_errno) { echo json_encode(['error'=>$conn->connect_error]); exit; }
$res = $conn->query("SHOW TABLES"); $rows=[]; while($r=$res->fetch_row()) $rows[]=$r[0]; header('Content-Type: application/json'); echo json_encode($rows, JSON_PRETTY_PRINT); $conn->close();
?>