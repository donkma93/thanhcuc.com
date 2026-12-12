@extends('thi-thu-b1.phong.khung')
@section('tieu-de', 'Quy định & dữ liệu')
@section('noi-dung')
<style>.qd .card{padding:22px;display:grid;gap:8px}.qd h2{font-size:18px}.qd ul{margin:0;padding-left:20px;display:grid;gap:4px}</style>
<main class="wrap trang qd" style="max-width:760px;gap:18px">
    <a href="{{ route('thi-thu-b1.phong') }}" style="text-decoration:none">{{ App\ThiThuB1\Hien::logo() }}</a>
    <h1>Quy định sử dụng và dữ liệu</h1>
    <section class="card">
        <h2>Ai được dùng</h2>
        <p>B1 Prüfungsraum là phòng thi thử telc Deutsch B1 dành riêng cho học viên và giáo viên của trung tâm. Tài khoản do giáo viên cấp; mỗi người một tài khoản, <b>không cho người khác mượn</b>. Giữ kín mã PIN; quên PIN thì nhờ giáo viên đặt lại. Có thể tự đổi PIN trong mục Tài khoản.</p>
    </section>
    <section class="card">
        <h2>Đề thi và file nghe</h2>
        <p>Đề và file nghe là tài liệu luyện thi có bản quyền, chỉ dùng để học trong trung tâm. Không chụp, tải, chép hay chia sẻ ra ngoài. File nghe chỉ phát được khi đã đăng nhập.</p>
    </section>
    <section class="card">
        <h2>Phòng thi lưu những gì</h2>
        <ul>
            <li>Họ tên, lớp, ngày thi dự kiến (nếu bạn nhập) và mã PIN đã mã hoá (không ai đọc lại được PIN).</li>
            <li>Bài làm, điểm, bài Viết, Sổ từ và các báo lỗi đề bạn gửi.</li>
            <li>Giáo viên của trung tâm xem được kết quả và bài Viết để hướng dẫn bạn.</li>
        </ul>
        <p>Dữ liệu nằm trên máy chủ của trang Thanh Cúc. Muốn xoá tài khoản cùng toàn bộ bài làm, hãy báo giáo viên.</p>
    </section>
    <section class="card">
        <h2>AI chấm bài Viết</h2>
        <p>Bài Viết được chấm bằng AI (Claude của hãng Anthropic). Phòng thi chỉ gửi <b>đề bài và nội dung bài viết</b>, <b>không gửi họ tên, lớp hay thông tin liên lạc</b>. Vì vậy đừng ghi thông tin cá nhân thật (số điện thoại, địa chỉ) vào bài viết. Nhận xét của AI có thể chưa hoàn toàn chính xác; giáo viên có thể xem lại và sửa điểm.</p>
        <p>Luyện Viết: mỗi học viên được AI chấm tối đa {{ \App\ThiThuB1\CaiDat::vietMoiNgay() }} bài mỗi ngày.</p>
    </section>
    <section class="card" id="thang-diem">
        <h2>Thang điểm</h2>
        <p>Theo bảng "Zertifikat Deutsch – Bewertung und Benotung".</p>
        <div class="scroll-x"><table class="tbl">
            <thead><tr><th>Phần</th><th>Câu</th><th>Điểm mỗi câu</th><th>Tối đa</th></tr></thead>
            <tbody>
                @foreach ([['Đọc 1', '1–5', '5', 25], ['Đọc 2', '6–10', '5', 25], ['Đọc 3', '11–20', '2,5', 25], ['Ngữ pháp 1', '21–30', '1,5', 15], ['Ngữ pháp 2', '31–40', '1,5', 15], ['Nghe 1', '41–45', '5', 25], ['Nghe 2', '46–55', '2,5', 25], ['Nghe 3', '56–60', '5', 25], ['Viết', '1 bài', '3 tiêu chí × 3', 45], ['Nói (không có trong bài thi thử)', '3 phần', '15 + 30 + 30', 75]] as $h)<tr>@foreach ($h as $o)<td class="num">{{ $o }}</td>@endforeach</tr>@endforeach
            </tbody>
        </table></div>
        <p><b>Bài Viết:</b> chấm 3 tiêu chí, mỗi tiêu chí chỉ có 4 mốc 0, 1, 3 hoặc 5 điểm. Cộng lại rồi nhân 3, tối đa 45.</p>
        <ul>
            <li>Nội dung: đủ 4 ý được 5, ba ý được 3, hai ý được 1, một ý hoặc không có được 0.</li>
            <li>Cách viết thư: thứ tự các ý, nối câu, lời lẽ hợp người nhận, ngày tháng và lời chào.</li>
            <li>Độ chính xác: cú pháp, dạng từ, chính tả.</li>
            <li>Bài nổi bật có thể được cộng thêm 1–2 điểm vào tổng, khi không tiêu chí nào dưới 3 điểm và bài chưa đạt tối đa.</li>
        </ul>
        <p><b>Đạt:</b> từ 135/225 điểm phần thi viết và từ 45/75 điểm phần Nói. <b>Xếp loại</b> theo tổng 300 điểm: 180–209,5 ausreichend (đạt) · 210–239,5 befriedigend (khá) · 240–269,5 gut (tốt) · 270–300 sehr gut (rất tốt).</p>
    </section>
    <section class="card">
        <h2>Khi thi thử</h2>
        <ul>
            <li>Làm như thi thật: Đọc + Ngữ pháp 90 phút, Nghe khoảng 30 phút (bài nghe phát liền, không tua), Viết 30 phút.</li>
            <li>Bài tự lưu; mất mạng hay lỡ đóng máy thì mở lại để làm tiếp, đồng hồ vẫn chạy.</li>
            <li>Thi lại một đề đã làm (hoặc đã luyện) thì điểm không tính vào tiến bộ.</li>
            <li>Đây là bài thi thử của trung tâm, <b>không phải kỳ thi telc chính thức</b> và không thay thế chứng chỉ.</li>
        </ul>
    </section>
    <p><a href="{{ route('thi-thu-b1.dang-nhap') }}">← Về trang đăng nhập</a></p>
</main>
@endsection
