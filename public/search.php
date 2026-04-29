<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/ai_helper.php';

$user = current_user();
$query = sanitize_text_input($_GET['q'] ?? '', 120);
$type = sanitize_text_input($_GET['type'] ?? 'all', 20); // all, products, farmers, suppliers, forum, users
$mode = $_GET['mode'] ?? 'search';
$isAiMode = $mode === 'ai';

if (!in_array($type, ['all', 'products', 'farmers', 'suppliers', 'forum', 'users'], true)) {
    $type = 'all';
}

$results = [];
$total = 0;
$error = '';
$aiReply = '';
$aiError = '';

if (strlen($query) >= 2) {
    try {
        // Search Suppliers
        if ($type === 'all' || $type === 'suppliers') {
            $stmt = $pdo->prepare('
                SELECT s.supplierId as id, s.companyName as name, s.licenseNumber,
                       u.name as contactPerson, u.email, u.phone, 
                       COUNT(p.productId) as productCount, "supplier" as result_type
                FROM suppliers s
                JOIN users u ON s.userId = u.userId
                LEFT JOIN products p ON s.supplierId = p.supplierId
                WHERE s.companyName LIKE ? OR u.name LIKE ? OR u.email LIKE ?
                GROUP BY s.supplierId
                LIMIT 12
            ');
            $pattern = "%{$query}%";
            $stmt->execute([$pattern, $pattern, $pattern]);
            $results['suppliers'] = $stmt->fetchAll();
            $total += count($results['suppliers']);
        }

        // Search Products
        if ($type === 'all' || $type === 'products') {
            $stmt = $pdo->prepare('
                SELECT p.productId as id, p.name, p.category, p.price, 
                       CONCAT("Rs ", FORMAT(p.price, 2)) as display_price, 
                       u.name as supplierName, "product" as result_type
                FROM products p
                LEFT JOIN suppliers s ON p.supplierId = s.supplierId
                LEFT JOIN users u ON s.userId = u.userId
                WHERE p.name LIKE ? OR p.category LIKE ?
                LIMIT 12
            ');
            $pattern = "%{$query}%";
            $stmt->execute([$pattern, $pattern]);
            $results['products'] = $stmt->fetchAll();
            $total += count($results['products']);
        }

        // Search Farmers
        if ($type === 'all' || $type === 'farmers') {
            $stmt = $pdo->prepare('
                SELECT f.userId as id, u.name, f.farmLocation as category, 
                       u.name as username, NULL as price, NULL as display_price, "farmer" as result_type
                FROM farmers f
                JOIN users u ON f.userId = u.userId
                WHERE u.name LIKE ? OR f.farmLocation LIKE ?
                LIMIT 12
            ');
            $pattern = "%{$query}%";
            $stmt->execute([$pattern, $pattern]);
            $results['farmers'] = $stmt->fetchAll();
            $total += count($results['farmers']);
        }

        // Search Forum Posts
        if ($type === 'all' || $type === 'forum') {
            $stmt = $pdo->prepare('
                SELECT fp.postId as id, fp.title as name, u.name as username, 
                       NULL as category, NULL as price, NULL as display_price, "forum" as result_type
                FROM forum_posts fp
                JOIN users u ON fp.userId = u.userId
                WHERE fp.title LIKE ? OR fp.body LIKE ?
                ORDER BY fp.created_at DESC
                LIMIT 12
            ');
            $pattern = "%{$query}%";
            $stmt->execute([$pattern, $pattern]);
            $results['forum'] = $stmt->fetchAll();
            $total += count($results['forum']);
        }

        // Search Users (admin only)
        if (($type === 'all' || $type === 'users') && $user && $user['role'] === 'admin') {
            $stmt = $pdo->prepare('
                SELECT userId as id, name, role as category, 
                       name as username, NULL as price, NULL as display_price, "user" as result_type
                FROM users 
                WHERE name LIKE ? OR email LIKE ?
                LIMIT 12
            ');
            $pattern = "%{$query}%";
            $stmt->execute([$pattern, $pattern]);
            $results['users'] = $stmt->fetchAll();
            $total += count($results['users']);
        }

    } catch (Exception $e) {
        $error = $e->getMessage();
    }

    if ($error === '' && $isAiMode) {
        $supplierNames = array_slice(array_map(static fn(array $x): string => (string) ($x['name'] ?? ''), $results['suppliers'] ?? []), 0, 4);
        $productNames = array_slice(array_map(static fn(array $x): string => (string) ($x['name'] ?? ''), $results['products'] ?? []), 0, 5);
        $farmerNames = array_slice(array_map(static fn(array $x): string => (string) ($x['name'] ?? ''), $results['farmers'] ?? []), 0, 4);
        $forumTitles = array_slice(array_map(static fn(array $x): string => (string) ($x['name'] ?? ''), $results['forum'] ?? []), 0, 4);

        $context = "Search query: " . $query . "\n"
            . "Search type: " . $type . "\n"
            . "Total matches: " . $total . "\n"
            . "Top suppliers: " . ($supplierNames ? implode(', ', $supplierNames) : 'none') . "\n"
            . "Top products: " . ($productNames ? implode(', ', $productNames) : 'none') . "\n"
            . "Top farmers: " . ($farmerNames ? implode(', ', $farmerNames) : 'none') . "\n"
            . "Top forum posts: " . ($forumTitles ? implode(', ', $forumTitles) : 'none');

        $systemPrompt = 'You are the in-app search assistant for ModernFarming. Explain search results clearly and suggest useful next actions inside the website. Keep response concise, practical, and avoid making up products or records not in context.';

        try {
            $aiReply = groq_chat_completion($systemPrompt, $context, 420, 0.35);
        } catch (Throwable $e) {
            $aiError = $e->getMessage();
        }
    }
}

$page_title = "Search Results";
require_once __DIR__ . '/../includes/header.php';
?>

<section class="card">
    <h2>Search Results</h2>
    <form method="get" class="search-form">
        <input type="text" name="q" placeholder="Search products, farmers, forum..." value="<?= esc($query) ?>" autofocus required>
        <select name="type">
            <option value="all" <?= $type === 'all' ? 'selected' : '' ?>>All</option>
            <option value="products" <?= $type === 'products' ? 'selected' : '' ?>>Products</option>
            <option value="suppliers" <?= $type === 'suppliers' ? 'selected' : '' ?>>Suppliers</option>
            <option value="farmers" <?= $type === 'farmers' ? 'selected' : '' ?>>Farmers</option>
            <option value="forum" <?= $type === 'forum' ? 'selected' : '' ?>>Forum</option>
            <?php if ($user && $user['role'] === 'admin'): ?>
                <option value="users" <?= $type === 'users' ? 'selected' : '' ?>>Users</option>
            <?php endif; ?>
        </select>
        <button class="btn" type="submit" name="mode" value="search">Search</button>
        <button class="btn outline" type="submit" name="mode" value="ai">Ask AI</button>
    </form>

    <?php if (!$query): ?>
        <p class="muted">Enter a search query to find products, farmers, or forum posts.</p>
    <?php elseif ($error !== ''): ?>
        <p class="muted">Search error: <?= esc($error) ?></p>
    <?php elseif ($total === 0): ?>
        <p class="muted">No results found for "<?= esc($query) ?>"</p>
    <?php else: ?>
        <p class="muted">Found <?= $total ?> result(s) for "<?= esc($query) ?>"</p>
    <?php endif; ?>
</section>

<?php if ($isAiMode && $query !== ''): ?>
    <section class="card ai-search-card">
        <h3>AI Search Assistant</h3>
        <?php if ($aiError !== ''): ?>
            <p class="muted">AI assistant is unavailable: <?= esc($aiError) ?></p>
        <?php elseif ($aiReply !== ''): ?>
            <div class="ai-search-reply"><?= nl2br(esc($aiReply)) ?></div>
        <?php else: ?>
            <p class="muted">No AI guidance available for this query.</p>
        <?php endif; ?>
    </section>
<?php endif; ?>

<?php if (!empty($results['suppliers'])): ?>
    <section class="card">
        <h3>Suppliers (<?= count($results['suppliers']) ?>)</h3>
        <div class="search-results grid-auto">
            <?php foreach ($results['suppliers'] as $item): ?>
                <div class="search-item">
                    <h4><?= esc($item['name']) ?></h4>
                    <p class="muted small">Contact: <?= esc($item['contactPerson']) ?></p>
                    <p class="muted small">Products: <?= (int) $item['productCount'] ?></p>
                    <p class="muted small"><?= esc($item['email']) ?></p>
                    <div class="search-item-actions">
                        <a href="<?= BASE_URL ?>/supplier_profile.php?id=<?= (int) $item['id'] ?>" class="btn small">View Profile</a>
                        <a href="<?= BASE_URL ?>/messages/send.php?supplierId=<?= (int) $item['id'] ?>" class="btn small">Message</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<?php if (!empty($results['products'])): ?>
    <section class="card">
        <h3>Products (<?= count($results['products']) ?>)</h3>
        <div class="search-results grid-auto">
            <?php foreach ($results['products'] as $item): ?>
                <div class="search-item">
                    <h4><?= esc($item['name']) ?></h4>
                    <p class="muted small"><?= esc($item['category']) ?></p>
                    <p><strong><?= $item['display_price'] ?></strong></p>
                    <p class="muted small">By <?= esc($item['supplierName']) ?></p>
                    <a href="<?= BASE_URL ?>/products.php" class="btn small">View Product</a>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<?php if (!empty($results['farmers'])): ?>
    <section class="card">
        <h3>Farmers (<?= count($results['farmers']) ?>)</h3>
        <div class="search-results grid-auto">
            <?php foreach ($results['farmers'] as $item): ?>
                <div class="search-item">
                    <h4><?= esc($item['name']) ?></h4>
                    <p class="muted small">Location: <?= esc($item['category']) ?></p>
                    <a href="<?= BASE_URL ?>/farmers.php" class="btn small">View Profile</a>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<?php if (!empty($results['forum'])): ?>
    <section class="card">
        <h3>Forum Posts (<?= count($results['forum']) ?>)</h3>
        <div class="search-results">
            <?php foreach ($results['forum'] as $item): ?>
                <div class="search-item-post">
                    <h4><?= esc($item['name']) ?></h4>
                    <p class="muted small">By <?= esc($item['username']) ?></p>
                    <a href="<?= BASE_URL ?>/post.php?id=<?= (int) $item['id'] ?>" class="btn small">Read Post</a>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<?php if (!empty($results['users']) && $user && $user['role'] === 'admin'): ?>
    <section class="card">
        <h3>Users (<?= count($results['users']) ?>)</h3>
        <div class="search-results grid-auto">
            <?php foreach ($results['users'] as $item): ?>
                <div class="search-item">
                    <h4><?= esc($item['name']) ?></h4>
                    <p class="muted small">Role: <?= ucfirst($item['category']) ?></p>
                    <a href="<?= BASE_URL ?>/admin.php" class="btn small">Manage Users</a>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
