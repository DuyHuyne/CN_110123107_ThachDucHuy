-- NÂNG CẤP DATABASE ĐANG CÓ DỮ LIỆU. Chạy MỘT LẦN trong phpMyAdmin.
-- Sao lưu database trước khi chạy. KHÔNG import lại schema.sql.
ALTER TABLE patients
 ADD COLUMN birth_date DATE NULL,
 ADD COLUMN gender VARCHAR(10) NOT NULL DEFAULT '',
 ADD COLUMN department_id INT UNSIGNED NULL,
 ADD COLUMN condition_summary VARCHAR(500) NOT NULL DEFAULT '',
 ADD COLUMN admission_date DATE NULL,
 ADD COLUMN treatment_status VARCHAR(30) NOT NULL DEFAULT 'Chưa cập nhật',
 ADD CONSTRAINT fk_patients_treatment_department FOREIGN KEY (department_id) REFERENCES departments(id);
ALTER TABLE evaluations MODIFY COLUMN patient_id INT UNSIGNED NULL;

CREATE TABLE IF NOT EXISTS evaluation_contacts (
 evaluation_id INT UNSIGNED PRIMARY KEY,
 name VARCHAR(150) NOT NULL,
 phone VARCHAR(30) NOT NULL,
 FOREIGN KEY (evaluation_id) REFERENCES evaluations(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS guest_review_limits (
 limit_key CHAR(64) PRIMARY KEY,
 window_start DATETIME NOT NULL,
 attempts INT NOT NULL DEFAULT 0,
 INDEX (window_start)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
