<?php

declare(strict_types=1);

require __DIR__ . '/../bootstrap.php';
require __DIR__ . '/../actions.php';

$page = (string) (
    $_GET['page']
    ?? ($user && $user['role'] === 'patient' ? 'survey' : 'dashboard')
);

$titles = [
    'dashboard' => 'Tổng quan chất lượng',
    'reports' => 'Thống kê & báo cáo',
    'departments' => 'Khoa / phòng',
    'services' => 'Dịch vụ',
    'criteria' => 'Tiêu chí đánh giá',
    'users' => 'Tài khoản & bệnh nhân',
    'patients' => 'Bệnh nhân khoa tôi',
    'activity-log' => 'Nhật ký hoạt động',
    'survey' => 'Đánh giá dịch vụ',
    'evaluations' => 'Phiếu đánh giá',
    'feedback' => 'Phản hồi & khiếu nại',
    'account' => 'Tài khoản',
    'login' => 'Đăng nhập',
    'register' => 'Đăng ký bệnh nhân',
    'qr' => 'Mã QR khảo sát',
    'guest-survey' => 'Đánh giá không cần tài khoản',
    'evaluation-contact' => 'Thông tin người đánh giá',
];

if (!isset($titles[$page])) {
    http_response_code(404);
    exit('Không tìm thấy trang.');
}

if (!$user && !in_array($page, ['login', 'register', 'guest-survey'], true)) {
    if ($page === 'survey') {
        $_SESSION['pending_service'] = max(0, (int) ($_GET['service'] ?? 0));
        header(
            'Location: index.php?page=guest-survey&service='
            . (int) $_SESSION['pending_service']
        );
        exit;
    }

    go('login');
}

if ($user && in_array($page, ['login', 'register'], true)) {
    go($user['role'] === 'patient' ? 'survey' : 'dashboard');
}

if (in_array($page, ['departments', 'services', 'criteria', 'qr'], true)) {
    requireRole(['admin']);
}

if ($page === 'users') {
    requireRole(['admin', 'manager']);
}

if ($page === 'activity-log') {
    requireRole(['admin']);
}

if ($page === 'patients') {
    requireRole(['staff']);
}

if ($page === 'survey') {
    requireRole(['patient']);
}

if ($page === 'evaluation-contact') {
    requireRole(['admin', 'manager']);
}

if ($page === 'guest-survey' && $user) {
    go($user['role'] === 'patient' ? 'survey' : 'dashboard');
}

if (in_array($page, ['dashboard', 'reports'], true)) {
    require __DIR__ . '/../report.php';
}

$departments = q('SELECT * FROM departments ORDER BY name')->fetchAll();
$services = q(
    'SELECT s.*, d.name AS department
    FROM services s
    JOIN departments d ON d.id = s.department_id
    WHERE s.active = 1 AND d.active = 1
    ORDER BY d.name, s.name'
)->fetchAll();

require __DIR__ . '/../views/index.php';
