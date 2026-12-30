<?php
requireRole(['admin','manager']);
$id=(int)($_GET['id']??0);
$contact=q('SELECT e.id,e.anonymous,e.patient_id,COALESCE(ec.name,u.name) AS name,COALESCE(ec.phone,p.phone) AS phone FROM evaluations e LEFT JOIN evaluation_contacts ec ON ec.evaluation_id=e.id LEFT JOIN patients p ON p.id=e.patient_id LEFT JOIN users u ON u.id=p.user_id WHERE e.id=?',[$id])->fetch();
?>
<section class="card">
<?php if (!$contact): ?><h2>Không tìm thấy phiếu đánh giá.</h2>
<?php else: ?><span class="badge">THÔNG TIN LIÊN HỆ NỘI BỘ</span><h2>Phiếu #<?=h($contact['id'])?></h2>
<p>Họ tên: <b><?=h($contact['patient_id'] ? ($contact['name']??'Chưa cung cấp') : 'Bệnh nhân')?></b></p><p>Số điện thoại: <b><?=h($contact['patient_id'] ? ($contact['phone']?:'Chưa cung cấp') : 'Không thu thập')?></b></p>
<p>Hình thức gửi: <?=$contact['patient_id']?'Tài khoản bệnh nhân':'Không cần tài khoản'?>.</p><p>Hiển thị trong danh sách: <?=$contact['patient_id']?($contact['anonymous']?'Ẩn danh':'Có tên'):'Bệnh nhân'?>.</p>
<p class="muted">Thông tin liên hệ chỉ dành cho quản trị viên và ban quản lý. Nếu người gửi chọn ẩn danh, hãy giữ kín danh tính khi chuyển nội dung đánh giá cho bộ phận xử lý.</p>
<?php endif ?><p><a href="?page=evaluations">← Quay lại danh sách đánh giá</a></p></section>
