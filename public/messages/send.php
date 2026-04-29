<?php
require_once __DIR__ . '/../../includes/auth.php';
require_login();

$recipientId = (int) ($_GET['recipientId'] ?? 0);
$supplierId = (int) ($_GET['supplierId'] ?? 0);
$supplierName = trim($_GET['supplierName'] ?? '');

// If supplierID is provided, get the user ID
if ($supplierId > 0) {
    try {
        $supplierStmt = $pdo->prepare('
            SELECT s.userId, s.companyName
            FROM suppliers s
            WHERE s.supplierId = ?
        ');
        $supplierStmt->execute([$supplierId]);
        $supplier = $supplierStmt->fetch();
        
        if ($supplier) {
            $recipientId = (int) $supplier['userId'];
            $supplierName = $supplier['companyName'];
        }
    } catch (Exception $e) {
        // Silently fail
    }
}

if (!$recipientId) {
    set_flash('error', 'Invalid recipient.');
    redirect('/products.php');
}

// Verify recipient exists
try {
    $recipientStmt = $pdo->prepare('SELECT userId, name FROM users WHERE userId = ?');
    $recipientStmt->execute([$recipientId]);
    $recipient = $recipientStmt->fetch();

    if (!$recipient) {
        set_flash('error', 'Recipient not found.');
        redirect('/products.php');
    }
} catch (Exception $e) {
    set_flash('error', 'Error loading recipient.');
    redirect('/products.php');
}

// Handle message submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_token();
    $subject = trim($_POST['subject'] ?? '');
    $body = trim($_POST['body'] ?? '');
    $sender = current_user();

    if (strlen($subject) < 2 || strlen($body) < 3) {
        set_flash('error', 'Subject and message are required.');
    } else {
        try {
            // Create messages table if it doesn't exist
            $pdo->execute('
                CREATE TABLE IF NOT EXISTS messages (
                    messageId INT AUTO_INCREMENT PRIMARY KEY,
                    senderId INT NOT NULL,
                    recipientId INT NOT NULL,
                    subject VARCHAR(180),
                    body TEXT NOT NULL,
                    status ENUM("unread", "read") DEFAULT "unread",
                    createdAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    readAt TIMESTAMP NULL,
                    deletedBySender TINYINT DEFAULT 0,
                    deletedByRecipient TINYINT DEFAULT 0,
                    FOREIGN KEY (senderId) REFERENCES users(userId) ON DELETE CASCADE,
                    FOREIGN KEY (recipientId) REFERENCES users(userId) ON DELETE CASCADE,
                    INDEX (recipientId, status),
                    INDEX (senderId),
                    INDEX (createdAt)
                )
            ');

            $msgStmt = $pdo->prepare('
                INSERT INTO messages (senderId, recipientId, subject, body)
                VALUES (?, ?, ?, ?)
            ');
            $msgStmt->execute([$sender['userId'], $recipientId, $subject, $body]);

            set_flash('success', "Message sent to {$recipient['name']} successfully!");
            redirect('/messages/inbox.php');
        } catch (Exception $e) {
            set_flash('error', 'Failed to send message: ' . $e->getMessage());
        }
    }

    redirect('/messages/send.php?recipientId=' . $recipientId . '&supplierName=' . urlencode($supplierName));
}

$page_title = 'Send Message';
require_once __DIR__ . '/../../includes/header.php';
?>

<section class="card message-card">
    <h2>Send Message to <?= esc($recipientId ? $recipient['name'] : $supplierName) ?></h2>
    
    <form method="post" class="form-grid">
        <?= csrf_field() ?>
        <label>
            Subject *
            <input type="text" name="subject" placeholder="Message subject..." required minlength="2" maxlength="180">
        </label>

        <label>
            Message *
            <textarea name="body" placeholder="Write your message here..." required minlength="3" rows="8"></textarea>
        </label>

        <div class="form-actions">
            <button class="btn" type="submit">Send Message</button>
            <a href="<?= BASE_URL ?>/messages/inbox.php" class="btn outline">Cancel</a>
        </div>
    </form>
</section>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
