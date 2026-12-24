# Mô-đun "Thi thử tiếng Đức B1 · B2"

Phòng thi chạy ngay trong web này bằng PHP/Laravel, dùng chung hosting và cơ sở dữ liệu. Không cần VPS, Node.js hay tên miền phụ. Không thêm thư viện Composer.

Mô-đun có bảng riêng (tên bắt đầu bằng `b1_`) và đăng nhập riêng (họ tên + mã PIN). Nó không đọc hay sửa bảng, tài khoản, trang nào khác của web.

## Quản lý trong trang quản trị
Đăng nhập `/admin`, mục **Thi thử tiếng Đức B1** trong menu bên trái: Bài cần chấm, Lớp học, Tài khoản học viên, Bài Luyện Viết, Báo cáo tuần, Kho đề, Báo lỗi đề, Cài đặt phòng thi. Dùng luôn tài khoản quản trị, không cần mã PIN.

Mọi tài khoản quản trị đều vào được các mục này, gồm xem đáp án và xoá học viên. Giáo viên không có tài khoản quản trị thì vẫn đăng nhập phòng thi bằng họ tên và PIN, thấy các trang chấm bài và học viên nhưng không thấy Cài đặt và nút ẩn/hiện đề.

## File của mô-đun
- `app/ThiThuB1/`: kho đề, chấm điểm, thống kê, lịch học, tài khoản, AI chấm Viết
- `app/Http/Controllers/ThiThuB1Controller.php`, `app/Http/Controllers/ThiThuB1/`
- `app/Http/Middleware/B1PhongThi.php`, `app/Http/Middleware/B1DuLieuVao.php`, `app/Console/Commands/B1*.php`
- `config/thi_thu_b1.php`, `routes/thi-thu-b1.php`
- `database/migrations/2026_12_12_000001_create_thi_thu_b1_tables.php`, `2026_12_12_000002_create_b1_settings_table.php`, `2026_12_13_000001_update_b1_scores_and_review.php`
- `resources/views/thi-thu-b1/`, `public/thi-thu-b1/`, `public/css/thi-thu-b1.css`
- `storage/app/b1/`: đề, đáp án, file nghe B1. `storage/app/b2/`: đề, bài ôn (`luyen-tap/`), file nghe B2. Không đưa lên GitHub, không đặt trong `public`.
- `app/ThiThuB1/Cap.php`, `app/Http/Middleware/ThiThuCapDo.php`: chọn trình độ B1/B2 theo đường dẫn (`/thi-thu-tieng-duc-b1`, `/thi-thu-tieng-duc-b2`).

Ba file cũ chỉ được thêm vài dòng:
- `resources/views/layouts/app.blade.php`: `@include('thi-thu-b1.menu')`, ngay trong danh sách menu
- `resources/views/admin/layouts/app.blade.php`: `@include('thi-thu-b1.quan-tri.menu')`, ngay trước mục "QUẢN LÝ NỘI DUNG"
- `routes/web.php`, cuối file: `require __DIR__ . '/thi-thu-b1.php';`

## Đưa lên hosting
1. Sao lưu web và cơ sở dữ liệu.
2. Tải mã nguồn lên (qua GitHub hoặc tải file). Nếu tải file thì tự thêm ba dòng ở trên.
3. Tải gói đề lên, giải nén ở thư mục gốc của Laravel để có `storage/app/b1/exams`, `storage/app/b1/audio`… và `storage/app/b2/exams`, `storage/app/b2/luyen-tap`, `storage/app/b2/audio`. Chưa có thư mục `b2` thì web chỉ hiện B1, nút chuyển B1 | B2 tự ẩn.
4. Thêm vào `.env`: `ANTHROPIC_API_KEY=...` (khoá AI chấm Viết). Chưa có khoá thì bài Viết chờ giáo viên chấm, mọi phần khác vẫn chạy.
5. Nếu web đang cache: chạy `php artisan config:clear`, `route:clear`, `view:clear`, hoặc xoá `bootstrap/cache/config.php`, `bootstrap/cache/routes-v7.php` và các file trong `storage/framework/views`.
6. Đăng nhập trang quản trị web, mở **Cài đặt phòng thi**, bấm **Tạo bảng**, rồi thêm giáo viên đầu tiên. Mã PIN chỉ hiện một lần.

Chưa xong bước 3 và 6 thì trang Thi thử báo "Sắp mở", các trang khác của web không bị ảnh hưởng.

Kiểm tra sau khi tải: mở `https://<tên miền>/storage/app/b1/de-an.json` và `https://<tên miền>/storage/app/b2/exams/b2-tub1.json` phải báo lỗi 403 hoặc 404. Nếu thấy nội dung thì tên miền đang trỏ vào thư mục gốc của Laravel và máy chủ bỏ qua `.htaccess`: gỡ ngay gói đề và báo nhà cung cấp hosting.

## Nâng cấp từ bản trước
Sao lưu cơ sở dữ liệu, tải mã nguồn mới lên, xoá cache như bước 5, rồi mở **Cài đặt phòng thi** và bấm **Cập nhật** (hoặc chạy `php artisan migrate --path=database/migrations/2026_12_13_000001_update_b1_scores_and_review.php`). Bước này tính lại điểm Viết đã chấm theo thang điểm mới và đưa các câu đã làm đúng vào bộ ôn. Chỉ đổi các bảng `b1_*`. Chưa bấm thì phòng thi vẫn chạy.

## Thang điểm
Theo "Zertifikat Deutsch – Bewertung und Benotung". Bài Viết: 3 tiêu chí, mỗi tiêu chí 5/3/1/0 điểm, tổng × 3, cộng tối đa 2 điểm thưởng vào điểm cuối, tối đa 45. Công thức nằm ở `app/ThiThuB1/Cham.php` và `chamTay` trong `public/thi-thu-b1/phong.js`.

## Cập nhật đề
B1: trên máy có app gốc, `php artisan b1:nhap-de "<đường dẫn>/app/data"`, rồi tải lại thư mục `storage/app/b1`.
B2: chép nguyên `app/data/b2/exams`, `app/data/b2/luyen-tap`, `app/data/b2/audio` vào `storage/app/b2/` rồi tải lại thư mục này.
B2 chưa có AI chấm Viết: bài Viết B2 luôn chờ giáo viên chấm. B2 không có Bài chẩn đoán.
Ẩn hoặc hiện một đề với học viên: bấm nút trong **Kho đề** ở trang quản trị. Lựa chọn này được ưu tiên hơn file `storage/app/b1/de-an.json` và không mất khi tải lại thư mục đề.

## Lệnh khác
`php artisan b1:tao-giao-vien "Họ tên"`: tạo giáo viên bằng dòng lệnh.

## Tuỳ chọn trong .env
`B1_AI_MODEL` (mặc định `claude-haiku-5-5`), `B1_VIET_MOI_NGAY` (số bài Luyện Viết AI chấm mỗi học viên mỗi ngày, mặc định 5; số đã lưu trong Cài đặt phòng thi được ưu tiên hơn). `B1_THI_AI_MOI_NGAY` (số đề thi thử AI tự chấm Viết mỗi học viên mỗi ngày, mặc định 5).

## Gỡ bỏ
Xoá phần đã thêm ở ba file cũ, xoá các file của mô-đun, xoá các bảng `b1_*` nếu không cần kết quả nữa, rồi xoá cache như bước 5.


## Khu "Phòng học & thi" A1–B1 (thêm 24/12/2026)

Địa chỉ `/phong-hoc`, quản trị ở `/admin/phong-hoc`. Mã nằm trong `app/KiemTra`, `app/Http/Controllers/KiemTra`, `routes/phong-hoc.php`, `resources/views/phong-hoc`, `public/kiem-tra`. Dữ liệu ở các bảng `kt_*`; tài khoản và khoá AI dùng chung với phòng thi thử.

- **Đề và file nghe** để ở `storage/app/kiem-tra` (`de/*.json`, `am-thanh/*.m4a`), không đưa lên GitHub. Tạo lại bằng `python3 .xuat_de_len_web/xuat_web.py <thư mục đích>` (chạy từ thư mục dự án, xuất mọi trình độ). Hiện có 46 đề, A1.1 đến B1.2. Chưa có Thi cuối B1.2: cần dành riêng 3 đề telc B1. Đề luyện chỉ phát giấy. Đổi chỗ để bằng `KIEM_TRA_THU_MUC` trong `.env`.
- **Thi cuối B1.2** (`b12-4`, `-lai`, `-du`) lấy từ đề telc MT13, MT10, UT1, xuất bằng `.xuat_de_len_web/telc_b12.py`. Ba đề gốc đang ẩn ở khu ôn B1; đừng cho hiện lại, học viên sẽ biết trước đề thi. Người đã gặp đề gốc ở nhà được tự chuyển sang đề kế tiếp. Điểm từng câu theo telc (`diem_cau`), tổng 225.
- **Không** tạo thư mục `public/phong-hoc`: trùng địa chỉ thì trang không mở được.
- **Đưa bản mới lên:** sao lưu, tải mã và đề lên, xoá `bootstrap/cache/config.php`, `bootstrap/cache/routes-v7.php`, `storage/framework/views/*.php`, rồi vào **Cài đặt khu học** bấm **Tạo bảng** (hoặc `php artisan migrate --path=database/migrations/2026_12_24_000001_create_kiem_tra_tables.php`).
- **Kiểm tra sau khi đưa lên:** `/storage/app/kiem-tra/de/a11-1.json` phải trả 403.
- **Ẩn/mở:** mặc định ẩn, chỉ giáo viên và học viên của lớp đánh dấu "chạy thử" vào được. Mở ở **Cài đặt khu học**. Giới hạn khu ôn B1/B2 theo lớp là công tắc riêng, mặc định tắt.
- **Kiểm thử:** `vendor/bin/phpunit --filter PhongHoc` (chạy trên CSDL trong bộ nhớ, không đụng dữ liệu thật).
- **Chấm Viết:** A1/A2 theo từng ý của đề; thư B1 theo ba tiêu chí telc (`thang: telc`, dùng bộ chấm của phòng thi thử) rồi đổi ra 9 hoặc 10 điểm; đề có `chon3` thì tính ba ý tốt nhất trong bốn.
- **Bản sao lưu trước lần siết bảo mật (24/12/2026):** `~/ph8/cu`. Quay lại: `bash ~/ph8/d.sh`. Lần này thêm: luôn dùng https, header bảo vệ (`BaoMat`), đổi mật khẩu quản trị thì các máy khác phải đăng nhập lại, `.env` chỉ chủ tài khoản đọc được.
- **Bản sao lưu trước lần thêm Thi cuối B1.2:** `~/sao-luu-phong-hoc-3`. Quay lại: `bash ~/ph5/d.sh`.
- **Bản sao lưu trước lần thêm A1.2–B1:** `~/sao-luu-phong-hoc-2`. Quay lại: `bash ~/ph2/d.sh`.
- **Bản sao lưu trước lần cài đầu:** `~/sao-luu-phong-hoc` trên hosting. Quay lại bản cũ: `bash ~/ph/d.sh`.
