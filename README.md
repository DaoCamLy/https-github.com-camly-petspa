 PETSPA PRO - WEBSITE QUẢN LÝ DỊCH VỤ PET SPA

1. Giới thiệu

PetSpa Pro là hệ thống Website quản lý dịch vụ chăm sóc thú cưng được xây dựng bằng PHP và MySQL.

Hệ thống hỗ trợ:

### Khách hàng

* Đăng ký tài khoản
* Đăng nhập / Đăng xuất
* Quên mật khẩu bằng OTP Email
* Quản lý hồ sơ thú cưng
* Tra cứu dịch vụ
* Đặt lịch hẹn
* Quản lý lịch hẹn
* Đánh giá dịch vụ
* Xem hóa đơn
* Lưu trữ lịch hẹn

### Quản trị viên

* Quản lý khách hàng
* Quản lý thú cưng
* Quản lý dịch vụ
* Tiếp nhận khách tại quầy
* Xử lý lịch hẹn
* Thanh toán và quản lý hóa đơn
* Quản lý đánh giá
* Quản lý Email
* Thống kê doanh thu
* Lưu trữ và khôi phục lịch hẹn

2. Công nghệ sử dụng

### Front-end

* HTML5
* CSS3
* Bootstrap 5
* JavaScript

### Back-end

* PHP 8.x

### Database

* MySQL

### Công cụ phát triển

* XAMPP
* phpMyAdmin
* Visual Studio Code
* GitHub
* StarUML

 3. Yêu cầu hệ thống

* PHP 8.0 trở lên
* MySQL 5.7 hoặc MySQL 8.0
* Apache Web Server
* XAMPP

 4. Hướng dẫn cài đặt

 Bước 1: Clone source code

git clone <repository-url>

hoặc tải source code về máy.

Bước 2: Chép source vào XAMPP

Copy thư mục project vào:

C:\xampp\htdocs\


Ví dụ:


C:\xampp\htdocs\petspa\


Bước 3: Tạo cơ sở dữ liệu

Mở phpMyAdmin:

http://localhost/phpmyadmin

Tạo database:

sqlpetspa

Bước 4: Import database

Import file: database/petspa.sql

Bước 5: Cấu hình kết nối

Mở file:
config/db.php
Cập nhật thông tin:

$host = "localhost";
$dbname = "petspa";
$username = "root";
$password = "";
Bước 6: Chạy hệ thống

Mở trình duyệt:

http://localhost/petspa

5. Tài khoản demo

### Admin

Email: admin@petspa.local
Password: 123456
### Customer
Email: [EMAIL CỦA BẠN]@gmail.com
Password: 123456

6. Cấu trúc cơ sở dữ liệu

Các bảng chính:

* users
* pets
* services
* bookings
* invoices
* reviews
* password_resets
* email_templates
* email_logs

7. Chức năng Email

Hệ thống sử dụng SMTP để gửi:

* OTP quên mật khẩu
* Xác nhận đặt lịch
* Thông báo từ chối lịch hẹn
* Thông báo hủy lịch
* Nhắc chăm sóc định kỳ

8. Sinh viên thực hiện

Đề tài: Xây dựng Website quản lý dịch vụ Pet Spa

Ngôn ngữ lập trình: PHP & MySQL
