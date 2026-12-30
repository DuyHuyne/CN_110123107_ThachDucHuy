<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') { http_response_code(403); exit; }
$c=require __DIR__.'/../config.php';
$db=new PDO($c['dsn'],$c['user'],$c['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db->exec("SET time_zone = '+07:00'");
$lock='tvu-upgrade-20261002-'.substr(hash('sha256',(string)$db->query('SELECT DATABASE()')->fetchColumn()),0,20);
$stmt=$db->prepare('SELECT GET_LOCK(?,10)');$stmt->execute([$lock]);
if ((int)$stmt->fetchColumn()!==1) exit("Đang có một tiến trình nâng cấp khác. Thử lại sau.\n");
try {
    $columns=$db->query('SHOW COLUMNS FROM patients')->fetchAll(PDO::FETCH_COLUMN);
    $new=[
        'birth_date'=>'DATE NULL', 'gender'=>"VARCHAR(10) NOT NULL DEFAULT ''",
        'department_id'=>'INT UNSIGNED NULL', 'condition_summary'=>"VARCHAR(500) NOT NULL DEFAULT ''",
        'admission_date'=>'DATE NULL', 'treatment_status'=>"VARCHAR(30) NOT NULL DEFAULT 'Chưa cập nhật'",
    ];
    foreach ($new as $name=>$definition) if (!in_array($name,$columns,true)) $db->exec("ALTER TABLE patients ADD COLUMN $name $definition");
    $fk=$db->query("SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='patients' AND COLUMN_NAME='department_id' AND REFERENCED_TABLE_NAME='departments'")->fetchColumn();
    if (!$fk) $db->exec('ALTER TABLE patients ADD CONSTRAINT fk_patients_treatment_department FOREIGN KEY (department_id) REFERENCES departments(id)');
    $db->exec('ALTER TABLE evaluations MODIFY COLUMN patient_id INT UNSIGNED NULL');
    $db->exec('ALTER TABLE feedbacks MODIFY COLUMN patient_id INT UNSIGNED NULL');
    $sql=file_get_contents(__DIR__.'/../database/upgrade_20261002.sql');
    $db->exec(substr($sql,strpos($sql,'CREATE TABLE IF NOT EXISTS')));
    $guestFeedbackSql=file_get_contents(__DIR__.'/../database/upgrade_20261002_guest_feedback.sql');
    $db->exec(substr($guestFeedbackSql,strpos($guestFeedbackSql,'CREATE TABLE IF NOT EXISTS')));
    $activityLogSql=file_get_contents(__DIR__.'/../database/upgrade_20261005_activity_logs.sql');
    $db->exec($activityLogSql);
    $patientHistorySql=file_get_contents(__DIR__.'/../database/upgrade_20261006_patient_department_history.sql');
    $db->exec($patientHistorySql);
    $emailNullable=$db->query("SELECT IS_NULLABLE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users' AND COLUMN_NAME='email'")->fetchColumn();
    if ($emailNullable===false) throw new RuntimeException('Không tìm thấy cột users.email.');
    if ($emailNullable==='NO') {
        $optionalEmailSql=file_get_contents(__DIR__.'/../database/upgrade_20261007_optional_patient_email.sql');
        $db->exec($optionalEmailSql);
    }
    echo "Nâng cấp hoàn tất. Dữ liệu cũ được giữ nguyên. Có thể chạy lại lệnh này an toàn.\n";
} finally { $stmt=$db->prepare('SELECT RELEASE_LOCK(?)');$stmt->execute([$lock]); }
