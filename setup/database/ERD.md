# ERD cơ sở dữ liệu Nông Sản Sạch

Schema được thiết kế cho MySQL 5.7+/MariaDB 10.x, dùng InnoDB, `utf8mb4_unicode_ci`, khóa ngoại và index cho các truy vấn quan hệ phổ biến. Bảng vùng dùng `parent_id` và `level` để biểu diễn cây đúng hai cấp: miền → tỉnh/vùng. Các cột snapshot trong đơn hàng/lịch sử giữ lại thông tin tại thời điểm phát sinh.

## Sơ đồ quan hệ

```mermaid
erDiagram
    banners {
        bigint id PK
        varchar title
        varchar image_url
        enum status
    }
    pages {
        bigint id PK
        varchar slug UK
        longtext content
        enum status
    }
    faq_items {
        bigint id PK
        varchar category
        varchar question
        text answer
        int sort_order
        tinyint is_active
        timestamp updated_at
    }
    contacts {
        bigint id PK
        varchar email
        text message
        enum status
    }
    settings {
        varchar setting_key PK
        text setting_value
    }
    login_attempts {
        bigint id PK
        char email_hash
        char ip_hash
        tinyint failed_attempts
        datetime locked_until
    }
    registration_email_otps {
        bigint user_id PK, FK
        varchar otp_hash
        datetime expires_at
        tinyint attempts
        datetime last_sent_at
    }
    password_reset_otps {
        bigint user_id PK, FK
        varchar otp_hash
        datetime expires_at
        tinyint attempts
        datetime last_sent_at
    }
    registration_otp_migration_state {
        varchar migration_key PK
        bigint existing_user_max_id
    }
    regions {
        bigint id PK
        bigint parent_id FK
        varchar name
        tinyint level
        varchar slug UK
        text description
        varchar image_path
        tinyint is_active
    }
    region_aliases {
        bigint legacy_region_id PK, FK
        bigint region_id FK
        varchar legacy_name
    }
    categories {
        bigint id PK
        bigint parent_id FK
        varchar name
        varchar slug UK
        varchar image_path
        int sort_order
        tinyint is_active
    }
    products {
        bigint id PK
        bigint category_id FK
        bigint region_id FK
        bigint farm_id FK
        varchar slug UK
        varchar sku UK
        varchar unit
        varchar sale_unit
        decimal pack_size
        varchar pack_size_unit
        decimal price
        decimal sale_price
        varchar short_description
        enum status
        tinyint is_featured
        int total_stock
        int min_stock
        datetime deleted_at
    }
    farms {
        bigint id PK
        bigint region_id FK
        varchar name
        varchar address
        text certifications
        varchar certification_number
        date certification_expires_at
        varchar certificate_image_url
        decimal latitude
        decimal longitude
        enum status
    }
    product_batches {
        bigint id PK
        bigint product_id FK
        bigint farm_id FK
        varchar batch_code UK
        char qr_token UK
        date harvested_at
        date packed_at
        date expires_at
        int quantity_received
        int quantity_remaining
        decimal average_unit_cost
        enum inspection_result
        enum status
        text recall_reason
    }
    trace_events {
        bigint id PK
        bigint batch_id FK
        enum event_type
        datetime event_at
        varchar image_url
        int sort_order
    }
    trace_scans {
        bigint id PK
        bigint batch_id FK
        datetime scanned_at
        char ip_hash
        varchar user_agent
    }
    warehouse_receipts {
        bigint id PK
        varchar receipt_no UK
        bigint supplier_farm_id FK
        enum status
        datetime confirmed_at
    }
    warehouse_receipt_items {
        bigint id PK
        bigint receipt_id FK
        bigint batch_id FK
        int quantity
        decimal unit_cost
    }
    inventory_movements {
        bigint id PK
        bigint product_id FK
        bigint batch_id FK
        enum movement_type
        int quantity
        decimal unit_cost
        int balance_after
        varchar reference_type
        bigint reference_id
    }
    stock_reservations {
        bigint id PK
        bigint order_id FK
        bigint batch_id FK
        int quantity
        datetime expires_at
        enum status
    }
    stocktakes {
        bigint id PK
        varchar stocktake_no UK
        enum status
    }
    stocktake_items {
        bigint id PK
        bigint stocktake_id FK
        bigint batch_id FK
        int system_quantity
        int counted_quantity
    }
    document_sequences {
        varchar sequence_key PK
        int next_value
    }
    carts {
        bigint id PK
        bigint user_id FK
        varchar session_key UK
        enum status
    }
    cart_items {
        bigint id PK
        bigint cart_id FK
        bigint product_id FK
        int quantity
        decimal price_snapshot
    }
    orders {
        bigint id PK
        bigint user_id FK
        bigint region_id FK
        char idempotency_token UK
        varchar order_no UK
        enum status
        decimal total_amount
    }
    delivery_failures {
        bigint id PK
        bigint order_id FK
        bigint user_id FK
        varchar phone_norm
        char address_key
        enum reason
        varchar note
        tinyint counts_against_customer
        timestamp created_at
    }
    cod_waivers {
        bigint id PK
        enum type
        varchar value
        varchar reason
        bigint created_by FK
        timestamp created_at
    }
    support_tickets {
        bigint id PK
        bigint user_id FK
        bigint order_id FK
        varchar subject
        enum category
        enum status
        timestamp updated_at
    }
    support_messages {
        bigint id PK
        bigint ticket_id FK
        enum sender_type
        bigint sender_id
        text body
        timestamp created_at
    }
    order_items {
        bigint id PK
        bigint order_id FK
        bigint product_id FK
        bigint batch_id FK
        decimal unit_price
        int quantity
        decimal line_total
    }
    order_returns {
        bigint id PK
        bigint order_id FK
        bigint user_id FK
        enum reason_code
        enum status
        enum resolution
        decimal refund_amount
        tinyint restock
        datetime requested_at
        datetime refunded_at
    }
    order_return_items {
        bigint return_id PK, FK
        bigint order_item_id PK, FK
        int quantity
    }
    order_return_images {
        bigint id PK
        bigint return_id FK
        varchar path
        varchar original_name
        int size
    }
    order_return_history {
        bigint id PK
        bigint return_id FK
        enum status
        varchar note
        bigint changed_by FK
        datetime created_at
    }
    order_status_history {
        bigint id PK
        bigint order_id FK
        bigint changed_by FK
        enum status
        text note
    }
    payments {
        bigint id PK
        bigint order_id FK
        enum method
        decimal amount
        enum status
        tinyint refund_required
        varchar refund_reference
        datetime refunded_at
        varchar transaction_ref
        datetime paid_at
        json raw_response
        varchar proof_path
        timestamp created_at
    }
    vouchers {
        bigint id PK
        varchar code UK
        int usage_limit
        int per_user_limit
        int used_count
        enum status
        enum audience
        enum auto_rule
        int valid_days_after_grant
    }
    user_vouchers {
        bigint id PK
        bigint user_id FK
        bigint voucher_id FK
        enum source
        timestamp granted_at
        datetime expires_at
        bigint used_order_id FK
        datetime used_at
    }
    customer_referral_codes {
        bigint user_id PK, FK
        varchar code UK
        timestamp created_at
    }
    customer_referrals {
        bigint id PK
        bigint referrer_user_id FK
        bigint referred_user_id FK, UK
        varchar referral_code
        enum status
        bigint qualifying_order_id FK, UK
        datetime rewarded_at
    }
    customer_mission_rewards {
        bigint id PK
        bigint user_id FK
        enum mission_code
        varchar reference_key
        bigint voucher_id FK, UK nullable
    }
    voucher_usages {
        bigint id PK
        bigint voucher_id FK
        bigint user_id FK
        bigint order_id FK
        enum status
    }
    voucher_categories {
        bigint voucher_id FK
        bigint category_id FK
    }
    voucher_products {
        bigint voucher_id FK
        bigint product_id FK
    }

    users ||--o{ addresses : has
    users ||--o{ password_resets : requests
    users ||--o{ email_verifications : verifies
    users ||--o| registration_email_otps : confirms
    users ||--o| password_reset_otps : resets_password
    users ||--o{ carts : owns
    users ||--o{ orders : places
    users ||--o{ support_tickets : requests
    users ||--o{ reviews : writes
    users ||--o{ wishlists : saves
    users ||--o{ notifications : receives
    users ||--o{ audit_logs : performs
    users ||--o{ warehouse_receipts : receives

    regions o|--o{ regions : contains
    regions ||--o{ region_aliases : legacy_region
    regions ||--o{ region_aliases : current_region
    regions ||--o{ farms : located_in
    regions ||--o{ products : sourced_from
    regions ||--o{ addresses : destination
    regions ||--o{ shipping_fees : priced_by
    categories o|--o{ categories : contains
    categories ||--o{ products : classifies
    farms ||--o{ products : supplies
    farms ||--o{ product_batches : harvested_at

    products ||--o{ product_images : displays
    products ||--o{ product_batches : tracked_as
    products ||--o{ inventory_movements : changes
    products ||--o{ cart_items : added_to
    products o|--o{ order_items : snapshot_of
    products ||--o{ reviews : reviewed
    products ||--o{ wishlists : saved_in
    products ||--o{ flash_sale_items : discounted

    product_batches ||--o{ trace_events : traced_by
    product_batches ||--o{ trace_scans : scanned
    product_batches ||--o{ warehouse_receipt_items : received
    product_batches o|--o{ inventory_movements : moved
    product_batches o|--o{ order_items : allocated

    warehouse_receipts ||--|{ warehouse_receipt_items : contains
    farms o|--o{ warehouse_receipts : supplies
    orders ||--o{ stock_reservations : reserves
    product_batches ||--o{ stock_reservations : held_from
    stocktakes ||--|{ stocktake_items : counts
    carts ||--|{ cart_items : contains
    orders ||--|{ order_items : contains
    orders ||--o{ order_returns : may_have
    users ||--o{ order_returns : requests
    order_returns ||--|{ order_return_items : contains
    order_items ||--o{ order_return_items : returned_from
    order_returns ||--o{ order_return_images : evidences
    order_returns ||--o{ order_return_history : tracks
    orders o|--o{ support_tickets : related_to
    support_tickets ||--|{ support_messages : contains
    orders ||--o{ order_status_history : changes
    orders ||--o{ payments : paid_by
    orders ||--o| delivery_failures : may_have
    users ||--o{ delivery_failures : attributed_to
    users ||--o{ cod_waivers : administers
    orders ||--o{ voucher_usages : applies
    users ||--o{ user_vouchers : holds
    vouchers ||--o{ user_vouchers : granted
    orders o|--o{ user_vouchers : redeemed_from
    users ||--o| customer_referral_codes : owns
    users ||--o{ customer_referrals : refers
    users ||--o| customer_referrals : joins
    orders o|--o| customer_referrals : qualifies
    users ||--o{ customer_mission_rewards : earns
    vouchers ||--o| customer_mission_rewards : issued_for
    vouchers ||--o{ voucher_categories : scopes
    categories ||--o{ voucher_categories : eligible
    vouchers ||--o{ voucher_products : scopes
    products ||--o{ voucher_products : eligible
    orders o|--o{ flash_sale_purchases : fulfills

    vouchers ||--o{ voucher_usages : redeemed
    flash_sales ||--|{ flash_sale_items : offers
    flash_sale_items ||--o{ flash_sale_purchases : purchased
    users ||--o{ flash_sale_purchases : buys
    orders o|--o{ reviews : verified_by
```

## Mô tả bảng

### Người dùng và địa lý

- `users`: tài khoản, email duy nhất, mật khẩu bcrypt, vai trò `customer/admin/staff_sales/staff_warehouse` và trạng thái.
- `addresses`: địa chỉ nhận hàng gắn với người dùng; giữ tỉnh/vùng tham chiếu để chọn phí vận chuyển.
- `password_resets`: token băm, hạn sử dụng và trạng thái dùng lại của yêu cầu đặt lại mật khẩu.
- `email_verifications`: token xác minh email có thời hạn, lưu dạng băm.
- `registration_email_otps`: mã OTP đăng ký lưu dạng băm, giới hạn thời gian, số lần nhập và khoảng chờ gửi lại.
- `password_reset_otps`: mã OTP đặt lại mật khẩu lưu dạng băm, giới hạn thời gian, số lần nhập và khoảng chờ gửi lại.
- `registration_otp_migration_state`: mốc ID giúp migration xác nhận tài khoản cũ an toàn khi chạy lại.
- `login_attempts`: số lần đăng nhập sai và thời gian khóa theo cặp SHA-256 email/IP; không có khóa ngoại để giữ bộ đếm độc lập với việc tài khoản có tồn tại hay không.
- `regions`: cây địa lý hai cấp; `parent_id` trỏ tới miền cha và `level` xác định miền hay tỉnh/vùng; có mô tả và trạng thái hiển thị.
- `region_aliases`: ánh xạ mã và tên tỉnh cũ sang tỉnh/thành hiện hành để tra phí cho địa chỉ lịch sử.
- `categories`: danh mục nhiều cấp qua `parent_id`.
- `farms`: nông trại/nhà cung cấp, vùng, địa chỉ, tọa độ, ảnh hồ sơ và giấy chứng nhận, số/ngày hết hạn chứng nhận, trạng thái.

### Sản phẩm và truy xuất

- `products`: danh mục, nguồn vùng/nông trại, slug/SKU, đơn vị dự phòng và đơn vị bán/quy cách chuẩn hóa, giá gốc/khuyến mãi, mô tả, hướng dẫn bảo quản, chứng nhận, cờ nổi bật, tồn kho tổng và ngưỡng cảnh báo `min_stock`; `deleted_at` dùng cho xóa mềm. Các index hỗ trợ lọc theo trạng thái, danh mục, vùng, giá và sản phẩm mới/nổi bật.
- `product_images`: nhiều ảnh cho một sản phẩm, có thứ tự và cờ ảnh chính.
- `product_batches`: mã lô bất biến và QR token duy nhất; liên kết sản phẩm/nông trại, ngày thu hoạch/đóng gói/hết hạn, số lượng nhập/còn, giá nhập bình quân, kiểm định, trạng thái và lý do thu hồi.
- `trace_events`: nhật ký theo thứ tự của từng lô: gieo trồng, chăm sóc, thu hoạch, sơ chế, đóng gói và vận chuyển; có mô tả, ngày, địa điểm và ảnh tùy chọn.
- `trace_scans`: lượt xem trang truy xuất, ghi thời điểm, hash SHA-256 của IP và user-agent tối đa 200 ký tự; ứng dụng loại lượt trùng cùng IP/lô trong cửa sổ 10 phút.

### Kho

- `warehouse_receipts`: phiếu nhập kho nháp/đã xác nhận/đã hủy, nông trại cung cấp, người nhận, thời điểm và thông tin hủy; xác nhận cộng tồn qua `InventoryService`, hủy tạo movement điều chỉnh đảo chứ không sửa lịch sử.
- `warehouse_receipt_items`: các lô/số lượng trong một phiếu nhập; mỗi lô chỉ xuất hiện một lần trong cùng phiếu.
- `inventory_movements`: sổ cái nhập, xuất, điều chỉnh và hoàn theo sản phẩm/lô; số lượng signed, kèm giá nhập và số dư sau movement, người thao tác, lý do và tham chiếu. Ứng dụng chỉ INSERT qua `InventoryService`; không cung cấp thao tác sửa/xóa movement.
- `stock_reservations`: lượng giữ chỗ theo đơn/lô và thời hạn. Không dùng cron/Redis; mọi lần đọc tồn khả dụng đánh dấu giữ chỗ hết hạn thành `expired` một cách lazy và khả dụng được tính bằng tồn vật lý trừ giữ chỗ còn hạn.
- `stocktakes` và `stocktake_items`: đợt kiểm kê cùng tồn hệ thống lúc tạo và số đếm; khi xác nhận, `InventoryService` ghi movement cho từng chênh lệch.
- `document_sequences`: bộ đếm khóa dòng trong InnoDB để cấp mã phiếu nhập, kiểm kê và lô duy nhất an toàn khi có yêu cầu đồng thời.

### Giỏ hàng và đơn hàng

- `carts`: giỏ theo tài khoản hoặc session khách; `cart_items` lưu sản phẩm/số lượng duy nhất trong mỗi giỏ cùng `price_snapshot` để nhận biết giá đổi. Giá hiển thị và tồn được làm mới từ DB trước khi thanh toán.
- `orders`: đơn hàng thuộc người dùng, trạng thái thanh toán/đơn (bao gồm `delivery_failed`), snapshot người nhận/địa chỉ/vùng và tổng tiền tại thời điểm đặt. `idempotency_token` duy nhất theo request ngăn gửi lặp khi người dùng bấm nhiều lần hoặc trình duyệt retry.
- `support_tickets`: phiếu chăm sóc khách hàng thuộc người tạo, có thể liên kết đơn hàng của chính người dùng; loại yêu cầu, trạng thái và thời điểm cập nhật/đóng.
- `support_messages`: hội thoại theo thời gian của phiếu, phân biệt nội dung khách hàng và quản trị viên; `sender_id` là ID người gửi tương ứng với `sender_type`.
- `order_items`: snapshot tên, SKU, đơn vị, đơn giá và thành tiền; có thể gắn lô được phân bổ.
- `order_status_history`: lịch sử trạng thái đơn cùng người thay đổi và ghi chú; có trạng thái `delivery_failed`.
- `delivery_failures`: ghi nhận tối đa một lượt giao thất bại cho mỗi đơn, lý do/ghi chú và cờ tính vào bom hàng; lưu SĐT chỉ gồm chữ số và SHA-256 địa chỉ đã chuẩn hóa để phần chống bom hàng tái sử dụng.
- `cod_waivers`: mốc gỡ chặn Luật A theo tài khoản, SĐT hoặc hash địa chỉ, lưu lý do và quản trị viên thực hiện; các lần giao thất bại trước mốc gần nhất không còn được tính cho định danh đó. Luật giới hạn tài khoản mới và số đơn đang mở vẫn áp dụng.
- `payments`: từng lần thanh toán của đơn, phương thức `cod`/`bank_transfer`/`vnpay` (giữ `online` để tương thích dữ liệu cũ), số tiền, trạng thái `pending`/`paid`/`failed`/`refunded`, cờ `refund_required` và mã tham chiếu hoàn tiền riêng với mã giao dịch gốc, thời điểm trả tiền, dữ liệu phản hồi JSON đã lọc thông tin nhạy cảm và đường dẫn biên lai chuyển khoản. Không lưu số thẻ; callback VNPay kiểm tra chữ ký/số tiền/mã đơn và cập nhật idempotent.
- Đơn online giữ hàng theo lô trong `stock_reservations` tối đa số phút đặt trong `online_payment_hold_minutes`; đơn thành công trừ tồn qua `InventoryService`. Hết hạn được cập nhật payment, hủy đơn, giải phóng reservation và đảo lượt voucher theo kiểu lazy khi tính tồn, khách mở đơn hoặc admin mở danh sách/chi tiết đơn; không cần cron/Redis.
- `settings`: bật/tắt COD, VietQR, VNPay và cấu hình tài khoản VietQR; lưu ngưỡng Luật A/B/C của kiểm soát rủi ro COD. Khóa VNPay được cấu hình riêng trong `config.php`, không lưu vào DB.
- `shipping_fees`: phí và ngưỡng miễn phí theo tỉnh/vùng.
- `vouchers`: mã giảm giá cố định hoặc phần trăm, điều kiện tối thiểu, hạn mức tổng/per-user và thời gian hiệu lực; `voucher_categories`/`voucher_products` giới hạn phạm vi áp dụng tùy chọn.
- `user_vouchers`: ví voucher riêng của khách; mỗi khách chỉ có một dòng cho mỗi voucher. `expires_at` lưu hạn riêng sau khi nhận (nếu cấu hình), `used_order_id`/`used_at` ghi nhận lần đổi và được xóa khi đơn được hoàn lượt.
- `customer_referral_codes`/`customer_referrals`: mã mời duy nhất theo khách và lượt giới thiệu duy nhất theo tài khoản đăng ký; chỉ đánh dấu thưởng sau đơn đã giao đạt mức cấu hình.
- `customer_mission_rewards`: khóa idempotency theo khách, loại nhiệm vụ và sự kiện; mỗi khoản thưởng gắn với một voucher riêng trong ví.
- `voucher_usages`: liên kết voucher, người dùng và đơn; `status=reversed` giữ dấu vết khi hủy/hoàn đơn, trong khi `used_count` được giảm trong cùng transaction. Khi đặt đơn, hàng voucher khóa và lượt tổng được tăng có điều kiện nguyên tử để không vượt hạn mức đồng thời.

### Flash Sale, nội dung và vận hành

- `flash_sales`: chiến dịch cùng thời gian và trạng thái; trạng thái hiển thị (sắp diễn ra/đang diễn ra/đã kết thúc) được tính theo giờ máy chủ trong từng truy vấn.
- `flash_sale_items`: sản phẩm, giá sale, hạn mức và số đã bán; có `CHECK (sold_quantity <= quota)` (MySQL 5.7 chấp nhận nhưng không thực thi CHECK; MariaDB hỗ trợ kiểm tra).
- `flash_sale_purchases`: ghi nhận lượng giữ/mua theo người dùng, đơn hàng và mục sale; UNIQUE `(order_id, flash_sale_item_id)` ngăn ghi trùng một mục trong đơn. Giới hạn mỗi người được kiểm tra trên các lượt `reserved` và `confirmed`; lượt `released` không tính.
- `reviews`: đánh giá 1–5 sao gắn người dùng/sản phẩm và tùy chọn đơn hàng.
- `wishlists`: sản phẩm yêu thích, khóa chính ghép người dùng/sản phẩm.
- `banners`: banner và liên kết hiển thị có thứ tự.
- `pages`: nội dung trang tĩnh theo slug, trạng thái và thời điểm xuất bản.
- `faq_items`: câu hỏi/câu trả lời văn bản thuần theo nhóm, thứ tự và trạng thái công khai.
- `contacts`: tin nhắn liên hệ và trạng thái xử lý.
- `notifications`: thông báo theo người dùng, liên kết và thời điểm đọc.
- `audit_logs`: nhật ký hành động, đối tượng, người thao tác và IP.
- `settings`: cặp khóa/giá trị cấu hình cửa hàng, thông tin liên hệ và ID Tawk.to đã kiểm tra định dạng; không lưu HTML/script chat tùy ý.

## Ghi chú triển khai

- Index tập trung vào khóa ngoại, trạng thái/thời gian, slug/SKU/mã đơn và mã lô để hỗ trợ tra cứu thường dùng.
- Tồn kho chỉ được cập nhật theo lô qua `InventoryService` trong giao dịch InnoDB có khóa dòng; service đồng bộ `products.total_stock` với tổng `product_batches.quantity_remaining`. Tổng signed movement của mỗi lô phải bằng `quantity_remaining`; migration kho chỉ thêm movement cân bằng, không sửa/xóa movement cũ.
- Khả dụng bán hàng chỉ tính lô `selling`, chưa hết hạn, không lỗi kiểm định; lượng giữ chỗ còn hạn được trừ khỏi số lượng. Sự kiện hết hạn được dọn lazy khi có truy cập, phù hợp shared hosting không có cron.
- Trên MySQL 5.7, các ràng buộc `CHECK` cho số lượng lô, hạn mức Flash Sale và điểm đánh giá có thể không được thực thi. Tầng ứng dụng phải kiểm tra các điều kiện này trước khi ghi.
- Với đơn COD, `PricingService` dùng phép tính số nguyên VND cho tạm tính/giảm giá/phí ship/tổng; `OrderService` tạo snapshot đơn, voucher, lịch sử và thông báo trong một transaction. Mọi phân bổ/hoàn hàng gọi `InventoryService`; không cập nhật tồn trực tiếp tại controller.
- Dữ liệu Step 7A trên CSDL đã có: sao lưu rồi áp dụng một lần `migrations/20261029_orders_checkout.sql`; không chạy lại schema/seed trên dữ liệu cần giữ.
- Thông tin chứng nhận trong dữ liệu SQL đang được xác minh và không thay thế giấy tờ kiểm định thực tế.
