<?php
require_once __DIR__ . '/../../includes/auth.php';
require_login();

$user = current_user();
$tab = $_GET['tab'] ?? 'inbox'; // inbox or sent
$messageId = (int) ($_GET['messageId'] ?? 0);

// Create messages table if doesn't exist
try {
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
} catch (Exception $e) {
    // Table might already exist
}

// Handle message deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf_token();
    $action = $_POST['action'] ?? '';
    $msgId = (int) ($_POST['messageId'] ?? 0);

    if ($action === 'delete' && $msgId > 0) {
        try {
            if ($tab === 'inbox') {
                $stmt = $pdo->prepare('UPDATE messages SET deletedByRecipient = 1 WHERE messageId = ? AND recipientId = ?');
            } else {
                $stmt = $pdo->prepare('UPDATE messages SET deletedBySender = 1 WHERE messageId = ? AND senderId = ?');
            }
            $stmt->execute([$msgId, $user['userId']]);
            set_flash('success', 'Message deleted.');
        } catch (Exception $e) {
            set_flash('error', 'Failed to delete message.');
        }
        redirect('/messages/inbox.php?tab=' . $tab);
    }

    if ($action === 'mark_read' && $messageId > 0) {
        try {
            $stmt = $pdo->prepare('UPDATE messages SET status = "read", readAt = NOW() WHERE messageId = ? AND recipientId = ?');
            $stmt->execute([$messageId, $user['userId']]);
        } catch (Exception $e) {
            // Silently fail
        }
    }
}

// View single message
if ($messageId > 0) {
    try {
        if ($tab === 'inbox') {
            $msgStmt = $pdo->prepare('
                SELECT m.*, u.name as senderName, u.email as senderEmail
                FROM messages m
                JOIN users u ON m.senderId = u.userId
                WHERE m.messageId = ? AND m.recipientId = ? AND m.deletedByRecipient = 0
            ');
            $msgStmt->execute([$messageId, $user['userId']]);
        } else {
            $msgStmt = $pdo->prepare('
                SELECT m.*, u.name as recipientName, u.email as recipientEmail
                FROM messages m
                JOIN users u ON m.recipientId = u.userId
                WHERE m.messageId = ? AND m.senderId = ? AND m.deletedBySender = 0
            ');
            $msgStmt->execute([$messageId, $user['userId']]);
        }

        $message = $msgStmt->fetch();

        if ($message) {
            // Mark as read
            if ($tab === 'inbox' && $message['status'] === 'unread') {
                $readStmt = $pdo->prepare('UPDATE messages SET status = "read", readAt = NOW() WHERE messageId = ?');
                $readStmt->execute([$messageId]);
            }

            $page_title = 'Message: ' . $message['subject'];
            require_once __DIR__ . '/../../includes/header.php';
            ?>

            <section class="card message-card">
                <div class="message-header">
                    <h2><?= esc($message['subject']) ?></h2>
                    <p class="muted small">
                        <?php if ($tab === 'inbox'): ?>
                            From: <strong><?= esc($message['senderName']) ?></strong> (<?= esc($message['senderEmail']) ?>)
                        <?php else: ?>
                            To: <strong><?= esc($message['recipientName']) ?></strong> (<?= esc($message['recipientEmail']) ?>)
                        <?php endif; ?>
                    </p>
                    <p class="muted small"><?= date('M d, Y H:i', strtotime($message['createdAt'])) ?></p>
                </div>

                <div class="message-body">
                    <?= nl2br(esc($message['body'])) ?>
                </div>

                <div class="message-actions">
                    <?php if ($tab === 'inbox'): ?>
                        <a href="<?= BASE_URL ?>/messages/send.php?recipientId=<?= (int) $message['senderId'] ?>&supplierName=<?= urlencode($message['senderName']) ?>" class="btn">
                            Reply
                        </a>
                    <?php endif; ?>

                    <form method="post" style="display: inline;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="messageId" value="<?= (int) $messageId ?>">
                        <button class="btn danger" type="submit">Delete</button>
                    </form>

                    <a href="<?= BASE_URL ?>/messages/inbox.php?tab=<?= $tab ?>" class="btn outline">Back to <?= ucfirst($tab) ?></a>
                </div>
            </section>

            <?php
            require_once __DIR__ . '/../../includes/footer.php';
            exit;
        }
    } catch (Exception $e) {
        // Silently fail, show list instead
    }
}

// Show message list
try {
    if ($tab === 'inbox') {
        $listStmt = $pdo->prepare('
            SELECT m.messageId, m.subject, m.body, m.status, m.createdAt,
                   u.name as senderName
            FROM messages m
            JOIN users u ON m.senderId = u.userId
            WHERE m.recipientId = ? AND m.deletedByRecipient = 0
            ORDER BY m.createdAt DESC
            LIMIT 50
        ');
        $listStmt->execute([$user['userId']]);
    } else {
        $listStmt = $pdo->prepare('
            SELECT m.messageId, m.subject, m.body, m.status, m.createdAt,
                   u.name as recipientName
            FROM messages m
            JOIN users u ON m.recipientId = u.userId
            WHERE m.senderId = ? AND m.deletedBySender = 0
            ORDER BY m.createdAt DESC
            LIMIT 50
        ');
        $listStmt->execute([$user['userId']]);
    }

    $messages = $listStmt->fetchAll();
} catch (Exception $e) {
    $messages = [];
}

$page_title = 'Messages';
require_once __DIR__ . '/../../includes/header.php';
?>

<section class="card">
    <div class="message-tabs">
        <a href="<?= BASE_URL ?>/messages/inbox.php?tab=inbox" class="tab-link <?= $tab === 'inbox' ? 'active' : '' ?>">
            📬 Inbox
        </a>
        <a href="<?= BASE_URL ?>/messages/inbox.php?tab=sent" class="tab-link <?= $tab === 'sent' ? 'active' : '' ?>">
            ✉️ Sent
        </a>
    </div>

    <h2><?= ucfirst($tab) ?> (<?= count($messages) ?>)</h2>

    <div class="message-list">
        <?php if (!$messages): ?>
            <p class="muted">No messages in your <?= $tab ?>.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>From/To</th>
                            <th>Subject</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($messages as $msg): ?>
                            <tr class="message-row <?= $msg['status'] === 'unread' ? 'unread' : '' ?>">
                                <td>
                                    <?php if ($tab === 'inbox'): ?>
                                        <?= esc($msg['senderName']) ?>
                                    <?php else: ?>
                                        <?= esc($msg['recipientName']) ?>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="<?= BASE_URL ?>/messages/inbox.php?tab=<?= $tab ?>&messageId=<?= (int) $msg['messageId'] ?>" class="message-subject">
                                        <?= esc(substr($msg['subject'] ?? 'No Subject', 0, 60)) ?>
                                    </a>
                                </td>
                                <td><?= date('M d', strtotime($msg['createdAt'])) ?></td>
                                <td>
                                    <?php if ($msg['status'] === 'unread'): ?>
                                        <span class="badge unread">Unread</span>
                                    <?php else: ?>
                                        <span class="badge read">Read</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <form method="post" style="display: inline;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="messageId" value="<?= (int) $msg['messageId'] ?>">
                                        <button class="btn small danger" type="submit">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
