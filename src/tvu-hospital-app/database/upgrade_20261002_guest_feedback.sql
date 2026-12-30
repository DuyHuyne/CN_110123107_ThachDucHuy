-- Bổ sung góp ý không cần tài khoản vào database hiện có.
-- Chạy một lần sau khi sao lưu database.
ALTER TABLE feedbacks MODIFY COLUMN patient_id INT UNSIGNED NULL;
CREATE TABLE IF NOT EXISTS guest_feedback_contacts (
 feedback_id INT UNSIGNED PRIMARY KEY,
 name VARCHAR(150) NOT NULL,
 phone VARCHAR(30) NOT NULL,
 FOREIGN KEY (feedback_id) REFERENCES feedbacks(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
