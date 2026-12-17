# EduCare CRM – Hệ thống Quản lý Khách hàng Trung tâm Ngoại ngữ

Hệ thống quản lý thông tin khách hàng dành cho trung tâm ngoại ngữ EduCare, phục vụ bài tập lớn môn Lập trình Web (TH3).

---

## 1. Kiến trúc & Công nghệ

### Giao diện PHP + JavaScript
- **PHP View**: Render HTML, layout và danh sách tùy chọn ngay trên server.
- **HTML5 & CSS3**: Giao diện chuẩn Semantic, tùy biến hiện đại.
- **Bootstrap 5.3 & Bootstrap Icons**: Khung bố cục responsive trên cả máy tính và di động.
- **JavaScript thuần (Vanilla JS)**: Sử dụng native **Fetch API** để thực hiện 100% các thao tác AJAX (không dùng jQuery, không tải lại trang).
- **Font chữ**: **Be Vietnam Pro** (nhóm Sans-serif).

### Backend thuần (PHP View + RESTful JSON API)
- **PHP 8+ thuần**: Render trang trong các file `.php` và xử lý API JSON trong thư mục `api/`.
- **PDO (PHP Data Objects)**: Thực hiện Prepared Statements chống SQL Injection.
- **Cơ sở dữ liệu**: MySQL Server 8.0. Setup chạy một bản riêng tại cổng 3307.
- **Dữ liệu an toàn**: PDO Prepared Statement, validation và escape dữ liệu đầu ra.

**Luồng dữ liệu:** `PHP render HTML → JavaScript Fetch API → PHP JSON API (PDO) → MySQL`.

---

## 2. Hai vai trò nghiệp vụ (Không cần đăng nhập)

1. **Khách hàng (`consultation.php`)**:
   - Truy cập công khai, không cần đăng ký tài khoản.
   - Xem thông tin các chương trình ngoại ngữ (IELTS, TOEIC, Tiếng Nhật, Hàn, Trung).
   - Xem bản đồ **Google Maps iframe** chỉ đường và **Facebook Fanpage iframe** được nhúng trực tiếp.
   - Trò chuyện với **Chatbot tư vấn tự động** (Rule-based) hỗ trợ giải đáp 24/7 về khóa học, học phí, lịch học bằng AJAX.
   - Gửi biểu mẫu **Đăng ký tư vấn** bằng AJAX (`api/customers/public-create.php`), hệ thống tự sinh mã hồ sơ và phản hồi ngay trên trang.

2. **Quản trị viên / Admin (`customers.php`)**:
   - Môi trường demo cục bộ: Truy cập trực tiếp, không cần tài khoản hoặc Session.
   - **Xem danh sách (Read)**: Bảng dữ liệu khách hàng với avatar chữ cái đầu và nhãn trạng thái sinh động.
   - **Tìm kiếm tức thời (Search)**: Tìm theo Tên, SĐT, Email hoặc Mã hồ sơ với cơ chế Debounce 350ms.
   - **Bộ lọc đa tiêu chí**: Lọc theo Trạng thái tư vấn, Nguồn tiếp cận, Trạng thái hồ sơ và Sắp xếp.
   - **Phân trang (Pagination)**: Chuyển trang mượt mà bằng AJAX.
   - **Xem chi tiết (Detail)**: Xem thông tin hồ sơ, timeline, lịch sử tư vấn và lịch chăm sóc.
   - **Thêm mới (Create)**: Modal thêm khách hàng mới với validation đầy đủ.
   - **Chỉnh sửa (Update)**: Modal sửa thông tin khách hàng, cập nhật ngay lập tức vào MySQL.
   - **Xóa (Delete)**: Modal cảnh báo xác nhận xóa an toàn.

---

## 3. Cấu trúc thư mục

```text
customerhub/
│
├── index.php                    # Chuyển hướng tới consultation.php
├── consultation.php             # [Trang 1] PHP render trang công khai
├── customers.php                # [Trang 2] PHP render giao diện quản trị
├── setup.bat                    # Cài PHP, MySQL 8.0 và tạo database
├── start.bat                    # Khởi động MySQL, PHP và mở trình duyệt
├── README.md                    # Tài liệu giới thiệu và hướng dẫn
├── docs/DEMO_TH3.md             # Kịch bản trình diễn và câu hỏi vấn đáp
├── docs/CODE_GUIDE.md            # Hướng dẫn đọc, sửa và mở rộng code
│
├── assets/
│   ├── css/
│   │   ├── style.css            # CSS giao diện Admin và dùng chung
│   │   ├── public.css           # CSS giao diện trang Khách hàng
│   │   └── chatbot.css          # CSS giao diện widget Chatbot
│   └── js/
│       ├── app.js               # Tiện ích App.request (Fetch API), toast, escape, debounce
│       ├── customer-detail.js   # Hiển thị modal hồ sơ chi tiết
│       ├── customers.js         # Logic CRUD bảng khách hàng bằng AJAX
│       ├── public-consultation.js # Logic gửi form tư vấn bằng AJAX
│       └── chatbot.js           # Widget chatbot tư vấn tự động
│
├── api/
│   ├── chatbot/
│   │   └── message.php          # Xử lý câu hỏi chatbot bằng thuật toán so khớp từ khóa
│   └── customers/
│       ├── list.php             # Lấy danh sách, tìm kiếm, lọc, phân trang
│       ├── create.php           # Thêm khách hàng mới
│       ├── detail.php           # Lấy hồ sơ, timeline, tư vấn và lịch chăm sóc
│       ├── update.php           # Cập nhật thông tin khách hàng
│       ├── delete.php           # Xóa khách hàng
│       └── public-create.php    # Khách hàng gửi yêu cầu tư vấn
│
├── config/database.php          # Kết nối CSDL PDO MySQL
├── includes/
│   ├── functions.php            # Hàm tiện ích backend (JSON, validation, activity log)
│   ├── customer-options.php     # Nơi sửa trạng thái, nguồn, hình thức học
│   ├── customer-service.php     # Đọc, validation và chuẩn hóa dữ liệu khách hàng
│   └── partials/                # Các phần giao diện PHP dùng lại
└── database/
    ├── educare_crm.sql          # File tạo database và bảng dữ liệu ban đầu
    └── seed_demo_data.php       # Script tạo dữ liệu mẫu phong phú
```

---

## 4. Sửa chức năng ở đâu?

| Muốn thay đổi | File cần sửa |
|---|---|
| Nội dung trang khách hàng | `consultation.php` |
| Bảng và form quản trị | `customers.php` |
| Trạng thái, nguồn, hình thức học | `includes/customer-options.php` |
| Quy tắc validation khách hàng | `includes/customer-service.php` |
| Header quản trị | `includes/partials/admin-navbar.php` |
| Giao diện chung | `assets/css/style.css` |
| Giao diện trang công khai | `assets/css/public.css` |
| AJAX quản lý khách hàng | `assets/js/customers.js` |
| Validation và lưu dữ liệu | `api/customers/*.php` |
| Kết nối MySQL | `config/database.php` |

PHP chịu trách nhiệm tạo HTML và dữ liệu cấu hình ban đầu. JavaScript chỉ xử lý thao tác AJAX, modal và cập nhật nội dung mà không tải lại trang.

Xem thêm hướng dẫn luồng code tại `docs/CODE_GUIDE.md`.

---

## 5. Cài và chạy trên máy Windows khác

Máy cần Windows 64-bit (x64) và kết nối internet trong lần cài đầu. Copy toàn bộ thư mục dự án sang máy mới.

1. Nhấp đúp **`setup.bat`** một lần. File này chuẩn bị PHP 8.3 cùng extension `pdo_mysql`, `mbstring` và MySQL Server **8.0**. Nếu máy có MySQL Server 8.0 ở thư mục cài mặc định, setup dùng bộ chương trình đã cài. Nếu chưa có, setup tải MySQL Server 8.0.43 vào thư mục `educare-runtime` nằm cạnh dự án. Setup cũng cài Microsoft Visual C++ Runtime nếu thiếu và tải Bootstrap, Bootstrap Icons vào `assets/vendor` để giao diện hoạt động khi không có mạng sau khi cài. Windows có thể yêu cầu quyền Administrator cho bước Visual C++ Runtime.
2. Setup khởi tạo MySQL riêng của dự án tại `127.0.0.1:3307`, tạo database `educare_crm`, nhập schema và nạp dữ liệu mẫu. Nó tự tạo mật khẩu MySQL ngẫu nhiên trong `educare-runtime\config.bat` và `educare-runtime\mysql-client.ini`.
3. Mỗi lần dùng, nhấp đúp **`start.bat`**. File này khởi động MySQL và PHP, kiểm tra database, rồi mở `http://127.0.0.1:8000/consultation.php`.

Chạy lại `setup.bat` sẽ giữ nguyên database đã có. Nếu database tồn tại nhưng thiếu bảng, setup dừng để bạn kiểm tra dữ liệu. MySQL của dự án dùng cổng 3307 để không xung đột với MySQL mặc định ở cổng 3306. Thư mục `educare-runtime` chứa chương trình, dữ liệu và mật khẩu của máy đang chạy, vì vậy không đưa thư mục này lên Git hoặc chia sẻ công khai. Khi chuyển dự án sang máy mới, chỉ cần copy thư mục `customerhub` và chạy setup trên máy đó.

Setup ánh xạ một ký tự ổ đĩa còn trống (thường là `Z:`) tới `educare-runtime` để PHP và MySQL đọc đúng đường dẫn có tiếng Việt. Nếu ký tự ổ đĩa này về sau bị chương trình khác chiếm dụng, hãy giải phóng nó rồi chạy lại `start.bat`.
