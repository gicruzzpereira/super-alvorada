<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
$cep = $_GET['cep'] ?? '';
if (!is_string($cep) || !preg_match('/^\d{8}$/D', $cep)) {
    http_response_code(400);
    echo '{"error":"invalid_cep"}';
    exit;
}

$url = 'https://viacep.com.br/ws/'.$cep.'/json/';
if (function_exists('curl_init')) {
    $request = curl_init($url);
    curl_setopt_array($request, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 5,
    ]);
    $body = curl_exec($request);
} else {
    $context = stream_context_create(['http' => ['timeout' => 5]]);
    $body = @file_get_contents($url, false, $context);
}

$address = is_string($body) ? json_decode($body, true) : null;
if (!empty($address['erro'])) {
    http_response_code(404);
    echo '{"error":"cep_not_found"}';
} elseif (empty($address['localidade']) || empty($address['uf'])) {
    http_response_code(502);
    echo '{"error":"lookup_unavailable"}';
} else {
    echo json_encode([
        'street' => $address['logradouro'] ?? '',
        'district' => $address['bairro'] ?? '',
        'city' => $address['localidade'],
        'state' => $address['uf'],
    ], JSON_UNESCAPED_UNICODE);
}
