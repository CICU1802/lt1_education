ADMIN  
dashboard admin:
- tách card thống kê môn học và tài liệu ra riêng   
- ko có chức năng viết thông báo cho toàn hệ thống

manage users:
- ko có pagination  
- khi nhấn vào button xem tất cả users thì lại chuyển sang trang not found (*Apache/2.4.58 (Win64) OpenSSL/3.1.3 PHP/8.0.30 Server at localhost Port 80).* Button xem tất cả giáo viên và học sinh cũng vậy, cũng hiện lỗi giống với tất cả users. Nhưng khi ấn vào button thêm giáo viên/học sinh và ấn quay lại danh sách thì lại truy cập được quản lý người dùng giáo viên/học sinh.  
- Chưa có popup xác nhận xóa tài khoản  
- tôi muốn xuất hiện popup cho chức năng thêm/chỉnh tài khoản chứ ko phải là nhấn vào button thêm/sửa rồi chuyển hướng sang trang thêm/sửa

manage subjects:
- chỉ mới có tag môn của khối 10,11,12, chưa có của khối 6,7,8,9   
- bị lỗi notfound như của manage users khi nhấn vào các button khối  
- Chưa có popup xác nhận xóa môn học  
- tôi muốn xuất hiện popup cho chức năng thêm/chỉnh môn học chứ ko phải là nhấn vào button thêm/sửa rồi chuyển hướng sang trang thêm/sửa  
- ko có pagination  
- chưa có chức năng phân công giảng dạy cho môn học (có thể có nhiều giáo viên dạy 1 môn, 1 giáo viên cũng có thể dạy nhiều môn)

manage classes:
- bị lỗi notfound như của manage users khi nhấn vào các button khối.  
- Chưa có popup xác nhận xóa lớp  
- tôi muốn xuất hiện popup cho chức năng thêm/chỉnh lớp chứ ko phải là nhấn vào button thêm/sửa rồi chuyển hướng sang trang thêm/sửa  
- ko có pagination  
- chưa có chức năng xem chi tiết danh sách lớp (chuyển sang View class admin) khi nhấn vào lớp đó  
- chỉ mới có tag lớp của khối 10,11,12, chưa có của khối 6,7,8,9

reports & analytics:
- chưa có giao diện report & analytics với các chức năng dưới đây:  
+ Phân rõ ra chức năng thống kê và phân tích
+ Phân tích: sẽ có dữ liệu chuyên cần của từng khối, từng lớp được tổng hợp và nhập từ trang attendance teacher. Điểm số của từng khối từng lớp. Các mục phân tích sẽ có các chart để làm trực quan hóa dữ liệu
+ Báo cáo sẽ trả báo cáo phân tích được từ dữ liệu

view class (admin);
- chưa có giao diện của trang view class (admin) với các chức năng dưới đây:  
+ Được chuyển hướng từ trang MANAGE CLASSES  
+ Hiển thị danh sách toàn bộ học sinh của lớp  
+ Thêm, xóa cho lớp  
+ Vì mỗi lớp sẽ được gắn tag một môn nên phần phân công giảng dạy trong view class sẽ chỉ hiển thị giáo viên được phân công dạy môn đó ở bên Manage subjects để dễ dàng phân công.

manage schedules:
- tôi muốn xuất hiện popup cho chức năng thêm/chỉnh lịch chứ ko phải là nhấn vào button thêm/sửa rồi chuyển hướng sang trang thêm/sửa  
- Chưa có popup xác nhận xóa môn học

sidebar:
- Hiện tại giao diện bảng điều khiển của tôi, tổng quan hệ thống và trang giới thiệu đều chuyển hướng sang trang dashboard. Đề xuất giữ lại button tổng quan hệ thống và xóa cái kia.  
- Chỉnh lại icon cho các button trang cho khác nhau (có những button trang chưa có icon)  
- chưa có popup xác nhận đăng xuất khi nhấn vào button đăng xuất ở sidebar

