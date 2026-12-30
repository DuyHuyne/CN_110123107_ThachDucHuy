<?php if (!isset($user) || $user['role']!=='admin') {http_response_code(403); exit;} ?>
<section class="card"><h2>Tạo QR theo dịch vụ</h2><p>QR dẫn đến khảo sát đã chọn sẵn dịch vụ. Có thể gửi không cần tài khoản, bắt buộc nhập họ tên và số điện thoại; tạo mã QR không gửi URL đến bên thứ ba.</p>
<label>Địa chỉ hệ thống cho người quét (HTTPS khi dùng hosting)<input id="qr-base" type="url" placeholder="https://tenmiencuaban.vn/index.php"></label>
<p class="muted">Nếu dùng XAMPP, thay localhost bằng IP máy tính trong mạng LAN để điện thoại truy cập được. Không dùng địa chỉ demo Sites vì bản đó chưa kết nối MySQL.</p>
<label>Dịch vụ<select id="qr-service"><?php foreach ($services as $s): ?><option value="<?=h($s['id'])?>" <?=((int)($_GET['service']??0)===(int)$s['id'])?'selected':''?>><?=h($s['department'].' — '.$s['name'])?></option><?php endforeach ?></select></label>
<button type="button" id="make-qr">Tạo mã QR</button><p id="qr-message" role="status"></p><canvas id="qr-canvas" aria-label="Mã QR khảo sát"></canvas><p><a id="qr-link" hidden>Mở liên kết khảo sát</a></p><a id="qr-download" download="dh-khao-sat.png" hidden>Tải QR PNG</a></section>
<script src="qr.bundle.js" defer></script>
