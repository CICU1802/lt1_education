# LT1 EDUCATION - Design System & Architecture

Chào mừng bạn đến với tài liệu kiến trúc và hệ thống thiết kế của **LT1 Education**. Đây là nguồn chân lý (Single Source of Truth) cho toàn bộ quy tắc phát triển và đặc tả chức năng, từ backend đến giao diện người dùng, đảm bảo sự đồng bộ, chuyên nghiệp, và dễ dàng bảo trì.

Tầm nhìn của dự án là xây dựng một trải nghiệm người dùng hài hòa, hiện đại, mềm mại, và uyển chuyển, được định hình bởi các quy tắc nghiêm ngặt và các xu hướng thiết kế mới nhất.

## 📋 Mục lục
1. [📊 Phân Tích Chức Năng Hệ Thống](#-phân-tích-chức-năng-hệ-thống)
2. [🏛️ Kiến Trúc Hệ Thống & Backend](#️-kiến-trúc-hệ-thống--backend)
3. [🎨 Hệ Thống Thiết Kế (Design System)](#-hệ-thống-thiết-kế-design-system)
4. [🧩 Hệ Thống Component Chung](#-hệ-thống-component-chung)
5. [💻 Quy Tắc Viết Mã Nguồn Frontend](#-quy-tắc-viết-mã-nguồn-frontend)
6. [🗄️ Thiết Kế Cơ sở dữ liệu](#-thiết-kế-cơ-sở-dữ-liệu)
7. [📜 Quy Tắc Vàng (Golden Rules)](#-quy-tắc-vàng-golden-rules)

---

## 📊 Phân Tích Chức Năng Hệ Thống
Đây là tài liệu phân tích chi tiết dựa trên file đặc tả yêu cầu chức năng, định hướng kiến trúc và thiết kế để xây dựng một hệ thống mạnh mẽ, dễ bảo trì và có trải nghiệm người dùng xuất sắc. Hệ thống được phân chia thành 4 nhóm quyền chính: **Người dùng chung (All Users)**, **Quản trị viên (Admin)**, **Giáo viên (Teacher)**, và **Học sinh (Student)**.

### 1. Người Dùng Chung (All Users)
- **Landing Page:**
  - [cite_start]Giới thiệu tổng quan về hệ thống. [cite: 8]
  - [cite_start]Cung cấp nút "Đăng nhập" để điều hướng đến trang xác thực. [cite: 9]
- **Login Page:**
  - [cite_start]Form đăng nhập cho tất cả các vai trò. [cite: 11]
  - [cite_start]Chức năng ẩn/hiện mật khẩu để tăng tính tiện dụng. [cite: 12]
  - [cite_start]Hệ thống tự động phân quyền và điều hướng người dùng đến dashboard tương ứng sau khi đăng nhập thành công. [cite: 13]

### 2. Quản Trị Viên (Admin)
- **Admin Dashboard:**
  - [cite_start]**Thống kê tổng quan:** Hiển thị các chỉ số quan trọng (KPIs) về toàn bộ hệ thống (tổng số người dùng, số lớp học, môn học, v.v.). [cite: 16]
  - [cite_start]**Nhật ký hoạt động (Activity Log):** Ghi lại các hành động quan trọng (thêm/sửa/xóa) trong hệ thống, cho phép admin đánh dấu là "đã đọc". [cite: 17]
  - [cite_start]**Hệ thống thông báo:** Gửi thông báo đến toàn bộ người dùng hoặc nhắm mục tiêu theo vai trò. [cite: 18]
- **Quản lý Người dùng (Manage Users):**
  - [cite_start]Giao diện CRUD (Tạo, Đọc, Cập nhật, Xóa) cho tài khoản Giáo viên và Học sinh. [cite: 20]
  - [cite_start]Hiển thị danh sách người dùng với phân trang, tìm kiếm, và sắp xếp. [cite: 21]
- **Quản lý Môn học (Manage Subjects):**
  - [cite_start]CRUD cho các môn học, gắn tag khối lớp (6-12). [cite: 23]
  - [cite_start]Phân công giáo viên giảng dạy cho từng môn học. [cite: 24]
- **Quản lý Lớp học (Manage Classes):**
  - [cite_start]CRUD cho các lớp học. [cite: 26]
  - [cite_start]Phân công Giáo viên chủ nhiệm và thêm/xóa học sinh. [cite: 27]
- **Quản lý Thời khóa biểu (Manage Schedules):**
  - [cite_start]Tạo, cập nhật và xóa thời khóa biểu cho các lớp. [cite: 29]

### 3. Giáo Viên (Teacher)
- **Teacher Dashboard:**
  - [cite_start]Giao diện tổng quan hiển thị các lớp học đang phụ trách và lịch dạy trong ngày. [cite: 32]
  - [cite_start]Cung cấp các lối tắt (quick actions) đến các chức năng thường dùng. [cite: 33]
- **Quản lý Lớp học (Manage Classes):**
  - [cite_start]Hiển thị danh sách các lớp giáo viên phụ trách. [cite: 35]
  - [cite_start]Khi chọn một lớp, giáo viên sẽ được điều hướng đến trang **Chi tiết Lớp học (View Class)**, một trung tâm quản lý toàn diện bao gồm các tab chức năng: [cite: 36]
    - [cite_start]**Tab 1: Tổng quan & Danh sách Học sinh (Overview & Student List):** [cite: 37]
      - [cite_start]Hiển thị thông tin chung của lớp. [cite: 38]
      - [cite_start]Danh sách học sinh với chức năng sắp xếp và tìm kiếm (tương đối). [cite: 39]
      - [cite_start]**Popup chi tiết học sinh:** Khi click vào biểu tượng "mắt", một popup sẽ hiện ra bao gồm: [cite: 40]
        - [cite_start]Thông tin chi tiết của học sinh. [cite: 41]
        - [cite_start]Thống kê tỉ lệ chuyên cần (theo tuần, tháng, học kỳ). [cite: 42]
        - [cite_start]Thống kê điểm số. [cite: 43]
        - [cite_start]Khu vực để giáo viên viết và gửi nhận xét trực tiếp cho học sinh. [cite: 44]
    - [cite_start]**Tab 2: Quản lý Điểm số (Grades Management):** [cite: 45]
      - [cite_start]Thêm, xóa, sửa các **cột điểm** cho lớp (ví dụ: "Kiểm tra 15 phút", "Giữa kỳ"). [cite: 46]
      - [cite_start]Nhập, xóa, sửa **điểm số** cho từng học sinh trong từng cột điểm. [cite: 47]
      - [cite_start]Tích hợp **biểu đồ (charts)** để trực quan hóa và so sánh phổ điểm của một bài kiểm tra giữa các lớp khác nhau. [cite: 48]
    - [cite_start]**Tab 3: Quản lý Chuyên cần (Attendance Management):** [cite: 49]
      - [cite_start]Giao diện tổng hợp dữ liệu điểm danh từ các buổi học, cho phép chỉnh sửa lại dữ liệu đã lưu. [cite: 50]
      - [cite_start]Xuất báo cáo điểm danh của lớp (file Excel/PDF) với tùy chọn lọc theo tuần, tháng, học kỳ. [cite: 51]
    - [cite_start]**Tab 4: Quản lý Tài liệu (Document Management):** [cite: 52]
      - [cite_start]Giao diện CRUD (Thêm, xóa, sửa) tài liệu cho lớp học (hỗ trợ mọi định dạng file: PDF, Word, video,...). [cite: 53]
      - [cite_start]Tài liệu được cập nhật tức thì bên phía học sinh trong trang "Góc học tập". [cite: 54]
      - [cite_start]Cho phép gắn **tag môn học** vào tài liệu để học sinh dễ dàng tìm kiếm và lọc. [cite: 55]

### 4. Học Sinh (Student)
- **Student Dashboard:**
  - [cite_start]**Tổng quan học tập:** Thống kê điểm số, tỷ lệ chuyên cần, biểu đồ tiến độ và nhận xét mới nhất từ giáo viên. [cite: 58]
  - [cite_start]**Lịch học hôm nay:** Hiển thị các môn học cần tham gia. [cite: 59]
- **Thời khóa biểu (Schedule):**
  - [cite_start]Xem thời khóa biểu cá nhân. [cite: 61]
- **Thông tin cá nhân (My Profile):**
  - [cite_start]Xem và chỉnh sửa thông tin cá nhân. [cite: 63]
- **Góc học tập (Learning Hub):**
  - [cite_start]**Tài liệu:** Truy cập và tải về các tài liệu do giáo viên chia sẻ. [cite: 65]
  - [cite_start]**Tích hợp công cụ:** Sử dụng các công cụ học tập như Desmos và GeoGebra được nhúng trực tiếp. [cite: 66]

---

## 🏛️ Kiến Trúc Hệ Thống & Backend
Hệ thống được xây dựng trên nền tảng PHP thuần theo các mô hình kiến trúc hiện đại để đảm bảo tính module hóa, dễ bảo trì và mở rộng.

**Kiến trúc MVC (Model-View-Controller) mở rộng:**

- **Controllers:** Chỉ chịu trách nhiệm nhận request và trả về response. Toàn bộ logic nghiệp vụ được chuyển xuống tầng Service.
- **Services:** Xử lý toàn bộ business logic, là trái tim của ứng dụng.
- **Repositories:** Là tầng duy nhất được phép giao tiếp trực tiếp với cơ sở dữ liệu.
- **Front Controller:** Mọi request đều đi qua `public/index.php`, cho phép áp dụng các xử lý toàn cục như Middleware xác thực.

**Cấu trúc thư mục chuẩn:**
lt1_education/
├── 📁 app/            # Toàn bộ mã nguồn ứng dụng (Http, Core, Services, Repositories)
│   ├── Http/          # Controllers, Middlewares, Requests
│   ├── Core/          # App, Router, Controller, Database, Session...
│   ├── Services/      # Tầng business logic
│   └── Repositories/  # Tương tác dữ liệu
├── 📁 resources/      # Nguồn chân lý cho frontend (views, CSS, JS, build scripts)
│   ├── views/         # Blade-like PHP templates
│   ├── css/           # Source CSS (tokens, layouts, components, pages)
│   ├── js/            # Source JavaScript modules
│   └── tools/         # Script build CSS/JS, util CLI
├── 📁 public/         # Web root (index.php, assets đã build trong public/assets)
│   └── assets/
│       ├── css/       # Output từ resources/tools/build_css_bundle.php
│       └── js/        # Output từ resources/tools/minify_js.php
├── 📁 config/         # Cấu hình ứng dụng & database
├── 📁 routes/         # web.php & api.php
├── 📁 database/       # migrations, seeders, backups
└── ...
---

## 🎨 Hệ Thống Thiết Kế (Design System)
Đây là "DNA" của giao diện, đảm bảo sự nhất quán và trải nghiệm người dùng hoàn hảo.

- **Triết lý Thiết kế**
  - **Workflow-First:** Giao diện được thiết kế xoay quanh nhiệm vụ cốt lõi của người dùng.
  - **Premium Gateway Experience:** Trang Đăng nhập và Landing Page tạo ấn tượng mạnh mẽ về sự chuyên nghiệp.
  - **Visual Storytelling:** Sử dụng layout Bento Grid để trình bày thông tin một cách trực quan, hấp dẫn.
- **Nguồn chân lý (Single Source of Truth)**
  - **CSS Design Tokens:** `resources/css/base/design-tokens.css`. Mọi biến số về màu sắc, font chữ, khoảng cách, đổ bóng đều được định nghĩa tại đây.
  - **Theme Variables:** `resources/css/base/theme.css`. Định nghĩa các biến cho chế độ Sáng (Light) và Tối (Dark).
- **Bảng màu (Color Palette)**
  - **Primary:** `var(--primary-color)` (VD: `#4A4CE6`)
  - **Semantic Colors:** `var(--success-color)`, `var(--warning-color)`, `var(--danger-color)`, `var(--info-color)`.
  - **Educational Colors:** Các màu dành riêng cho thang điểm (Giỏi, Khá, Trung bình...).
- **Typography**
  - **Font chính:** 'Be Vietnam Pro'.
  - **Hệ thống kích thước:** `var(--font-size-xs)` đến `var(--font-size-4xl)`.
- **Hệ thống Icon**
  - **Thư viện:** Feather Icons được chọn làm thư viện icon chính thức cho toàn hệ thống.
  - **Nơi lưu trữ:** `public/assets/icons/`
  - **Cách gọi:** Sử dụng hàm `get_icon('icon-name', ['class' => '...'])` được định nghĩa trong `helpers/icon_helper.php`.
- **Xu hướng UI/UX được áp dụng**
  - **Glassmorphism:** Hiệu ứng kính mờ trên các panel, modal.
  - **Aurora Background:** Nền chuyển sắc mềm mại, uyển chuyển.
  - **3D Parallax & Micro-interactions:** Tạo phản hồi tức thì và trải nghiệm sống động.
  - **Dark/Light Mode:** Hỗ trợ chuyển đổi giao diện toàn diện.

---

## 🧩 Hệ Thống Component Chung
"Nếu một yếu tố giao diện có thể được tái sử dụng, nó phải được biến thành một component chung."

- **Bố cục (Layout)**
  - **Quy tắc bất khả xâm phạm:** Mọi trang trong hệ thống (sau đăng nhập) bắt buộc phải kế thừa từ `resources/views/layouts/main.php`.
  - **Thành phần chung:** Layout này tự động nhúng các partials `header.php`, `sidebar.php`, và `footer.php`, đảm bảo cấu trúc nhất quán tuyệt đối.
- **Buttons & Modals**
  - **Buttons:** Giao diện và hành vi của tất cả các nút được định nghĩa trong `resources/css/components/buttons.css`. Sử dụng các class `.btn-primary`, `.btn-secondary`, `.btn-danger`.
  - **Modals:** Cấu trúc HTML của modal (thêm, sửa, xác nhận) được định nghĩa trong `resources/views/components/modal-templates.php` và được định dạng bởi `resources/css/components/modal.css`. Mọi popup chức năng phải sử dụng component này.

---

## 💻 Quy Tắc Viết Mã Nguồn Frontend
- **CSS**
  - **Kiến trúc Module hóa:** CSS được chia thành các tầng rõ ràng (base, layout, components, pages, utilities) và được import vào `main.css`. Điều này giúp quản lý code dễ dàng và tránh xung đột.
  - **Component-Based:** Mỗi thành phần giao diện (button, card, modal) có file CSS riêng trong thư mục `components/`, giúp tái sử dụng tối đa.
  - **CSS Variables:** Tận dụng tối đa biến CSS được định nghĩa trong `design-tokens.css` và `theme.css`. Không hard-code màu sắc, font chữ, hay khoảng cách.
  - **Mobile-First:** Giao diện được xây dựng ưu tiên cho thiết bị di động trước, sau đó mở rộng cho các màn hình lớn hơn thông qua media queries.
- **JavaScript**
  - **Tách biệt và Module hóa:** Logic JavaScript được tách ra các file riêng, tương ứng với từng trang hoặc component (`auth.js`, `landing.js`, `bento-grid.js`).
  - **Sự kiện DOM:** Sử dụng `DOMContentLoaded` để đảm bảo script chỉ chạy khi cây DOM đã sẵn sàng.
  - **Không code Inline:** Tránh viết code JavaScript trực tiếp trong thẻ `<script>` của file view, thay vào đó là link đến file `.js` bên ngoài. Dữ liệu từ PHP được truyền sang JS một cách an toàn thông qua đối tượng `window`.

---

## 🗄️ Thiết Kế Cơ sở dữ liệu
- **Chuẩn hóa:** Dữ liệu được tổ chức theo các dạng chuẩn (ít nhất là 3NF) để giảm thiểu trùng lặp.
- **Toàn vẹn dữ liệu:** Sử dụng khóa ngoại (FOREIGN KEY) với các quy tắc ON DELETE để đảm bảo tính nhất quán.
- **Quy tắc đặt tên:** Sử dụng `snake_case` cho tất cả các bảng và cột.

---

## 📜 Quy Tắc Vàng (Golden Rules)
1. **Tuân thủ Design System:** Không bao giờ hard-code màu sắc, font chữ, hoặc khoảng cách. Luôn sử dụng biến CSS từ `resources/css/base/design-tokens.css`.
2. **Sử dụng Component chung:** Luôn ưu tiên sử dụng các component đã có trong `resources/views/components/` và CSS tương ứng tại `resources/css/components/`.
3. **Không trộn Code:** Tách biệt hoàn toàn logic PHP, cấu trúc HTML, định dạng CSS và tương tác JavaScript.
4. **Mobile-First:** Luôn thiết kế giao diện ưu tiên cho màn hình di động trước.
5. **Gọi Icon qua Helper:** Luôn sử dụng hàm `get_icon()` để chèn icon vào giao diện.

---
*Tài liệu được cập nhật lần cuối vào ngày 04 tháng 10 năm 2025.*

# LT1 Education - Template Project

Đây là cấu trúc dự án mẫu cho LT1 Education. File và thư mục đã được khởi tạo với nội dung placeholder để bạn phát triển tiếp.

Cấu trúc chính:
- `app/` - Toàn bộ mã nguồn ứng dụng (Http, Core, Services, Repositories)
- `resources/views/` - Giao diện (PHP templates)
- `resources/css/` & `resources/js/` - Mã nguồn frontend (design tokens, components, trang)
- `public/assets/` - CSS/JS đã build từ resources thông qua scripts trong `resources/tools/`
- `config/` - Cấu hình ứng dụng (database, app)
- `routes/` - web.php và api.php
- `database/` - migrations, seeders, backups
- `resources/tools/` - Script build CSS bundle, minify JS

## ⚙️ Thiết lập & vận hành dự án

**Yêu cầu tối thiểu**

- PHP \>= 8.0, Composer 2.x
- Node.js \>= 18 và npm \>= 9 (dùng để gọi các script build assets)
- MySQL/MariaDB (có thể tận dụng XAMPP hoặc Docker)

**Quy trình cài đặt nhanh**

```bash
git clone https://github.com/CICU1802/lt1_education.git
cd lt1_education

copy .env.example .env   # Windows PowerShell
# hoặc: cp .env.example .env

composer install
npm install

# Build CSS/JS từ resources -> public/assets
npm run dev              # cho môi trường local
# npm run build          # dùng khi deploy production

# (Tuỳ chọn) chạy test tự động
php tests/run.php
```

**Chuẩn bị cơ sở dữ liệu**

1. Tạo database `lt1_education` (hoặc tên bất kỳ bạn cấu hình trong `.env`).
2. Import dữ liệu mẫu từ `database/backup/lt1_db.sql` để có sẵn người dùng, lớp học, lịch dạy...
3. Khi hệ thống migration/seed hoàn thiện (Phase 5), thay bước import thủ công bằng:
  - `php artisan migrate` *(chưa khả dụng – sẽ cập nhật khi release)*
  - `php artisan db:seed` *(tương tự)*

**Build assets thủ công (fallback)**

- `php resources/tools/build_css_bundle.php` – Sao chép & bundle toàn bộ CSS trong `resources/css`.
- `php resources/tools/minify_js.php` – Sao chép & minify JS trong `resources/js`.

Các lệnh trên chính là những gì `npm run dev`/`npm run build` đang thực thi bên dưới, vì vậy bạn có thể gọi trực tiếp khi cần debug.

Chạy ứng dụng cục bộ với XAMPP
1. Đảm bảo thư mục `lt1_education` nằm trong `htdocs` của XAMPP (đã đặt theo đường dẫn `d:\XAMPP\htdocs\lt1_education`).
2. Hoàn tất các bước cài đặt ở mục **Thiết lập & vận hành** (Composer, npm, build assets, import DB).
3. Mở XAMPP Control Panel và bật Apache/MySQL.
4. Mở trình duyệt và truy cập:

```text
http://localhost/lt1_education/public/
```

### 🔐 Tài khoản mẫu (đã seed trong `lt1_db.sql`)
| Vai trò | Đăng nhập | Mật khẩu |
| --- | --- | --- |
| Admin | `admin.l1` / `admin@lt1.edu.vn` | `password` |
| Teacher | `teacher.l1` / `teacher@lt1.edu.vn` | `password` |
| Student | `student.l1` / `student@lt1.edu.vn` | `password` |

> **Lưu ý:** Các mật khẩu trên đã được băm bằng `password_hash()` (BCRYPT) để phục vụ kiểm thử luồng đăng nhập.

### 📦 Dữ liệu mô phỏng sẵn có
- Lớp `11A1`, `11A3` cùng các môn `Toán học nâng cao`, `Vật lý ứng dụng`.
- Thời khóa biểu, phân công giảng dạy, cột điểm, điểm số và tài liệu học tập mẫu.
- Nhật ký hoạt động và thông báo tiêu biểu để hỗ trợ xây dựng dashboard chi tiết (Stage 4).

Ghi chú nhanh
- `config/database.php` và `.env` là nơi cấu hình kết nối DB. Luôn ưu tiên sửa `.env`, file config sẽ đọc lại các biến này.
- `public/.htaccess` đã bật rewrite để chuyển mọi request tới `public/index.php`.
- Toàn bộ controllers/services/repositories hiện nằm trong `app/` theo chuẩn PSR-4; hãy tuân thủ namespace khi bổ sung chức năng.
- Nếu không muốn dùng npm, bạn vẫn có thể chạy trực tiếp `php resources/tools/build_css_bundle.php` và `php resources/tools/minify_js.php` sau mỗi lần chỉnh sửa CSS/JS.

Các đề xuất tiếp theo (tôi có thể giúp):
- Thêm autoloading (Composer + PSR-4) để tránh require thủ công các file.
- Thêm session-based authentication, và middleware xác thực.
- Viết migration/seed cho bảng `users`.