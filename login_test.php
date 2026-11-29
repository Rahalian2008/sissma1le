<?php
$ch = curl_init();
$cookieFile = __DIR__ . '/erapor_cookie.txt';
if (file_exists($cookieFile)) {
    unlink($cookieFile);
}

// 1. Get Login Page
curl_setopt_array($ch, [
    CURLOPT_URL => 'http://localhost:8239/login',
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_COOKIEJAR => $cookieFile,
    CURLOPT_COOKIEFILE => $cookieFile,
]);
$loginHtml = curl_exec($ch);

// 2. Submit Login
// Based on script in login page:
// username: 'administrator'
// pass: 'administrator1'
// semester: '20252' (or '20251')
// sekolahid: 'd0ef0229-023a-4405-ad5d-8f82ae28426a'
// nm_sek: 'SMAN 1 LENGKONG'
// password: hex_sha512('administrator1')
$passHash = hash('sha512', 'administrator1');

$postData = [
    'username' => 'administrator',
    'pass' => 'administrator1',
    'semester' => '20252',
    'sekolahid' => 'd0ef0229-023a-4405-ad5d-8f82ae28426a',
    'nm_sek' => 'SMAN 1 LENGKONG',
    'password' => $passHash,
];

curl_setopt_array($ch, [
    CURLOPT_URL => 'http://localhost:8239/login/cekuser',
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query($postData),
    CURLOPT_HTTPHEADER => [
        'X-Requested-With: XMLHttpRequest',
        'Referer: http://localhost:8239/login',
    ],
]);
$response = curl_exec($ch);
echo "LOGIN RESPONSE:\n" . $response . "\n";

// 3. If success, get dashboard
curl_setopt_array($ch, [
    CURLOPT_URL => 'http://localhost:8239/dashboard',
    CURLOPT_POST => false,
    CURLOPT_HTTPGET => true,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_HTTPHEADER => [],
]);
$dashboardHtml = curl_exec($ch);
file_put_contents(__DIR__ . '/dashboard_erapor.html', $dashboardHtml);
echo "DASHBOARD LENGTH: " . strlen($dashboardHtml) . "\n";
curl_close($ch);
