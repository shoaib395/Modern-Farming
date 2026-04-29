<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['advisor']);

$user = current_user();

$advisorStmt = $pdo->prepare('SELECT * FROM advisors WHERE userId = ?');
$advisorStmt->execute([$user['userId']]);
$advisor = $advisorStmt->fetch();

if (!$advisor) {
    set_flash('error', 'Advisor profile missing.');
    redirect('/logout.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_token();
    $farmerId = (int) ($_POST['farmerId'] ?? 0);
    $description = sanitize_text_input($_POST['description'] ?? '', 5000);
    if ($farmerId > 0 && $description !== '') {
        $stmt = $pdo->prepare('INSERT INTO advice (advisorId, farmerId, date, description) VALUES (?, ?, CURDATE(), ?)');
        $stmt->execute([$advisor['advisorId'], $farmerId, $description]);
        set_flash('success', 'Advice submitted for farmer.');
    }
    redirect('/advisor.php');
}

$farmers = $pdo->query('SELECT f.farmerId, u.name, f.farmLocation FROM farmers f JOIN users u ON f.userId = u.userId ORDER BY u.name')->fetchAll();
$myAdviceStmt = $pdo->prepare('SELECT a.date, a.description, u.name AS farmerName FROM advice a JOIN farmers f ON a.farmerId = f.farmerId JOIN users u ON f.userId = u.userId WHERE a.advisorId = ? ORDER BY a.adviceId DESC');
$myAdviceStmt->execute([$advisor['advisorId']]);
$myAdvice = $myAdviceStmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
?>
<section class="card">
    <h2>Advisor Dashboard</h2>
    <p><strong>Specialization:</strong> <?= esc($advisor['specialization']) ?> | <strong>Experience:</strong> <?= (int) $advisor['experienceYears'] ?> years</p>
</section>

<section class="grid cards-2">
    <article class="card">
        <h3>Give Advice</h3>
        <form method="post" class="form-grid">
            <?= csrf_field() ?>
            <label>Farmer
                <select name="farmerId" required>
                    <option value="">Select farmer</option>
                    <?php foreach ($farmers as $farmer): ?>
                        <option value="<?= (int) $farmer['farmerId'] ?>"><?= esc($farmer['name']) ?> (<?= esc($farmer['farmLocation']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Advice<input type="text" name="description" required></label>
            <button class="btn" type="submit">Submit Advice</button>
        </form>
    </article>

    <article class="card">
        <h3>Advice History</h3>
        <?php if (!$myAdvice): ?><p>No advice submitted yet.</p><?php endif; ?>
        <?php foreach ($myAdvice as $advice): ?>
            <div class="list-item">
                <p><strong><?= esc($advice['farmerName']) ?></strong> on <?= esc($advice['date']) ?></p>
                <p><?= esc($advice['description']) ?></p>
            </div>
        <?php endforeach; ?>
    </article>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
