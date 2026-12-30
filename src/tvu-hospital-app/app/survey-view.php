<?php
$guestSurvey=$page==='guest-survey';
$patientDepartmentId=$guestSurvey?null:patientDepartmentId((int)$user['id']);
$evaluationServices=$guestSurvey?$services:patientDepartmentServices($services,$patientDepartmentId);
$evaluationDefaultService=!$guestSurvey && $patientDepartmentId!==null && count($evaluationServices)===1
    ? (int)$evaluationServices[0]['id']
    : null;
$criteria=q('SELECT * FROM criteria WHERE active=1 ORDER BY id')->fetchAll();
$old=static fn(string $key)=>isset($_POST[$key]) && is_string($_POST[$key])?$_POST[$key]:'';
?>
<section class="card" <?=$guestSurvey?'id="guest-evaluation"':''?>>
<?php if ($guestSurvey): ?><span class="badge">KHÔNG CẦN TÀI KHOẢN</span><h2>Chia sẻ trải nghiệm của bạn</h2><p>Không cần nhập họ tên hoặc số điện thoại. Phiếu đánh giá công khai sẽ hiển thị tên mặc định “Bệnh nhân”.</p><?php endif ?>
<p>Chọn dịch vụ bạn đã sử dụng. 1 = Rất không hài lòng; 5 = Rất hài lòng.</p>
<form method="post">
<?=token()?><input type="hidden" name="action" value="<?=$guestSurvey?'guest_survey':'survey'?>">
<?php if ($guestSurvey): ?>
<div class="honeypot" aria-hidden="true"><label>Để trống trường này<input name="website" tabindex="-1" autocomplete="off"></label></div>
<?php endif ?>
<?php serviceSelect($evaluationServices,$evaluationDefaultService) ?>
<?php foreach ($criteria as $c): ?><fieldset><legend><?=h($c['name'])?></legend><div class="ratings"><?php for ($i=1;$i<=5;$i++): ?><label><input type="radio" name="scores[<?=h($c['id'])?>]" value="<?=$i?>" required <?=isset($_POST['scores']) && is_array($_POST['scores']) && ($_POST['scores'][$c['id']]??'')===(string)$i?'checked':''?>> <?=$i?> ★</label><?php endfor ?></div></fieldset><?php endforeach ?>
<label>Nhận xét (không bắt buộc)<textarea name="comment" maxlength="4000" placeholder="Điều bạn hài lòng hoặc mong bệnh viện cải thiện…"><?=h($old('comment'))?></textarea></label>
<?php if (!$guestSurvey): ?><div class="privacy-option"><label class="check"><input type="checkbox" name="anonymous" value="1" <?=isset($_POST['anonymous'])?'checked':''?>>Đánh giá ẩn danh</label><p class="muted">Không chọn: hiển thị tên trong danh sách đánh giá. Có chọn: hiển thị “Ẩn danh”. Hệ thống vẫn lưu thông tin tài khoản người gửi.</p></div><?php endif ?>
<button <?=(!$criteria || !$evaluationServices)?'disabled':''?>>Gửi đánh giá</button>
<?php if (!$criteria || !$evaluationServices): ?><p class="notice">Hiện chưa có đủ dịch vụ trong khoa điều trị hoặc tiêu chí để nhận đánh giá. Vui lòng quay lại sau.</p><?php endif ?>
</form>
<?php if ($guestSurvey): ?>
<p><a href="?page=login">Đăng nhập</a> · <a href="?page=register">Đăng ký tài khoản bệnh nhân</a></p>
</section>
<section class="card guest-feedback" id="guest-feedback">
<span class="badge">GÓP Ý / PHẢN HỒI</span><h2>Gửi góp ý không cần tài khoản</h2>
<p>Chia sẻ vấn đề hoặc đề xuất với bệnh viện. Không cần nhập họ tên hoặc số điện thoại; nội dung sẽ hiển thị với tên mặc định “Bệnh nhân”.</p>
<form method="post">
<?=token()?><input type="hidden" name="action" value="guest_feedback">
<div class="honeypot" aria-hidden="true"><label>Để trống trường này<input name="feedback_website" tabindex="-1" autocomplete="off"></label></div>
<label>Khoa / dịch vụ đã sử dụng<select name="service_id" required><option value="" disabled <?=empty($_POST['service_id']) && empty($_GET['service'])?'selected':''?>>Vui lòng chọn khoa / dịch vụ</option><?php foreach ($services as $s): ?><option value="<?=h($s['id'])?>" <?=(int)($_POST['service_id']??$_GET['service']??0)===(int)$s['id']?'selected':''?>><?=h($s['department'].' — '.$s['name'])?></option><?php endforeach ?></select></label>
<div class="columns"><label>Loại phản hồi<select name="type" required><?php foreach (['Góp ý','Khiếu nại','Phản ánh','Khen ngợi'] as $value): ?><option value="<?=h($value)?>" <?=($_POST['type']??'Góp ý')===$value?'selected':''?>><?=h($value)?></option><?php endforeach ?></select></label><label>Mức độ<select name="priority" required><?php foreach (['Bình thường','Quan trọng','Khẩn cấp'] as $value): ?><option value="<?=h($value)?>" <?=($_POST['priority']??'Bình thường')===$value?'selected':''?>><?=h($value)?></option><?php endforeach ?></select></label></div>
<label>Tiêu đề<input name="title" maxlength="200" required value="<?=h($old('title'))?>"></label>
<label>Nội dung<textarea name="content" maxlength="4000" required><?=h($old('content'))?></textarea></label>
<button <?=!$services?'disabled':''?>>Gửi góp ý / phản hồi</button>
<?php if (!$services): ?><p class="notice">Hiện chưa có dịch vụ đang hoạt động để nhận phản hồi.</p><?php endif ?>
</form>
<?php endif ?>
</section>
