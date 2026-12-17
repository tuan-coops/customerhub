# Hướng dẫn đọc và sửa code EduCare CRM

## 1. Luồng xử lý chung

```text
Người dùng thao tác trên trang PHP
        ↓
JavaScript gửi Fetch request
        ↓
File API đọc và kiểm tra dữ liệu
        ↓
PDO thực hiện câu lệnh MySQL
        ↓
API trả JSON, JavaScript cập nhật giao diện
```

## 2. Trách nhiệm từng nhóm file

| Nhóm file | Trách nhiệm |
|---|---|
| `consultation.php` | Nội dung trang đăng ký tư vấn |
| `customers.php` | Bảng, bộ lọc và các modal quản lý |
| `assets/js/*.js` | Sự kiện giao diện và Fetch AJAX |
| `assets/js/customer-detail.js` | Chỉ render modal hồ sơ chi tiết |
| `api/customers/*.php` | Thực hiện từng nghiệp vụ CRUD |
| `includes/customer-service.php` | Đọc, validation và chuẩn hóa dữ liệu khách hàng |
| `includes/customer-options.php` | Các trạng thái, nguồn và hình thức học |
| `includes/functions.php` | Hàm JSON, kết nối Admin mặc định và activity log |
| `config/database.php` | Thông tin kết nối MySQL |

## 3. Cấu trúc một API khách hàng

Mỗi API chỉ nên thực hiện bốn bước:

1. Kiểm tra HTTP method.
2. Gọi `readCustomerInput()` để đọc và validation dữ liệu.
3. Thực hiện câu lệnh PDO.
4. Trả kết quả bằng `jsonResponse()`.

Không viết lại validation số điện thoại, email hoặc trạng thái trong từng API. Nếu quy tắc thay đổi, sửa một lần trong `includes/customer-service.php`.

## 4. Muốn thêm một trường khách hàng

Ví dụ thêm trường `address`:

1. Thêm cột vào bảng `customers` trong file SQL.
2. Thêm input vào `customers.php` hoặc `consultation.php`.
3. Thêm trường vào `readCustomerInput()` và `customerSqlParams()`.
4. Thêm cột và placeholder vào câu SQL trong API create/update.
5. Thêm tên trường vào danh sách điền form trong `assets/js/customers.js`.

## 5. Muốn thêm trạng thái hoặc nguồn khách

Chỉ sửa `includes/customer-options.php`. Các select PHP và cấu hình JavaScript sẽ nhận dữ liệu từ file này.

## 6. Quy ước code

- Tên biến và hàm dùng tiếng Anh; nội dung hiển thị dùng tiếng Việt.
- API luôn trả JSON theo mẫu `success`, `message`, `data`.
- SQL chỉ nằm trong các file API hoặc file database.
- Không nối dữ liệu người dùng trực tiếp vào câu SQL.
- JavaScript không chứa quy tắc validation nghiệp vụ; backend PHP là nguồn kiểm tra chính.
