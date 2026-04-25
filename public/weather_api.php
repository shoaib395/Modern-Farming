<?php
require_once __DIR__ . '/../config/init.php';

header('Content-Type: application/json; charset=utf-8');

$lat = isset($_GET['lat']) ? (float) $_GET['lat'] : null;
$lon = isset($_GET['lon']) ? (float) $_GET['lon'] : null;
$hasCoords = isset($_GET['lat'], $_GET['lon']);

if ($hasCoords) {
    if ($lat < -90 || $lat > 90 || $lon < -180 || $lon > 180) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'Invalid coordinates.']);
        exit;
    }

    $url = 'https://api.openweathermap.org/data/2.5/weather?lat=' . rawurlencode((string) $lat) . '&lon=' . rawurlencode((string) $lon) . '&units=metric&appid=' . OPENWEATHER_API_KEY;
    $querySource = 'coords';
} else {
    $city = trim($_GET['city'] ?? 'Lahore');
    if ($city === '' || strlen($city) > 80) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'error' => 'Invalid city name.']);
        exit;
    }

    $url = 'https://api.openweathermap.org/data/2.5/weather?q=' . rawurlencode($city) . '&units=metric&appid=' . OPENWEATHER_API_KEY;
    $querySource = 'city';
}

$context = stream_context_create([
    'http' => [
        'method' => 'GET',
        'timeout' => 10,
        'ignore_errors' => true,
    ],
]);

$response = @file_get_contents($url, false, $context);
if ($response === false) {
    http_response_code(503);
    echo json_encode(['ok' => false, 'error' => 'Weather service unavailable.']);
    exit;
}

$data = json_decode($response, true);
if (!is_array($data)) {
    http_response_code(502);
    echo json_encode(['ok' => false, 'error' => 'Invalid response from weather service.']);
    exit;
}

$apiCode = (int) ($data['cod'] ?? 500);
if ($apiCode !== 200) {
    $apiMessage = trim((string) ($data['message'] ?? 'Weather service error.'));
    if ($apiCode === 401) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'error' => 'Invalid API key for weather service.']);
        exit;
    }

    if ($apiCode === 404) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => 'City not found.']);
        exit;
    }

    http_response_code(502);
    echo json_encode(['ok' => false, 'error' => $apiMessage]);
    exit;
}

$description = $data['weather'][0]['description'] ?? 'Unknown';
$description = ucfirst((string) $description);

echo json_encode([
    'ok' => true,
    'city' => $data['name'] ?? ($city ?? 'Unknown'),
    'country' => $data['sys']['country'] ?? '',
    'temp' => round((float) ($data['main']['temp'] ?? 0)),
    'feels_like' => round((float) ($data['main']['feels_like'] ?? 0)),
    'humidity' => (int) ($data['main']['humidity'] ?? 0),
    'wind' => (float) ($data['wind']['speed'] ?? 0),
    'description' => $description,
    'icon' => $data['weather'][0]['icon'] ?? '01d',
    'source' => $querySource,
]);
