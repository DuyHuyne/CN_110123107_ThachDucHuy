<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
if (!is_file(__DIR__.'/../config.php')) exit("Sao chép config.example.php thành config.php trước.\n");
$c=require __DIR__.'/../config.php';
$db=new PDO($c['dsn'],$c['user'],$c['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
if ($db->query('SHOW TABLES')->fetch()) exit("Database không rỗng. Dừng để tránh ghi đè dữ liệu.\n");
echo "Email quản trị: "; $email=trim(fgets(STDIN));
echo "Tên quản trị: "; $name=trim(fgets(STDIN));
echo "Mật khẩu mới (tối thiểu 8 ký tự; ký tự sẽ hiện khi gõ): "; $password=trim(fgets(STDIN));
if (!filter_var($email,FILTER_VALIDATE_EMAIL) || $name==='' || strlen($password)<8) exit("Thông tin không hợp lệ. Chưa cài đặt.\n");
$db->exec(file_get_contents(__DIR__.'/../database/schema.sql'));
$username=strtolower((string)strtok($email,'@'));
$s=$db->prepare('INSERT INTO users(name,username,email,password_hash,role) VALUES(?,?,?,?,?)');
$s->execute([$name,$username,$email,password_hash($password,PASSWORD_DEFAULT),'admin']);
foreach (['Khoa Nội','Khoa Ngoại','Khoa Nhi','Khoa Sản','Khoa Khám bệnh'] as $dept) {
    $db->prepare('INSERT INTO departments(name) VALUES(?)')->execute([$dept]);
    $id=$db->lastInsertId();
    $db->prepare('INSERT INTO services(department_id,name) VALUES(?,?)')->execute([$id,'Khám bệnh']);
}
foreach (['Thái độ phục vụ','Thời gian chờ','Cơ sở vật chất','Vệ sinh','Mức độ tư vấn'] as $name) $db->prepare('INSERT INTO criteria(name) VALUES(?)')->execute([$name]);
echo "Cài đặt xong. Danh mục khoa/dịch vụ là dữ liệu mẫu cho đồ án, không phải danh mục chính thức.\n";
