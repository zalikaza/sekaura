<?php
$conn = new mysqli('localhost', 'root', '', 'absensi');
$login_id = 1;

// Test walikelas query
$query = "SELECT DISTINCT w.id_walikelas, w.nama_walikelas FROM user_kelas uk JOIN kelas k ON k.id_kelas = uk.id_kelas JOIN walikelas w ON w.id_kelas = k.id_kelas WHERE uk.id_user = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param('i', $login_id);
$stmt->execute();
$res = $stmt->get_result();
echo "Walikelas for user_id=1:\n";
echo json_encode($res->fetch_all(MYSQLI_ASSOC), JSON_PRETTY_PRINT) . "\n\n";

// Test piket query
$query2 = "SELECT DISTINCT id_piket, username FROM piket";
$stmt2 = $conn->prepare($query2);
$stmt2->execute();
$res2 = $stmt2->get_result();
echo "Piket:\n";
echo json_encode($res2->fetch_all(MYSQLI_ASSOC), JSON_PRETTY_PRINT) . "\n";
?>
