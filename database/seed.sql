PRAGMA foreign_keys = ON;

INSERT INTO customers (first_name, last_name, email, phone, address) VALUES
    ('Lanto', 'Rakoto', 'lanto@demo.test', '+261 34 12 345 67', 'Antananarivo'),
    ('Noro', 'Rabe', 'noro@demo.test', '+261 33 23 456 78', 'Antsirabe'),
    ('Mialy', 'Razan', 'mialy@demo.test', '+261 32 34 567 89', 'Toamasina');

INSERT INTO users (email, password_hash, role, customer_id) VALUES
    ('admin@saxia.test', '$2y$10$GQu.pZPiojAYzYX89/goeONVapBwJ2jTVOYiBeOdDpQovf3ES6r1G', 'admin', NULL),
    ('vendeuse@saxia.test', '$2y$10$GQu.pZPiojAYzYX89/goeONVapBwJ2jTVOYiBeOdDpQovf3ES6r1G', 'vendeuse', NULL),
    ('cliente@saxia.test', '$2y$10$GQu.pZPiojAYzYX89/goeONVapBwJ2jTVOYiBeOdDpQovf3ES6r1G', 'cliente', 1);

UPDATE users SET email_verified_at = CURRENT_TIMESTAMP;

INSERT INTO categories (name, description) VALUES
    ('Sac à main', 'Sacs élégants pour un usage quotidien'),
    ('Sac de soirée', 'Sacs élégants pour les sorties'),
    ('Sac à dos', 'Sacs pratiques pour les déplacements');

INSERT INTO products (category_id, name, description, price_ariary, stock) VALUES
    (1, 'Saxia Étoile', 'Sac à main bordeaux', 65000, 8),
    (1, 'Saxia Rose', 'Sac à main rose poudré', 72000, 5),
    (2, 'Saxia Nuit', 'Sac de soirée élégant', 80000, 4),
    (3, 'Saxia Voyage', 'Sac à dos pratique', 95000, 6);

INSERT INTO orders (customer_id, created_by, status, payment_status, total_ariary) VALUES
    (1, 2, 'confirme', 'paye', 137000),
    (2, 2, 'en_attente', 'non_paye', 80000),
    (1, 2, 'livre', 'paye', 95000);

INSERT INTO order_lines (order_id, product_id, quantity, unit_price_ariary) VALUES
    (1, 1, 1, 65000),
    (1, 2, 1, 72000),
    (2, 3, 1, 80000),
    (3, 4, 1, 95000);

INSERT INTO order_status_history (
    order_id, from_status, to_status, from_payment_status, to_payment_status, changed_by
)
SELECT id, NULL, status, NULL, payment_status, created_by FROM orders;
