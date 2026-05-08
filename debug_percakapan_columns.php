<?php
$conn = new mysqli('localhost','root','','absensi');
if ($conn->connect_errno) { echo json_encode(['error'=>$conn->connect_error]); exit; }
$res = $conn->query("SHOW COLUMNS FROM percakapan"); $rows=[]; while($r=$res->fetch_assoc()) $rows[]=$r; header('Content-Type: application/json'); echo json_encode($rows, JSON_PRETTY_PRINT); $conn->close();
?>