<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();

header('Content-Type: application/json');

if (!defined('GROQ_API_KEY') || GROQ_API_KEY === '') {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Groq API key is missing']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Only POST is allowed']);
    exit;
}

if (!isset($_FILES['image']) || !is_uploaded_file($_FILES['image']['tmp_name'])) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Missing image file']);
    exit;
}

$allowed = ['image/jpeg', 'image/png', 'image/webp'];
$mime = mime_content_type($_FILES['image']['tmp_name']);
if (!in_array($mime, $allowed, true)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Only JPG/PNG/WEBP images are allowed']);
    exit;
}

$maxBytes = 5 * 1024 * 1024;
if ((int) $_FILES['image']['size'] > $maxBytes) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Image exceeds 5MB']);
    exit;
}

$uploadDir = __DIR__ . '/uploads/model_inputs';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

$ext = $mime === 'image/png' ? 'png' : ($mime === 'image/webp' ? 'webp' : 'jpg');
$filename = 'field_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
$targetPath = $uploadDir . '/' . $filename;

if (!move_uploaded_file($_FILES['image']['tmp_name'], $targetPath)) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Failed to save upload']);
    exit;
}

$binary = file_get_contents($targetPath);
if ($binary === false) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Unable to read uploaded image']);
    exit;
}

$dataUrl = 'data:' . $mime . ';base64,' . base64_encode($binary);

$models = [
    defined('GROQ_VISION_MODEL') && GROQ_VISION_MODEL !== '' ? GROQ_VISION_MODEL : 'meta-llama/llama-4-scout-17b-16e-instruct',
    'meta-llama/llama-4-scout-17b-16e-instruct',
    'meta-llama/llama-4-maverick-17b-128e-instruct',
    'llama-3.2-90b-vision-preview',
    'llama-3.2-11b-vision-preview',
];
$models = array_values(array_unique($models));

$response = null;
$lastError = 'Groq API error';

foreach ($models as $modelName) {
    $payload = [
        'model' => $modelName,
        'messages' => [
            [
                'role' => 'system',
                'content' => 'You are an agronomy assistant. Return strict JSON with keys: condition, observations, recommendation, confidence. confidence must be low, medium, or high.',
            ],
            [
                'role' => 'user',
                'content' => [
                    [
                        'type' => 'text',
                        'text' => 'Analyze this crop field image and return only JSON.',
                    ],
                    [
                        'type' => 'image_url',
                        'image_url' => [
                            'url' => $dataUrl,
                        ],
                    ],
                ],
            ],
        ],
        'temperature' => 0.2,
        'max_tokens' => 500,
    ];

    $url = 'https://api.groq.com/openai/v1/chat/completions';
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . GROQ_API_KEY,
            'Content-Type: application/json',
        ],
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_SLASHES),
        CURLOPT_TIMEOUT => 60,
    ]);

    $raw = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($raw === false || $curlError !== '') {
        $lastError = 'Groq request failed: ' . $curlError;
        continue;
    }

    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        $lastError = 'Invalid Groq response';
        continue;
    }

    if ($httpCode >= 200 && $httpCode < 300) {
        $response = $decoded;
        break;
    }

    $message = (string) ($decoded['error']['message'] ?? 'Groq API error');
    $lastError = $message;
    $normalized = strtolower($message);
    $isModelIssue = str_contains($normalized, 'model')
        && (str_contains($normalized, 'not found')
            || str_contains($normalized, 'decommissioned')
            || str_contains($normalized, 'not support')
            || str_contains($normalized, 'unavailable'));

    if (!$isModelIssue) {
        http_response_code(502);
        echo json_encode(['ok' => false, 'error' => $message]);
        exit;
    }
}

if (!is_array($response)) {
    http_response_code(502);
    echo json_encode(['ok' => false, 'error' => $lastError]);
    exit;
}

$text = trim((string) ($response['choices'][0]['message']['content'] ?? ''));

if ($text === '') {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'No analysis text received from Groq']);
    exit;
}

$jsonText = $text;
if (preg_match('/\{.*\}/s', $text, $m)) {
    $jsonText = $m[0];
}

$parsed = json_decode($jsonText, true);
if (!is_array($parsed)) {
    $parsed = [
        'condition' => 'Needs review',
        'observations' => $text,
        'recommendation' => 'Please review manually.',
        'confidence' => 'medium',
    ];
}

echo json_encode([
    'ok' => true,
    'result' => [
        'condition' => (string) ($parsed['condition'] ?? 'Needs review'),
        'observations' => (string) ($parsed['observations'] ?? 'No observations provided.'),
        'recommendation' => (string) ($parsed['recommendation'] ?? 'No recommendation provided.'),
        'confidence' => strtolower((string) ($parsed['confidence'] ?? 'medium')),
        'imagePath' => 'uploads/model_inputs/' . $filename,
    ],
]);
