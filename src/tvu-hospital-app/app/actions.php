<?php
if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!isset($_POST['csrf'],$_SESSION['csrf']) || !is_string($_POST['csrf']) || !hash_equals($_SESSION['csrf'],$_POST['csrf'])) {
        http_response_code(419); exit('Phiên biểu mẫu hết hạn. Tải lại trang rồi thử lại.');
    }
    try {
        $action=is_string($_POST['action']??null)?$_POST['action']:'';
        if ($action==='login') {
            $username=strtolower(textInput('username',80));
            $key=hash('sha256',($_SERVER['REMOTE_ADDR']??'local').'|'.$username);
            $db->beginTransaction();
            q('INSERT IGNORE INTO login_attempts(login_key,window_start) VALUES(?,NOW())',[$key]);
            $attempt=q('SELECT * FROM login_attempts WHERE login_key=? FOR UPDATE',[$key])->fetch();
            if (strtotime($attempt['window_start'])<time()-900) {
                q('UPDATE login_attempts SET attempts=0,window_start=NOW() WHERE login_key=?',[$key]); $attempt['attempts']=0;
            }
            if ($attempt['attempts']>=5) { $db->commit(); auditLog('auth.login_rate_limited'); fail('Đã thử đăng nhập quá nhiều. Vui lòng đợi 15 phút.'); }
            q('UPDATE login_attempts SET attempts=attempts+1 WHERE login_key=?',[$key]); $db->commit();
            $u=q('SELECT * FROM users WHERE username=? AND active=1',[$username])->fetch();
            if (!$u || !password_verify((string)($_POST['password']??''),$u['password_hash'])) {
                auditLog('auth.login_failed');
                fail('Tên đăng nhập hoặc mật khẩu không đúng.');
            }
            q('DELETE FROM login_attempts WHERE login_key=?',[$key]);
            session_regenerate_id(true); $_SESSION['uid']=$u['id']; $_SESSION['csrf']=bin2hex(random_bytes(32));
            auditLog('auth.login_succeeded',[],$u);
            if ($u['role']==='patient' && !empty($_SESSION['pending_service'])) {
                $target=(int)$_SESSION['pending_service']; unset($_SESSION['pending_service']);
                header('Location: index.php?page=survey&service='.$target); exit;
            }
            go($u['role']==='patient'?'survey':'dashboard');
        }
        if ($action==='register') {
            if ($user) fail('Đăng xuất trước khi đăng ký.');
            $name=textInput('name',150); $username=strtolower(textInput('username',80)); $emailInput=$_POST['email']??'';
            if (!is_string($emailInput)) fail('Email không hợp lệ.');
            $emailInput=strtolower(trim($emailInput));
            if (mb_strlen($emailInput)>190 || ($emailInput!=='' && !filter_var($emailInput,FILTER_VALIDATE_EMAIL))) fail('Email cần đúng định dạng và tối đa 190 ký tự.');
            $email=$emailInput!==''?$emailInput:null; $pw=textInput('password',200);
            if (!preg_match('/^[a-z0-9][a-z0-9._-]{2,79}$/',$username) || strlen($pw)<8) fail('Tên đăng nhập hợp lệ và mật khẩu ít nhất 8 ký tự là bắt buộc.');
            $db->beginTransaction();
            q('INSERT INTO users(name,username,email,password_hash,role) VALUES(?,?,?,?,?)',[$name,$username,$email,password_hash($pw,PASSWORD_DEFAULT),'patient']);
            $id=(int)$db->lastInsertId(); savePatient($id,patientInput());
            auditLog('account.patient_registered',[],['id'=>$id,'name'=>$name,'role'=>'patient']);
            $db->commit(); $_SESSION['flash']='Đăng ký thành công. Bạn có thể đăng nhập.'; go('login');
        }
        if ($action==='guest_survey') saveSurvey(true);
        if ($action==='guest_feedback') saveGuestFeedback();
        requireRole(['admin','staff','manager','patient']);
        if ($action==='logout') { $_SESSION=[]; session_destroy(); go('login'); }
        if ($action==='password') {
            if (!password_verify((string)($_POST['old_password']??''),$user['password_hash'])) fail('Mật khẩu hiện tại không đúng.');
            $pw=textInput('password',200); if (strlen($pw)<8) fail('Mật khẩu mới cần ít nhất 8 ký tự.');
            q('UPDATE users SET password_hash=? WHERE id=?',[password_hash($pw,PASSWORD_DEFAULT),$user['id']]);
            auditLog('account.password_changed');
            session_regenerate_id(true); $_SESSION['flash']='Đã đổi mật khẩu.'; go('account');
        }
        if ($action==='update_patient_treatment') {
            requireRole(['staff']);
            $staffDepartment=(int)($user['department_id']??0);
            if (!$staffDepartment) fail('Tài khoản nhân viên chưa được gán khoa.');
            $patientIdText=postedText('patient_id',10,true);
            if (!ctype_digit($patientIdText) || (int)$patientIdText<=0) fail('Hồ sơ bệnh nhân không hợp lệ.');
            $departmentText=postedText('patient_department_id',10);
            if (!ctype_digit($departmentText) || (int)$departmentText<=0) fail('Vui lòng chọn khoa điều trị.');
            $departmentId=(int)$departmentText;
            $status=choice('treatment_status',['Chưa cập nhật','Ngoại trú','Đang nằm viện','Đã xuất viện']);
            $admission=optionalDate('admission_date');

            $db->beginTransaction();
            $patient=q('SELECT id,birth_date,department_id FROM patients WHERE id=? AND department_id=? FOR UPDATE',[(int)$patientIdText,$staffDepartment])->fetch();
            if (!$patient) fail('Bệnh nhân không thuộc khoa của bạn hoặc hồ sơ không tồn tại.');
            if (!q('SELECT id FROM departments WHERE id=? AND (active=1 OR id=?)',[$departmentId,$patient['department_id']])->fetch()) {
                fail('Khoa điều trị không tồn tại hoặc đã ngừng hoạt động.');
            }
            if ($patient['birth_date'] && $admission && $admission<$patient['birth_date']) fail('Ngày nhập viện không thể trước ngày sinh.');
            $previousDepartment=(int)$patient['department_id'];
            if ($previousDepartment!==$departmentId) {
                recordPatientDepartmentChange((int)$patientIdText,$previousDepartment,$departmentId);
            }
            q('UPDATE patients SET department_id=?,treatment_status=?,admission_date=? WHERE id=? AND department_id=?',
                [$departmentId,$status,$admission,(int)$patientIdText,$staffDepartment]);
            auditLog('patient.treatment_updated',[
                'patient_id'=>(int)$patientIdText,
                'previous_department_id'=>$previousDepartment,
                'department_id'=>$departmentId,
                'treatment_status'=>$status,
            ]);
            $db->commit();
            $_SESSION['flash']='Đã cập nhật thông tin điều trị bệnh nhân.';
            go('patients');
        }
        if ($action==='catalog') {
            requireRole(['admin']); $table=choice('table',['departments','services','criteria']);
            $name=textInput('name',150); $id=(int)($_POST['id']??0); $active=isset($_POST['active'])?1:0;
            if ($id) q("UPDATE $table SET name=?,active=? WHERE id=?",[$name,$active,$id]);
            elseif ($table==='services') {
                $dept=(int)($_POST['department_id']??0);
                if (!q('SELECT id FROM departments WHERE id=? AND active=1',[$dept])->fetch()) fail('Khoa không hợp lệ.');
                q('INSERT INTO services(name,department_id,active) VALUES(?,?,?)',[$name,$dept,$active]);
            } else q("INSERT INTO $table(name,active) VALUES(?,?)",[$name,$active]);
            $_SESSION['flash']='Đã lưu danh mục.'; go($table);
        }
        if ($action==='delete_service') {
            requireRole(['admin']);
            $id=(int)($_POST['id']??0);
            if ($id<=0) fail('Dịch vụ không hợp lệ.');
            if (q('SELECT id FROM evaluations WHERE service_id=? LIMIT 1',[$id])->fetch() || q('SELECT id FROM feedbacks WHERE service_id=? LIMIT 1',[$id])->fetch()) {
                fail('Không thể xóa dịch vụ đã có lịch sử. Hãy bỏ chọn Đang hoạt động để ngừng sử dụng.');
            }
            q('DELETE FROM services WHERE id=?',[$id]);
            $_SESSION['flash']='Đã xóa dịch vụ.'; go('services');
        }
        if ($action==='user') {
            requireRole(['admin']); $name=textInput('name',150); $username=strtolower(textInput('username',80)); $email=strtolower(textInput('email',190));
            $role=choice('role',['staff','manager','patient']); $pw=textInput('password',200);
            if (!preg_match('/^[a-z0-9][a-z0-9._-]{2,79}$/',$username) || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($pw)<8) fail('Tên đăng nhập hợp lệ, email hợp lệ và mật khẩu ít nhất 8 ký tự là bắt buộc.');
            $dept=$role==='staff'?(int)($_POST['department_id']??0):null;
            if ($role==='staff' && !q('SELECT id FROM departments WHERE id=? AND active=1',[$dept])->fetch()) fail('Chọn khoa cho nhân viên.');
            $db->beginTransaction();
            q('INSERT INTO users(name,username,email,password_hash,role,department_id) VALUES(?,?,?,?,?,?)',[$name,$username,$email,password_hash($pw,PASSWORD_DEFAULT),$role,$dept]);
            $id=(int)$db->lastInsertId();
            if ($role==='patient') savePatient($id,patientInput());
            auditLog('account.user_created',['user_id'=>$id,'role'=>$role]);
            $db->commit(); $_SESSION['flash']='Đã tạo tài khoản.'; go('users');
        }
        if ($action==='update_user') {
            requireRole(['admin']);
            $id=(int)($_POST['id']??0); $name=textInput('name',150); $username=strtolower(textInput('username',80)); $email=strtolower(textInput('email',190));
            $role=choice('role',['admin','staff','manager','patient']); $password=trim((string)($_POST['password']??''));
            if (!preg_match('/^[a-z0-9][a-z0-9._-]{2,79}$/',$username) || !filter_var($email,FILTER_VALIDATE_EMAIL)) fail('Tên đăng nhập hoặc email không hợp lệ.');
            if ($password!=='' && strlen($password)<8) fail('Mật khẩu mới cần ít nhất 8 ký tự.');
            $target=q('SELECT id,role FROM users WHERE id=?',[$id])->fetch();
            if (!$target) fail('Tài khoản không tồn tại.');
            if ((int)$target['id']===(int)$user['id'] && $role!=='admin') fail('Không thể đổi vai trò admin đang đăng nhập.');
            $dept=$role==='staff'?(int)($_POST['department_id']??0):null;
            if ($role==='staff' && !q('SELECT id FROM departments WHERE id=? AND active=1',[$dept])->fetch()) fail('Chọn khoa cho nhân viên.');
            $db->beginTransaction();
            q('UPDATE users SET name=?,username=?,email=?,role=?,department_id=?'.($password!==''?',password_hash=?':'').' WHERE id=?', $password!=='' ? [$name,$username,$email,$role,$dept,password_hash($password,PASSWORD_DEFAULT),$id] : [$name,$username,$email,$role,$dept,$id]);
            if ($role==='patient') {
                savePatient($id,patientInput());
            }
            auditLog('account.user_updated',['user_id'=>$id,'role'=>$role]);
            $db->commit(); $_SESSION['flash']='Đã cập nhật tài khoản.'; go('users');
        }
        if ($action==='toggle_user') {
            requireRole(['admin']); $id=(int)($_POST['id']??0);
            $target=q("SELECT id,active FROM users WHERE id=? AND role<>'admin'",[$id])->fetch();
            if ($target) {
                q("UPDATE users SET active=1-active WHERE id=? AND role<>'admin'",[$id]);
                auditLog('account.user_status_changed',['user_id'=>$id,'active'=>!(bool)$target['active']]);
            }
            go('users');
        }
        if ($action==='survey') saveSurvey(false);
        if ($action==='evaluation_status') {
            requireRole(['admin','staff']);
            $id=(int)($_POST['id']??0);
            $next=choice('evaluation_status',['Mới','Đã xem','Đã ghi nhận','Đã xử lý']);
            $e=q('SELECT e.*,s.department_id FROM evaluations e JOIN services s ON s.id=e.service_id WHERE e.id=?',[$id])->fetch();
            if (!$e || ($user['role']==='staff' && (int)$e['department_id']!==(int)$user['department_id'])) fail('Không có quyền cập nhật phiếu đánh giá này.');
            $transitions=['Mới'=>['Đã xem'],'Đã xem'=>['Đã ghi nhận'],'Đã ghi nhận'=>['Đã xử lý'],'Đã xử lý'=>[]];
            if ($next!==$e['status'] && !in_array($next,$transitions[$e['status']],true)) fail('Trạng thái phiếu đánh giá không hợp lệ. Hãy tải lại trang.');
            q('UPDATE evaluations SET status=? WHERE id=?',[$next,$id]);
            auditLog('evaluation.status_updated',['evaluation_id'=>$id,'from'=>$e['status'],'to'=>$next]);
            $_SESSION['flash']='Đã cập nhật trạng thái phiếu đánh giá.'; go('evaluations');
        }
        if ($action==='feedback') {
            requireRole(['patient']);
            $patient=(int)patientId();
            $service=serviceId();
            $type=choice('type',['Góp ý','Khiếu nại','Phản ánh','Khen ngợi']);
            $priority=choice('priority',['Bình thường','Quan trọng','Khẩn cấp']);
            $title=textInput('title',200);
            $content=textInput('content',4000);
            $db->beginTransaction();
            enforcePatientServiceDepartment($patient,$service);
            q('INSERT INTO feedbacks(patient_id,service_id,type,priority,title,content) VALUES(?,?,?,?,?,?)',[$patient,$service,$type,$priority,$title,$content]);
            $db->commit();
            $_SESSION['flash']='Đã ghi nhận phản hồi. Theo dõi tiến độ trong danh sách.'; go('feedback');
        }
        if ($action==='process') {
            requireRole(['admin','staff']); $id=(int)($_POST['id']??0); $next=choice('status',['Đang xử lý','Đã xử lý']); $note=trim((string)($_POST['note']??'')); if (mb_strlen($note)>4000) fail('Nội dung xử lý tối đa 4.000 ký tự.');
            $db->beginTransaction();
            $f=q('SELECT f.*,s.department_id FROM feedbacks f JOIN services s ON s.id=f.service_id WHERE f.id=? FOR UPDATE',[$id])->fetch();
            if (!$f || ($user['role']==='staff' && (int)$f['department_id']!==(int)$user['department_id'])) fail('Không có quyền xử lý phản hồi này.');
            $transitions=['Mới tiếp nhận'=>['Đang xử lý'],'Đang xử lý'=>['Đã xử lý'],'Đã xử lý'=>[]];
            if (!in_array($next,$transitions[$f['status']],true)) fail('Trạng thái đã thay đổi hoặc chuyển bước không hợp lệ. Hãy tải lại trang.');
            q("UPDATE feedbacks SET status=?,resolved_at=CASE WHEN ?='Đã xử lý' THEN NOW() ELSE resolved_at END WHERE id=?",[$next,$next,$id]);
            q('INSERT INTO feedback_process(feedback_id,staff_id,old_status,new_status,note) VALUES(?,?,?,?,?)',[$id,$user['id'],$f['status'],$next,$note]);
            auditLog('feedback.status_updated',['feedback_id'=>$id,'from'=>$f['status'],'to'=>$next]);
            $db->commit(); $_SESSION['flash']='Đã lưu trạng thái và lịch sử xử lý.'; go('feedback');
        }
        fail('Thao tác không hợp lệ.');
    } catch (Throwable $e) {
        if ($db->inTransaction()) $db->rollBack();
        if ($e instanceof InvalidArgumentException) $error=$e->getMessage();
        else { error_log($e->getMessage()); $error='Không lưu được. Kiểm tra email/tên bị trùng hoặc dữ liệu liên quan; chi tiết nằm trong log máy chủ.'; }
    }
}
