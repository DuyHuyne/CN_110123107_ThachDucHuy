-- Cho phép bệnh nhân đăng ký không cần email; UNIQUE vẫn cho phép nhiều giá trị NULL.
ALTER TABLE users MODIFY COLUMN email VARCHAR(190) NULL;
