<?php
// Send test message to api_kirim.php and show raw response
$url = 'http://localhost/absensi/api_kirim.php?login_role=sekretaris&login_id=1';
$data = ['receiver_role_id' => 'walikelas-1', 'content' => 'test-from-script', 'login_role_id' => 'sekretaris-1'];
$options = [
    'http' => [
        'header'  => "Content-type: application/json\r\n",
        'method'  => 'POST',
        'content' => json_encode($data),
        'ignore_errors' => true
    ]
];
$context  = stream_context_create($options);
$result = file_get_contents($url, false, $context);
echo "RAW RESPONSE:\n";
echo $result;

if (!empty($http_response_header)) {
    echo "\n\nHEADERS:\n";
    echo implode("\n", $http_response_header);
}

?>