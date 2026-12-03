USE classbook_db;

-- поле комментария 
ALTER TABLE orders
    ADD COLUMN comment VARCHAR(255) NULL AFTER payment_method,
    ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

-- индексы 
CREATE INDEX idx_orders_status ON orders(status);
CREATE INDEX idx_orders_shooting_date ON orders(shooting_date);
CREATE INDEX idx_users_full_name ON users(full_name);