<?php
requireRole(['admin','manager','staff']);
$from=(string)($_GET['from']??date('Y-m-01')); $to=(string)($_GET['to']??date('Y-m-d'));
foreach ([$from,$to] as $date) {
    $dt=DateTimeImmutable::createFromFormat('!Y-m-d',$date);
    if (!$dt || $dt->format('Y-m-d')!==$date) { http_response_code(400); exit('Ngày không hợp lệ.'); }
}
if ($from>$to) { http_response_code(400); exit('Ngày bắt đầu phải trước ngày kết thúc.'); }
$dept=(int)($_GET['department_id']??0);
if ($user['role']==='staff') $dept=(int)$user['department_id'];
$params=[$from,$to]; $where='e.created_at>=? AND e.created_at<DATE_ADD(?,INTERVAL 1 DAY)';
if ($dept) { $where.=' AND d.id=?'; $params[]=$dept; }
$join=' FROM evaluations e JOIN services s ON s.id=e.service_id JOIN departments d ON d.id=s.department_id JOIN (SELECT evaluation_id,AVG(score) AS score FROM evaluation_details GROUP BY evaluation_id) x ON x.evaluation_id=e.id ';
$summary=q('SELECT COUNT(*) AS count,AVG(x.score) AS average,SUM(x.score>=4) AS satisfied'.$join.'WHERE '.$where,$params)->fetch();
$report=q('SELECT d.name AS department,s.name AS service,COUNT(*) AS count,ROUND(AVG(x.score),2) AS score'.$join.'WHERE '.$where.' GROUP BY d.id,d.name,s.id,s.name ORDER BY d.name,s.name',$params)->fetchAll();
$byCriteria=q('SELECT ed.criteria_label,COUNT(*) AS count,ROUND(AVG(ed.score),2) AS score FROM evaluation_details ed JOIN evaluations e ON e.id=ed.evaluation_id JOIN services s ON s.id=e.service_id JOIN departments d ON d.id=s.department_id WHERE '.$where.' GROUP BY ed.criteria_id,ed.criteria_label ORDER BY ed.criteria_id',$params)->fetchAll();
$trend=q("SELECT DATE_FORMAT(e.created_at,'%Y-%m-%d') AS day,ROUND(AVG(x.score),2) AS score".$join.'WHERE '.$where.' GROUP BY day ORDER BY day',$params)->fetchAll();
$fp=[$from,$to]; $fw='f.created_at>=? AND f.created_at<DATE_ADD(?,INTERVAL 1 DAY)';
if ($dept) {$fw.=' AND s.department_id=?';$fp[]=$dept;}
$pending=q("SELECT COUNT(*) FROM feedbacks f JOIN services s ON s.id=f.service_id WHERE $fw AND f.status IN ('Mới tiếp nhận','Đang xử lý')",$fp)->fetchColumn();
if (($_GET['export']??'')==='csv') {
    header('Content-Type: text/csv; charset=UTF-8'); header('Content-Disposition: attachment; filename="tvu-report.csv"');
    $out=fopen('php://output','w'); fwrite($out,"\xEF\xBB\xBF");
    fputcsv($out,['Khoa / phòng','Dịch vụ','Số phiếu','Điểm trung bình'],';', '"', '');
    foreach ($report as $row) {
        foreach ($row as &$v) if (preg_match('/^[\s]*[=+@-]/u',(string)$v)) $v="'".$v;
        unset($v); fputcsv($out,array_values($row),';','"','');
    }
    fclose($out); exit;
}
