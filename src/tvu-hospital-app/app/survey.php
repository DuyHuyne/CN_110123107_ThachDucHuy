<?php
declare(strict_types=1);

function saveSurvey(bool $guest): void {
    global $db,$user;
    if ($guest && $user) fail('Bạn đã đăng nhập. Vui lòng sử dụng chức năng đánh giá trong tài khoản bệnh nhân.');
    if (!$guest) requireRole(['patient']);
    $pid=$guest?null:patientId();
    $sid=serviceId();
    if ($guest && postedText('website',200)!=='') fail('Không thể gửi biểu mẫu.');
    $criteria=q('SELECT * FROM criteria WHERE active=1 ORDER BY id')->fetchAll();
    if (!$criteria) fail('Chưa có tiêu chí đang áp dụng.');
    $scores=$_POST['scores']??[];
    if (!is_array($scores)) fail('Điểm không hợp lệ.');
    foreach ($criteria as $c) if (!isset($scores[$c['id']]) || !is_string($scores[$c['id']]) || !in_array($scores[$c['id']],['1','2','3','4','5'],true)) fail('Chấm đủ tất cả tiêu chí từ 1 đến 5.');
    $comment=postedText('comment',4000);
    $db->beginTransaction();
    if ($guest) {
        // Khách không cung cấp tên/số điện thoại nên giới hạn theo IP.
        // Không dựa trên X-Forwarded-For do khách có thể tự giả mạo header này.
        $limits=[
            [hash('sha256','ip|'.($_SERVER['REMOTE_ADDR']??'unknown')),3600,10],
        ];
        foreach ($limits as [$key,$window,$max]) {
            q('INSERT IGNORE INTO guest_review_limits(limit_key,window_start,attempts) VALUES(?,NOW(),0)',[$key]);
            $limit=q('SELECT * FROM guest_review_limits WHERE limit_key=? FOR UPDATE',[$key])->fetch();
            if (strtotime($limit['window_start'])<=time()-$window) {
                q('UPDATE guest_review_limits SET attempts=0,window_start=NOW() WHERE limit_key=?',[$key]); $limit['attempts']=0;
            }
            if ((int)$limit['attempts']>=$max) fail('Có quá nhiều đánh giá từ kết nối này. Vui lòng thử lại sau một giờ.');
            q('UPDATE guest_review_limits SET attempts=attempts+1 WHERE limit_key=?',[$key]);
        }
    } else {
        enforcePatientServiceDepartment($pid,$sid);
        if (q('SELECT id FROM evaluations WHERE patient_id=? AND service_id=? AND created_at>=DATE_SUB(NOW(),INTERVAL 1 DAY)',[$pid,$sid])->fetch()) fail('Bạn đã đánh giá dịch vụ này trong 24 giờ qua.');
    }
    q('INSERT INTO evaluations(patient_id,service_id,comment,anonymous) VALUES(?,?,?,?)',[$pid,$sid,$comment,$guest?0:(isset($_POST['anonymous'])?1:0)]);
    $id=(int)$db->lastInsertId();
    foreach ($criteria as $c) q('INSERT INTO evaluation_details(evaluation_id,criteria_id,criteria_label,score) VALUES(?,?,?,?)',[$id,$c['id'],$c['name'],(int)$scores[$c['id']]]);
    $db->commit();
    $_SESSION['flash']='Cảm ơn bạn. Phiếu đánh giá đã được gửi thành công.';
    go($guest?'guest-survey':'survey');
}

function saveGuestFeedback(): void {
    global $db,$user;
    if ($user) fail('Bạn đã đăng nhập. Vui lòng gửi phản hồi trong tài khoản.');
    $service=serviceId();
    if (postedText('feedback_website',200)!=='') fail('Không thể gửi biểu mẫu.');
    $type=choice('type',['Góp ý','Khiếu nại','Phản ánh','Khen ngợi']);
    $priority=choice('priority',['Bình thường','Quan trọng','Khẩn cấp']);
    $title=textInput('title',200);
    $content=textInput('content',4000);

    $db->beginTransaction();
    $limits=[
        [hash('sha256','ip|'.($_SERVER['REMOTE_ADDR']??'unknown')),3600,10],
    ];
    foreach ($limits as [$key,$window,$max]) {
        q('INSERT IGNORE INTO guest_review_limits(limit_key,window_start,attempts) VALUES(?,NOW(),0)',[$key]);
        $limit=q('SELECT * FROM guest_review_limits WHERE limit_key=? FOR UPDATE',[$key])->fetch();
        if (strtotime($limit['window_start'])<=time()-$window) {
            q('UPDATE guest_review_limits SET attempts=0,window_start=NOW() WHERE limit_key=?',[$key]);
            $limit['attempts']=0;
        }
        if ((int)$limit['attempts']>=$max) fail('Có quá nhiều biểu mẫu từ kết nối này. Vui lòng thử lại sau một giờ.');
        q('UPDATE guest_review_limits SET attempts=attempts+1 WHERE limit_key=?',[$key]);
    }
    q('INSERT INTO feedbacks(patient_id,service_id,type,priority,title,content) VALUES(NULL,?,?,?,?,?)',[$service,$type,$priority,$title,$content]);
    $db->commit();
    $_SESSION['flash']='Cảm ơn bạn. Góp ý đã được gửi đến bệnh viện.';
    go('guest-survey');
}
