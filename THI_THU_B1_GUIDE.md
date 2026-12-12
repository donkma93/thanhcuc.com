# Mô-đun "Thi thử tiếng Đức B1"

Phòng thi chạy ngay trong web này bằng PHP/Laravel, dùng chung hosting và cơ sở dữ liệu. Không cần VPS, Node.js hay tên miền phụ. Không thêm thư viện Composer.

Mô-đun có bảng riêng (tên bắt đầu bằng `b1_`) và đăng nhập riêng (họ tên + mã PIN). Nó không đọc hay sửa bảng, tài khoản, trang nào khác của web.

## File của mô-đun
- `app/ThiThuB1/`: kho đề, chấm điểm, thống kê, lịch học, tài khoản, AI chấm Viết
- `app/Http/Controllers/ThiThuB1Controller.php`, `app/Http/Controllers/ThiThuB1/`
- `app/Http/Middleware/B1PhongThi.php`, `app/Console/Commands/B1*.php`
- `config/thi_thu_b1.php`, `routes/thi-thu-b1.php`
- `database/migrations/2026_12_12_000001_create_thi_thu_b1_tables.php`
- `resources/views/thi-thu-b1/`, `public/thi-thu-b1/`, `public/css/thi-thu-b1.css`
- `storage/app/b1/`: đề, đáp án, file nghe. Không đưa lên GitHub, không đặt trong `public`.

Hai file cũ chỉ được thêm vài dòng:
- `resources/views/layouts/app.blade.php`: `@include('thi-thu-b1.menu')`, ngay trong danh sách menu
- `routes/web.php`, cuối file: `require __DIR__ . '/thi-thu-b1.php';`

## Đưa lên hosting
1. Sao lưu web và cơ sở dữ liệu.
2. Tải mã nguồn lên (qua GitHub hoặc tải file). Nếu tải file thì tự thêm hai dòng ở trên.
3. Tải gói đề lên, giải nén ở thư mục gốc của Laravel để có `storage/app/b1/exams`, `storage/app/b1/audio`…
4. Thêm vào `.env`: `ANTHROPIC_API_KEY=...` (khoá AI chấm Viết). Chưa có khoá thì bài Viết chờ giáo viên chấm, mọi phần khác vẫn chạy.
5. Nếu web đang cache: chạy `php artisan config:clear`, `route:clear`, `view:clear`, hoặc xoá `bootstrap/cache/config.php`, `bootstrap/cache/routes-v7.php` và các file trong `storage/framework/views`.
6. Đăng nhập trang quản trị web, mở `/thi-thu-tieng-duc-b1/cai-dat`, bấm **Tạo bảng**, rồi thêm giáo viên đầu tiên. Mã PIN chỉ hiện một lần.

Chưa xong bước 3 và 6 thì trang Thi thử báo "Sắp mở", các trang khác của web không bị ảnh hưởng.

Kiểm tra sau khi tải: mở `https://<tên miền>/storage/app/b1/de-an.json` phải báo lỗi 403 hoặc 404. Nếu thấy nội dung thì tên miền đang trỏ vào thư mục gốc của Laravel và máy chủ bỏ qua `.htaccess`: gỡ ngay gói đề và báo nhà cung cấp hosting.

## Cập nhật đề
Trên máy có app gốc: `php artisan b1:nhap-de "<đường dẫn>/app/data"`, rồi tải lại thư mục `storage/app/b1`.
Ẩn một đề với học viên: thêm mã đề vào `storage/app/b1/de-an.json`.

## Lệnh khác
`php artisan b1:tao-giao-vien "Họ tên"`: tạo giáo viên bằng dòng lệnh.

## Tuỳ chọn trong .env
`B1_AI_MODEL` (mặc định `claude-haiku-5-5`), `B1_VIET_MOI_NGAY` (số bài Luyện Viết AI chấm mỗi học viên mỗi ngày, mặc định 5).

## Gỡ bỏ
Xoá phần đã thêm ở hai file cũ, xoá các file của mô-đun, xoá các bảng `b1_*` nếu không cần kết quả nữa, rồi xoá cache như bước 5.
