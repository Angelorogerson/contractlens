CREATE DATABASE IF NOT EXISTS contractlens_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS contractlens_e2e  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON contractlens_test.* TO 'contractlens'@'%';
GRANT ALL PRIVILEGES ON contractlens_e2e.*  TO 'contractlens'@'%';
FLUSH PRIVILEGES;
