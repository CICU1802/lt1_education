# **Kế Hoạch Chi Tiết Nâng Cấp Kiến Trúc Hệ Thống LT1 Education**

**Tài liệu này vạch ra một lộ trình chiến lược, theo từng giai đoạn, để thực hiện "cuộc cách mạng" về kiến trúc cho dự án LT1 Education. Mục tiêu là chuyển đổi từ cấu trúc hiện tại sang một hệ thống hiện đại, module hóa, dễ bảo trì và có khả năng mở rộng cao.**

Người phụ trách: Master CICU v2 (Mentor & Architect)  
Ngày tạo: 10/10/2025  
Trạng thái: Finalized

## **🚀 Tầm Nhìn & Mục Tiêu**

* **Tách biệt Trách nhiệm (Separation of Concerns):** Phân tách rõ ràng logic nghiệp vụ (backend), giao diện (frontend), và dữ liệu (database).  
* **Tuân thủ Chuẩn Mực (Standards Compliance):** Áp dụng triệt để PSR-4 cho autoloading, loại bỏ hoàn toàn require/include thủ công.  
* **OOP Đích Thực (True Object-Oriented Programming):** Chuyển đổi từ việc sử dụng mảng (array) sang các đối tượng thực thể (Entity Models), khai thác tối đa sức mạnh của OOP.  
* **Hiện đại hóa Quy trình (Modern Workflow):** Tích hợp công cụ build frontend và quản lý database chuyên nghiệp (migrations, seeders).  
* **Tăng cường Khả năng Bảo trì & Mở rộng (Maintainability & Scalability):** Cấu trúc mới phải cho phép thêm tính năng hoặc vai trò người dùng mới một cách dễ dàng, không gây ảnh hưởng chéo.

## **🏛️ Sơ Đồ Kiến Trúc Đích (Target Architecture)**

Đây là bản thiết kế chi tiết cuối cùng mà chúng ta hướng tới. Mọi nỗ lực tái cấu trúc sẽ tuân theo sơ đồ này.

lt1\_education/  
├── app/  
│   ├── Http/  
│   │   ├── Controllers/  
│   │   │   ├── Api/  
│   │   │   │   └── V1/  
│   │   │   │       └── ... (API Controllers)  
│   │   │   ├── Admin/  
│   │   │   │   ├── UserController.php  
│   │   │   │   ├── ClassController.php  
│   │   │   │   └── ...  
│   │   │   ├── Teacher/  
│   │   │   │   ├── DashboardController.php  
│   │   │   │   ├── GradeController.php  
│   │   │   │   └── ...  
│   │   │   ├── Student/  
│   │   │   │   ├── DashboardController.php  
│   │   │   │   └── ...  
│   │   │   ├── AuthController.php  
│   │   │   └── HomeController.php  
│   │   │  
│   │   ├── Middlewares/  
│   │   │   ├── AdminMiddleware.php  
│   │   │   ├── TeacherMiddleware.php  
│   │   │   ├── StudentMiddleware.php  
│   │   │   └── Authenticate.php  
│   │   │  
│   │   └── Requests/ (Validation logic)  
│   │  
│   ├── Models/  
│   │   ├── User.php  
│   │   ├── ClassEnrollment.php  
│   │   ├── Subject.php  
│   │   └── ...  
│   │  
│   ├── Services/  
│   │   ├── Admin/  
│   │   ├── Teacher/  
│   │   ├── Student/  
│   │   ├── AuthService.php  
│   │   └── ...  
│   │  
│   ├── Repositories/  
│   │   ├── Interfaces/  
│   │   │   └── UserRepositoryInterface.php  
│   │   ├── Eloquent/ (Or your specific implementation)  
│   │   │   ├── UserRepository.php  
│   │   │   └── ...  
│   │   └── BaseRepository.php  
│   │  
│   └── Core/ (App, Router, Controller base...)  
│  
├── bootstrap/  
│   └── app.php  
│  
├── config/  
│   ├── app.php  
│   ├── database.php  
│   └── ...  
│  
├── database/  
│   ├── migrations/  
│   ├── seeders/  
│   └── backup/  
│       └── lt1\_db.sql  
│  
├── docs/  
│  
├── public/  
│   ├── assets/ (Compiled CSS, JS)  
│   ├── uploads/  
│   ├── .htaccess  
│   └── index.php  
│  
├── resources/  
│   ├── css/ (Source CSS/SCSS files)  
│   ├── js/ (Source JS files)  
│   └── views/  
│       ├── admin/  
│       ├── teacher/  
│       ├── student/  
│       ├── auth/  
│       ├── layouts/  
│       └── partials/  
│  
├── routes/  
│   ├── web.php  
│   └── api.php  
│  
├── tests/  
│  
├── .env  
├── .env.example  
├── composer.json  
└── README.md

## **🗺️ Lộ Trình Nâng Cấp (Upgrade Roadmap)**

Quá trình nâng cấp được chia thành các giai đoạn (Phases). Mỗi giai đoạn tập trung vào một khía cạnh cụ thể của hệ thống và được thiết kế để giảm thiểu gián đoạn.

### **Giai đoạn 0: Chuẩn Bị & Nền Tảng (Preparation & Foundation) - *~1 ngày***

*Mục tiêu: Thiết lập các công cụ và cấu hình cơ bản làm tiền đề cho việc tái cấu trúc.*

1. **[ ] Khởi tạo Git Branch Mới:** Tạo một nhánh riêng cho việc nâng cấp: feature/architecture-refactor. **Không bao giờ làm việc trực tiếp trên nhánh main hoặc develop.**  
2. **[ ] Cấu hình Composer & PSR-4 Autoloading:**  
   * Chỉnh sửa composer.json để định nghĩa namespace App trỏ đến một thư mục app/ mới.  
   * Chạy lệnh composer dump-autoload.  
3. **[ ] Dọn dẹp Thư mục Gốc (Root Cleanup):**  
   * Tạo thư mục docs/ và di chuyển tất cả các file .md (trừ README.md) vào đó.  
   * Tạo thư mục database/backup/ và di chuyển các file .sql vào đó.  
4. **[ ] Giới thiệu Biến Môi Trường (.env):**  
   * Cài đặt thư viện: composer require vlucas/phpdotenv.  
   * Chuyển toàn bộ cấu hình nhạy cảm (DB connection, app key...) từ config/database.php sang file .env. database.php sẽ đọc các biến này.

### **Giai đoạn 1: Tái Cấu Trúc Thư Mục & Lớp Lõi (Core & Directory Refactoring) - *~2 ngày***

*Mục tiêu: Sắp xếp lại hệ thống file theo kiến trúc mới và đảm bảo ứng dụng vẫn khởi chạy được.*

1. **[ ] Tạo Cấu Trúc Thư Mục Mới:**  
   * Tạo các thư mục chính: app/, bootstrap/, routes/, resources/.  
2. **[ ] Di chuyển và Namespace hóa Lớp Lõi:**  
   * Di chuyển core/ -> app/Core/, helpers/ -> app/Helpers/, middlewares/ -> app/Http/Middlewares/.  
   * **Nhiệm vụ quan trọng:** Thêm namespace và use statement cho **tất cả** các file PHP đã di chuyển. Ví dụ: core/Router.php -> namespace App\Core;.  
3. **[ ] Tái cấu trúc Điểm Khởi Chạy (Entry Point):**  
   * Di chuyển logic khởi tạo từ public/index.php và bootstrap.php cũ vào file bootstrap/app.php mới.  
   * public/index.php giờ đây sẽ cực kỳ gọn gàng: chỉ cần require file bootstrap/app.php và chạy ứng dụng.

### **Giai đoạn 2: Cách Mạng Lớp Dữ Liệu (Data Layer Revolution) - *~3-4 ngày***

*Mục tiêu: Đối tượng hóa dữ liệu, chuyển từ mảng sang object, nền tảng của Clean Code.*

1. **[ ] Tạo các Entity Model:**  
   * Trong app/Models/, tạo các class PHP tương ứng với các bảng trong DB: User.php, Subject.php, Class.php...  
   * Mỗi class sẽ có các thuộc tính (properties) và phương thức getter/setter.  
2. **[ ] Nâng cấp Repositories:**  
   * Di chuyển repositories/ -> app/Repositories/. Thêm namespace cho tất cả.  
   * **Nhiệm vụ cốt lõi:** Chỉnh sửa **tất cả** các phương thức trong Repositories. Thay vì trả về array, hãy lặp qua kết quả và tạo ra các đối tượng Model tương ứng (new User(...)).  
3. **[ ] (Nâng cao) Áp dụng Repository Pattern & Interfaces:**  
   * Trong app/Repositories/Interfaces/, tạo các interface (ví dụ: UserRepositoryInterface).  
   * Cho các class repository implement các interface này. Điều này giúp cho việc Dependency Injection và Testing sau này.

### **Giai đoạn 3: Tái Cấu Trúc Luồng Logic (Logic Flow Refactoring) - *~3-4 ngày***

*Mục tiêu: Phân luồng và sắp xếp lại Controllers, Services, Routes theo vai trò người dùng.*

1. **[ ] Phân tách Controllers theo Vai trò:**  
   * Tạo các thư mục con trong app/Http/Controllers/: Admin/, Teacher/, Student/.  
   * Di chuyển tất cả các controller hiện tại (controllers/) vào các thư mục tương ứng. Thêm namespace và cập nhật use statement.  
2. **[ ] Phân tách Services:**  
   * Di chuyển services/ -> app/Services/.  
   * Cân nhắc tạo các thư mục con trong app/Services/ nếu logic nghiệp vụ phức tạp.  
   * Cập nhật code trong Services để làm việc với các Model Object (từ Giai đoạn 2) thay vì mảng.  
3. **[ ] Tái cấu trúc Routes:**  
   * Di chuyển config/routes.php -> routes/web.php.  
   * Cập nhật toàn bộ định nghĩa route để trỏ đến namespace controller mới.  
   * Tận dụng Route::group với prefix và middleware để nhóm các route cho Admin, Teacher, Student.  
   * Tạo file routes/api.php (có thể để trống ban đầu).

### **Giai đoạn 4: Hiện Đại Hóa Giao Diện (Presentation Layer Modernization) - *~2-3 ngày***

*Mục tiêu: Tách biệt mã nguồn frontend và tài sản đã được build, tối ưu hóa hiệu suất tải trang.*

1. **[x] Tái cấu trúc Views & Assets:**  
   * Di chuyển views/ -> resources/views/.  
   * Di chuyển toàn bộ file CSS, JS từ public/css, public/js vào resources/css, resources/js.  
2. **[ ] Tích hợp Công cụ Build Frontend:**  
   * Chọn một công cụ: **Vite** (khuyến nghị) hoặc **Laravel Mix** (dựa trên Webpack).  
   * Cấu hình công cụ để đọc file từ resources/ và biên dịch, nén, gộp các file output vào public/assets/.  
3. **[x] Cập nhật Views & Layouts:**  
   * Chỉnh sửa các file layout (resources/views/layouts/) để trỏ đến các file asset đã được build trong public/assets/ (ví dụ: /assets/app.min.css).  
   * Sử dụng một AssetManager helper để tự động thêm mã hash vào tên file nhằm chống cache-busting.

### **Giai đoạn 5: Quản Lý Database Chuyên Nghiệp - *~2 ngày***

*Mục tiêu: Đưa cấu trúc database vào version control, dễ dàng chia sẻ và triển khai.*

1. **[ ] Giới thiệu Hệ thống Migration:**  
   * Tích hợp một thư viện migration như **Phinx**: composer require robmorgan/phinx.  
   * Tạo file migration đầu tiên để định nghĩa toàn bộ schema hiện tại từ file .sql.  
2. **[ ] Tạo Dữ liệu Mẫu (Seeders):**  
   * Tạo các class Seeder (ví dụ: UserSeeder, ClassSeeder) trong database/seeders/.  
   * Viết code để tạo ra các tài khoản mặc định và dữ liệu mẫu.  
   * Giờ đây, việc thiết lập môi trường mới chỉ cần chạy lệnh migrate và seed.

### **Giai đoạn 6: Hoàn Thiện & Dọn Dẹp (Finalization & Cleanup) - *~1 ngày***

*Mục tiêu: Đảm bảo hệ thống hoạt động ổn định và xóa bỏ mã nguồn thừa.*

1. **[ ] Kiểm tra Toàn diện (Full System Audit):**  
   * Click qua tất cả các chức năng của Admin, Teacher, Student.  
   * Kiểm tra tất cả các form, link, và các tác vụ AJAX.  
   * _24/11/2025:_ Đã chạy bộ kiểm thử tự động (`php tests\\run.php`) với kết quả 8/8 PASS để hỗ trợ audit; vẫn cần hoàn tất kiểm thử thủ công giao diện.
2. **[x] Xóa các File/Thư mục Cũ:**  
   * Xóa các thư mục gốc đã di chuyển: controllers/, services/, repositories/...  
   * _24/11/2025:_ Đã dọn toàn bộ thư mục di sản (`core/`, `helpers/`, `middlewares/`, `repositories/`, `services/`, `views/`) sau khi xác nhận tất cả file đã được chuyển sang `app/` và `resources/`.
3. **[x] Cập nhật README.md:**  
   * Viết lại hướng dẫn cài đặt dự án theo cấu trúc mới (chạy composer install, npm install, npm run dev, migrate, seed...).  
   * _24/11/2025:_ README đã có mục "Thiết lập & vận hành" với các bước composer install → npm install → npm run dev, hướng dẫn import DB/migrations và ghi chú build assets mới.
4. **[ ] Merge vào Nhánh Chính:**  
   * Tạo Pull Request, review cẩn thận, và merge nhánh feature/architecture-refactor vào develop.

**Kết thúc kế hoạch này, dự án LT1 Education sẽ có một nền tảng kiến trúc vững chắc, sẵn sàng cho những bước phát triển vượt bậc trong tương lai.**
