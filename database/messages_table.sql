ALTER TABLE modern_farming.messages ADD COLUMN status ENUM('unread', 'read') DEFAULT 'unread' IF NOT EXISTS;
ALTER TABLE modern_farming.messages ADD COLUMN deletedBySender TINYINT DEFAULT 0 IF NOT EXISTS;
ALTER TABLE modern_farming.messages ADD COLUMN deletedByRecipient TINYINT DEFAULT 0 IF NOT EXISTS;

CREATE TABLE IF NOT EXISTS modern_farming.messages (
    messageId INT AUTO_INCREMENT PRIMARY KEY,
    senderId INT NOT NULL,
    recipientId INT NOT NULL,
    subject VARCHAR(180),
    body TEXT NOT NULL,
    status ENUM('unread', 'read') DEFAULT 'unread',
    createdAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    readAt TIMESTAMP NULL,
    deletedBySender TINYINT DEFAULT 0,
    deletedByRecipient TINYINT DEFAULT 0,
    FOREIGN KEY (senderId) REFERENCES users(userId) ON DELETE CASCADE,
    FOREIGN KEY (recipientId) REFERENCES users(userId) ON DELETE CASCADE,
    INDEX (recipientId, status),
    INDEX (senderId),
    INDEX (createdAt)
);