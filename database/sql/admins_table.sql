CREATE TABLE IF NOT EXISTS admins (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    username VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    phone VARCHAR(30) NULL,
    photo VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO admins (name, username, password, email, phone, photo)
VALUES (
    'Super Admin',
    'admin',
    '$2y$10$G8GY.caWQrAKaZEJHPuWa.eL/xZToUGZ.a2AwmHXoEAeolrFuVDTy',
    'admin@signdb.local',
    '+8801700000000',
    NULL
)
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    password = VALUES(password),
    email = VALUES(email),
    phone = VALUES(phone),
    photo = VALUES(photo);
