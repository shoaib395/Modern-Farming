<?php

function groq_chat_completion(string $systemPrompt, string $userPrompt, int $maxTokens = 500, float $temperature = 0.4): string
{
    if (!defined('GROQ_API_KEY') || GROQ_API_KEY === '') {
        throw new RuntimeException('Groq API key is missing.');
    }

    $payload = [
        'model' => defined('GROQ_MODEL') && GROQ_MODEL !== '' ? GROQ_MODEL : 'llama-3.1-8b-instant',
        'messages' => [
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => $userPrompt],
        ],
        'temperature' => $temperature,
        'max_tokens' => max(120, $maxTokens),
    ];

    $ch = curl_init('https://api.groq.com/openai/v1/chat/completions');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . GROQ_API_KEY,
            'Content-Type: application/json',
        ],
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_SLASHES),
        CURLOPT_TIMEOUT => 45,
    ]);

    $raw = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($raw === false || $curlError !== '') {
        throw new RuntimeException('Groq request failed: ' . $curlError);
    }

    $response = json_decode($raw, true);
    if (!is_array($response)) {
        throw new RuntimeException('Invalid response from Groq.');
    }

    if ($httpCode < 200 || $httpCode >= 300) {
        $message = $response['error']['message'] ?? 'Groq API error.';
        throw new RuntimeException((string) $message);
    }

    $text = trim((string) ($response['choices'][0]['message']['content'] ?? ''));
    if ($text === '') {
        throw new RuntimeException('No assistant text returned from Groq.');
    }

    return $text;
}

function groq_vision_chat_completion(string $systemPrompt, string $userPrompt, string $imageDataUrl, int $maxTokens = 700, float $temperature = 0.3): string
{
    if (!defined('GROQ_API_KEY') || GROQ_API_KEY === '') {
        throw new RuntimeException('Groq API key is missing.');
    }

    $models = [
        defined('GROQ_VISION_MODEL') && GROQ_VISION_MODEL !== '' ? GROQ_VISION_MODEL : 'meta-llama/llama-4-scout-17b-16e-instruct',
        'meta-llama/llama-4-scout-17b-16e-instruct',
        'meta-llama/llama-4-maverick-17b-128e-instruct',
        'llama-3.2-90b-vision-preview',
        'llama-3.2-11b-vision-preview',
    ];
    $models = array_values(array_unique($models));

    $lastError = 'Groq vision API error.';

    foreach ($models as $model) {
        $payload = [
            'model' => $model,
            'messages' => [
                ['role' => 'system', 'content' => $systemPrompt],
                [
                    'role' => 'user',
                    'content' => [
                        ['type' => 'text', 'text' => $userPrompt],
                        ['type' => 'image_url', 'image_url' => ['url' => $imageDataUrl]],
                    ],
                ],
            ],
            'temperature' => $temperature,
            'max_tokens' => max(200, $maxTokens),
        ];

        $ch = curl_init('https://api.groq.com/openai/v1/chat/completions');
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

        $response = json_decode($raw, true);
        if (!is_array($response)) {
            $lastError = 'Invalid response from Groq.';
            continue;
        }

        if ($httpCode < 200 || $httpCode >= 300) {
            $message = (string) ($response['error']['message'] ?? 'Groq API error.');
            $lastError = $message;

            $normalized = strtolower($message);
            $isModelIssue = str_contains($normalized, 'model')
                && (str_contains($normalized, 'not found')
                    || str_contains($normalized, 'decommissioned')
                    || str_contains($normalized, 'not support')
                    || str_contains($normalized, 'unavailable'));

            if ($isModelIssue) {
                continue;
            }

            throw new RuntimeException($message);
        }

        $text = trim((string) ($response['choices'][0]['message']['content'] ?? ''));
        if ($text === '') {
            $lastError = 'No assistant text returned from Groq.';
            continue;
        }

        return $text;
    }

    throw new RuntimeException($lastError);
}
