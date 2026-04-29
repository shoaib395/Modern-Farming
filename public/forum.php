<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();

$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['title'], $_POST['body'])) {
    require_csrf_token();
    $title = sanitize_text_input($_POST['title'], 180);
    $body = sanitize_text_input($_POST['body'], 5000);

    if ($title !== '' && $body !== '') {
        $stmt = $pdo->prepare('INSERT INTO forum_posts (userId, title, body) VALUES (?, ?, ?)');
        $stmt->execute([$user['userId'], $title, $body]);
        set_flash('success', 'Post created.');
    }

    redirect('/forum.php');
}

$posts = $pdo->query('SELECT f.postId, f.title, f.body, f.created_at, u.name FROM forum_posts f JOIN users u ON f.userId = u.userId ORDER BY f.postId DESC')->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<section class="card">
    <h2>Community Forum</h2>
    <p>Create posts and discuss farming challenges with all platform users.</p>
</section>

<section class="card">
    <h3>New Post</h3>
    <form method="post" class="form-grid">
        <?= csrf_field() ?>
        <label>Title<input type="text" name="title" required></label>
        <label>Post Body<textarea name="body" rows="4" required></textarea></label>
        <button class="btn" type="submit">Publish Post</button>
    </form>
</section>

<section class="grid cards-2">
    <?php foreach ($posts as $post): ?>
        <article class="card">
            <h3><?= esc($post['title']) ?></h3>
            <p><?= nl2br(esc($post['body'])) ?></p>
            <p><small>By <?= esc($post['name']) ?> on <?= esc($post['created_at']) ?></small></p>
            <a class="btn small" href="<?= BASE_URL ?>/post.php?id=<?= (int) $post['postId'] ?>">View Comments</a>
        </article>
    <?php endforeach; ?>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
