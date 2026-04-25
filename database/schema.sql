CREATE DATABASE IF NOT EXISTS modern_farming;
USE modern_farming;

CREATE TABLE users (
    userId INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    google_id VARCHAR(191) DEFAULT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    role ENUM('admin', 'buyer', 'farmer', 'supplier', 'advisor') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_users_google_id (google_id)
);

CREATE TABLE advisors (
    advisorId INT AUTO_INCREMENT PRIMARY KEY,
    userId INT NOT NULL UNIQUE,
    specialization VARCHAR(120) NOT NULL,
    experienceYears INT NOT NULL DEFAULT 0,
    FOREIGN KEY (userId) REFERENCES users(userId) ON DELETE CASCADE
);

CREATE TABLE farmers (
    farmerId INT AUTO_INCREMENT PRIMARY KEY,
    userId INT NOT NULL UNIQUE,
    farmLocation VARCHAR(150) NOT NULL,
    soilType VARCHAR(100) NOT NULL,
    farmSize DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (userId) REFERENCES users(userId) ON DELETE CASCADE
);

CREATE TABLE suppliers (
    supplierId INT AUTO_INCREMENT PRIMARY KEY,
    userId INT NOT NULL UNIQUE,
    companyName VARCHAR(150) NOT NULL,
    licenseNumber VARCHAR(80) NOT NULL,
    FOREIGN KEY (userId) REFERENCES users(userId) ON DELETE CASCADE
);

CREATE TABLE crops (
    cropId INT AUTO_INCREMENT PRIMARY KEY,
    cropName VARCHAR(100) NOT NULL,
    season VARCHAR(50) NOT NULL,
    soilRequirement VARCHAR(120) NOT NULL
);

CREATE TABLE farmer_crops (
    id INT AUTO_INCREMENT PRIMARY KEY,
    farmerId INT NOT NULL,
    cropId INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (farmerId) REFERENCES farmers(farmerId) ON DELETE CASCADE,
    FOREIGN KEY (cropId) REFERENCES crops(cropId) ON DELETE CASCADE
);

CREATE TABLE irrigation_systems (
    systemId INT AUTO_INCREMENT PRIMARY KEY,
    farmerId INT NOT NULL,
    systemName VARCHAR(120) NOT NULL,
    installedOn DATE,
    FOREIGN KEY (farmerId) REFERENCES farmers(farmerId) ON DELETE CASCADE
);

CREATE TABLE disease_detection_records (
    recordId INT AUTO_INCREMENT PRIMARY KEY,
    farmerId INT NOT NULL,
    imagePath VARCHAR(255) NOT NULL,
    detectedDisease VARCHAR(120),
    status VARCHAR(50) DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (farmerId) REFERENCES farmers(farmerId) ON DELETE CASCADE
);

CREATE TABLE field_analysis_reports (
    reportId INT AUTO_INCREMENT PRIMARY KEY,
    farmerId INT NOT NULL,
    imagePath VARCHAR(255) NOT NULL,
    conditionSummary VARCHAR(180) NOT NULL,
    aiAnalysis TEXT NOT NULL,
    confidence VARCHAR(20) NOT NULL DEFAULT 'medium',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (farmerId) REFERENCES farmers(farmerId) ON DELETE CASCADE
);

CREATE TABLE diseases (
    diseaseId INT AUTO_INCREMENT PRIMARY KEY,
    diseaseName VARCHAR(120) NOT NULL UNIQUE,
    description TEXT
);

CREATE TABLE advice (
    adviceId INT AUTO_INCREMENT PRIMARY KEY,
    advisorId INT NOT NULL,
    farmerId INT NOT NULL,
    date DATE NOT NULL,
    description TEXT NOT NULL,
    FOREIGN KEY (advisorId) REFERENCES advisors(advisorId) ON DELETE CASCADE,
    FOREIGN KEY (farmerId) REFERENCES farmers(farmerId) ON DELETE CASCADE
);

CREATE TABLE sensors (
    sensorId INT AUTO_INCREMENT PRIMARY KEY,
    farmerId INT NOT NULL,
    sensorType VARCHAR(80) NOT NULL,
    readingValue VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (farmerId) REFERENCES farmers(farmerId) ON DELETE CASCADE
);

CREATE TABLE products (
    productId INT AUTO_INCREMENT PRIMARY KEY,
    supplierId INT NOT NULL,
    name VARCHAR(120) NOT NULL,
    category ENUM('equipment', 'seed', 'fertilizer', 'pesticide', 'general') DEFAULT 'general',
    price DECIMAL(10,2) NOT NULL,
    stock INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (supplierId) REFERENCES suppliers(supplierId) ON DELETE CASCADE
);

CREATE TABLE carts (
    cartId INT AUTO_INCREMENT PRIMARY KEY,
    buyerId INT NOT NULL,
    totalPrice DECIMAL(10,2) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (buyerId) REFERENCES users(userId) ON DELETE CASCADE
);

CREATE TABLE cart_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cartId INT NOT NULL,
    productId INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    UNIQUE KEY uniq_cart_product (cartId, productId),
    FOREIGN KEY (cartId) REFERENCES carts(cartId) ON DELETE CASCADE,
    FOREIGN KEY (productId) REFERENCES products(productId) ON DELETE CASCADE
);

CREATE TABLE orders (
    orderId INT AUTO_INCREMENT PRIMARY KEY,
    buyerId INT NOT NULL,
    status ENUM('pending', 'processing', 'shipped', 'delivered', 'cancelled') DEFAULT 'pending',
    totalAmount DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (buyerId) REFERENCES users(userId) ON DELETE CASCADE
);

CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    orderId INT NOT NULL,
    productId INT NOT NULL,
    quantity INT NOT NULL,
    unitPrice DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (orderId) REFERENCES orders(orderId) ON DELETE CASCADE,
    FOREIGN KEY (productId) REFERENCES products(productId)
);

CREATE TABLE payments (
    paymentId INT AUTO_INCREMENT PRIMARY KEY,
    orderId INT NOT NULL,
    method VARCHAR(40) NOT NULL DEFAULT 'cash_on_delivery',
    amount DECIMAL(10,2) NOT NULL,
    status ENUM('pending', 'paid', 'failed') DEFAULT 'pending',
    paid_at TIMESTAMP NULL,
    FOREIGN KEY (orderId) REFERENCES orders(orderId) ON DELETE CASCADE
);

CREATE TABLE deliveries (
    deliveryId INT AUTO_INCREMENT PRIMARY KEY,
    orderId INT NOT NULL,
    address VARCHAR(255) NOT NULL,
    deliveryStatus ENUM('pending', 'in_transit', 'delivered') DEFAULT 'pending',
    expectedDate DATE,
    FOREIGN KEY (orderId) REFERENCES orders(orderId) ON DELETE CASCADE
);

CREATE TABLE forum_posts (
    postId INT AUTO_INCREMENT PRIMARY KEY,
    userId INT NOT NULL,
    title VARCHAR(180) NOT NULL,
    body TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (userId) REFERENCES users(userId) ON DELETE CASCADE
);

CREATE TABLE comments (
    commentId INT AUTO_INCREMENT PRIMARY KEY,
    postId INT NOT NULL,
    userId INT NOT NULL,
    body TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (postId) REFERENCES forum_posts(postId) ON DELETE CASCADE,
    FOREIGN KEY (userId) REFERENCES users(userId) ON DELETE CASCADE
);

INSERT INTO users (name, email, password, phone, role)
VALUES ('System Admin', 'admin@modernfarming.local', '$2y$10$83LVcvlWjFGfnCAxewy3YeOrdIaASM8Dz0rC4Nn1zN6YstTEnFGk6', '0000000000', 'admin');

INSERT INTO crops (cropName, season, soilRequirement)
VALUES
('Wheat', 'Winter', 'Loamy'),
('Rice', 'Monsoon', 'Clayey'),
('Maize', 'Summer', 'Well-drained loam');
