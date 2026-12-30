-- MySQL 8 hoặc MariaDB 10.4+, InnoDB. Chạy trong database mới tvu_hospital.
CREATE TABLE departments (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(150) NOT NULL UNIQUE,
 active TINYINT NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE services (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 department_id INT UNSIGNED NOT NULL,
 name VARCHAR(150) NOT NULL,
 active TINYINT NOT NULL DEFAULT 1,
 FOREIGN KEY (department_id) REFERENCES departments(id),
 UNIQUE (department_id, name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE users (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(150) NOT NULL,
 username VARCHAR(80) NOT NULL UNIQUE,
 email VARCHAR(190) NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 role ENUM('admin','staff','manager','patient') NOT NULL,
 department_id INT UNSIGNED NULL,
 active TINYINT NOT NULL DEFAULT 1,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (department_id) REFERENCES departments(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE patients (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id INT UNSIGNED NOT NULL UNIQUE,
 code VARCHAR(40) NOT NULL UNIQUE,
 phone VARCHAR(30) NOT NULL DEFAULT '',
 birth_date DATE NULL,
 gender VARCHAR(10) NOT NULL DEFAULT '',
 department_id INT UNSIGNED NULL,
 condition_summary VARCHAR(500) NOT NULL DEFAULT '',
 admission_date DATE NULL,
 treatment_status VARCHAR(30) NOT NULL DEFAULT 'Chưa cập nhật',
 FOREIGN KEY (department_id) REFERENCES departments(id),
 FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE patient_department_history (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 patient_id INT UNSIGNED NOT NULL,
 department_id INT UNSIGNED NOT NULL,
 started_on DATE NULL,
 ended_on DATE NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (patient_id) REFERENCES patients(id),
 FOREIGN KEY (department_id) REFERENCES departments(id),
 INDEX (patient_id, ended_on, started_on),
 INDEX (department_id, started_on)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE criteria (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(150) NOT NULL UNIQUE,
 active TINYINT NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE evaluations (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 patient_id INT UNSIGNED NULL,
 service_id INT UNSIGNED NOT NULL,
 comment TEXT NOT NULL,
 anonymous TINYINT NOT NULL DEFAULT 0,
 status ENUM('Mới','Đã xem','Đã ghi nhận','Đã xử lý') NOT NULL DEFAULT 'Mới',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (patient_id) REFERENCES patients(id),
 FOREIGN KEY (service_id) REFERENCES services(id),
 INDEX (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE evaluation_details (
 evaluation_id INT UNSIGNED NOT NULL,
 criteria_id INT UNSIGNED NOT NULL,
 criteria_label VARCHAR(150) NOT NULL,
 score TINYINT UNSIGNED NOT NULL,
 PRIMARY KEY (evaluation_id, criteria_id),
 FOREIGN KEY (evaluation_id) REFERENCES evaluations(id),
 FOREIGN KEY (criteria_id) REFERENCES criteria(id),
 CHECK (score BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE feedbacks (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 patient_id INT UNSIGNED NULL,
 service_id INT UNSIGNED NOT NULL,
 type ENUM('Góp ý','Khiếu nại','Phản ánh','Khen ngợi') NOT NULL,
 priority ENUM('Bình thường','Quan trọng','Khẩn cấp') NOT NULL DEFAULT 'Bình thường',
 title VARCHAR(200) NOT NULL,
 content TEXT NOT NULL,
 status ENUM('Mới tiếp nhận','Đang xử lý','Đã xử lý') NOT NULL DEFAULT 'Mới tiếp nhận',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 resolved_at DATETIME NULL,
 FOREIGN KEY (patient_id) REFERENCES patients(id),
 FOREIGN KEY (service_id) REFERENCES services(id),
 INDEX (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE feedback_process (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 feedback_id INT UNSIGNED NOT NULL,
 staff_id INT UNSIGNED NOT NULL,
 old_status VARCHAR(40) NOT NULL,
 new_status VARCHAR(40) NOT NULL,
 note TEXT NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (feedback_id) REFERENCES feedbacks(id),
 FOREIGN KEY (staff_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE login_attempts (
 login_key CHAR(64) PRIMARY KEY,
 attempts INT NOT NULL DEFAULT 0,
 window_start DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE activity_logs (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 actor_user_id INT UNSIGNED NULL,
 actor_name VARCHAR(150) NULL,
 actor_role VARCHAR(20) NULL,
 event VARCHAR(100) NOT NULL,
 details TEXT NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX (created_at),
 INDEX (actor_user_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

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
CREATE TABLE IF NOT EXISTS guest_feedback_contacts (
 feedback_id INT UNSIGNED PRIMARY KEY,
 name VARCHAR(150) NOT NULL,
 phone VARCHAR(30) NOT NULL,
 FOREIGN KEY (feedback_id) REFERENCES feedbacks(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
