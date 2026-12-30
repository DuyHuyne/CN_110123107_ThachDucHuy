<?php
function serviceSelect(array $services, ?int $defaultServiceId=null): void
{
    $requestedService = (int) (
        $_POST['service_id']
        ?? $_GET['service']
        ?? $_SESSION['pending_service']
        ?? 0
    );
    $availableServiceIds=array_map(static fn(array $service): int => (int)$service['id'],$services);
    $selectedService=in_array($requestedService,$availableServiceIds,true)?$requestedService:0;
    if (!$selectedService && $defaultServiceId!==null && in_array($defaultServiceId,$availableServiceIds,true)) {
        $selectedService=$defaultServiceId;
    }
    ?>
    <label>
        Khoa / dịch vụ đã sử dụng
        <select id="service-select" name="service_id" required>
            <option value="" disabled <?= !$selectedService ? 'selected' : '' ?>>
                Vui lòng chọn khoa / dịch vụ
            </option>
            <?php foreach ($services as $service): ?>
                <option
                    value="<?= h($service['id']) ?>"
                    <?= $selectedService === (int) $service['id'] ? 'selected' : '' ?>
                >
                    <?= h($service['department'] . ' — ' . $service['name']) ?>
                </option>
            <?php endforeach ?>
        </select>
        <span id="service-error" class="error" role="alert" hidden>
            Vui lòng chọn khoa / dịch vụ trước khi gửi.
        </span>
    </label>
    <?php
}
?><!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=h($titles[$page])?> • Đánh giá chất lượng dịch vụ bệnh viện DH</title><link rel="stylesheet" href="style.css"><link rel="stylesheet" href="priority.css"><script defer src="app.js"></script></head><body>
<?php if ($user): ?><aside><div class="brand"><b>+</b><span>DH HOSPITAL<small>Đánh giá chất lượng dịch vụ bệnh viện DH</small></span></div><nav>
<?php $allowed = $user['role'] === 'patient' ? ['survey','evaluations','feedback','account'] : ($user['role'] === 'admin' ? ['dashboard','departments','services','criteria','users','activity-log','evaluations','feedback','reports','account'] : ($user['role'] === 'staff' ? ['dashboard','patients','evaluations','feedback','reports','account'] : ($user['role'] === 'manager' ? ['dashboard','users','evaluations','feedback','reports','account'] : ['dashboard','evaluations','feedback','reports','account'])));
    foreach ($allowed as $id): ?><a class="<?=$page === $id ? 'selected' : ''?>" href="?page=<?=h($id)?>"><?=h($titles[$id])?></a><?php endforeach ?></nav><div class="identity"><strong><?=h($user['name'])?></strong><small><?=h($roles[$user['role']])?></small><form method="post"><?=token()?><input type="hidden" name="action" value="logout"><button class="secondary">Đăng xuất</button></form></div></aside><?php endif ?>
<main class="<?=$user ? '' : 'guest'?>"><header><span>GIÁM SÁT CHẤT LƯỢNG DỊCH VỤ</span><small><?=h(date('d/m/Y'))?></small></header><h1><?=h($titles[$page])?></h1>
<?php if ($error): ?><div class="error" role="alert"><?=h($error)?></div><?php endif ?>
<?php if (isset($_SESSION['flash'])): ?><div class="success" role="status"><?=h($_SESSION['flash'])?></div><?php unset($_SESSION['flash']); endif ?>
<?php if ($page === 'qr') {
    require dirname(__DIR__, 3).'/public_html/qr-page.php';
} ?>
<?php if (in_array($page, ['login','register'], true)): ?>
<section class="card guest-cta"><span class="badge">KHÔNG CẦN TÀI KHOẢN</span><h2>Bạn muốn gửi nội dung nào?</h2><p>Chọn đánh giá dịch vụ hoặc gửi góp ý, phản hồi đến bệnh viện.</p><details class="guest-choice"><summary class="button-link">Chọn nội dung →</summary><div class="guest-choice-options"><a class="button-link" href="?page=guest-survey&amp;service=<?=h((int)($_SESSION['pending_service'] ?? 0))?>#guest-evaluation">Đánh giá dịch vụ</a><a class="button-link secondary" href="?page=guest-survey&amp;service=<?=h((int)($_SESSION['pending_service'] ?? 0))?>#guest-feedback">Góp ý / phản hồi</a></div></details></section>
<section class="card auth"><h2>Đánh giá chất lượng dịch vụ bệnh viện DH</h2><p><?=$page === 'login' ? 'Đăng nhập để sử dụng hệ thống.' : 'Tạo tài khoản bệnh nhân để đánh giá và theo dõi phản hồi.'?></p><form method="post"><?=token()?><input type="hidden" name="action" value="<?=h($page)?>">
<?php if ($page === 'register'): ?><label>Họ tên<input name="name" maxlength="150" required autocomplete="name" value="<?=h(is_string($_POST['name'] ?? null) ? $_POST['name'] : '')?>"></label><?php endif ?>
<?php if ($page === 'register'): ?><label>Tên đăng nhập<input name="username" maxlength="80" pattern="[A-Za-z0-9][A-Za-z0-9._-]{2,79}" autocomplete="username" required></label><?php else: ?><label>Tên đăng nhập<input name="username" maxlength="80" autocomplete="username" required></label><?php endif ?><label>Mật khẩu<input type="password" name="password" autocomplete="<?=$page === 'register' ? 'new-password' : 'current-password'?>" minlength="<?=$page === 'register' ? '8' : '1'?>" maxlength="200" required></label><?php if ($page === 'register'): ?><label>Email (không bắt buộc)<input type="email" name="email" maxlength="190" autocomplete="email"></label><?php endif ?><?php if ($page === 'register'): ?><details><summary>Thông tin bệnh nhân cơ bản (có thể bổ sung sau)</summary><?php patientFields($departments) ?></details><?php endif ?><button><?=$page === 'register' ? 'Đăng ký' : 'Đăng nhập'?></button></form><p><a href="?page=<?=$page === 'login' ? 'register' : 'login'?>"><?=$page === 'login' ? 'Chưa có tài khoản? Đăng ký bệnh nhân' : 'Đã có tài khoản? Đăng nhập'?></a></p></section>
<?php elseif (in_array($page, ['dashboard','reports'], true)): ?>
<form class="filters card" method="get"><input type="hidden" name="page" value="<?=h($page)?>"><label>Từ ngày<input type="date" name="from" value="<?=h($from)?>" required></label><label>Đến ngày<input type="date" name="to" value="<?=h($to)?>" required></label><?php if ($user['role'] !== 'staff'): ?><label>Khoa<select name="department_id"><option value="0">Toàn bệnh viện</option><?php foreach ($departments as $d): ?><option value="<?=h($d['id'])?>" <?=(int)$d['id'] === $dept ? 'selected' : ''?>><?=h($d['name'])?></option><?php endforeach ?></select></label><?php endif ?><button>Lọc dữ liệu</button><?php if ($page === 'reports'): ?><button name="export" value="csv" class="secondary">Tải CSV (Excel)</button><button type="button" class="secondary print">In / lưu PDF</button><?php endif ?></form>
<div class="stats"><section class="card"><p>Phiếu đánh giá</p><strong><?=h($summary['count'])?></strong></section><section class="card"><p>Điểm trung bình / 5</p><strong><?=$summary['average'] !== null ? h(number_format((float)$summary['average'], 2)) : '—'?></strong></section><section class="card"><p>Tỷ lệ hài lòng (điểm ≥ 4)</p><strong><?=$summary['count'] ? h(round(100 * (int)$summary['satisfied'] / (int)$summary['count'], 1)).'%' : '—'?></strong></section><section class="card"><p>Phản hồi chưa xử lý xong</p><strong><?=h($pending)?></strong></section></div>
<?php if ($page === 'reports'): ?><p class="muted">Điểm chung là trung bình điểm từng phiếu; mỗi phiếu có trọng số bằng nhau. Bộ lọc phản hồi áp dụng theo ngày tiếp nhận.</p>
<section class="card"><h2>Chất lượng theo khoa & dịch vụ</h2><div class="table-wrap"><table><thead><tr><th>Khoa</th><th>Dịch vụ</th><th>Số phiếu</th><th>Điểm TB</th><th>Mức điểm</th></tr></thead><tbody><?php foreach ($report as $r): ?><tr><td><?=h($r['department'])?></td><td><?=h($r['service'])?></td><td><?=h($r['count'])?></td><td><?=h($r['score'])?> / 5</td><td><meter min="0" max="5" value="<?=h($r['score'])?>"><?=h($r['score'])?></meter></td></tr><?php endforeach ?></tbody></table></div><?php if (!$report): ?><p>Chưa có đánh giá trong khoảng thời gian này.</p><?php endif ?></section>
<div class="columns"><section class="card"><h2>Điểm theo tiêu chí</h2><?php foreach ($byCriteria as $r): ?><p><?=h($r['criteria_label'])?> <b><?=h($r['score'])?>/5</b> <small>(<?=h($r['count'])?> lượt)</small></p><meter min="0" max="5" value="<?=h($r['score'])?>"><?=h($r['score'])?></meter><?php endforeach ?></section><section class="card"><h2>Diễn biến theo ngày</h2><?php foreach ($trend as $r): ?><p><?=h($r['day'])?> <b><?=h($r['score'])?>/5</b></p><meter min="0" max="5" value="<?=h($r['score'])?>"><?=h($r['score'])?></meter><?php endforeach ?><?php if (!$trend): ?><p>Chưa có dữ liệu.</p><?php endif ?></section></div><?php endif ?>
<?php elseif (in_array($page, ['departments','services','criteria'], true)): $records = $page === 'services' ? q('SELECT s.*,d.name AS department_name FROM services s JOIN departments d ON d.id=s.department_id ORDER BY s.id')->fetchAll() : q("SELECT * FROM $page ORDER BY id")->fetchAll(); ?>
<p>Ngừng sử dụng thay vì xóa để giữ lịch sử. Tiêu chí cũ trong phiếu đã gửi không bị đổi tên.</p><section class="card"><h2>Thêm mới</h2><form method="post" class="filters"><?=token()?><input type="hidden" name="action" value="catalog"><input type="hidden" name="table" value="<?=h($page)?>"><label>Tên<input name="name" maxlength="150" required></label><?php if ($page === 'services'): ?><label>Khoa<select name="department_id" required><?php foreach ($departments as $d): if (!$d['active']) {
    continue;
} ?><option value="<?=h($d['id'])?>"><?=h($d['name'])?></option><?php endforeach ?></select></label><?php endif ?><label class="check"><input type="checkbox" name="active" checked>Đang hoạt động</label><button>Thêm</button></form></section>
<?php foreach ($records as $r): ?><section class="card compact"><form method="post" class="filters"><?=token()?><input type="hidden" name="action" value="catalog"><input type="hidden" name="table" value="<?=h($page)?>"><input type="hidden" name="id" value="<?=h($r['id'])?>"><label>#<?=h($r['id'])?> — Tên<input name="name" value="<?=h($r['name'])?>" maxlength="150" required></label><?php if ($page === 'services'): ?><span><?=h($r['department_name'])?></span><?php endif ?><label class="check"><input type="checkbox" name="active" <?=$r['active'] ? 'checked' : ''?>>Đang hoạt động</label><button>Lưu</button><?php if ($page === 'services' && $r['active']): ?><a href="?page=qr&amp;service=<?=h($r['id'])?>">Mã QR khảo sát</a><?php endif ?><?php if ($page === 'services'): ?><button type="submit" formaction="?page=services" name="action" value="delete_service" class="secondary" onclick="return confirm('Xóa dịch vụ này? Chỉ dịch vụ chưa có lịch sử mới xóa được.');">Xóa dịch vụ</button><?php endif ?></form></section><?php endforeach ?>
<?php elseif ($page === 'activity-log'):
    $logFrom = isset($_GET['from']) && is_string($_GET['from']) ? $_GET['from'] : '';
    $logTo = isset($_GET['to']) && is_string($_GET['to']) ? $_GET['to'] : '';
    foreach ([$logFrom,$logTo] as $date) {
        if ($date !== '' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !DateTimeImmutable::createFromFormat('!Y-m-d', $date) || DateTimeImmutable::createFromFormat('!Y-m-d', $date)->format('Y-m-d') !== $date)) {
            http_response_code(400);
            exit('Ngày lọc nhật ký không hợp lệ.');
        }
    }
    if ($logFrom !== '' && $logTo !== '' && $logFrom > $logTo) {
        http_response_code(400);
        exit('Ngày bắt đầu phải trước hoặc bằng ngày kết thúc.');
    }
    $logActor = isset($_GET['actor']) && is_string($_GET['actor']) ? $_GET['actor'] : '';
    if ($logActor !== '' && (!ctype_digit($logActor) || (int)$logActor <= 0)) {
        http_response_code(400);
        exit('Tài khoản lọc không hợp lệ.');
    }
    $logEvent = isset($_GET['event']) && is_string($_GET['event']) ? trim($_GET['event']) : '';
    if (mb_strlen($logEvent) > 100) {
        http_response_code(400);
        exit('Loại hoạt động lọc quá dài.');
    }
    $logWhere = [];
    $logArgs = [];
    if ($logFrom !== '') {
        $logWhere[] = 'created_at>=?';
        $logArgs[] = $logFrom.' 00:00:00';
    }
    if ($logTo !== '') {
        $logWhere[] = 'created_at<DATE_ADD(?,INTERVAL 1 DAY)';
        $logArgs[] = $logTo.' 00:00:00';
    }
    if ($logActor !== '') {
        $logWhere[] = 'actor_user_id=?';
        $logArgs[] = (int)$logActor;
    }
    if ($logEvent !== '') {
        $logWhere[] = 'event=?';
        $logArgs[] = $logEvent;
    }
    $logWhereSql = $logWhere ? ' WHERE '.implode(' AND ', $logWhere) : '';
    $activityRows = q('SELECT * FROM activity_logs'.$logWhereSql.' ORDER BY id DESC LIMIT 200', $logArgs)->fetchAll();
    $activityEventNames = [
        'auth.login_succeeded' => 'Đăng nhập thành công',
        'auth.login_failed' => 'Đăng nhập thất bại',
        'auth.login_rate_limited' => 'Đăng nhập bị giới hạn',
        'account.patient_registered' => 'Đăng ký tài khoản bệnh nhân',
        'account.user_created' => 'Tạo tài khoản',
        'account.user_updated' => 'Cập nhật tài khoản',
        'account.user_status_changed' => 'Thay đổi trạng thái tài khoản',
        'account.password_changed' => 'Đổi mật khẩu',
        'patient.profile_updated' => 'Cập nhật hồ sơ bệnh nhân',
        'patient.treatment_updated' => 'Cập nhật điều trị bệnh nhân',
        'evaluation.status_updated' => 'Cập nhật trạng thái đánh giá',
        'feedback.status_updated' => 'Cập nhật trạng thái phản hồi',
    ];
    ?>
<form class="filters card" method="get"><input type="hidden" name="page" value="activity-log"><label>Từ ngày<input type="date" name="from" value="<?=h($logFrom)?>"></label><label>Đến ngày<input type="date" name="to" value="<?=h($logTo)?>"></label><label>ID tài khoản<input type="number" min="1" name="actor" value="<?=h($logActor)?>"></label><label>Loại hoạt động<input name="event" maxlength="100" value="<?=h($logEvent)?>" placeholder="Ví dụ: auth.login_succeeded"></label><button>Lọc nhật ký</button></form>
<p>Nhật ký chỉ ghi các thao tác quan trọng như đăng nhập, thay đổi tài khoản / hồ sơ bệnh nhân và cập nhật xử lý đánh giá / phản hồi. Tối đa 200 dòng mới nhất; không lưu mật khẩu hoặc nội dung hồ sơ.</p>
<div class="table-wrap"><table><thead><tr><th>Thời gian</th><th>Tài khoản</th><th>Hoạt động</th><th>Chi tiết</th></tr></thead><tbody>
<?php foreach ($activityRows as $log): $decoded = json_decode($log['details'], true);
    $logDetails = json_encode($decoded ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT); ?>
<tr><td><?=h($log['created_at'])?><small>#<?=h($log['id'])?></small></td><td><?=h($log['actor_name'] ?: 'Khách / chưa đăng nhập')?><?php if ($log['actor_role']): ?><small><?=h($roles[$log['actor_role']] ?? $log['actor_role'])?> · ID <?=h($log['actor_user_id'])?></small><?php endif ?></td><td><?=h($activityEventNames[$log['event']] ?? $log['event'])?></td><td><pre class="activity-details"><?=h($logDetails ?: '{}')?></pre></td></tr>
<?php endforeach ?><?php if (!$activityRows): ?><tr><td colspan="4">Không có nhật ký phù hợp.</td></tr><?php endif ?></tbody></table></div>
<?php elseif ($page === 'users'):
    $accountSql='SELECT u.id,u.name,u.username,u.email,u.role,u.department_id,u.active,d.name AS department,p.id AS patient_id,p.code,p.phone,p.birth_date,p.gender,p.department_id AS patient_department_id,p.condition_summary,p.admission_date,p.treatment_status,pd.name AS patient_department FROM users u LEFT JOIN departments d ON d.id=u.department_id LEFT JOIN patients p ON p.user_id=u.id LEFT JOIN departments pd ON pd.id=p.department_id';
    if ($user['role'] !== 'admin') $accountSql.=" WHERE u.role='patient'";
    $list=q($accountSql.' ORDER BY u.id DESC')->fetchAll();
    $hospitalUsers = array_filter($list, static fn ($account) => $account['role'] !== 'patient');
    $patientUsers = array_filter($list, static fn ($account) => $account['role'] === 'patient'); ?>
<?php if ($user['role'] === 'admin'): ?>
<details class="card"><summary>Tạo tài khoản / bệnh nhân</summary><form method="post"><?=token()?><input type="hidden" name="action" value="user"><div class="columns"><label>Họ tên<input name="name" maxlength="150" required></label><label>Tên đăng nhập<input name="username" maxlength="80" pattern="[A-Za-z0-9][A-Za-z0-9._-]{2,79}" required></label><label>Email<input type="email" name="email" maxlength="190" required></label><label>Mật khẩu ban đầu (≥ 8 ký tự)<input type="password" name="password" minlength="8" maxlength="200" autocomplete="new-password" required></label><label>Vai trò<select name="role"><option value="patient">Bệnh nhân</option><option value="staff">Nhân viên</option><option value="manager">Ban quản lý</option></select></label><label>Khoa (bắt buộc với nhân viên)<select name="department_id"><option value="">Chọn khoa</option><?php foreach ($departments as $d): ?><option value="<?=h($d['id'])?>"><?=h($d['name'])?></option><?php endforeach ?></select></label></div><details open><summary>Thông tin dành cho bệnh nhân</summary><?php patientFields($departments) ?></details><button>Tạo tài khoản</button></form></details>
<section class="card"><h2>Tài khoản bệnh viện</h2><div class="table-wrap"><table><thead><tr><th>Họ tên / tên đăng nhập</th><th>Email</th><th>Vai trò / khoa</th><th>Trạng thái</th><th></th></tr></thead><tbody><?php foreach ($hospitalUsers as $r): ?><tr><td><?=h($r['name'])?><small><?=h($r['username'])?></small></td><td><?=h($r['email'])?></td><td><?=h($roles[$r['role']])?><small><?=h($r['department'])?></small></td><td><?=$r['active'] ? 'Hoạt động' : 'Đã khóa'?></td><td><details><summary>Sửa</summary><form method="post"><?=token()?><input type="hidden" name="action" value="update_user"><input type="hidden" name="id" value="<?=h($r['id'])?>"><label>Họ tên<input name="name" value="<?=h($r['name'])?>" maxlength="150" required></label><label>Tên đăng nhập<input name="username" value="<?=h($r['username'])?>" maxlength="80" required></label><label>Email<input type="email" name="email" value="<?=h($r['email'])?>" maxlength="190" required></label><label>Vai trò<select name="role"><?php foreach ($roles as $roleKey => $roleName): if ($roleKey === 'patient') {
    continue;
} ?><option value="<?=h($roleKey)?>" <?=$r['role'] === $roleKey ? 'selected' : ''?>><?=h($roleName)?></option><?php endforeach ?></select></label><label>Khoa<select name="department_id"><option value="">Không gán khoa</option><?php foreach ($departments as $d): ?><option value="<?=h($d['id'])?>" <?=(int)$r['department_id'] === (int)$d['id'] ? 'selected' : ''?>><?=h($d['name'])?></option><?php endforeach ?></select></label><label>Mật khẩu mới (để trống nếu không đổi)<input type="password" name="password" minlength="8" maxlength="200" autocomplete="new-password"></label><button>Lưu thay đổi</button></form></details><?php if ($r['role'] !== 'admin'): ?><form method="post"><?=token()?><input type="hidden" name="action" value="toggle_user"><input type="hidden" name="id" value="<?=h($r['id'])?>"><button class="secondary"><?=$r['active'] ? 'Khóa' : 'Mở khóa'?></button></form><?php endif ?></td></tr><?php endforeach ?></tbody></table></div></section>
<?php endif ?>
<section class="card"><h2>Tài khoản bệnh nhân</h2><div class="table-wrap"><table><thead><tr><th>Họ tên / tên đăng nhập</th><th>Email / điện thoại</th><th>Khoa / thông tin điều trị</th><th>Trạng thái</th><?php if ($user['role'] === 'admin'): ?><th></th><?php endif ?></tr></thead><tbody><?php foreach ($patientUsers as $r): ?><tr><td><?=h($r['name'])?><small><?=h($r['username'])?> • <?=h($r['code'])?></small></td><td><?=h($r['email'] ?: 'Chưa cung cấp email')?><small><?=h($r['phone'] ?: 'Chưa cung cấp điện thoại')?></small></td><td><?=h($r['patient_department'] ?: 'Chưa cập nhật khoa')?><small><?=h($r['treatment_status'])?></small><p class="multiline"><?=h($r['condition_summary'] ?: 'Chưa cung cấp bệnh / lý do điều trị')?></p><details><summary>Lịch sử khoa điều trị</summary><?php renderPatientDepartmentHistory((int)$r['patient_id']) ?></details></td><td><?=$r['active'] ? 'Hoạt động' : 'Đã khóa'?></td><?php if ($user['role'] === 'admin'): ?><td><details><summary>Sửa</summary><form method="post"><?=token()?><input type="hidden" name="action" value="update_user"><input type="hidden" name="id" value="<?=h($r['id'])?>"><input type="hidden" name="role" value="patient"><label>Họ tên<input name="name" value="<?=h($r['name'])?>" maxlength="150" required></label><label>Tên đăng nhập<input name="username" value="<?=h($r['username'])?>" maxlength="80" required></label><label>Email<input type="email" name="email" value="<?=h($r['email'])?>" maxlength="190" required></label><?php patientFields($departments, array_merge($r, ['user_id' => $r['id'],'department_id' => $r['patient_department_id']])) ?><label>Mật khẩu mới (để trống nếu không đổi)<input type="password" name="password" minlength="8" maxlength="200" autocomplete="new-password"></label><button>Lưu thay đổi</button></form></details><form method="post"><?=token()?><input type="hidden" name="action" value="toggle_user"><input type="hidden" name="id" value="<?=h($r['id'])?>"><button class="secondary"><?=$r['active'] ? 'Khóa' : 'Mở khóa'?></button></form></td><?php endif ?></tr><?php endforeach ?></tbody></table></div></section>
<?php elseif ($page === 'patients'):
    $staffDepartment = (int)($user['department_id'] ?? 0);
    $patientRows = $staffDepartment ? q('SELECT p.id,p.code,p.phone,p.birth_date,p.gender,p.department_id,p.condition_summary,p.admission_date,p.treatment_status,u.name,u.email,d.name AS department_name
        FROM patients p JOIN users u ON u.id=p.user_id LEFT JOIN departments d ON d.id=p.department_id
        WHERE p.department_id=? OR EXISTS (
            SELECT 1 FROM patient_department_history h WHERE h.patient_id=p.id AND h.department_id=?
        ) ORDER BY u.name,p.id', [$staffDepartment,$staffDepartment])->fetchAll() : [];
    ?>
<?php if (!$staffDepartment): ?><section class="card notice">Tài khoản nhân viên chưa được gán khoa. Vui lòng liên hệ quản trị viên.</section>
<?php elseif (!$patientRows): ?><section class="card">Khoa của bạn hiện chưa có bệnh nhân.</section>
<?php else: ?><p>Danh sách gồm bệnh nhân đang điều trị hoặc từng điều trị tại khoa của bạn. Bệnh nhân đã chuyển vẫn hiển thị để tra cứu; chỉ khoa hiện tại được cập nhật điều trị.</p>
<div class="table-wrap"><table><thead><tr><th>Bệnh nhân</th><th>Thông tin liên hệ</th><th>Thông tin bệnh nhân</th><th>Điều trị</th></tr></thead><tbody>
<?php foreach ($patientRows as $r): $isCurrentDepartment=(int)($r['department_id']??0)===$staffDepartment; ?><tr>
<td><?=h($r['name'])?><small><?=h($r['code'])?></small></td>
<td><?=h($r['phone'] ?: 'Chưa cung cấp')?><small><?=h($r['email'])?></small></td>
<td>Ngày sinh: <?=h($r['birth_date'] ?: 'Chưa cung cấp')?><small>Giới tính: <?=h($r['gender'] ?: 'Chưa cung cấp')?></small><p class="multiline"><?=h($r['condition_summary'] ?: 'Chưa cung cấp bệnh / lý do điều trị')?></p></td>
<td>Khoa hiện tại: <?=h($r['department_name'] ?: 'Chưa cập nhật')?><small><?=$isCurrentDepartment?'Đang thuộc khoa bạn':'Đã chuyển đi'?> · <?=h($r['treatment_status'])?> · Nhập viện: <?=h($r['admission_date'] ?: 'Chưa cập nhật')?></small>
<details><summary>Lịch sử khoa điều trị</summary><?php renderPatientDepartmentHistory((int)$r['id']) ?></details>
<?php if ($isCurrentDepartment): ?>
<details><summary>Cập nhật thông tin điều trị</summary><form method="post"><?=token()?><input type="hidden" name="action" value="update_patient_treatment"><input type="hidden" name="patient_id" value="<?=h($r['id'])?>">
<label>Khoa điều trị / khoa đang nằm viện<select name="patient_department_id" required><option value="" disabled>Chọn khoa</option><?php foreach ($departments as $d): if (!$d['active'] && (int)$d['id'] !== (int)$r['department_id']) {
    continue;
} ?><option value="<?=h($d['id'])?>" <?=(int)$r['department_id'] === (int)$d['id'] ? 'selected' : ''?>><?=h($d['name'])?><?=$d['active'] ? '' : ' (ngừng tiếp nhận)'?></option><?php endforeach ?></select></label>
<label>Tình trạng điều trị<select name="treatment_status"><?php foreach (['Chưa cập nhật','Ngoại trú','Đang nằm viện','Đã xuất viện'] as $status): ?><option value="<?=h($status)?>" <?=$r['treatment_status'] === $status ? 'selected' : ''?>><?=h($status)?></option><?php endforeach ?></select></label>
<label>Ngày nhập viện<input type="date" name="admission_date" min="1900-01-01" max="<?=h(date('Y-m-d'))?>" value="<?=h($r['admission_date'])?>"></label>
<button>Lưu thông tin điều trị</button></form></details>
<?php else: ?><p class="muted">Chỉ xem hồ sơ đã chuyển; khoa hiện tại quản lý cập nhật điều trị.</p><?php endif ?></td>
</tr><?php endforeach ?></tbody></table></div><?php endif ?>
<?php elseif (in_array($page, ['survey','guest-survey'], true)): require __DIR__.'/../survey-view.php'; ?>
<?php elseif ($page === 'evaluations'):
    $where = '1=1';
    $args = [];
    if ($user['role'] === 'patient') {
        $where = 'p.user_id=?';
        $args[] = $user['id'];
    }
    if ($user['role'] === 'staff') {
        $where = 's.department_id=?';
        $args[] = $user['department_id'];
    }
    $rows = q("SELECT e.*,CASE WHEN e.patient_id IS NULL THEN 'Bệnh nhân' WHEN e.anonymous=1 THEN NULL ELSE COALESCE(ec.name,u.name) END AS name,s.name AS service,d.name AS department,x.score FROM evaluations e LEFT JOIN patients p ON p.id=e.patient_id LEFT JOIN users u ON u.id=p.user_id LEFT JOIN evaluation_contacts ec ON ec.evaluation_id=e.id JOIN services s ON s.id=e.service_id JOIN departments d ON d.id=s.department_id JOIN (SELECT evaluation_id,ROUND(AVG(score),2) AS score FROM evaluation_details GROUP BY evaluation_id) x ON x.evaluation_id=e.id WHERE ".$where.' ORDER BY e.id DESC LIMIT 200', $args)->fetchAll(); ?>
<p>Hiển thị tối đa 200 phiếu gần nhất trong phạm vi quyền truy cập.</p><?php foreach ($rows as $r): ?><article class="card"><span class="badge"><?=h($r['status'])?></span><h2>#<?=h($r['id'])?> — <?=h($r['department'].' / '.$r['service'])?></h2><p><?=h($r['patient_id'] === null ? 'Bệnh nhân' : ($r['anonymous'] ? 'Ẩn danh' : $r['name']))?> • <?=h($r['created_at'])?> • <b><?=h($r['score'])?>/5</b></p><p class="multiline"><?=h($r['comment'])?></p><?php if ($r['patient_id'] !== null && in_array($user['role'], ['admin','manager'], true)): ?><p><a href="?page=evaluation-contact&amp;id=<?=h($r['id'])?>">Thông tin liên hệ (nội bộ)</a></p><?php endif ?><details><summary>Điểm từng tiêu chí</summary><?php foreach (q('SELECT criteria_label,score FROM evaluation_details WHERE evaluation_id=?', [$r['id']])->fetchAll() as $c): ?><p><?=h($c['criteria_label'])?>: <?=h($c['score'])?>/5</p><?php endforeach ?></details><?php if (in_array($user['role'], ['admin','staff'], true) && $r['status'] !== 'Đã xử lý'): $next = ['Mới' => 'Đã xem','Đã xem' => 'Đã ghi nhận','Đã ghi nhận' => 'Đã xử lý'][$r['status']]; ?><form method="post"><?=token()?><input type="hidden" name="action" value="evaluation_status"><input type="hidden" name="id" value="<?=h($r['id'])?>"><input type="hidden" name="evaluation_status" value="<?=h($next)?>"><button>Chuyển sang: <?=h($next)?></button></form><?php endif ?></article><?php endforeach ?><?php if (!$rows): ?><section class="card">Chưa có phiếu đánh giá.</section><?php endif ?>
<?php elseif ($page === 'feedback'):
    $feedbackDepartmentId = $user['role'] === 'patient' ? patientDepartmentId((int) $user['id']) : null;
    $feedbackServices = $user['role'] === 'patient'
        ? patientDepartmentServices($services, $feedbackDepartmentId)
        : $services;
    $feedbackDefaultService = $user['role'] === 'patient' && $feedbackDepartmentId !== null && count($feedbackServices) === 1
        ? (int) $feedbackServices[0]['id']
        : null;
    $where = '1=1';
    $args = [];
    if ($user['role'] === 'patient') {
        $where = 'p.user_id=?';
        $args[] = $user['id'];
    }
    if ($user['role'] === 'staff') {
        $where = 's.department_id=?';
        $args[] = $user['department_id'];
    }
    $status = is_string($_GET['status'] ?? null) ? $_GET['status'] : '';
    if (in_array($status, ['Mới tiếp nhận','Đang xử lý','Đã xử lý'], true)) {
        $where .= ' AND f.status=?';
        $args[] = $status;
    }
    $feedbackType = is_string($_GET['type'] ?? null) ? $_GET['type'] : '';
    if (in_array($feedbackType, ['Góp ý','Khiếu nại','Phản ánh','Khen ngợi'], true)) {
        $where .= ' AND f.type=?';
        $args[] = $feedbackType;
    }
    $priority = is_string($_GET['priority'] ?? null) ? $_GET['priority'] : '';
    if (in_array($priority, ['Bình thường','Quan trọng','Khẩn cấp'], true)) {
        $where .= ' AND f.priority=?';
        $args[] = $priority;
    }
    $search = is_string($_GET['search'] ?? null) ? trim($_GET['search']) : '';
    if ($search !== '') {
        $where .= ' AND (f.title LIKE ? OR f.content LIKE ?)';
        $args[] = '%'.$search.'%';
        $args[] = '%'.$search.'%';
    }
    $sort = is_string($_GET['sort'] ?? null) ? $_GET['sort'] : 'newest';
    $sortSql = [
        'newest' => 'f.id DESC',
        'priority' => "CASE f.priority WHEN 'Khẩn cấp' THEN 0 WHEN 'Quan trọng' THEN 1 ELSE 2 END,f.id DESC",
        'type' => 'f.type ASC,f.id DESC',
        'type_priority' => "f.type ASC,CASE f.priority WHEN 'Khẩn cấp' THEN 0 WHEN 'Quan trọng' THEN 1 ELSE 2 END,f.id DESC",
    ][$sort] ?? 'f.id DESC';
    $rows = q("SELECT f.*,CASE WHEN f.patient_id IS NULL THEN 'Bệnh nhân' ELSE u.name END AS name,s.name AS service,d.name AS department FROM feedbacks f LEFT JOIN patients p ON p.id=f.patient_id LEFT JOIN users u ON u.id=p.user_id JOIN services s ON s.id=f.service_id JOIN departments d ON d.id=s.department_id WHERE ".$where.' ORDER BY '.$sortSql.' LIMIT 100', $args)->fetchAll();
    ?>
<?php if ($user['role'] === 'patient'): ?><details class="card"><summary>Gửi phản hồi mới</summary><form method="post"><?=token()?><input type="hidden" name="action" value="feedback"><?php serviceSelect($feedbackServices,$feedbackDefaultService) ?><div class="columns"><label>Loại<select name="type"><?php foreach (['Góp ý','Khiếu nại','Phản ánh','Khen ngợi'] as $v): ?><option><?=h($v)?></option><?php endforeach ?></select></label><label>Mức độ<select name="priority"><?php foreach (['Bình thường','Quan trọng','Khẩn cấp'] as $v): ?><option><?=h($v)?></option><?php endforeach ?></select></label></div><label>Tiêu đề<input name="title" maxlength="200" required></label><label>Nội dung<textarea name="content" maxlength="4000" required></textarea></label><button <?=!$feedbackServices?'disabled':''?>>Gửi phản hồi</button><?php if (!$feedbackServices): ?><p class="notice">Khoa điều trị của bạn chưa có dịch vụ đang hoạt động để nhận góp ý.</p><?php endif ?></form></details><?php endif ?>
<form class="card filters" method="get"><input type="hidden" name="page" value="feedback"><label>Tìm nội dung<input name="search" value="<?=h($search)?>"></label><label>Loại phản hồi<select name="type"><option value="">Tất cả</option><?php foreach (['Góp ý','Khiếu nại','Phản ánh','Khen ngợi'] as $v): ?><option value="<?=h($v)?>" <?=$feedbackType === $v ? 'selected' : ''?>><?=h($v)?></option><?php endforeach ?></select></label><label>Mức độ<select name="priority"><option value="">Tất cả</option><?php foreach (['Bình thường','Quan trọng','Khẩn cấp'] as $v): ?><option value="<?=h($v)?>" <?=$priority === $v ? 'selected' : ''?>><?=h($v)?></option><?php endforeach ?></select></label><label>Trạng thái<select name="status"><option value="">Tất cả</option><?php foreach (['Mới tiếp nhận','Đang xử lý','Đã xử lý'] as $v): ?><option value="<?=h($v)?>" <?=$status === $v ? 'selected' : ''?>><?=h($v)?></option><?php endforeach ?></select></label><label>Sắp xếp<select name="sort"><?php foreach (['newest' => 'Mới nhất','priority' => 'Mức độ: khẩn cấp trước','type' => 'Loại phản hồi','type_priority' => 'Loại, sau đó mức độ'] as $value => $label): ?><option value="<?=h($value)?>" <?=$sort === $value ? 'selected' : ''?>><?=h($label)?></option><?php endforeach ?></select></label><button>Tìm kiếm</button></form><p>Tối đa 100 phản hồi gần nhất phù hợp bộ lọc.</p>
<?php foreach ($rows as $r): $priorityClass = ['Khẩn cấp' => 'priority-high','Quan trọng' => 'priority-medium','Bình thường' => 'priority-low'][$r['priority']] ?? 'priority-low'; ?><article class="card"><span class="badge"><?=h($r['status'])?></span><h2>#<?=h($r['id'])?> — <?=h($r['title'])?></h2><p>Loại: <?=h($r['type'])?> · Mức độ: <strong class="priority-label <?=$priorityClass?>"><?=h($r['priority'])?></strong> · <?=h($r['department'].' / '.$r['service'])?></p><small><?=h($r['name'].' • '.$r['created_at'])?></small><p class="multiline"><?=h($r['content'])?></p><details><summary>Lịch sử xử lý</summary><?php $history = q('SELECT fp.*,u.name FROM feedback_process fp JOIN users u ON u.id=fp.staff_id WHERE feedback_id=? ORDER BY fp.id', [$r['id']])->fetchAll();
    foreach ($history as $entry): ?><div class="history"><b><?=h($entry['new_status'])?></b><small><?=h($entry['name'].' • '.$entry['created_at'])?></small><p class="multiline"><?=h($entry['note'])?></p></div><?php endforeach ?><?php if (!$history): ?><p>Chưa có cập nhật xử lý.</p><?php endif ?></details>
<?php if (in_array($user['role'], ['admin','staff'], true) && $r['status'] !== 'Đã xử lý'): $next = ['Mới tiếp nhận' => 'Đang xử lý','Đang xử lý' => 'Đã xử lý'][$r['status']]; ?><form method="post"><?=token()?><input type="hidden" name="action" value="process"><input type="hidden" name="id" value="<?=h($r['id'])?>"><input type="hidden" name="status" value="<?=h($next)?>"><label>Nội dung xử lý (không bắt buộc, bệnh nhân cũng nhìn thấy)<textarea name="note" maxlength="4000"></textarea></label><button>Chuyển sang: <?=h($next)?></button></form><?php endif ?></article><?php endforeach ?><?php if (!$rows): ?><section class="card">Chưa có phản hồi phù hợp.</section><?php endif ?>
<?php elseif ($page === 'evaluation-contact'): require __DIR__.'/../contact-view.php'; ?>
<?php elseif ($page === 'account'): ?><?php if ($user['role'] === 'patient'): $profile = q('SELECT p.*,d.name AS department_name FROM patients p LEFT JOIN departments d ON d.id=p.department_id WHERE p.user_id=?', [$user['id']])->fetch() ?: []; ?><section class="card"><span class="badge">HỒ SƠ BỆNH NHÂN</span><h2>Thông tin của tôi</h2><p>Mã bệnh nhân: <b><?=h($profile['code'] ?? 'Chưa cấp')?></b></p><p>Họ tên: <b><?=h($user['name'])?></b></p><p>Số điện thoại: <b><?=h(($profile['phone'] ?? '') ?: 'Chưa cung cấp')?></b></p><p>Ngày sinh: <b><?=h(($profile['birth_date'] ?? '') ?: 'Chưa cung cấp')?></b></p><p>Giới tính: <b><?=h(($profile['gender'] ?? '') ?: 'Chưa cung cấp')?></b></p><p>Khoa điều trị: <b><?=h(($profile['department_name'] ?? '') ?: 'Chưa cung cấp')?></b></p><p>Tình trạng điều trị: <b><?=h($profile['treatment_status'] ?? 'Chưa cập nhật')?></b></p><p>Ngày nhập viện: <b><?=h(($profile['admission_date'] ?? '') ?: 'Chưa cập nhật')?></b></p><p>Bệnh / lý do điều trị: <b><?=h(($profile['condition_summary'] ?? '') ?: 'Chưa cung cấp')?></b></p><h3>Lịch sử các khoa</h3><?php if (isset($profile['id'])): renderPatientDepartmentHistory((int)$profile['id']); else: ?><p>Chưa có hồ sơ bệnh nhân.</p><?php endif ?><p class="muted">Bạn không thể tự sửa thông tin hồ sơ. Vui lòng liên hệ quản trị viên nếu cần cập nhật.</p></section><?php endif ?><section class="card"><p><?=h($user['name'].' — '.$user['email'])?></p><form method="post"><?=token()?><input type="hidden" name="action" value="password"><label>Mật khẩu hiện tại<input type="password" name="old_password" autocomplete="current-password" required></label><label>Mật khẩu mới (≥ 8 ký tự)<input type="password" name="password" minlength="8" maxlength="200" autocomplete="new-password" required></label><button>Đổi mật khẩu</button></form></section><?php endif ?>
</main></body></html>
