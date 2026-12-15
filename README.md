# Website thương mại điện tử chuyên bán nông sản sạch

Đồ án chuyên ngành – Khoa Công nghệ thông tin, Trường Kỹ thuật và Công nghệ, Đại học Trà Vinh.

| | |
|---|---|
| Sinh viên | Tạ Hằng Vũ – MSSV 110123203 – Lớp DA23TTD |
| GVHD | ThS. Trần Văn Nam |
| Website thử nghiệm | http://nongsansach.site.je |

Website cho phép khách hàng mua nông sản sạch và **truy xuất nguồn gốc từng lô hàng bằng mã QR**; quản trị viên và nhân viên quản lý sản phẩm, kho theo lô, đơn hàng, thanh toán, khuyến mãi và nội dung.

## Chức năng chính

**Khách hàng**
- Đăng ký (xác minh OTP email), đăng nhập, quên mật khẩu, hồ sơ và sổ địa chỉ.
- Xem sản phẩm, tìm kiếm có gợi ý, lọc theo danh mục, vùng miền, giá, mùa vụ; xem nhanh và so sánh sản phẩm.
- Giỏ hàng, đặt hàng, thanh toán COD, VietQR, VNPay (sandbox); theo dõi đơn, yêu cầu trả hàng.
- Voucher (kho voucher, voucher tự tạo theo tuần), Flash Sale, nông sản theo mùa.
- Truy xuất nguồn gốc qua mã QR: hành trình lô hàng, nông trại, hạn dùng.
- Đánh giá sản phẩm, yêu thích, thông báo, nhiệm vụ và mã giới thiệu, đăng ký nhận tin, phiếu hỗ trợ, FAQ.

**Quản trị / nhân viên** (phân quyền theo vai trò `admin`, `staff_sales`, `staff_warehouse`)
- Danh mục, vùng miền, nông trại, sản phẩm, ảnh sản phẩm.
- Kho theo lô: phiếu nhập, tồn kho, kiểm kê, xuất kho theo FEFO (hết hạn trước xuất trước).
- Đơn hàng, thanh toán, trả hàng, giao hàng không thành công, phí vận chuyển theo tỉnh/thành.
- Voucher, Flash Sale, banner, trang tĩnh, FAQ, đánh giá, hỗ trợ khách hàng.
- Báo cáo, hộp thư email, nhật ký kiểm toán.

## Công nghệ

PHP thuần theo mô hình MVC (không dùng framework), MySQL/MariaDB (InnoDB, `utf8mb4_unicode_ci`), HTML/CSS/JavaScript. Thư viện Composer: `phpmailer/phpmailer`, `bacon/bacon-qr-code` (QR dạng SVG). Chạy được trên XAMPP/Laragon và shared hosting InfinityFree (không cần SSH, cron).

## Cấu trúc repository

```text
scr/                       Mã nguồn ứng dụng (document root, front controller: index.php)
├── backend/
│   ├── Controllers/       Bộ điều khiển
│   ├── Core/              Router, Auth, Database và các service nghiệp vụ
│   ├── Helpers/, Mailers/ Hàm dùng chung, gửi email (SMTP, log)
│   ├── config/            config.sample.php, permissions.php
│   ├── routes.php         Khai báo route và middleware
│   └── storage/           Nhật ký ứng dụng
├── frontend/views/        Giao diện client, admin, layout, trang lỗi
├── css/, js/, img/        Tài nguyên giao diện
└── uploads/               Ảnh tải lên (không đưa lên Git)
setup/
├── database/
│   ├── schema.sql         Tạo toàn bộ 65 bảng
│   ├── seed.sql           Dữ liệu khởi tạo
│   ├── seed_products_2.sql  Bộ sản phẩm mẫu mở rộng
│   ├── update_hosting.sql Cập nhật CSDL hosting đang chạy (chỉ thêm, không xóa)
│   ├── migrations/        Các bản nâng cấp cấu trúc theo thứ tự ngày
│   ├── sample-data/       Bộ nạp dữ liệu mẫu cho môi trường phát triển
│   ├── maintenance/       Chẩn đoán và chuẩn hóa collation
│   ├── apply-migration.php  Chạy một migration bằng dòng lệnh
│   └── ERD.md             Sơ đồ quan hệ thực thể
├── deploy/                Hướng dẫn triển khai, cấu hình production mẫu, script đóng gói
└── tests/                 Các tập lệnh kiểm thử PHP
thesis/                    Báo cáo (doc, pdf), tài liệu của khoa
progress-report/, soft/, docker/   Báo cáo tiến độ, phần mềm liên quan, Docker (theo quy định khoa)
```

## Cài đặt trên máy cục bộ (XAMPP/Laragon)

Yêu cầu: PHP 8.1 trở lên, MySQL 5.7+ hoặc MariaDB 10.x, Apache có `mod_rewrite`, Composer.

1. Tải mã nguồn, chạy `composer install` ở thư mục gốc.
2. Trong phpMyAdmin tạo CSDL `nongsan` (collation `utf8mb4_unicode_ci`), import `setup/database/schema.sql`, sau đó `setup/database/seed.sql`.
3. Sao chép `scr/backend/config/config.sample.php` thành `scr/backend/config/config.php`, điền thông tin CSDL (mặc định local: `localhost`, `3306`, `nongsan`, `root`, mật khẩu rỗng). Tệp này đã được Git bỏ qua.
4. Trỏ DocumentRoot (hoặc Virtual Host) vào thư mục `scr/`, bật `AllowOverride All` để `.htaccess` hoạt động, rồi mở trang web.

`schema.sql` **xóa và tạo lại** các bảng, không chạy trên CSDL đang có dữ liệu cần giữ.

### Nâng cấp CSDL đã có dữ liệu

Sao lưu trước, rồi chạy các tệp trong `setup/database/migrations/` chưa từng chạy, theo thứ tự tên (qua phpMyAdmin hoặc `php setup/database/apply-migration.php <tệp>`). CSDL hosting hiện tại dùng `update_hosting.sql` (chỉ thêm cột, khóa, bảng; không xóa dữ liệu), sau đó có thể nạp thêm `seed_products_2.sql`.

### Dữ liệu mẫu

Mật khẩu tài khoản mẫu chỉ dùng để phát triển và kiểm thử: `NongSanDemo!2026#Viet`. Phải đổi trước khi chia sẻ hoặc đưa lên hosting thật.

| Vai trò | Email |
|---|---|
| admin | `admin@example.com` |
| staff_sales | `sales@example.com` |
| staff_warehouse | `warehouse@example.com` |
| customer | `customer@example.com` |

Bộ nạp mở rộng trong `setup/database/sample-data/` (chỉ chạy trên máy local, xem `README.md` trong thư mục đó) bổ sung khách hàng, đơn hàng, Flash Sale, đánh giá… Thông tin nông trại, chứng nhận và số liệu kho trong dữ liệu mẫu chỉ là minh họa.

## Cấu hình

Mọi cấu hình nằm trong `scr/backend/config/config.php` (không commit). Các nhóm chính:

- `app.url`, `app.debug` – URL chuẩn của site; luôn để `debug = false` khi triển khai.
- `database.*` – máy chủ, tên CSDL, tài khoản.
- `mailer.*` – `driver` (`log`, `smtp`, hoặc Brevo API), người gửi, thông tin SMTP. InfinityFree chặn SMTP nên dùng `log` hoặc Brevo.
- `vnpay.tmn_code`, `vnpay.hash_secret`, `vnpay.url` – thanh toán VNPay sandbox.

VietQR (ngân hàng nhận tiền), bật/tắt phương thức thanh toán và thời gian giữ hàng cấu hình tại `/admin/payments/settings`. Không đưa mật khẩu, khóa API hay file dump CSDL có dữ liệu thật lên GitHub.

## Phân quyền

Ma trận quyền ở `scr/backend/config/permissions.php`, kiểm tra phía server bằng middleware `permission:<quyền>` cho mọi route `/admin/*`. `admin` có toàn quyền; `staff_sales` phụ trách đơn hàng, voucher, đánh giá, khách hàng; `staff_warehouse` phụ trách kho, lô hàng, danh mục, sản phẩm; `customer` không có quyền quản trị.

## Bảo mật

Mật khẩu băm bcrypt; mọi form POST có CSRF token; khóa đăng nhập sau 5 lần sai (theo email/IP, chỉ lưu giá trị băm); OTP và token đặt lại mật khẩu chỉ lưu giá trị băm và có hạn dùng; truy vấn dùng PDO prepared statements; chữ ký VNPay xác minh HMAC-SHA512; kiểm tra tải ảnh lên; chuyển hướng chỉ cho phép đường dẫn nội bộ; thao tác quan trọng ghi vào `audit_logs`.

## Kiểm thử

Các tập lệnh trong `setup/tests/` chạy bằng PHP CLI, ví dụ:

```bash
php setup/tests/fefo.php
php setup/tests/checkout-concurrency.php
php setup/tests/vnpay-signature.php
```

Một số kiểm thử cần kết nối CSDL local đã nạp `schema.sql` và `seed.sql`; **không chạy trên CSDL hosting hoặc dữ liệu thật**. Nhóm kiểm thử chính: tồn kho theo lô và FEFO, đặt hàng đồng thời, luồng thanh toán, chữ ký VNPay, Flash Sale, voucher, trả hàng, OTP và mật khẩu, QR truy xuất, email.

## Triển khai lên hosting

Xem [setup/deploy/HUONG_DAN_DEPLOY.md](./setup/deploy/HUONG_DAN_DEPLOY.md): tạo CSDL, tạo `config.php` production từ `config.production.sample.php`, đóng gói bằng `build-release.ps1`, tải nội dung của `scr/` vào `htdocs/` (kèm `vendor/`). Giữ nguyên `config.php` và thư mục `uploads/` đang chạy khi cập nhật.

## Tài liệu

- Sơ đồ CSDL: [setup/database/ERD.md](./setup/database/ERD.md)
- Báo cáo đồ án: thư mục `thesis/`