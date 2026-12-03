CREATE DATABASE IF NOT EXISTS classbook_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE classbook_db;

--  Таблица ролей
CREATE TABLE roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE
);

INSERT INTO roles (id, name) VALUES (1, 'user'), (2, 'admin');

--  Таблица юзеров
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    role_id INT NOT NULL DEFAULT 1,
    login VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES roles(id)
);

--  Справочник видов 
CREATE TABLE album_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(100) NOT NULL,
    price DECIMAL(10, 2) NOT NULL
);

INSERT INTO album_types (title, price) VALUES
('Трюмо (3 разворота, твёрдая обложка)', 1800.00),
('Классик (10 страниц, индивидуальный портрет + виньетка)', 2600.00),
('Премиум (20 страниц, персональная фотосессия + общая)', 3900.00),
('Мини-бук для детского сада (6 страниц)', 1500.00);

--  Таблица заказов 
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    album_type_id INT NOT NULL,
    quantity INT NOT NULL CHECK (quantity > 0),
    shooting_date DATE NOT NULL,
    payment_method VARCHAR(50) NOT NULL,
    status ENUM('Новая', 'В работе', 'Готов', 'Отменена') NOT NULL DEFAULT 'Новая',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (album_type_id) REFERENCES album_types(id)
);

-- администратор (логин: admin, пароль: password)
INSERT INTO users (role_id, login, password, full_name, phone, email) VALUES
(2, 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Администратор КлассБук', '+79990000000', 'admin@classbook.ru');

USE classbook_db;

-- поле комментария 
ALTER TABLE orders
    ADD COLUMN comment VARCHAR(255) NULL AFTER payment_method,
    ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

-- индексы 
CREATE INDEX idx_orders_status ON orders(status);
CREATE INDEX idx_orders_shooting_date ON orders(shooting_date);
CREATE INDEX idx_users_full_name ON users(full_name);