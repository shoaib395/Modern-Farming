<?php

function google_oauth_client_id(): string
{
    $env = getenv('GOOGLE_CLIENT_ID');
    if ($env !== false && $env !== '') {
        return $env;
    }

    return GOOGLE_CLIENT_ID;
}

function google_oauth_client_secret(): string
{
    $env = getenv('GOOGLE_CLIENT_SECRET');
    if ($env !== false && $env !== '') {
        return $env;
    }

    return GOOGLE_CLIENT_SECRET;
}

function google_oauth_configured(): bool
{
    return google_oauth_client_id() !== '' && google_oauth_client_secret() !== '';
}

function google_oauth_redirect_uri(): string
{
    $configuredUri = getenv('GOOGLE_REDIRECT_URI');
    if ($configuredUri !== false && $configuredUri !== '') {
        return $configuredUri;
    }

    $isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? '') === '443');
    $scheme = $isSecure ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

    return $scheme . '://' . $host . BASE_URL . '/google-callback.php';
}

function google_oauth_request(string $url, string $method = 'GET', array $headers = [], ?array $body = null): array
{
    if (!function_exists('curl_init')) {
        return ['ok' => false, 'status' => 0, 'body' => null, 'error' => 'cURL extension is required for Google login.'];
    }

    $curl = curl_init();
    $options = [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_CUSTOMREQUEST => strtoupper($method),
        CURLOPT_HTTPHEADER => $headers,
    ];

    if ($body !== null) {
        $options[CURLOPT_POSTFIELDS] = http_build_query($body, '', '&', PHP_QUERY_RFC3986);
    }

    curl_setopt_array($curl, $options);
    $raw = curl_exec($curl);
    $error = curl_error($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    curl_close($curl);

    if ($raw === false) {
        return ['ok' => false, 'status' => $status, 'body' => null, 'error' => $error ?: 'Google login request failed.'];
    }

    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        $decoded = null;
    }

    return [
        'ok' => $status >= 200 && $status < 300,
        'status' => $status,
        'body' => $decoded,
        'raw' => $raw,
        'error' => $error ?: null,
    ];
}

function google_oauth_authorize_url(string $state): string
{
    $params = [
        'client_id' => google_oauth_client_id(),
        'redirect_uri' => google_oauth_redirect_uri(),
        'response_type' => 'code',
        'scope' => 'openid email profile',
        'access_type' => 'offline',
        'prompt' => 'select_account',
        'state' => $state,
        'include_granted_scopes' => 'true',
    ];

    return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
}

function google_oauth_exchange_code(string $code): array
{
    return google_oauth_request('https://oauth2.googleapis.com/token', 'POST', ['Content-Type: application/x-www-form-urlencoded'], [
        'code' => $code,
        'client_id' => google_oauth_client_id(),
        'client_secret' => google_oauth_client_secret(),
        'redirect_uri' => google_oauth_redirect_uri(),
        'grant_type' => 'authorization_code',
    ]);
}

function google_oauth_fetch_profile(string $accessToken): array
{
    return google_oauth_request('https://openidconnect.googleapis.com/v1/userinfo', 'GET', [
        'Authorization: Bearer ' . $accessToken,
        'Accept: application/json',
    ]);
}

function google_oauth_fetch_user(Database $db, int $userId): array
{
    $user = $db->query('SELECT userId, name, email, phone, role, google_id FROM users WHERE userId = ? LIMIT 1', [$userId])->fetch();

    if (!$user) {
        throw new RuntimeException('Unable to load the Google account.');
    }

    return $user;
}

    function google_oauth_sync_user(Database $db, array $profile): array
{
    $googleId = trim((string) ($profile['google_id'] ?? ''));
    $email = trim((string) ($profile['email'] ?? ''));
    $name = trim((string) ($profile['name'] ?? ''));

    if ($googleId === '' || $email === '') {
        throw new RuntimeException('Google account is missing the required profile data.');
    }

    $db->beginTransaction();

    try {
        $user = $db->query('SELECT userId, name, email, phone, role, google_id FROM users WHERE google_id = ? LIMIT 1', [$googleId])->fetch();

        if ($user) {
            $db->query('UPDATE users SET name = ?, email = ? WHERE userId = ?', [$name !== '' ? $name : $user['name'], $email, $user['userId']]);
            $db->commit();

            return google_oauth_fetch_user($db, (int) $user['userId']);
        }

        $user = $db->query('SELECT userId, name, email, phone, role, google_id FROM users WHERE email = ? LIMIT 1', [$email])->fetch();

        if ($user) {
            $db->query('UPDATE users SET google_id = ?, name = ?, email = ? WHERE userId = ?', [$googleId, $name !== '' ? $name : $user['name'], $email, $user['userId']]);
            $db->commit();

            return google_oauth_fetch_user($db, (int) $user['userId']);
        }

        $randomPassword = password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT);
        $db->query('INSERT INTO users (name, email, password, phone, role, google_id) VALUES (?, ?, ?, ?, ?, ?)', [
            $name !== '' ? $name : 'Google User',
            $email,
            $randomPassword,
            null,
            'buyer',
            $googleId,
        ]);

        $userId = (int) $db->lastInsertId();
        $db->commit();

        return google_oauth_fetch_user($db, $userId);
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }

        throw $e;
    }
}

function ensure_google_oauth_schema(Database $db): void
{
    $columnStmt = $db->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'google_id'");
    if ((int) $columnStmt->fetchColumn() === 0) {
        $db->execute("ALTER TABLE users ADD COLUMN google_id VARCHAR(191) NULL AFTER email");
    }

    $indexStmt = $db->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND INDEX_NAME = 'uniq_users_google_id'");
    if ((int) $indexStmt->fetchColumn() === 0) {
        $db->execute("ALTER TABLE users ADD UNIQUE INDEX uniq_users_google_id (google_id)");
    }
}