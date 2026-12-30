# Ghi nhận kiểm thử bản nâng cấp 02/10/2026

Môi trường thử nghiệm: PHP 8.3, MariaDB 10.11, database riêng với dữ liệu tổng hợp.
Không kết nối hoặc thay đổi website/hosting thật trong quá trình kiểm thử.

Đã kiểm tra:
- Cú pháp toàn bộ file PHP.
- Nhập bản schema gốc, tạo dữ liệu cũ rồi nâng cấp SQL: phiếu cũ còn nguyên.
- Chạy lại migration CLI hai lần; tạo database mới bằng schema mới.
- Đường vào đánh giá khách từ đăng nhập, đăng ký và liên kết QR cũ.
- Bắt buộc tên và điện thoại kể cả khi chọn ẩn danh; từ chối số không hợp lệ,
  dịch vụ không tồn tại, thiếu điểm và yêu cầu không có CSRF.
- Lưu đánh giá có tên và ẩn danh, lưu liên hệ, không tạo tài khoản ngầm.
- Chuẩn hóa +84 và 0; từ chối gửi lặp cùng số/dịch vụ trong 24 giờ từ phiên khác.
- Danh sách hiển thị tên/ẩn danh đúng; không lộ số điện thoại trong HTML danh sách.
- Chỉ admin/manager được mở thông tin liên hệ; staff/patient bị chặn.
- Bệnh nhân không xem phiếu khách hay hồ sơ người khác; giả mạo id khi lưu hồ sơ
  không thay đổi hồ sơ khác. Nhân viên chỉ xem phiếu đúng khoa.
- Bệnh nhân cập nhật hồ sơ; admin xem/sửa khoa và bệnh; đăng ký có hồ sơ cơ bản.
- Từ chối ngày sinh không hợp lệ và thiếu khoa khi chọn đang nằm viện.
- Giữ luồng đánh giá đã đăng nhập và xuất CSV thống kê.

## Lịch sử chuyển khoa

Đã kiểm tra trên database MariaDB tạm, không dùng database ứng dụng:
- Chạy migration hai lần chỉ tạo một lịch sử khoa ban đầu; ngày bắt đầu cũ để trống.
- Chuyển khoa đóng đợt cũ vào ngày trước ngày chuyển và tạo đợt mới bắt đầu ngày
  chuyển; cùng hồ sơ bệnh nhân được giữ lại.
- Màn hình lịch sử tính cả ngày đến và ngày cuối, gồm đợt đang điều trị.

Chưa kiểm tra trực quan toàn bộ luồng trên trình duyệt hoặc trên database hosting.

## Giới hạn dịch vụ theo khoa bệnh nhân

Đã kiểm tra trên database MariaDB tạm:
- Bệnh nhân có khoa chỉ thấy dịch vụ thuộc khoa đó; yêu cầu đánh giá chéo khoa
  bị máy chủ từ chối và không lưu phiếu.
- Đánh giá đúng khoa được lưu; bệnh nhân chưa gán khoa vẫn chọn được mọi khoa.
- Khoa có một dịch vụ được chọn sẵn; nhiều dịch vụ vẫn cần chọn đúng dịch vụ.
- Góp ý gọi cùng bộ kiểm tra khoa ở phía máy chủ.

Chưa kiểm thử end-to-end request góp ý hoặc trực quan biểu mẫu trên trình duyệt.

## Danh sách khoa cũ

Đã kiểm tra truy vấn trên MariaDB tạm: bệnh nhân có một dòng ở khoa cũ và khoa
mới; khoa cũ thấy tên khoa hiện tại, không bị nhân dòng.

Chưa kiểm tra trực quan trên trình duyệt; cần xác nhận form cập nhật điều trị
chỉ hiện ở khoa hiện tại.

Giới hạn kiểm thử:
- Chưa kiểm tra trực quan bằng trình duyệt: môi trường không tải được Chrome.
- Chưa kiểm thử trên tài khoản hosting của người dùng hoặc bản MySQL 8 riêng.

## Nhật ký hoạt động quản trị

Database cũ cần chạy `database/upgrade_20261005_activity_logs.sql` một lần trong
phpMyAdmin (sao lưu trước khi nâng cấp). Database mới tạo bằng `schema.sql` đã có
bảng `activity_logs`; migration CLI cũng tạo bảng này an toàn khi chạy lại.

Kiểm tra thủ công sau khi nâng cấp:
- Tài khoản admin mở mục Nhật ký hoạt động; staff, manager và patient bị chặn.
- Ghi nhận đăng nhập thành công/thất bại, đăng ký và thay đổi tài khoản / hồ sơ.
- Ghi nhận cập nhật điều trị bệnh nhân và trạng thái đánh giá / phản hồi.
- Xem trang, lọc báo cáo và các thao tác không thuộc nhóm cơ bản không được ghi.
- Mật khẩu, token, nội dung tìm kiếm, nội dung hồ sơ và ghi chú xử lý không được lưu.
- Bộ lọc nhật ký theo ngày, ID tài khoản và loại hoạt động hoạt động đúng.

## Email không bắt buộc khi đăng ký

Đã kiểm tra trên MariaDB tạm:
- Migration giữ nguyên email cũ và cho phép nhiều tài khoản có email `NULL`.
- Luồng đăng ký lưu được nhiều bệnh nhân không email; từ chối email sai định dạng.

Migration cũng đã chạy trên database XAMPP. Chưa kiểm thử biểu mẫu trên trình duyệt.

## Ban quản lý xem tài khoản bệnh nhân

Đã kiểm tra render trên MariaDB tạm: ban quản lý chỉ thấy tài khoản bệnh nhân,
không thấy tài khoản nhân viên hoặc các biểu mẫu tạo/sửa/khóa tài khoản.
