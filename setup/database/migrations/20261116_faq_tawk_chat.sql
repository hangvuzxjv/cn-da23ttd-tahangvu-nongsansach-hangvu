-- Back up the database before applying. This migration is safe to run repeatedly.
-- Do not run schema.sql or seed.sql against a database containing existing data.

CREATE TABLE IF NOT EXISTS faq_items (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    category VARCHAR(60) NOT NULL,
    question VARCHAR(255) NOT NULL,
    answer TEXT NOT NULL,
    sort_order INT UNSIGNED NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_faq_items_active_order (is_active, sort_order, id),
    KEY idx_faq_items_category_active_order (category, is_active, sort_order, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO settings (setting_key, setting_value, description) VALUES
    ('store_contact_address', '', 'Địa chỉ hiển thị trên trang liên hệ'),
    ('store_contact_phone', '', 'Số điện thoại hiển thị trên trang liên hệ'),
    ('store_contact_email', '', 'Email hiển thị trên trang liên hệ'),
    ('store_business_hours', '', 'Giờ làm việc hiển thị trên trang liên hệ'),
    ('tawk_property_id', '', 'Property ID của Tawk.to'),
    ('tawk_widget_id', '', 'Widget ID của Tawk.to'),
    ('tawk_enabled', '0', 'Bật/tắt khung chat Tawk.to');

INSERT IGNORE INTO faq_items (id, category, question, answer, sort_order, is_active) VALUES
    (1, 'Đặt hàng', 'Tôi đặt hàng như thế nào?', 'Chọn sản phẩm và số lượng, thêm vào giỏ hàng, sau đó đăng nhập để xác nhận địa chỉ, phương thức giao hàng và thanh toán. Đơn hàng được tiếp nhận khi website hiển thị xác nhận đặt hàng.', 10, 1),
    (2, 'Đặt hàng', 'Tôi có thể hủy đơn hàng không?', 'Bạn có thể gửi yêu cầu hủy khi đơn còn ở trạng thái chờ xác nhận bằng chức năng trên trang chi tiết đơn. Khi đơn đã chuyển sang bước xử lý khác, khả năng hủy phụ thuộc trạng thái; hãy liên hệ cửa hàng sớm và cung cấp mã đơn.', 20, 1),
    (3, 'Thanh toán', 'Website hỗ trợ phương thức thanh toán nào?', 'Ở bước thanh toán, bạn có thể chọn các phương thức đang được cửa hàng bật: thanh toán khi nhận hàng (COD), chuyển khoản VietQR hoặc VNPay sandbox. Một phương thức có thể không xuất hiện nếu chưa được cấu hình hoặc tạm tắt.', 10, 1),
    (4, 'Thanh toán', 'Đơn VietQR hoặc VNPay giữ hàng trong bao lâu?', 'Đơn thanh toán trực tuyến giữ tồn trong thời hạn hiển thị ở bước thanh toán. Nếu hết thời hạn mà thanh toán chưa hoàn tất, hệ thống giải phóng lượng hàng đã giữ; bạn có thể kiểm tra trạng thái đơn trong tài khoản.', 20, 1),
    (5, 'Giao hàng', 'Phí vận chuyển được tính như thế nào?', 'Phí vận chuyển được xác định theo khu vực nhận hàng và cấu hình hiện hành. Hãy nhập địa chỉ ở bước thanh toán để xem phí cùng điều kiện miễn phí (nếu có) trước khi xác nhận đơn.', 10, 1),
    (6, 'Giao hàng', 'Thời gian giao hàng mất bao lâu?', 'Thời gian giao phụ thuộc địa chỉ nhận, thời tiết và lịch vận chuyển tại từng khu vực; website không cam kết một thời hạn cố định. Nhân viên giao hàng có thể liên hệ để xác nhận thời gian nhận hàng.', 20, 1),
    (7, 'Đổi trả và hoàn tiền', 'Tôi cần làm gì nếu sản phẩm bị hư hỏng hoặc giao sai?', 'Vui lòng kiểm tra sản phẩm khi nhận hàng. Liên hệ trong vòng 24 giờ kể từ khi nhận, kèm mã đơn và hình ảnh hiện trạng. Cửa hàng sẽ xác minh và thống nhất phương án đổi sản phẩm hoặc hoàn tiền phù hợp.', 10, 1),
    (8, 'Đổi trả và hoàn tiền', 'Mọi sản phẩm đều được đổi trả hoặc hoàn tiền không?', 'Yêu cầu được xem xét theo chính sách đổi trả và tình trạng thực tế. Sản phẩm tươi đã sử dụng hoặc bảo quản không theo hướng dẫn có thể không đủ điều kiện, trừ trường hợp pháp luật quy định khác. Nếu cần hỗ trợ, hãy gửi phiếu hỗ trợ kèm mã đơn.', 20, 1),
    (9, 'Truy xuất nguồn gốc', 'Tôi xem thông tin vùng trồng và nông trại ở đâu?', 'Thông tin vùng miền, nông trại và lô hàng được giới thiệu trên trang sản phẩm. Mức độ thông tin truy xuất có thể khác nhau theo từng sản phẩm và lô hàng.', 10, 1),
    (10, 'Truy xuất nguồn gốc', 'Làm sao tra cứu mã lô hoặc mã QR?', 'Nếu sản phẩm có mã QR, hãy dùng camera điện thoại quét mã để mở trang truy xuất. Bạn cũng có thể vào mục Truy xuất nguồn gốc trên website và nhập mã lô khi có thông tin này.', 20, 1),
    (11, 'Flash Sale', 'Điều kiện mua sản phẩm Flash Sale là gì?', 'Giá Flash Sale chỉ áp dụng trong thời gian chương trình còn hiệu lực và khi sản phẩm còn suất. Số lượng mua có thể bị giới hạn theo chương trình; giá và tồn được máy chủ kiểm tra lại khi thêm vào giỏ và đặt hàng.', 10, 1),
    (12, 'Flash Sale', 'Vì sao giá Flash Sale thay đổi hoặc không còn áp dụng?', 'Chương trình có thể kết thúc hoặc hết suất trước khi bạn hoàn tất đặt hàng. Giỏ hàng và đơn hàng được kiểm tra lại theo giá, tồn kho và điều kiện Flash Sale hiện hành.', 20, 1),
    (13, 'Tài khoản', 'Làm sao theo dõi trạng thái đơn hàng?', 'Đăng nhập, mở mục Đơn hàng và chọn đơn cần xem để theo dõi trạng thái, thông tin giao nhận và thanh toán. Nếu cần hỗ trợ về đơn, bạn có thể tạo phiếu hỗ trợ và liên kết đơn hàng.', 10, 1),
    (14, 'Tài khoản', 'Tôi cần thêm trợ giúp thì liên hệ bằng cách nào?', 'Đăng nhập và chọn Hỗ trợ để tạo phiếu, gửi nội dung cùng đơn hàng liên quan nếu có. Nếu chưa đăng nhập hoặc cần hỏi thông tin chung, bạn có thể gửi biểu mẫu tại trang Liên hệ.', 20, 1);
