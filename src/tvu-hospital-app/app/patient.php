<?php
declare(strict_types=1);

function postedText(string $key, int $max, bool $required=false): string {
    $value=$_POST[$key]??'';
    if (!is_string($value)) fail('Dữ liệu biểu mẫu không hợp lệ.');
    $value=trim($value);
    if (($required && $value==='') || mb_strlen($value)>$max) fail('Vui lòng điền đúng thông tin ('.$key.').');
    return $value;
}
function phoneInput(bool $required=false): string {
    $phone=postedText('phone',30,$required);
    if ($phone==='') return '';
    $phone=preg_replace('/[\s.()\-]+/u','',$phone);
    // Chuẩn hóa số Việt Nam để cùng một số không gửi lặp qua +84 / 84 / 0.
    if (preg_match('/^(?:\+84|84)([1-9][0-9]{8,9})$/',$phone,$m)) $phone='0'.$m[1];
    if (!preg_match('/^0[1-9][0-9]{8,9}$/',$phone)) fail('Số điện thoại Việt Nam cần 10–11 chữ số, bắt đầu bằng 0 hoặc +84.');
    return $phone;
}
function optionalDate(string $key): ?string {
    $value=postedText($key,10);
    if ($value==='') return null;
    $date=DateTimeImmutable::createFromFormat('!Y-m-d',$value);
    if (!$date || $date->format('Y-m-d')!==$value || $value>date('Y-m-d') || $value<'1900-01-01') fail('Ngày sinh / ngày nhập viện không hợp lệ.');
    return $value;
}
function patientInput(): array {
    $phone=phoneInput();
    $birth=optionalDate('birth_date');
    $gender=choice('gender',['','Nam','Nữ','Khác']);
    $department=(int)($_POST['patient_department_id']??0);
    if ($department && !q('SELECT id FROM departments WHERE id=?',[$department])->fetch()) fail('Khoa điều trị không tồn tại.');
    $condition=postedText('condition_summary',500);
    $admission=optionalDate('admission_date');
    $status=choice('treatment_status',['Chưa cập nhật','Ngoại trú','Đang nằm viện','Đã xuất viện']);
    if ($status==='Đang nằm viện' && !$department) fail('Vui lòng chọn khoa bệnh nhân đang nằm viện.');
    if ($birth && $admission && $admission<$birth) fail('Ngày nhập viện không thể trước ngày sinh.');
    return [$phone,$birth,$gender,$department?:null,$condition,$admission,$status];
}
function savePatient(int $userId, array $values): void {
    $existing=q('SELECT id,department_id FROM patients WHERE user_id=? FOR UPDATE',[$userId])->fetch();
    q('INSERT INTO patients(user_id,code,phone,birth_date,gender,department_id,condition_summary,admission_date,treatment_status)
       VALUES(?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE phone=VALUES(phone),birth_date=VALUES(birth_date),gender=VALUES(gender),department_id=VALUES(department_id),condition_summary=VALUES(condition_summary),admission_date=VALUES(admission_date),treatment_status=VALUES(treatment_status)',
       array_merge([$userId,'BN'.str_pad((string)$userId,6,'0',STR_PAD_LEFT)],$values));
    $patientId=(int)($existing ? $existing['id'] : q('SELECT id FROM patients WHERE user_id=?',[$userId])->fetchColumn());
    $previousDepartment=$existing && $existing['department_id']!==null?(int)$existing['department_id']:null;
    $nextDepartment=$values[3]===null?null:(int)$values[3];
    if ($previousDepartment!==$nextDepartment) recordPatientDepartmentChange($patientId,$previousDepartment,$nextDepartment);
}
function recordPatientDepartmentChange(int $patientId, ?int $previousDepartment, ?int $nextDepartment): void {
    if ($previousDepartment===$nextDepartment) return;
    if ($previousDepartment!==null) {
        q("UPDATE patient_department_history
           SET ended_on=CASE WHEN started_on>=CURRENT_DATE THEN CURRENT_DATE ELSE DATE_SUB(CURRENT_DATE,INTERVAL 1 DAY) END
           WHERE patient_id=? AND department_id=? AND ended_on IS NULL",
            [$patientId,$previousDepartment]);
    }
    if ($nextDepartment!==null) {
        q('INSERT INTO patient_department_history(patient_id,department_id,started_on) VALUES(?,?,CURRENT_DATE)',
            [$patientId,$nextDepartment]);
    }
}
function patientDepartmentId(int $userId): ?int {
    $departmentId=q('SELECT department_id FROM patients WHERE user_id=?',[$userId])->fetchColumn();
    return $departmentId===false || $departmentId===null ? null : (int)$departmentId;
}
function patientDepartmentServices(array $services, ?int $departmentId): array {
    if ($departmentId===null) return $services;
    return array_values(array_filter(
        $services,
        static fn(array $service): bool => (int)$service['department_id']===(int)$departmentId
    ));
}
function enforcePatientServiceDepartment(int $patientId, int $serviceId): void {
    $patient=q('SELECT department_id FROM patients WHERE id=? FOR UPDATE',[$patientId])->fetch();
    if (!$patient) fail('Tài khoản chưa có hồ sơ bệnh nhân.');
    if ($patient['department_id']===null) return;
    $service=q('SELECT s.department_id FROM services s JOIN departments d ON d.id=s.department_id
        WHERE s.id=? AND s.active=1 AND d.active=1 FOR UPDATE',[$serviceId])->fetch();
    if (!$service) fail('Dịch vụ không hoạt động.');
    if ((int)$service['department_id']!==(int)$patient['department_id']) {
        fail('Bạn chỉ có thể chọn dịch vụ thuộc khoa điều trị của mình.');
    }
}
function renderPatientDepartmentHistory(int $patientId): void {
    $history=q('SELECT h.started_on,h.ended_on,d.name AS department_name
        FROM patient_department_history h
        JOIN departments d ON d.id=h.department_id
        WHERE h.patient_id=?
        ORDER BY (h.ended_on IS NULL) DESC,h.started_on DESC,h.id DESC',[$patientId])->fetchAll();
    ?>
    <?php if (!$history): ?><p>Chưa có lịch sử khoa điều trị.</p>
    <?php else: ?><div class="table-wrap"><table><thead><tr><th>Khoa</th><th>Thời gian</th><th>Số ngày</th><th>Trạng thái</th></tr></thead><tbody>
    <?php foreach ($history as $entry):
        $endDate=$entry['ended_on']??date('Y-m-d');
        $displayEndDate=date('d/m/Y',strtotime($endDate));
        $days=null;
        if ($entry['started_on']) {
            $start=new DateTimeImmutable($entry['started_on']);
            $end=new DateTimeImmutable($endDate);
            $days=max(1,(int)$start->diff($end)->format('%a')+1);
        }
        ?>
    <tr><td><?=h($entry['department_name'])?></td>
    <td><?=h($entry['started_on']?date('d/m/Y',strtotime($entry['started_on'])):'Chưa xác định')?> – <?=h($displayEndDate)?></td>
    <td><?=$days===null?'Chưa xác định':h($days.' ngày')?></td>
    <td><?=$entry['ended_on']?'Đã chuyển đi':'Đang điều trị'?></td></tr>
    <?php endforeach ?></tbody></table></div><?php endif ?>
    <?php
}
function patientFields(array $departments,array $patient=[]): void {
    $p=array_merge(['phone'=>'','birth_date'=>'','gender'=>'','department_id'=>'','condition_summary'=>'','admission_date'=>'','treatment_status'=>'Chưa cập nhật'],$patient);
    // Giữ lại các giá trị khi biểu mẫu lỗi, không dùng dữ liệu POST cho form khác.
    if ($_SERVER['REQUEST_METHOD']==='POST' && in_array($_POST['action']??'',['register','user','update_user'],true)
        && (!isset($patient['user_id']) || (int)($_POST['id']??0)===(int)$patient['user_id'])) {
        foreach ($p as $key=>$v) { $input=$key==='department_id'?'patient_department_id':$key; if (isset($_POST[$input]) && is_string($_POST[$input])) $p[$key]=$_POST[$input]; }
    }
    ?>
    <div class="columns patient-fields">
      <label>Số điện thoại<input type="tel" name="phone" maxlength="30" autocomplete="tel" value="<?=h($p['phone'])?>" placeholder="Ví dụ: 0901234567"></label>
      <label>Ngày sinh<input type="date" name="birth_date" min="1900-01-01" max="<?=h(date('Y-m-d'))?>" value="<?=h($p['birth_date'])?>"></label>
      <label>Giới tính<select name="gender"><?php foreach ([''=>'Chưa cung cấp','Nam'=>'Nam','Nữ'=>'Nữ','Khác'=>'Khác'] as $v=>$label): ?><option value="<?=h($v)?>" <?=$p['gender']===$v?'selected':''?>><?=h($label)?></option><?php endforeach ?></select></label>
      <label>Tình trạng điều trị<select name="treatment_status"><?php foreach (['Chưa cập nhật','Ngoại trú','Đang nằm viện','Đã xuất viện'] as $v): ?><option <?=$p['treatment_status']===$v?'selected':''?>><?=h($v)?></option><?php endforeach ?></select></label>
      <label>Khoa điều trị / khoa đang nằm viện<select name="patient_department_id"><option value="">Chưa cung cấp</option><?php foreach ($departments as $d): ?><option value="<?=h($d['id'])?>" <?=(int)$p['department_id']===(int)$d['id']?'selected':''?>><?=h($d['name'])?><?=$d['active']?'':' (ngừng tiếp nhận)'?></option><?php endforeach ?></select></label>
      <label>Ngày nhập viện<input type="date" name="admission_date" min="1900-01-01" max="<?=h(date('Y-m-d'))?>" value="<?=h($p['admission_date'])?>"></label>
    </div>
    <label>Bệnh / lý do điều trị (thông tin cơ bản)<textarea name="condition_summary" maxlength="500" placeholder="Ví dụ: đang điều trị viêm phổi"><?=h($p['condition_summary'])?></textarea></label>
    <p class="muted">Thông tin do người dùng hoặc quản trị viên cập nhật, không thay thế hồ sơ bệnh án. Hồ sơ đầy đủ chỉ bệnh nhân và quản trị viên được truy cập; nhân viên khoa chỉ xem thông tin bệnh nhân thuộc khoa mình và cập nhật thông tin điều trị.</p>
    <?php
}
