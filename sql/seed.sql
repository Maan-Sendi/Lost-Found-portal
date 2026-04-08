USE lostfound;

INSERT IGNORE INTO terminals(name) VALUES
('Terminal 1'),('Terminal 2'),('Terminal 3'),
('Gate Area'),('Security'),('Baggage Claim');

INSERT INTO users(full_name, username, password_hash, role, phone, email)
VALUES ('Admin', 'admin', '$2y$10$IatnWOTmrGS6YUaSo1qPG..1MDB8N8bYOkp.nEwwmpYANZeyyZJKK', 'admin', '0500000000', 'admin@example.com');
