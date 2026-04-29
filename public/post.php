<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();

$user = current_user();
$postId = (int) ($_GET['id'] ?? 0);

$postStmt = $pdo->prepare('SELECT f.postId, f.title, f.body, f.created_at, u.name FROM forum_posts f JOIN users u ON f.userId = u.userId WHERE f.postId = ?');
$postStmt->execute([$postId]);
$post = $postStmt->fetch();

if (!$post) {
    set_flash('error', 'Post not found.');
    redirect('/forum.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['comment'])) {
    require_csrf_token();
    $comment = sanitize_text_input($_POST['comment'], 5000);
    if ($comment !== '') {
        $stmt = $pdo->prepare('INSERT INTO comments (postId, userId, body) VALUES (?, ?, ?)');
        $stmt->execute([$postId, $user['userId'], $comment]);
        set_flash('success', 'Comment added.');
    }
    redirect('/post.php?id=' . $postId);
}

$commentsStmt = $pdo->prepare('SELECT c.body, c.created_at, u.name FROM comments c JOIN users u ON c.userId = u.userId WHERE c.postId = ? ORDER BY c.commentId DESC');
$commentsStmt->execute([$postId]);
$comments = $commentsStmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<section class="card">
    <h2><?= esc($post['title']) ?></h2>
    <p><?= nl2br(esc($post['body'])) ?></p>
    <p><small>By <?= esc($post['name']) ?> on <?= esc($post['created_at']) ?></small></p>
</section>

<section class="card">
    <h3>Add Comment</h3>
    <form method="post" class="form-grid">
        <?= csrf_field() ?>
        <label>Comment<textarea name="comment" rows="3" required></textarea></label>
        <button class="btn" type="submit">Submit</button>
    </form>
</section>

<section class="card">
    <h3>Comments</h3>
    <?php if (!$comments): ?><p>No comments yet.</p><?php endif; ?>
    <?php foreach ($comments as $comment): ?>
        <div class="list-item">
            <p><?= nl2br(esc($comment['body'])) ?></p>
            <p><small>By <?= esc($comment['name']) ?> on <?= esc($comment['created_at']) ?></small></p>
        </div>
    <?php endforeach; ?>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
