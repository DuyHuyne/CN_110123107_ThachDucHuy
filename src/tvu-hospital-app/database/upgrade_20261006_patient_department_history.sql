-- Lưu các đợt điều trị theo khoa. Ngày bắt đầu lịch sử cũ để NULL vì không có dữ liệu đáng tin cậy.
CREATE TABLE IF NOT EXISTS patient_department_history (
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

INSERT INTO patient_department_history(patient_id,department_id,started_on,ended_on)
SELECT p.id,p.department_id,NULL,NULL
FROM patients p
WHERE p.department_id IS NOT NULL
  AND NOT EXISTS (
   SELECT 1 FROM patient_department_history h WHERE h.patient_id=p.id
  );
