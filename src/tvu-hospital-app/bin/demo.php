<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') {http_response_code(403);exit;}
$c=require __DIR__.'/../config.php';
$db=new PDO($c['dsn'],$c['user'],$c['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$db->exec("SET time_zone = '+07:00'");
if ($db->query("SELECT id FROM users WHERE email='patient-demo@example.test'")->fetch()) exit("Dữ liệu demo đã tồn tại. Không ghi đè.\n");
$services=$db->query('SELECT id,department_id FROM services WHERE active=1')->fetchAll();
$criteria=$db->query('SELECT id,name FROM criteria WHERE active=1')->fetchAll();
if (!$services || !$criteria) exit("Cần ít nhất một dịch vụ và một tiêu chí.\n");
echo "Chỉ chạy trên database đồ án. Nhập DEMO để thêm dữ liệu giả: ";
if (trim(fgets(STDIN))!=='DEMO') exit("Đã hủy.\n");
$password=bin2hex(random_bytes(9));
try {
    $db->beginTransaction();
    $insert=$db->prepare('INSERT INTO users(name,username,email,password_hash,role,department_id) VALUES(?,?,?,?,?,?)');
    $insert->execute(['Bệnh nhân Mẫu','patient-demo','patient-demo@example.test',password_hash($password,PASSWORD_DEFAULT),'patient',null]);
    $uid=$db->lastInsertId();
    $db->prepare('INSERT INTO patients(user_id,code) VALUES(?,?)')->execute([$uid,'BN-DEMO']);
    $pid=$db->lastInsertId();
    $insert->execute(['Nhân viên Mẫu','staff-demo','staff-demo@example.test',password_hash($password,PASSWORD_DEFAULT),'staff',$services[0]['department_id']]);
    $insert->execute(['Quản lý Mẫu','manager-demo','manager-demo@example.test',password_hash($password,PASSWORD_DEFAULT),'manager',null]);
    for($i=1;$i<=15;$i++) {
        $sid=$services[($i-1)%count($services)]['id'];
        $db->prepare('INSERT INTO evaluations(patient_id,service_id,comment,anonymous,created_at) VALUES(?,?,?,?,DATE_SUB(NOW(),INTERVAL ? DAY))')->execute([$pid,$sid,'Dữ liệu giả phục vụ kiểm thử đồ án.',($i%3===0)?1:0,$i]);
        $eid=$db->lastInsertId();
        foreach($criteria as $criterion) $db->prepare('INSERT INTO evaluation_details VALUES(?,?,?,?)')->execute([$eid,$criterion['id'],$criterion['name'],(($i+(int)$criterion['id'])%5)+1]);
    }
    $db->prepare('INSERT INTO feedbacks(patient_id,service_id,type,priority,title,content) VALUES(?,?,?,?,?,?)')->execute([$pid,$services[0]['id'],'Góp ý','Bình thường','[MẪU] Bổ sung ghế ngồi','Dữ liệu giả. Mong bổ sung ghế cho khu vực chờ.']);
    $db->commit();
    echo "Đã thêm 15 phiếu và 1 phản hồi giả.\nTài khoản: patient-demo@example.test / staff-demo@example.test / manager-demo@example.test\nMật khẩu tạm chung: $password\nĐổi mật khẩu sau đăng nhập; không dùng các tài khoản này cho dữ liệu thật.\n";
} catch(Throwable $e) {
    if($db->inTransaction())$db->rollBack();throw $e;
}
