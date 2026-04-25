<?php
require_once __DIR__ . '/../../config/init.php';
require_once __DIR__ . '/../../includes/ai_helper.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Only POST is allowed']);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode((string) $raw, true);
if (!is_array($data)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid JSON payload']);
    exit;
}

$message = trim((string) ($data['message'] ?? ''));
if (mb_strlen($message) < 2) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Message must be at least 2 characters']);
    exit;
}

if (mb_strlen($message) > 1200) {
    $message = mb_substr($message, 0, 1200);
}

$imagePath = trim((string) ($data['imagePath'] ?? ''));

$systemPrompt = 'You are the ModernFarming AI assistant. Help with farming guidance, crop care, marketplace navigation, and website usage. Keep replies practical, short, and structured with short paragraphs. If unsure, clearly say what additional details are needed.';

try {
    if ($imagePath !== '') {
        $relative = ltrim(str_replace('\\', '/', $imagePath), '/');
        if (str_contains($relative, '..') || !str_starts_with($relative, 'uploads/')) {
            throw new RuntimeException('Invalid image path.');
        }

        $publicRoot = realpath(__DIR__ . '/..');
        if ($publicRoot === false) {
            throw new RuntimeException('Unable to resolve public directory.');
        }

        $absolute = realpath($publicRoot . '/' . $relative);
        if ($absolute === false || !is_file($absolute)) {
            throw new RuntimeException('Selected image was not found.');
        }

        $uploadsRoot = realpath($publicRoot . '/uploads');
        if ($uploadsRoot === false || !str_starts_with($absolute, $uploadsRoot)) {
            throw new RuntimeException('Invalid uploaded image location.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($absolute);
        if (!str_starts_with($mime, 'image/')) {
            throw new RuntimeException('Selected file is not a valid image.');
        }

        $binary = file_get_contents($absolute);
        if ($binary === false) {
            throw new RuntimeException('Unable to read selected image.');
        }

        $visionPrompt = 'Answer the farmer question about this field image: ' . $message;
        $imageDataUrl = 'data:' . $mime . ';base64,' . base64_encode($binary);
        $reply = groq_vision_chat_completion($systemPrompt, $visionPrompt, $imageDataUrl, 700, 0.3);
        echo json_encode(['ok' => true, 'reply' => $reply, 'usedImage' => true]);
        exit;
    }

    $reply = groq_chat_completion($systemPrompt, $message, 550, 0.35);
    echo json_encode(['ok' => true, 'reply' => $reply, 'usedImage' => false]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
