CREATE USER IF NOT EXISTS 'phandalverse'@'172.21.0.%' IDENTIFIED BY '';
GRANT ALL PRIVILEGES ON my_phandalverse.* TO 'phandalverse'@'172.21.0.%';
FLUSH PRIVILEGES;
