-- Jalankan sebagai user root di MySQL sebelum membuka Dashboard / OLAP View
CREATE USER IF NOT EXISTS 'dashboard_ro'@'localhost' IDENTIFIED BY 'PasswordAmanKl4_2026!';
CREATE USER IF NOT EXISTS 'dashboard_ro'@'127.0.0.1' IDENTIFIED BY 'PasswordAmanKl4_2026!';
GRANT SELECT ON `adn_kl4-v2`.* TO 'dashboard_ro'@'localhost';
GRANT SELECT ON `adn_kl4-v2`.* TO 'dashboard_ro'@'127.0.0.1';
FLUSH PRIVILEGES;
