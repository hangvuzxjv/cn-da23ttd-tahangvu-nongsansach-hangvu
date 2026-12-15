# ERD cơ sở dữ liệu Nông Sản Sạch

Tài liệu mô tả cấu trúc CSDL đang chạy trên hosting (xuất ngày 12/12/2026): **65 bảng**, **89 khóa ngoại**, InnoDB, `utf8mb4_unicode_ci`.

- Cài mới: import `schema.sql`, sau đó `seed.sql` (xem [README](../../README.md)).
- CSDL đã có dữ liệu: sao lưu rồi chạy các tệp trong `migrations/` còn thiếu, theo thứ tự tên.
- Mỗi sơ đồ dưới đây là một nhóm bảng; bảng thuộc nhóm khác được tham chiếu chỉ hiển thị cột khóa. Ký hiệu `||--o{` là quan hệ một – nhiều (cột ghi trên đường nối là khóa ngoại).
- Cây vùng miền dùng `regions.parent_id` và `level` (miền → tỉnh/vùng). Các cột snapshot trong đơn hàng (đơn vị, giá, địa chỉ) giữ thông tin tại thời điểm đặt.

## 1. Người dùng và xác thực

| Bảng | Số cột | Mô tả |
|---|---|---|
| `users` | 10 | Tài khoản khách hàng, quản trị, nhân viên (vai trò, trạng thái, mật khẩu bcrypt). |
| `addresses` | 9 | Sổ địa chỉ giao hàng, địa chỉ mặc định. |
| `registration_email_otps` | 5 | Mã OTP xác minh email khi đăng ký. |
| `registration_otp_migration_state` | 2 | Trạng thái chuyển đổi cơ chế OTP đăng ký. |
| `email_verifications` | 6 | Token xác minh email. |
| `password_reset_otps` | 5 | Mã OTP đặt lại mật khẩu. |
| `password_resets` | 6 | Token đặt lại mật khẩu (cơ chế cũ). |
| `login_attempts` | 6 | Đếm lần đăng nhập sai theo email/IP đã băm, khóa tạm. |

```mermaid
erDiagram
    users {
        bigint id PK
        varchar name
        varchar email
        varchar phone
        varchar password
        enum role
        enum status
        datetime email_verified_at
        timestamp created_at
        timestamp updated_at
    }
    addresses {
        bigint id PK
        bigint user_id FK
        varchar recipient_name
        varchar phone
        bigint region_id FK
        varchar address_line
        varchar ward
        tinyint is_default
        timestamp created_at
    }
    registration_email_otps {
        bigint user_id PK,FK
        varchar otp_hash
        datetime expires_at
        tinyint attempts
        datetime last_sent_at
    }
    registration_otp_migration_state {
        varchar migration_key PK
        bigint existing_user_max_id
    }
    email_verifications {
        bigint id PK
        bigint user_id FK
        char token_hash
        datetime expires_at
        datetime verified_at
        timestamp created_at
    }
    password_reset_otps {
        bigint user_id PK,FK
        varchar otp_hash
        datetime expires_at
        tinyint attempts
        datetime last_sent_at
    }
    password_resets {
        bigint id PK
        bigint user_id FK
        char token_hash
        datetime expires_at
        datetime used_at
        timestamp created_at
    }
    login_attempts {
        bigint id PK
        char email_hash
        char ip_hash
        tinyint failed_attempts
        datetime locked_until
        datetime last_failed_at
    }
    regions {
        bigint id PK
        bigint parent_id FK
    }
    regions ||--o{ addresses : "region_id"
    users ||--o{ addresses : "user_id"
    users ||--o{ email_verifications : "user_id"
    users ||--o{ password_reset_otps : "user_id"
    users ||--o{ password_resets : "user_id"
    users ||--o{ registration_email_otps : "user_id"
```

## 2. Danh mục, sản phẩm và truy xuất

| Bảng | Số cột | Mô tả |
|---|---|---|
| `categories` | 8 | Danh mục sản phẩm. |
| `regions` | 8 | Vùng miền theo cây miền → tỉnh/vùng. |
| `region_aliases` | 3 | Tên gọi khác của tỉnh/vùng để chuẩn hóa địa chỉ. |
| `farms` | 17 | Nông trại: chứng nhận, tọa độ, giới thiệu. |
| `products` | 32 | Sản phẩm: giá, đơn vị, quy cách, mùa vụ, tồn kho, SEO. |
| `product_images` | 6 | Ảnh phụ của sản phẩm. |
| `trace_events` | 10 | Các mốc hành trình của lô hàng (gieo trồng, thu hoạch, đóng gói…). |
| `trace_scans` | 5 | Lượt quét mã QR truy xuất. |

```mermaid
erDiagram
    categories {
        bigint id PK
        bigint parent_id FK
        varchar name
        varchar slug
        text description
        varchar image_path
        int sort_order
        tinyint is_active
    }
    regions {
        bigint id PK
        bigint parent_id FK
        varchar name
        tinyint level
        varchar slug
        text description
        varchar image_path
        tinyint is_active
    }
    region_aliases {
        bigint legacy_region_id PK,FK
        bigint region_id FK
        varchar legacy_name
    }
    farms {
        bigint id PK
        bigint region_id FK
    }
    products {
        bigint id PK
        bigint category_id FK
        bigint region_id FK
        bigint farm_id FK
    }
    product_images {
        bigint id PK
        bigint product_id FK
        varchar image_url
        varchar alt_text
        int sort_order
        tinyint is_primary
    }
    trace_events {
        bigint id PK
        bigint batch_id FK
        enum event_type
        datetime event_at
        varchar location
        text description
        varchar image_url
        int sort_order
        bigint recorded_by FK
        timestamp created_at
    }
    trace_scans {
        bigint id PK
        bigint batch_id FK
        datetime scanned_at
        char ip_hash
        varchar user_agent
    }
    product_batches {
        bigint id PK
        bigint product_id FK
        bigint farm_id FK
    }
    users {
        bigint id PK
    }
    categories ||--o{ categories : "parent_id"
    regions ||--o{ farms : "region_id"
    products ||--o{ product_images : "product_id"
    categories ||--o{ products : "category_id"
    farms ||--o{ products : "farm_id"
    regions ||--o{ products : "region_id"
    regions ||--o{ region_aliases : "legacy_region_id"
    regions ||--o{ region_aliases : "region_id"
    regions ||--o{ regions : "parent_id"
    product_batches ||--o{ trace_events : "batch_id"
    users ||--o{ trace_events : "recorded_by"
    product_batches ||--o{ trace_scans : "batch_id"
```

## 3. Kho

| Bảng | Số cột | Mô tả |
|---|---|---|
| `product_batches` | 16 | Lô hàng: mã lô, ngày thu hoạch, hạn dùng, số lượng, giá vốn. |
| `warehouse_receipts` | 12 | Phiếu nhập kho. |
| `warehouse_receipt_items` | 5 | Chi tiết phiếu nhập kho theo lô. |
| `inventory_movements` | 12 | Nhật ký biến động kho (nhập, xuất, hoàn, điều chỉnh). |
| `stock_reservations` | 7 | Giữ hàng tạm thời cho đơn chờ thanh toán. |
| `stocktakes` | 8 | Phiếu kiểm kê. |
| `stocktake_items` | 5 | Chi tiết kiểm kê theo lô. |

```mermaid
erDiagram
    product_batches {
        bigint id PK
        bigint product_id FK
        bigint farm_id FK
    }
    warehouse_receipts {
        bigint id PK
        varchar receipt_no
        varchar supplier_name
        bigint supplier_farm_id FK
        bigint received_by FK
        datetime received_at
        enum status
        datetime confirmed_at
        datetime cancelled_at
        varchar cancellation_reason
        text notes
        timestamp created_at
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
        varchar reference_type
        bigint reference_id
        bigint performed_by FK
        varchar notes
        decimal unit_cost
        int balance_after
        timestamp created_at
    }
    stock_reservations {
        bigint id PK
        bigint order_id FK
        bigint batch_id FK
        int quantity
        datetime expires_at
        enum status
        timestamp created_at
    }
    stocktakes {
        bigint id PK
        varchar stocktake_no
        enum status
        text notes
        bigint created_by FK
        bigint confirmed_by FK
        datetime confirmed_at
        timestamp created_at
    }
    stocktake_items {
        bigint id PK
        bigint stocktake_id FK
        bigint batch_id FK
        int system_quantity
        int counted_quantity
    }
    farms {
        bigint id PK
        bigint region_id FK
    }
    orders {
        bigint id PK
        bigint user_id FK
        bigint region_id FK
    }
    products {
        bigint id PK
        bigint category_id FK
        bigint region_id FK
        bigint farm_id FK
    }
    users {
        bigint id PK
    }
    product_batches ||--o{ inventory_movements : "batch_id"
    users ||--o{ inventory_movements : "performed_by"
    products ||--o{ inventory_movements : "product_id"
    farms ||--o{ product_batches : "farm_id"
    products ||--o{ product_batches : "product_id"
    product_batches ||--o{ stock_reservations : "batch_id"
    orders ||--o{ stock_reservations : "order_id"
    product_batches ||--o{ stocktake_items : "batch_id"
    stocktakes ||--o{ stocktake_items : "stocktake_id"
    users ||--o{ stocktakes : "confirmed_by"
    users ||--o{ stocktakes : "created_by"
    product_batches ||--o{ warehouse_receipt_items : "batch_id"
    warehouse_receipts ||--o{ warehouse_receipt_items : "receipt_id"
    users ||--o{ warehouse_receipts : "received_by"
    farms ||--o{ warehouse_receipts : "supplier_farm_id"
```

## 4. Đơn hàng và thanh toán

| Bảng | Số cột | Mô tả |
|---|---|---|
| `carts` | 6 | Giỏ hàng. |
| `cart_items` | 6 | Sản phẩm trong giỏ. |
| `orders` | 20 | Đơn hàng. |
| `order_items` | 11 | Chi tiết đơn (đơn vị, giá tại thời điểm mua). |
| `order_status_history` | 6 | Lịch sử đổi trạng thái đơn. |
| `payments` | 13 | Giao dịch thanh toán COD, VietQR, VNPay. |
| `cod_waivers` | 6 | Miễn kiểm tra rủi ro COD cho khách. |
| `delivery_failures` | 9 | Ghi nhận giao hàng không thành công. |
| `order_returns` | 15 | Yêu cầu trả hàng. |
| `order_return_items` | 3 | Sản phẩm trong yêu cầu trả hàng. |
| `order_return_images` | 6 | Ảnh minh chứng trả hàng. |
| `order_return_history` | 6 | Lịch sử xử lý yêu cầu trả hàng. |

```mermaid
erDiagram
    carts {
        bigint id PK
        bigint user_id FK
        varchar session_key
        enum status
        timestamp created_at
        timestamp updated_at
    }
    cart_items {
        bigint id PK
        bigint cart_id FK
        bigint product_id FK
        int quantity
        decimal price_snapshot
        timestamp created_at
    }
    orders {
        bigint id PK
        bigint user_id FK
        bigint region_id FK
    }
    order_items {
        bigint id PK
        bigint order_id FK
        bigint product_id FK
        bigint batch_id FK
        varchar product_name
        varchar sku
        varchar unit
        decimal unit_price
        int quantity
        decimal line_total
        bigint flash_sale_item_id FK
    }
    order_status_history {
        bigint id PK
        bigint order_id FK
        enum status
        varchar note
        bigint changed_by FK
        timestamp created_at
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
        longtext raw_response
        varchar proof_path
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
    order_returns {
        bigint id PK
        bigint order_id FK
        bigint user_id FK
        bigint decided_by FK
    }
    order_return_items {
        bigint return_id PK,FK
        bigint order_item_id PK,FK
        int quantity
    }
    order_return_images {
        bigint id PK
        bigint return_id FK
        varchar path
        varchar original_name
        int size
        datetime created_at
    }
    order_return_history {
        bigint id PK
        bigint return_id FK
        enum status
        varchar note
        bigint changed_by FK
        datetime created_at
    }
    flash_sale_items {
        bigint id PK
        bigint flash_sale_id FK
        bigint product_id FK
    }
    product_batches {
        bigint id PK
        bigint product_id FK
        bigint farm_id FK
    }
    products {
        bigint id PK
        bigint category_id FK
        bigint region_id FK
        bigint farm_id FK
    }
    regions {
        bigint id PK
        bigint parent_id FK
    }
    users {
        bigint id PK
    }
    carts ||--o{ cart_items : "cart_id"
    products ||--o{ cart_items : "product_id"
    users ||--o{ carts : "user_id"
    users ||--o{ cod_waivers : "created_by"
    orders ||--o{ delivery_failures : "order_id"
    users ||--o{ delivery_failures : "user_id"
    product_batches ||--o{ order_items : "batch_id"
    flash_sale_items ||--o{ order_items : "flash_sale_item_id"
    orders ||--o{ order_items : "order_id"
    products ||--o{ order_items : "product_id"
    users ||--o{ order_return_history : "changed_by"
    order_returns ||--o{ order_return_history : "return_id"
    order_returns ||--o{ order_return_images : "return_id"
    order_items ||--o{ order_return_items : "order_item_id"
    order_returns ||--o{ order_return_items : "return_id"
    users ||--o{ order_returns : "decided_by"
    orders ||--o{ order_returns : "order_id"
    users ||--o{ order_returns : "user_id"
    users ||--o{ order_status_history : "changed_by"
    orders ||--o{ order_status_history : "order_id"
    regions ||--o{ orders : "region_id"
    users ||--o{ orders : "user_id"
    orders ||--o{ payments : "order_id"
```

## 5. Khuyến mãi và khách hàng thân thiết

| Bảng | Số cột | Mô tả |
|---|---|---|
| `vouchers` | 17 | Voucher (kể cả voucher tự tạo theo tuần). |
| `voucher_categories` | 2 | Danh mục áp dụng của voucher. |
| `voucher_products` | 2 | Sản phẩm áp dụng của voucher. |
| `user_vouchers` | 8 | Kho voucher của từng khách hàng. |
| `voucher_usages` | 8 | Lịch sử sử dụng voucher. |
| `flash_sales` | 8 | Chiến dịch Flash Sale. |
| `flash_sale_items` | 8 | Sản phẩm, giá và số lượng trong Flash Sale. |
| `flash_sale_purchases` | 8 | Lượt mua Flash Sale. |
| `flash_sale_rate_limits` | 3 | Giới hạn tần suất thao tác Flash Sale. |
| `newsletter_subscriptions` | 4 | Đăng ký nhận tin qua email. |
| `customer_referral_codes` | 3 | Mã giới thiệu của khách hàng. |
| `customer_referrals` | 8 | Lượt giới thiệu thành công. |
| `customer_mission_rewards` | 6 | Phần thưởng nhiệm vụ của khách hàng. |

```mermaid
erDiagram
    vouchers {
        bigint id PK
    }
    voucher_categories {
        bigint voucher_id PK,FK
        bigint category_id PK,FK
    }
    voucher_products {
        bigint voucher_id PK,FK
        bigint product_id PK,FK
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
    voucher_usages {
        bigint id PK
        bigint voucher_id FK
        bigint user_id FK
        bigint order_id FK
        decimal discount_amount
        enum status
        datetime reversed_at
        timestamp used_at
    }
    flash_sales {
        bigint id PK
        varchar name
        datetime starts_at
        datetime ends_at
        enum status
        timestamp created_at
        text description
        varchar banner_url
    }
    flash_sale_items {
        bigint id PK
        bigint flash_sale_id FK
        bigint product_id FK
        decimal sale_price
        int quota
        int sold_quantity
        int per_user_limit
        int sort_order
    }
    flash_sale_purchases {
        bigint id PK
        bigint flash_sale_item_id FK
        bigint user_id FK
        bigint order_id FK
        int quantity
        timestamp purchased_at
        enum status
        timestamp created_at
    }
    flash_sale_rate_limits {
        varchar bucket_key PK
        datetime window_started_at
        int request_count
    }
    newsletter_subscriptions {
        bigint id PK
        varchar email
        enum status
        timestamp subscribed_at
    }
    customer_referral_codes {
        bigint user_id PK,FK
        varchar code
        timestamp created_at
    }
    customer_referrals {
        bigint id PK
        bigint referrer_user_id FK
        bigint referred_user_id FK
        varchar referral_code
        enum status
        bigint qualifying_order_id FK
        timestamp created_at
        datetime rewarded_at
    }
    customer_mission_rewards {
        bigint id PK
        bigint user_id FK
        enum mission_code
        varchar reference_key
        bigint voucher_id FK
        timestamp created_at
    }
    categories {
        bigint id PK
        bigint parent_id FK
    }
    orders {
        bigint id PK
        bigint user_id FK
        bigint region_id FK
    }
    products {
        bigint id PK
        bigint category_id FK
        bigint region_id FK
        bigint farm_id FK
    }
    users {
        bigint id PK
    }
    users ||--o{ customer_mission_rewards : "user_id"
    vouchers ||--o{ customer_mission_rewards : "voucher_id"
    users ||--o{ customer_referral_codes : "user_id"
    orders ||--o{ customer_referrals : "qualifying_order_id"
    users ||--o{ customer_referrals : "referred_user_id"
    users ||--o{ customer_referrals : "referrer_user_id"
    flash_sales ||--o{ flash_sale_items : "flash_sale_id"
    products ||--o{ flash_sale_items : "product_id"
    flash_sale_items ||--o{ flash_sale_purchases : "flash_sale_item_id"
    orders ||--o{ flash_sale_purchases : "order_id"
    users ||--o{ flash_sale_purchases : "user_id"
    orders ||--o{ user_vouchers : "used_order_id"
    users ||--o{ user_vouchers : "user_id"
    vouchers ||--o{ user_vouchers : "voucher_id"
    categories ||--o{ voucher_categories : "category_id"
    vouchers ||--o{ voucher_categories : "voucher_id"
    products ||--o{ voucher_products : "product_id"
    vouchers ||--o{ voucher_products : "voucher_id"
    orders ||--o{ voucher_usages : "order_id"
    users ||--o{ voucher_usages : "user_id"
    vouchers ||--o{ voucher_usages : "voucher_id"
```

## 6. Vận chuyển

| Bảng | Số cột | Mô tả |
|---|---|---|
| `shipping_fees` | 5 | Phí vận chuyển theo tỉnh/thành và vùng. |

```mermaid
erDiagram
    shipping_fees {
        bigint id PK
        bigint region_id FK
        decimal fee
        decimal free_shipping_minimum
        tinyint is_active
    }
    regions {
        bigint id PK
        bigint parent_id FK
    }
    regions ||--o{ shipping_fees : "region_id"
```

## 7. Nội dung, tương tác và hỗ trợ

| Bảng | Số cột | Mô tả |
|---|---|---|
| `banners` | 10 | Banner trang chủ. |
| `pages` | 7 | Trang tĩnh (giới thiệu, chính sách). |
| `faq_items` | 8 | Câu hỏi thường gặp. |
| `contacts` | 8 | Liên hệ từ khách. |
| `reviews` | 10 | Đánh giá sản phẩm. |
| `wishlists` | 3 | Sản phẩm yêu thích. |
| `notifications` | 9 | Thông báo cho khách hàng. |
| `support_tickets` | 9 | Phiếu hỗ trợ. |
| `support_messages` | 6 | Tin nhắn trong phiếu hỗ trợ. |

```mermaid
erDiagram
    banners {
        bigint id PK
        varchar title
        varchar description
        varchar image_url
        varchar button_label
        varchar link_url
        datetime starts_at
        datetime ends_at
        int sort_order
        enum status
    }
    pages {
        bigint id PK
        varchar title
        varchar slug
        longtext content
        enum status
        datetime published_at
        timestamp updated_at
    }
    faq_items {
        bigint id PK
        varchar category
        varchar question
        text answer
        int sort_order
        tinyint is_active
        timestamp created_at
        timestamp updated_at
    }
    contacts {
        bigint id PK
        varchar name
        varchar email
        varchar phone
        varchar subject
        text message
        enum status
        timestamp created_at
    }
    reviews {
        bigint id PK
        bigint user_id FK
        bigint product_id FK
        bigint order_id FK
        tinyint rating
        varchar title
        text content
        enum status
        timestamp created_at
        timestamp updated_at
    }
    wishlists {
        bigint user_id PK,FK
        bigint product_id PK,FK
        timestamp created_at
    }
    notifications {
        bigint id PK
        bigint user_id FK
        varchar title
        text message
        varchar link_url
        datetime read_at
        timestamp created_at
        varchar source_type
        bigint source_id
    }
    support_tickets {
        bigint id PK
        bigint user_id FK
        bigint order_id FK
        varchar subject
        enum category
        enum status
        timestamp created_at
        timestamp updated_at
        datetime closed_at
    }
    support_messages {
        bigint id PK
        bigint ticket_id FK
        enum sender_type
        bigint sender_id
        text body
        timestamp created_at
    }
    orders {
        bigint id PK
        bigint user_id FK
        bigint region_id FK
    }
    products {
        bigint id PK
        bigint category_id FK
        bigint region_id FK
        bigint farm_id FK
    }
    users {
        bigint id PK
    }
    users ||--o{ notifications : "user_id"
    orders ||--o{ reviews : "order_id"
    products ||--o{ reviews : "product_id"
    users ||--o{ reviews : "user_id"
    support_tickets ||--o{ support_messages : "ticket_id"
    orders ||--o{ support_tickets : "order_id"
    users ||--o{ support_tickets : "user_id"
    products ||--o{ wishlists : "product_id"
    users ||--o{ wishlists : "user_id"
```

## 8. Hệ thống

| Bảng | Số cột | Mô tả |
|---|---|---|
| `settings` | 4 | Cấu hình hệ thống dạng khóa – giá trị. |
| `audit_logs` | 8 | Nhật ký kiểm toán thao tác quan trọng. |
| `mail_outbox` | 13 | Hàng đợi và nhật ký gửi email. |
| `document_sequences` | 2 | Bộ đếm sinh mã chứng từ. |
| `contact_rate_limits` | 3 | Giới hạn tần suất gửi liên hệ. |
| `mail_rate_limits` | 3 | Giới hạn tần suất gửi email. |
| `review_rate_limits` | 3 | Giới hạn tần suất đánh giá. |

```mermaid
erDiagram
    settings {
        varchar setting_key PK
        text setting_value
        varchar description
        timestamp updated_at
    }
    audit_logs {
        bigint id PK
        bigint user_id FK
        varchar action
        varchar entity_type
        bigint entity_id
        text details
        varchar ip_address
        timestamp created_at
    }
    mail_outbox {
        bigint id PK
        varchar recipient
        varchar subject
        text text_body
        text html_body
        varchar driver
        enum status
        smallint attempts
        varchar last_error
        longtext metadata
        timestamp created_at
        datetime last_attempted_at
        datetime sent_at
    }
    document_sequences {
        varchar sequence_key PK
        int next_value
    }
    contact_rate_limits {
        char key_hash PK
        datetime window_started_at
        int request_count
    }
    mail_rate_limits {
        char key_hash PK
        datetime window_started_at
        int request_count
    }
    review_rate_limits {
        bigint user_id PK,FK
        datetime window_started_at PK
        tinyint request_count
    }
    users {
        bigint id PK
    }
    users ||--o{ audit_logs : "user_id"
    users ||--o{ review_rate_limits : "user_id"
```

## Quan hệ chính (tóm tắt)

- `users` 1 – n `addresses`, `carts`, `orders`, `reviews`, `wishlists`, `notifications`, `support_tickets`.
- `categories`, `regions`, `farms` 1 – n `products`; `products` 1 – n `product_batches` (lô hàng); `product_batches` 1 – n `trace_events`, `trace_scans`.
- `orders` 1 – n `order_items`, `payments`, `order_status_history`, `order_returns`; `order_items` tham chiếu `products` và lô xuất.
- Kho: `warehouse_receipts` 1 – n `warehouse_receipt_items` → `product_batches`; mọi biến động ghi vào `inventory_movements`; đơn chờ thanh toán giữ hàng qua `stock_reservations`.
- `vouchers` n – n `categories`/`products` (qua `voucher_categories`, `voucher_products`); `user_vouchers` là kho voucher của khách; `voucher_usages` ghi lịch sử dùng.
- `flash_sales` 1 – n `flash_sale_items` (→ `products`) và `flash_sale_purchases`.