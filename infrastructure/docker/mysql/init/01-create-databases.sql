-- Create all service databases for database-per-service architecture
-- Executed automatically on first MySQL container startup

CREATE DATABASE IF NOT EXISTS auth_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS user_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS catalog_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS inventory_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS cart_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS order_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS payment_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS shipping_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS coupon_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS review_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS notification_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS analytics_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS media_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Application user for microservices (avoids using root in services)
CREATE USER IF NOT EXISTS 'ecommerce'@'%' IDENTIFIED BY 'ecommerce_secret';
GRANT ALL PRIVILEGES ON auth_db.* TO 'ecommerce'@'%';
GRANT ALL PRIVILEGES ON user_db.* TO 'ecommerce'@'%';
GRANT ALL PRIVILEGES ON catalog_db.* TO 'ecommerce'@'%';
GRANT ALL PRIVILEGES ON inventory_db.* TO 'ecommerce'@'%';
GRANT ALL PRIVILEGES ON cart_db.* TO 'ecommerce'@'%';
GRANT ALL PRIVILEGES ON order_db.* TO 'ecommerce'@'%';
GRANT ALL PRIVILEGES ON payment_db.* TO 'ecommerce'@'%';
GRANT ALL PRIVILEGES ON shipping_db.* TO 'ecommerce'@'%';
GRANT ALL PRIVILEGES ON coupon_db.* TO 'ecommerce'@'%';
GRANT ALL PRIVILEGES ON review_db.* TO 'ecommerce'@'%';
GRANT ALL PRIVILEGES ON notification_db.* TO 'ecommerce'@'%';
GRANT ALL PRIVILEGES ON analytics_db.* TO 'ecommerce'@'%';
GRANT ALL PRIVILEGES ON media_db.* TO 'ecommerce'@'%';
FLUSH PRIVILEGES;
