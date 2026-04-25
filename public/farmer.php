<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['farmer']);

function call_groq_field_analysis(string $absoluteImagePath, string $mimeType): array
{
    if (!defined('GROQ_API_KEY') || GROQ_API_KEY === '') {
        throw new RuntimeException('Groq API key is missing.');
    }

    $binary = file_get_contents($absoluteImagePath);
    if ($binary === false) {
        throw new RuntimeException('Unable to read uploaded image.');
    }

    $base64 = base64_encode($binary);

    $dataUrl = 'data:' . $mimeType . ';base64,' . $base64;

    $models = [
        defined('GROQ_VISION_MODEL') && GROQ_VISION_MODEL !== '' ? GROQ_VISION_MODEL : 'meta-llama/llama-4-scout-17b-16e-instruct',
        'meta-llama/llama-4-scout-17b-16e-instruct',
        'meta-llama/llama-4-maverick-17b-128e-instruct',
        'llama-3.2-90b-vision-preview',
        'llama-3.2-11b-vision-preview',
    ];
    $models = array_values(array_unique($models));

    $response = null;
    $lastError = 'Groq API error.';

    foreach ($models as $modelName) {
        $payload = [
            'model' => $modelName,
            'messages' => [
                [
                    'role' => 'system',
                    'content' => 'You are an agronomy assistant. Always return strict JSON with keys: condition, observations, recommendation, confidence. Keep each value concise and practical for farmers. confidence must be one of: low, medium, high.',
                ],
                [
                    'role' => 'user',
                    'content' => [
                        [
                            'type' => 'text',
                            'text' => 'Analyze this field image for crop/field condition. Return only JSON.',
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
            $lastError = 'Invalid response from Groq.';
            continue;
        }

        if ($httpCode >= 200 && $httpCode < 300) {
            $response = $decoded;
            break;
        }

        $message = (string) ($decoded['error']['message'] ?? 'Groq API error.');
        $lastError = $message;
        $normalized = strtolower($message);
        $isModelIssue = str_contains($normalized, 'model')
            && (str_contains($normalized, 'not found')
                || str_contains($normalized, 'decommissioned')
                || str_contains($normalized, 'not support')
                || str_contains($normalized, 'unavailable'));

        if (!$isModelIssue) {
            throw new RuntimeException($message);
        }
    }

    if (!is_array($response)) {
        throw new RuntimeException($lastError);
    }

    $text = trim((string) ($response['choices'][0]['message']['content'] ?? ''));

    if ($text === '') {
        throw new RuntimeException('No analysis text received from Groq.');
    }

    $jsonText = $text;
    if (preg_match('/\{.*\}/s', $text, $m)) {
        $jsonText = $m[0];
    }

    $parsed = json_decode($jsonText, true);
    if (!is_array($parsed)) {
        return [
            'condition' => 'Needs review',
            'observations' => $text,
            'recommendation' => 'Please review manually.',
            'confidence' => 'medium',
            'raw' => $text,
        ];
    }

    return [
        'condition' => (string) ($parsed['condition'] ?? 'Needs review'),
        'observations' => (string) ($parsed['observations'] ?? 'No observations provided.'),
        'recommendation' => (string) ($parsed['recommendation'] ?? 'No recommendation provided.'),
        'confidence' => strtolower((string) ($parsed['confidence'] ?? 'medium')),
        'raw' => json_encode($parsed, JSON_UNESCAPED_SLASHES),
    ];
}

$user = current_user();

$farmerStmt = $pdo->prepare('SELECT * FROM farmers WHERE userId = ?');
$farmerStmt->execute([$user['userId']]);
$farmer = $farmerStmt->fetch();

if (!$farmer) {
    set_flash('error', 'Farmer profile missing.');
    redirect('/logout.php');
}

$pdo->exec('CREATE TABLE IF NOT EXISTS field_analysis_reports (
    reportId INT AUTO_INCREMENT PRIMARY KEY,
    farmerId INT NOT NULL,
    imagePath VARCHAR(255) NOT NULL,
    conditionSummary VARCHAR(180) NOT NULL,
    aiAnalysis TEXT NOT NULL,
    confidence VARCHAR(20) NOT NULL DEFAULT "medium",
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (farmerId) REFERENCES farmers(farmerId) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_crop') {
        $cropId = (int) ($_POST['cropId'] ?? 0);
        $stmt = $pdo->prepare('INSERT INTO farmer_crops (farmerId, cropId) VALUES (?, ?)');
        $stmt->execute([$farmer['farmerId'], $cropId]);
        set_flash('success', 'Crop linked to your farm.');
    }

    if ($action === 'add_sensor') {
        $sensorType = trim($_POST['sensorType'] ?? '');
        $reading = trim($_POST['readingValue'] ?? '');
        if ($sensorType !== '') {
            $stmt = $pdo->prepare('INSERT INTO sensors (farmerId, sensorType, readingValue) VALUES (?, ?, ?)');
            $stmt->execute([$farmer['farmerId'], $sensorType, $reading]);
            set_flash('success', 'Sensor reading recorded.');
        }
    }

    if ($action === 'add_disease_record') {
        $imagePath = trim($_POST['imagePath'] ?? '');
        $detected = trim($_POST['detectedDisease'] ?? '');
        if ($imagePath !== '') {
            $stmt = $pdo->prepare('INSERT INTO disease_detection_records (farmerId, imagePath, detectedDisease, status) VALUES (?, ?, ?, ?)');
            $stmt->execute([$farmer['farmerId'], $imagePath, $detected, 'reviewed']);
            set_flash('success', 'Disease detection record added.');
        }
    }

    if ($action === 'buy_product') {
        $productId = (int) ($_POST['product_id'] ?? 0);
        $qty = max(1, (int) ($_POST['quantity'] ?? 1));

        $check = $pdo->prepare('SELECT productId, stock FROM products WHERE productId = ?');
        $check->execute([$productId]);
        $product = $check->fetch();

        if ($product && (int) $product['stock'] >= $qty) {
            $cartStmt = $pdo->prepare('SELECT cartId FROM carts WHERE buyerId = ? ORDER BY cartId DESC LIMIT 1');
            $cartStmt->execute([$user['userId']]);
            $cart = $cartStmt->fetch();

            if (!$cart) {
                $createCart = $pdo->prepare('INSERT INTO carts (buyerId, totalPrice) VALUES (?, 0)');
                $createCart->execute([$user['userId']]);
                $cartId = (int) $pdo->lastInsertId();
            } else {
                $cartId = (int) $cart['cartId'];
            }

            $upsert = $pdo->prepare('INSERT INTO cart_items (cartId, productId, quantity) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE quantity = quantity + VALUES(quantity)');
            $upsert->execute([$cartId, $productId, $qty]);
            set_flash('success', 'Product added to your cart.');
        } else {
            set_flash('error', 'Product is unavailable or insufficient stock.');
        }
    }

    if ($action === 'analyze_field_image') {
        if (!isset($_FILES['fieldImage']) || !is_array($_FILES['fieldImage'])) {
            set_flash('error', 'Please upload a valid field image.');
            redirect('/farmer.php');
        }

        $image = $_FILES['fieldImage'];
        if (($image['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            set_flash('error', 'Image upload failed.');
            redirect('/farmer.php');
        }

        if ((int) ($image['size'] ?? 0) > 5 * 1024 * 1024) {
            set_flash('error', 'Image too large. Max size is 5MB.');
            redirect('/farmer.php');
        }

        $tmpPath = (string) ($image['tmp_name'] ?? '');
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = (string) $finfo->file($tmpPath);
        $allowed = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];

        if (!isset($allowed[$mimeType])) {
            set_flash('error', 'Unsupported image type. Use JPG, PNG, or WEBP.');
            redirect('/farmer.php');
        }

        $uploadDir = __DIR__ . '/uploads/field_images';
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
            set_flash('error', 'Unable to prepare upload directory.');
            redirect('/farmer.php');
        }

        $fileName = 'field_' . (int) $farmer['farmerId'] . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $allowed[$mimeType];
        $savedAbsolutePath = $uploadDir . '/' . $fileName;
        $savedRelativePath = 'uploads/field_images/' . $fileName;

        if (!move_uploaded_file($tmpPath, $savedAbsolutePath)) {
            set_flash('error', 'Failed to save uploaded image.');
            redirect('/farmer.php');
        }

        try {
            $analysis = call_groq_field_analysis($savedAbsolutePath, $mimeType);

            $summary = mb_substr(trim($analysis['condition']), 0, 170);
            if ($summary === '') {
                $summary = 'Needs review';
            }

            $analysisText = "Condition: " . $analysis['condition'] . "\n"
                . "Observations: " . $analysis['observations'] . "\n"
                . "Recommendation: " . $analysis['recommendation'] . "\n"
                . "Confidence: " . $analysis['confidence'];

            $reportStmt = $pdo->prepare('INSERT INTO field_analysis_reports (farmerId, imagePath, conditionSummary, aiAnalysis, confidence) VALUES (?, ?, ?, ?, ?)');
            $reportStmt->execute([$farmer['farmerId'], $savedRelativePath, $summary, $analysisText, mb_substr($analysis['confidence'], 0, 20)]);

            $legacyStmt = $pdo->prepare('INSERT INTO disease_detection_records (farmerId, imagePath, detectedDisease, status) VALUES (?, ?, ?, ?)');
            $legacyStmt->execute([$farmer['farmerId'], $savedRelativePath, mb_substr($summary, 0, 120), 'ai-reviewed']);

            set_flash('success', 'Field analysis completed. Condition: ' . $summary);
        } catch (Throwable $e) {
            set_flash('error', 'Analysis failed: ' . $e->getMessage());
        }
    }

    redirect('/farmer.php');
}

$crops = $pdo->query('SELECT cropId, cropName, season FROM crops ORDER BY cropName')->fetchAll();
$myCropsStmt = $pdo->prepare('SELECT c.cropName, c.season, c.soilRequirement FROM farmer_crops fc JOIN crops c ON fc.cropId = c.cropId WHERE fc.farmerId = ? ORDER BY fc.id DESC');
$myCropsStmt->execute([$farmer['farmerId']]);
$myCrops = $myCropsStmt->fetchAll();

$sensorsStmt = $pdo->prepare('SELECT sensorType, readingValue, created_at FROM sensors WHERE farmerId = ? ORDER BY sensorId DESC');
$sensorsStmt->execute([$farmer['farmerId']]);
$sensors = $sensorsStmt->fetchAll();

$adviceStmt = $pdo->prepare('SELECT a.date, a.description, u.name AS advisorName FROM advice a JOIN advisors adv ON a.advisorId = adv.advisorId JOIN users u ON adv.userId = u.userId WHERE a.farmerId = ? ORDER BY a.adviceId DESC');
$adviceStmt->execute([$farmer['farmerId']]);
$advices = $adviceStmt->fetchAll();

$analysisStmt = $pdo->prepare('SELECT imagePath, conditionSummary, aiAnalysis, confidence, created_at FROM field_analysis_reports WHERE farmerId = ? ORDER BY reportId DESC LIMIT 6');
$analysisStmt->execute([$farmer['farmerId']]);
$analysisReports = $analysisStmt->fetchAll();

$products = $pdo->query('SELECT p.productId, p.name, p.category, p.price, p.stock, u.name AS supplierName FROM products p JOIN suppliers s ON p.supplierId = s.supplierId JOIN users u ON s.userId = u.userId WHERE p.stock > 0 ORDER BY p.productId DESC LIMIT 8')->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<section class="card">
    <h2>Farmer Dashboard</h2>
    <p><strong>Location:</strong> <?= esc($farmer['farmLocation']) ?> | <strong>Soil:</strong> <?= esc($farmer['soilType']) ?> | <strong>Size:</strong> <?= esc((string) $farmer['farmSize']) ?> acres</p>
</section>

<section class="grid cards-2">
    <article class="card">
        <h3>Add Crop</h3>
        <form method="post" class="form-grid">
            <input type="hidden" name="action" value="add_crop">
            <label>Crop
                <select name="cropId" required>
                    <option value="">Select crop</option>
                    <?php foreach ($crops as $crop): ?>
                        <option value="<?= (int) $crop['cropId'] ?>"><?= esc($crop['cropName']) ?> (<?= esc($crop['season']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button class="btn" type="submit">Save Crop</button>
        </form>
    </article>

    <article class="card">
        <h3>Add Sensor Reading</h3>
        <form method="post" class="form-grid">
            <input type="hidden" name="action" value="add_sensor">
            <label>Sensor Type<input type="text" name="sensorType" required></label>
            <label>Reading Value<input type="text" name="readingValue"></label>
            <button class="btn" type="submit">Record</button>
        </form>
    </article>
</section>

<section class="grid cards-2">
    <article class="card">
        <h3>AI Field Image Detection</h3>
        <form method="post" class="form-grid" enctype="multipart/form-data">
            <input type="hidden" name="action" value="analyze_field_image">
            <label>Upload Field Image
                <input type="file" name="fieldImage" accept="image/jpeg,image/png,image/webp" required>
            </label>
            <button class="btn" type="submit">Analyze Field Condition</button>
        </form>
        <p><small>Upload clear field photos. Supported formats: JPG, PNG, WEBP (max 5MB).</small></p>
    </article>

    <article class="card">
        <h3>Advisor Guidance</h3>
        <?php if (!$advices): ?><p>No advice yet.</p><?php endif; ?>
        <?php foreach ($advices as $advice): ?>
            <div class="list-item">
                <p><strong><?= esc($advice['advisorName']) ?></strong> on <?= esc($advice['date']) ?></p>
                <p><?= esc($advice['description']) ?></p>
            </div>
        <?php endforeach; ?>
    </article>
</section>

<section class="card">
    <h3>Recent AI Field Analysis</h3>
    <?php if (!$analysisReports): ?><p>No AI analysis reports yet.</p><?php endif; ?>
    <?php foreach ($analysisReports as $report): ?>
        <div class="list-item">
            <p><strong>Condition:</strong> <?= esc($report['conditionSummary']) ?> | <strong>Confidence:</strong> <?= esc($report['confidence']) ?></p>
            <p><?= nl2br(esc($report['aiAnalysis'])) ?></p>
            <p>
                <a href="<?= BASE_URL . '/' . esc($report['imagePath']) ?>" target="_blank" rel="noopener">View Uploaded Image</a>
                <button type="button" class="btn small outline ai-image-talk-btn" data-ai-image-talk data-image-path="<?= esc($report['imagePath']) ?>" data-image-label="<?= esc($report['conditionSummary']) ?>">Ask AI About This Image</button>
                <small><?= esc($report['created_at']) ?></small>
            </p>
        </div>
    <?php endforeach; ?>
</section>

<section class="card">
    <h3>Your Crops</h3>
    <?php if (!$myCrops): ?><p>No crops linked yet.</p><?php endif; ?>
    <?php foreach ($myCrops as $crop): ?>
        <div class="list-item">
            <p><strong><?= esc($crop['cropName']) ?></strong> (<?= esc($crop['season']) ?>) - Soil: <?= esc($crop['soilRequirement']) ?></p>
        </div>
    <?php endforeach; ?>
</section>

<section class="card">
    <h3>Recent Sensor Logs</h3>
    <?php if (!$sensors): ?><p>No sensor logs yet.</p><?php endif; ?>
    <?php foreach ($sensors as $sensor): ?>
        <div class="list-item">
            <p><?= esc($sensor['sensorType']) ?>: <?= esc($sensor['readingValue']) ?> <small><?= esc($sensor['created_at']) ?></small></p>
        </div>
    <?php endforeach; ?>
</section>

<section class="card">
    <h3>Buy Available Products</h3>
    <p>Select products and add them to your cart.</p>
    <a class="btn small" href="<?= BASE_URL ?>/cart.php">Go to Cart</a>
    <div class="grid cards-2">
        <?php if (!$products): ?><p>No products available right now.</p><?php endif; ?>
        <?php foreach ($products as $product): ?>
            <article class="card">
                <h4><?= esc($product['name']) ?></h4>
                <p>Category: <?= esc($product['category']) ?></p>
                <p>Supplier: <?= esc($product['supplierName']) ?></p>
                <p><strong>Rs <?= number_format((float) $product['price'], 2) ?></strong> | Stock: <?= (int) $product['stock'] ?></p>
                <form method="post" class="inline-form">
                    <input type="hidden" name="action" value="buy_product">
                    <input type="hidden" name="product_id" value="<?= (int) $product['productId'] ?>">
                    <input type="number" name="quantity" min="1" value="1" class="qty">
                    <button class="btn small" type="submit">Add to Cart</button>
                </form>
            </article>
        <?php endforeach; ?>
    </div>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
