<div align="center">

<img src="public/assets/images/logo.jpg" alt="LT1 Education Logo" width="150"/>

LT1 EDUCATION
LEARN TO BE THE BEST

</div>

<div align="center">

</div>

LT1 Education là hệ thống thông tin quản lý giáo dục hiện đại, được xây dựng trên nền tảng PHP thuần. Dự án áp dụng kiến trúc MVC kết hợp Repository & Service Pattern, cung cấp một giải pháp toàn diện và dễ mở rộng cho việc quản lý học sinh, lớp học, và phân tích kết quả học tập.

📋 Mục lục
✨ Tính Năng Nổi Bật

🛠️ Công Nghệ Sử Dụng

🏛️ Kiến Trúc Hệ Thống

🗄️ Sơ Đồ Cơ Sở Dữ Liệu

🚀 Hướng Dẫn Cài Đặt

🎨 Design System

📄 Giấy Phép

✨ Tính Năng Nổi Bật
Hệ thống được thiết kế với sự phân quyền rõ ràng cho 3 vai trò chính:

👨‍💼 Quản trị viên (Admin)
✅ Dashboard Tổng Quan: Theo dõi các chỉ số quan trọng của hệ thống.

✅ Quản lý Người Dùng: CRUD tài khoản cho Giáo viên và Học sinh.

✅ Quản lý Lớp Học: Tạo lớp, phân công GVCN, quản lý sĩ số và phân công giảng dạy.

✅ Quản lý Môn Học: Dễ dàng thêm, sửa, xóa các môn học.

✅ Báo Cáo & Thống Kê: Trực quan hóa dữ liệu bằng biểu đồ và hỗ trợ xuất file Excel.

👩‍🏫 Giáo viên (Teacher)
✅ Dashboard Giảng Dạy: Giao diện quản lý các lớp học được phân công (đang phát triển).

✅ Quản lý Điểm Số: Chức năng nhập và cập nhật điểm cho học sinh (đang phát triển).

🎓 Học sinh (Student)
✅ Dashboard Cá Nhân: Xem GPA, chuyên cần, xếp hạng và tiến độ học tập.

✅ Trung tâm Học tập (Learning Hub): Tích hợp công cụ vẽ đồ thị Desmos và hình học GeoGebra.

🚀 Công Nghệ & Giao Diện
✅ Dữ liệu Động: Dữ liệu luôn được truy xuất mới nhất từ CSDL sau mỗi hành động.

✅ Giao diện Responsive: Tương thích và hoạt động mượt mà trên mọi thiết bị.

✅ Dark/Light Mode: Giao diện tối và sáng linh hoạt, tự động nhận diện theo cài đặt hệ thống.

🛠️ Công Nghệ Sử Dụng
Backend: PHP 8.0+ (thuần, không framework)

Database: MySQL 5.7+ / MariaDB 10.4+

Web Server: Apache (với mod_rewrite)

Frontend: HTML5, CSS3, JavaScript (ES6)

Kiến trúc: MVC, Repository & Service Pattern, Front Controller

Thư viện: Chart.js (biểu đồ), Lucide Icons (icon), SheetJS (xuất Excel)

🏛️ Kiến Trúc Hệ Thống
Dự án được xây dựng theo các mô hình kiến trúc hiện đại để đảm bảo tính module hóa, bảo mật và dễ bảo trì.

Front Controller: Mọi request đều đi qua public/index.php, giúp tập trung hóa việc xử lý, đặc biệt là AuthMiddleware để kiểm tra quyền truy cập.

Repository & Service Pattern: Tách biệt rõ ràng các tầng logic:

Controllers: Nhận request và trả về response.

Services: Xử lý toàn bộ logic nghiệp vụ.

Repositories: Là tầng duy nhất giao tiếp với CSDL.

Luồng xử lý: Request → Router → Controller → Service → Repository → Database

🗄️ Sơ Đồ Cơ Sở Dữ Liệu
Mô hình ERD được chuẩn hóa, hỗ trợ các tính năng quản lý chuyên sâu.

erDiagram
    USERS {
        int user_id PK
        string username UK
        string password_hash
        string role
        datetime created_at
    }
    STUDENTS {
        int student_id PK
        int user_id FK
        string student_code UK
        string full_name
        date date_of_birth
    }
    TEACHERS {
        int teacher_id PK
        int user_id FK
        string full_name
        string employee_code UK
    }
    CLASSES {
        int class_id PK
        string class_name
        int homeroom_teacher_id FK
        int academic_year_id FK
    }
    SUBJECTS {
        int subject_id PK
        string subject_name UK
    }
    ACADEMIC_YEARS {
        int year_id PK
        string year_name UK
        bool is_active
    }
    STUDENT_CLASSES {
        int student_id FK
        int class_id FK
    }
    TEACHER_ASSIGNMENTS {
        int assignment_id PK
        int class_id FK
        int subject_id FK
        int teacher_id FK
        int academic_year_id FK
    }
    GRADES {
        int grade_id PK
        int student_id FK
        int subject_id FK
        int teacher_id FK
        int type_id FK
        decimal_4_2 score
    }
    GRADE_TYPES {
        int type_id PK
        string type_name
        float weight
    }

    USERS ||--|{ STUDENTS : is
    USERS ||--|{ TEACHERS : is
    TEACHERS ||--|{ CLASSES : "is homeroom for"
    ACADEMIC_YEARS ||--|{ CLASSES : has
    STUDENTS ||--|{ STUDENT_CLASSES : "enrolled in"
    CLASSES ||--o{ STUDENT_CLASSES : has
    TEACHERS ||--o{ TEACHER_ASSIGNMENTS : "assigned in"
    CLASSES ||--o{ TEACHER_ASSIGNMENTS : "for"
    SUBJECTS ||--o{ TEACHER_ASSIGNMENTS : "of"
    STUDENTS ||--o{ GRADES : receives
    SUBJECTS ||--o{ GRADES : "is graded in"
    GRADE_TYPES ||--o{ GRADES : "is of type"

🚀 Hướng Dẫn Cài Đặt
1. Yêu Cầu Môi Trường
XAMPP (hoặc môi trường tương đương) với PHP 8.0+ và MySQL/MariaDB.

Apache Web Server đã bật module mod_rewrite.

2. Các Bước Cài Đặt
Tải và Giải nén Source Code:

Tải source code của dự án về máy.

Giải nén và đặt thư mục lt1_education vào trong thư mục htdocs của XAMPP.

Cài đặt Cơ sở dữ liệu:

Truy cập phpMyAdmin.

Tạo database mới tên lt1_education_db (collation: utf8mb4_unicode_ci).

Import file database_schema.sql vào database vừa tạo.

Cấu hình kết nối:

Mở file config/database.php và cập nhật thông tin CSDL nếu cần.

Khởi chạy:

Truy cập dự án qua trình duyệt: http://localhost/lt1_education/

🎨 Design System
Hệ thống sử dụng một design system nhất quán, hỗ trợ đầy đủ Light Mode và Dark Mode.

Bảng màu
Vai trò

Light Mode

Dark Mode

Primary

<img src="https://www.google.com/search?q=https://placehold.co/15x15/4A4CE6/4A4CE6.png" /> #4A4CE6

<img src="https://www.google.com/search?q=https://placehold.co/15x15/8C8DFF/8C8DFF.png" /> #8C8DFF

Background

<img src="https://www.google.com/search?q=https://placehold.co/15x15/f8f9fa/f8f9fa.png" /> #f8f9fa

<img src="https://www.google.com/search?q=https://placehold.co/15x15/1F222E/1F222E.png" /> #1F222E

Surface

<img src="https://www.google.com/search?q=https://placehold.co/15x15/ffffff/ffffff.png" /> #ffffff

<img src="https://www.google.com/search?q=https://placehold.co/15x15/2A2F3F/2A2F3F.png" /> #2A2F3F

Text

<img src="https://www.google.com/search?q=https://placehold.co/15x15/212529/212529.png" /> #212529

<img src="https://www.google.com/search?q=https://placehold.co/15x15/f9fafb/f9fafb.png" /> #f9fafb

Typography
Giao diện chính: Be Vietnam Pro

Trang đăng nhập: Montserrat (tiêu đề) & Inter (nội dung)

📄 Giấy Phép
Dự án được phân phối dưới giấy phép MIT. Xem file LICENSE để biết thêm chi tiết.

<div align="center">

© 2025 LT1 EDUCATION. All rights reserved.

</div>