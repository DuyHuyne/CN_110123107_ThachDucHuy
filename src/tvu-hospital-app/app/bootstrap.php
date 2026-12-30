<?php
declare(strict_types=1);
date_default_timezone_set('Asia/Ho_Chi_Minh');
if (!is_file(__DIR__.'/../config.php')) {
    http_response_code(503);
    exit('Chưa cấu hình. Xem DEPLOY.txt: sao chép config.example.php thành config.php và nhập database.');
}
$config = require __DIR__.'/../config.php';
session_set_cookie_params(['httponly'=>true,'secure'=>$config['secure_cookie'],'samesite'=>'Lax']);
ini_set('session.use_strict_mode','1');
session_start();
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');
header('Content-Type: text/html; charset=UTF-8');
header("Content-Security-Policy: default-src 'self'; style-src 'self'; script-src 'self'; img-src 'self' data:; form-action 'self'; frame-ancestors 'none'");
try {
    $db = new PDO($config['dsn'],$config['user'],$config['password'],[
        PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES=>false,
    ]);
    $db->exec("SET time_zone = '+07:00'");
} catch (Throwable $e) {
    error_log($e->getMessage()); http_response_code(503);
    exit('Không kết nối được MySQL. Kiểm tra config.php và dịch vụ MySQL; không gửi mật khẩu lên chat.');
}
function q(string $sql, array $args=[]): PDOStatement {
    global $db; $s=$db->prepare($sql); $s->execute($args); return $s;
}
function auditLog(string $event, array $details=[], ?array $actor=null): void {
    global $user;
    $actor??=is_array($user)?$user:null;
    $json=json_encode($details,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
    q('INSERT INTO activity_logs(actor_user_id,actor_name,actor_role,event,details) VALUES(?,?,?,?,?)',[
        $actor['id']??null,
        $actor['name']??null,
        $actor['role']??null,
        $event,
        $json,
    ]);
}
function h($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function go(string $page='dashboard'): void { header('Location: index.php?page='.rawurlencode($page)); exit; }
function fail(string $message): void { throw new InvalidArgumentException($message); }
function textInput(string $key, int $max=200): string {
    $v=trim((string)($_POST[$key]??''));
    if ($v==='' || mb_strlen($v)>$max) fail('Trường '.$key.' cần từ 1 đến '.$max.' ký tự.');
    return $v;
}
function choice(string $key, array $values): string {
    $v=(string)($_POST[$key]??''); if (!in_array($v,$values,true)) fail('Giá trị không hợp lệ: '.$key); return $v;
}
function requireRole(array $roles): void {
    global $user; if (!$user || !in_array($user['role'],$roles,true)) { http_response_code(403); exit('Bạn không có quyền thực hiện thao tác này.'); }
}
function token(): string {
    $_SESSION['csrf']??=bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="'.h($_SESSION['csrf']).'">';
}
function patientId(): int {
    global $user; $p=q('SELECT id FROM patients WHERE user_id=?',[$user['id']])->fetch();
    if (!$p) fail('Tài khoản chưa có hồ sơ bệnh nhân.'); return (int)$p['id'];
}
function serviceId(): int {
    $id=(int)($_POST['service_id']??0);
    if ($id<=0) fail('Vui lòng chọn khoa / dịch vụ trước khi gửi.');
    if (!q('SELECT s.id FROM services s JOIN departments d ON d.id=s.department_id WHERE s.id=? AND s.active=1 AND d.active=1',[$id])->fetch()) fail('Dịch vụ không hoạt động.');
    return $id;
}
// Quyền được kiểm tra lại từ database mỗi request, không tin role từ trình duyệt.
$user=isset($_SESSION['uid']) ? q('SELECT * FROM users WHERE id=? AND active=1',[$_SESSION['uid']])->fetch() : false;
if (!$user) unset($_SESSION['uid']);
$roles=['admin'=>'Quản trị viên','staff'=>'Nhân viên','manager'=>'Ban quản lý','patient'=>'Bệnh nhân'];
$error='';

require_once __DIR__.'/patient.php';
require_once __DIR__.'/survey.php';
