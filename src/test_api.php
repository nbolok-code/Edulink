<?php
$api_url = 'https://medical-waste-classifier.onrender.com/api/health';

$ch = curl_init();
curl_setopt_array($ch, [
    CURLOPT_URL => $api_url,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 10,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false
]);

$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

echo "HTTP Code: $http_code\n";
echo "Error: $error\n";
echo "Response: $response\n";

if ($http_code === 200) {
    $data = json_decode($response, true);
    echo "\nDecoded response:\n";
    print_r($data);
}
?>