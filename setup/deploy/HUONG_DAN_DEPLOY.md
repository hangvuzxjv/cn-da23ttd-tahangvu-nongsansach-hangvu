# Hướng dẫn triển khai InfinityFree

Ứng dụng PHP MVC này được cấu hình để chạy trên shared hosting không có SSH/cron. PHP chạy từ `htdocs`, vì vậy **upload nội dung bên trong `scr/` trực tiếp vào `htdocs/`**, không upload thư mục `scr` làm một cấp URL bổ sung.

## 1. Tạo tài khoản và tên miền

1. Tạo tài khoản InfinityFree và một hosting account trong bảng điều khiển của nhà cung cấp.
2. Tạo/chọn subdomain miễn phí hoặc thêm domain riêng, rồi xác nhận domain đã trỏ tới hosting account.
3. Bật SSL/HTTPS trong bảng điều khiển nếu có. Chờ trạng thái chứng chỉ hoạt động trước khi tiếp tục.
4. Mở File Manager hoặc kết nối FTP theo hostname, username, password và port mà InfinityFree hiển thị. Không dùng thông tin FTP/MySQL minh họa trong tài liệu này.

## 2. Tạo database MySQL

1. Trong bảng điều khiển hosting, mở phần **MySQL Databases** và tạo database.
2. Ghi chính xác các giá trị do hosting cấp: **MySQL Hostname**, **Database Name**, **Username** và password. Trên shared hosting, host thường không phải `localhost`; tên database và user thường có prefix tài khoản. Chỉ dùng giá trị đang hiển thị trong bảng điều khiển.
3. Mở phpMyAdmin từ chính bảng điều khiển của hosting và chọn database vừa tạo.
4. Với website đang có dữ liệu, không import lại `schema.sql` hoặc `seed.sql`. `schema.sql` xóa bảng trước khi tạo; `seed.sql` chứa tài khoản và giao dịch minh họa.
5. Tạo gói SQL an toàn từ repository:

   ```text
   powershell -ExecutionPolicy Bypass -File setup\deploy\build-release.ps1
   ```

   Trong thư mục `setup/deploy/releases/<mã-phát-hành>/`, gói `hosting-database-update.zip` chỉ chứa các migration và truy vấn bảo trì, không chứa bản sao database hoặc dữ liệu khách hàng.
6. Sao lưu database từ phpMyAdmin trước. Xác định migration nào đã chạy và chỉ import những file còn thiếu, theo thứ tự tên. Không import lặp migration không ghi rõ có thể chạy lặp. Gói production không chứa migration chiến dịch Flash Sale minh họa.
7. Nếu không nhớ migration nào đã chạy, chạy `maintenance/diagnose_schema.sql` trước. File chỉ đọc tên database, bảng và cột (không đọc dữ liệu khách hàng), giúp đối chiếu cấu trúc hiện tại với migration; file này không tự đánh dấu migration đã chạy.
8. Có thể chạy `maintenance/diagnose_collations.sql` để kiểm tra collation. Chỉ chạy `maintenance/normalize_collations.sql` nếu cần, sau khi sao lưu và xác nhận database đang chọn đúng.

Migration tỉnh/thành `20261120_vietnamese_provinces_shipping.sql` tạo `region_aliases` trước khi nạp dữ liệu tỉnh. Vì vậy, chỉ thấy bảng này không chứng minh migration đã chạy xong. Nếu phpMyAdmin báo lỗi tại `CREATE TEMPORARY TABLE province_targets`, bản migration hiện tại đã được sửa để không dùng temporary table; sau khi sao lưu, có thể chạy lại file sửa này vì lỗi đó xảy ra trước khi nạp danh sách tỉnh. Nếu lỗi xuất hiện ở câu lệnh khác, không chạy lại mù quáng; hãy kiểm tra trạng thái trước.

Để cập nhật trang chủ, voucher tự động, tháng mùa vụ và newsletter, sao lưu database rồi import `20261204_homepage_automation.sql` một lần qua phpMyAdmin. Migration này bổ sung metadata voucher, hỗ trợ voucher miễn phí vận chuyển, tháng mùa vụ cho sản phẩm và bảng đăng ký email.

Không có migration tracking trong database hiện tại, vì vậy không import toàn bộ migration một cách mù quáng. Import SQL bằng phpMyAdmin; không cần SSH, command line MySQL hay cron.

## 3. Tạo cấu hình production

1. Mở `setup/deploy/config.production.sample.php` và điền:
   - `app.url`: URL HTTPS chính xác của site, ví dụ `https://your-site.infinityfreeapp.com`, không thêm `/scr`. Ứng dụng tự ghép đường dẫn thư mục triển khai từ `BASE_URL` vào các liên kết tuyệt đối.
   - `database.host`, `database.name`, `database.username`, `database.password`: lấy từ trang **MySQL Databases** của hosting.
2. Giữ `app.debug` là `false` và `mailer.driver` là `log`. InfinityFree chặn SMTP nên không chọn driver SMTP.
3. Lưu tệp cấu hình đã điền thành `scr/backend/config/config.php` trong bộ file tải lên. Đường dẫn cuối trên server sẽ là `htdocs/backend/config/config.php`. Không để tệp production chứa dấu ngoặc placeholder hoặc thông tin minh họa.
4. Không công khai hoặc gửi password database cho người khác. Không đưa config production vào repository.

## 4. Chuẩn bị file và upload

1. Trên máy phát triển, chạy Composer trong thư mục gốc repository để chuẩn bị thư viện production:

   ```text
   composer install --no-dev --optimize-autoloader
   ```

2. Tạo gói phát hành:

   ```text
   powershell -ExecutionPolicy Bypass -File setup\deploy\build-release.ps1
   ```

3. Upload `hosting-website.zip` từ thư mục `setup/deploy/releases/<mã-phát-hành>/` và giải nén trực tiếp vào `htdocs/`. Gói đã gồm nội dung ứng dụng và `vendor/`; không tạo thêm thư mục `scr/`.
4. Gói website không chứa `backend/config/config.php`, config mẫu, log local, ảnh đã upload, file SQL, backup hoặc thư mục test. Giữ nguyên config đang chạy trên host; nếu cài mới, tạo config production riêng theo mục trên trước khi mở website.
5. Nếu File Manager không hỗ trợ giải nén, giải nén trên máy local rồi tải các file trong archive lên `htdocs/` bằng FTP. Bật hiển thị dotfiles để `.htaccess` được tải lên.
6. Không tải archive, file SQL, backup hoặc config lên `htdocs`. Không xóa thư mục `uploads/` hay config hiện có trên host khi cập nhật phiên bản.

### Những gì không upload vào `htdocs`

- `.git/`, `.gitignore`
- `setup/` (chứa SQL, migration và tài liệu; import các SQL cần thiết qua phpMyAdmin trước)
- `thesis/`, `progress-report/`, `docker/`, `soft/`
- `README.md`, `composer.json`, `composer.lock` (runtime không cần khi đã upload đầy đủ `vendor/`)
- `scr/backend/config/config.php` của máy local và các log `scr/backend/storage/logs/*.log`; thay bằng config production đã điền, giữ các thư mục log rỗng
- ZIP, bản sao database hoặc file tạm

Chỉ upload `scr/` và `vendor/` đã cài dependencies production. `config.php` được tạo riêng theo hướng dẫn, không dùng cấu hình local mặc định.

## 5. Quyền ghi và phiên bản PHP

- Chọn PHP 8.2 hoặc phiên bản cao hơn còn được hosting hỗ trợ. Bật PDO MySQL (`pdo_mysql`), `fileinfo` và `mbstring` nếu bảng điều khiển cho phép. GD chỉ dùng để thu nhỏ ảnh khi extension có; ứng dụng không yêu cầu GD/Imagick để tạo QR.
- Các thư mục cần được PHP ghi:
  - `htdocs/uploads/` (bao gồm thư mục con ảnh sản phẩm và truy xuất)
  - `htdocs/backend/storage/logs/` để ghi `app.log` và `mail.log`
  - Tải ảnh tối đa 8 MB/ảnh qua PHP; trên hosting, `upload_max_filesize` phải tối thiểu `8M` và `post_max_size` đủ cho số ảnh gửi cùng request. Nếu không cấu hình được, giới hạn thực tế do PHP/hosting đặt sẽ được báo khi tải lên.
- Thư mục/thư mục con trên các hosting Linux thường dùng quyền `755`, file `644`; nếu PHP không thể ghi, dùng File Manager để điều chỉnh **chỉ các thư mục cần thiết** theo hướng dẫn host (thường `755` hoặc `775`). Không đặt toàn site thành `777`.
- Bật `app.debug=false`. Log email của driver `log` ghi trong `backend/storage/logs/mail.log`. SMTP không được dùng trên hosting này; chức năng gửi thực tế cần một driver/API phù hợp với chính sách hosting nếu muốn thêm sau.
- Không cần cron: hết hạn token, khóa đăng nhập và chống đếm scan trùng được kiểm tra khi có request. Không cần SSH: import database bằng phpMyAdmin, upload bằng FTP/File Manager, cài Composer trên máy phát triển.

## 6. Kiểm tra sau deploy

1. Mở `https://your-site.infinityfreeapp.com/_health`.
2. Khi ứng dụng hoạt động bình thường, endpoint trả JSON có dạng:

   ```json
   {"status":"ok","php_version":"8.x.x","database_connected":true}
   ```

   Khi PHP hoạt động nhưng không kết nối được database, `database_connected` là `false` và HTTP status là `503`. Phản hồi không chứa hostname, tên database, username, password, stack trace hoặc đường dẫn máy chủ.
3. Thử trang chủ `/`, sản phẩm `/san-pham`, đăng nhập `/login`, trang truy xuất `/truy-xuat`, và QR một mã lô `/qr/MA-LO`.
4. Khi `app.debug=false`, `/_dev/db-check` không được đăng ký và trả 404. Giữ debug tắt sau khi deploy.
5. Nếu URL đẹp báo 404, kiểm tra `.htaccess` đã upload nguyên trạng và hosting đã bật `mod_rewrite`/cho phép override. Có thể kiểm tra `/_health` độc lập trước để xác nhận PHP và database.

## .htaccess và phương án dự phòng

`scr/.htaccess` dùng `mod_rewrite` trong khối `<IfModule mod_rewrite.c>` và dùng `Require all denied` chỉ khi Apache 2.4 `mod_authz_core` tồn tại; nhánh `<IfModule !mod_authz_core.c>` giữ cú pháp tương thích hosting Apache cũ. Quy tắc rewrite chuyển URL không phải file/thư mục thật về `index.php` và chặn truy cập HTTP trực tiếp tới `vendor/` (PHP vẫn đọc thư viện nội bộ).

Nếu `mod_rewrite` không hoạt động, cấu hình `ErrorDocument 404 /index.php` là phương án dự phòng cơ bản cho URL động không có file vật lý. Hãy thử `/san-pham` và `/_health`; một số shared host vô hiệu hóa hoặc ghi đè ErrorDocument. Nếu fallback cũng bị chặn, bật `mod_rewrite`/AllowOverride trong hosting hoặc nhờ hỗ trợ hosting kích hoạt chúng; nếu nhà cung cấp không cho phép cả hai, URL đẹp của MVC không thể chạy ổn định trên cấu hình đó.

## File vendor để đối chiếu

Trong bộ mã hiện tại, `vendor/` ở thư mục gốc repository, cùng cấp với `scr/`; front controller hỗ trợ cả vị trí phát triển này và `htdocs/vendor/` trên hosting. `vendor/` có **162 file** (khoảng 771 KB theo kích thước file cộng dồn tại thời điểm ghi hướng dẫn), gồm thư viện QR SVG, PHPMailer và dependencies. Upload đủ thư mục, đặc biệt `vendor/autoload.php`; đếm file có thể thay đổi nếu phiên bản Composer/package được cập nhật.
