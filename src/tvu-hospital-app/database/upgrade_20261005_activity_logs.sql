-- Thêm nhật ký hoạt động hệ thống. Có thể chạy lại an toàn.
CREATE TABLE IF NOT EXISTS activity_logs (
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
