PCRTV CLIENT STATISTICS - PHP + JSON (KHONG DATABASE)

1. Upload toàn bộ nội dung thư mục này vào public_html/iptv/ (hoặc thư mục API hiện tại).
2. Mở config.php và đổi ADMIN_PASSWORD thành mật khẩu riêng, mạnh.
3. Cấp quyền ghi cho thư mục data/ (thường 755 hoặc 775 tùy hosting).
4. Mở https://TEN-MIEN/iptv/login.php để đăng nhập.
5. APK hiện tại tiếp tục gọi API cũ:
   https://TEN-MIEN/iptv/thongke.php?action=ping&channel=TEN_KENH&user=MA_USER
   Không cần đổi tham số action/channel/user.
6. Dashboard: dashboard.php ; lịch sử: history.php.

DỮ LIỆU:
- data/sessions.json: phiên Client hiện tại/gần đây.
- data/clients.json: lần cuối từng client được thấy.
- data/events.jsonl: sự kiện kết nối và chuyển kênh.
Không dùng MySQL.

NHẬN DIỆN:
- IP lấy từ REMOTE_ADDR.
- App/trình duyệt và hệ điều hành được suy luận từ HTTP User-Agent.
- Nếu APK không gửi định danh PCRTV trong User-Agent, một số client có thể được phân loại là Android App/Unknown.
- Không thể xác định chính xác model thiết bị hay phiên bản app nếu client không gửi thông tin đó.

TƯƠNG THÍCH:
- GET và POST đều hỗ trợ action=ping, channel, user.
- Nếu user bị thiếu, API tạo mã guest ổn định theo IP + User-Agent để không làm API cũ bị lỗi.
- Heartbeat online mặc định 120 giây; thay đổi ONLINE_SECONDS trong config.php nếu app ping thưa hơn.

BẢO MẬT:
- Bắt buộc đổi mật khẩu mặc định trước khi dùng.
- Dùng HTTPS.
- Apache: data/.htaccess chặn truy cập trực tiếp. Nginx: thêm location ^~ /iptv/data/ { deny all; return 403; }
- Nếu dùng Cloudflare/reverse proxy, REMOTE_ADDR có thể là IP proxy. Chỉ cấu hình đọc X-Forwarded-For/CF-Connecting-IP khi đã thiết lập proxy tin cậy; không tin header này trực tiếp từ client.
- Giới hạn quyền truy cập dashboard; IP là dữ liệu có thể nhận diện người dùng. Chỉ lưu và sử dụng theo chính sách thông báo/quyền riêng tư phù hợp.
- Sao lưu thư mục data/ định kỳ.

LƯU Ý NÂNG CẤP:
Gói này là bản hoàn chỉnh đồng bộ các file PHP/JSON. Nếu thay thế bộ cũ, hãy sao lưu toàn bộ thư mục iptv/data/ trước. Vì cấu trúc JSON có thể khác bản cũ, không ghi đè data cũ nếu muốn giữ lịch sử; có thể để gói mới tạo các file JSON mới rồi chuyển dữ liệu có chọn lọc.
