@extends('thi-thu-b1.quan-tri.khung')
@section('tieu-de', 'Cài đặt phòng thi')
@section('trang')
@php
    use App\ThiThuB1\CaiDat;
    $dung = CaiDat::aiTamDung();
    $o = [
        ['Bảng dữ liệu b1_*', $tt['duBang'], $tt['duBang'] ? 'Đã tạo' : ($tt['bang'] ? 'Thiếu bảng cài đặt' : 'Chưa tạo')],
        ['Kho đề', $tt['de'] > 0, $tt['de'] ? "{$tt['de']} đề, {$tt['viet']} đề Luyện Viết" : 'Chưa thấy đề trong storage/app/b1/exams'],
        ['File nghe', $tt['de'] > 0 && !$tt['thieuNghe'], $tt['thieuNghe'] ? 'Thiếu file của đề: ' . implode(', ', $tt['thieuNghe']) : ($tt['de'] ? 'Đủ' : 'Chưa có đề')],
        ['Giáo viên', $tt['gv'] > 0, $tt['gv'] ? $tt['gv'] . ' tài khoản' : 'Chưa có'],
        ['AI chấm Viết', $tt['ai'] && !$dung, !$tt['ai'] ? 'Chưa có ANTHROPIC_API_KEY trong .env: bài Viết chờ giáo viên chấm' : ($dung ? 'Đang tạm dừng' : 'Đã có khoá')],
    ];
@endphp
<div class="wrap trang">
    <h1>Cài đặt phòng thi</h1>
    @if ($errors->any())<p class="alert err" role="alert">{{ $errors->first() }}</p>@endif
    <section class="card hop20 scroll-x">
        <table class="tbl"><tbody>@foreach ($o as [$ten, $ok, $tin])<tr><td style="font-weight:600">{{ $ten }}</td><td><span class="chip {{ $ok ? 'green' : 'amber' }}">{{ $ok ? 'Xong' : 'Chưa' }}</span></td><td>{{ $tin }}</td></tr>@endforeach</tbody></table>
        <p class="muted s14" style="margin-top:12px">{{ $tt['xong'] ? 'Phòng thi đã mở cho học viên có tài khoản.' : 'Trang Thi thử B1 đang báo "Sắp mở" cho tới khi có bảng dữ liệu, kho đề và ít nhất một giáo viên.' }}</p>
    </section>
    @unless ($tt['duBang'])
        <section class="card hop20">
            <h2 class="h18">{{ $tt['bang'] ? 'Bổ sung bảng dữ liệu' : 'Tạo bảng dữ liệu' }}</h2>
            <p class="muted s14" style="margin:6px 0 10px">Chỉ thêm các bảng có tên bắt đầu bằng b1_. Không đổi bảng nào đang có của web. Nên sao lưu cơ sở dữ liệu trước.</p>
            <form method="post" action="{{ route('admin.thi-thu-b1.cai-dat') }}" data-mot-lan="Đang tạo…">@csrf<input type="hidden" name="viec" value="bang"><button class="btn">Tạo bảng</button></form>
        </section>
    @else
        @if ($tt['capNhat'])
            <section class="card hop20" style="border-color:var(--amber)">
                <h2 class="h18">Cập nhật dữ liệu cho bản mới</h2>
                <p class="muted s14" style="margin:6px 0 10px">Tính lại điểm Viết đã chấm theo thang điểm mới và đưa các câu đã làm đúng vào bộ ôn. Chỉ đổi bảng b1_*. Nên sao lưu cơ sở dữ liệu trước.</p>
                <form method="post" action="{{ route('admin.thi-thu-b1.cai-dat') }}" data-mot-lan="Đang cập nhật…">@csrf<input type="hidden" name="viec" value="bang"><button class="btn">Cập nhật</button></form>
            </section>
        @endif
        <section class="card hop20">
            <h2 class="h18">AI chấm Viết</h2>
            <form method="post" action="{{ route('admin.thi-thu-b1.cai-dat') }}" style="display:grid;gap:14px;margin-top:10px">
                @csrf<input type="hidden" name="viec" value="ai">
                <label class="cum"><input type="checkbox" name="ai_bat" value="1" @checked(!$dung) style="width:18px;height:18px"> Cho AI chấm bài Viết. Bỏ chọn thì bài Viết chờ giáo viên chấm.</label>
                <label class="cum">Mỗi học viên được AI chấm tối đa <input class="input num" type="number" name="viet_moi_ngay" min="0" max="50" required value="{{ old('viet_moi_ngay', CaiDat::vietMoiNgay()) }}" style="width:90px"> bài Luyện Viết mỗi ngày</label>
                <p class="muted s14">Bài Viết trong đề thi thử tính riêng: AI tự chấm {{ config('thi_thu_b1.thi_ai_moi_ngay') }} đề mỗi học viên mỗi ngày. Khoá AI chỉ đặt trong file .env trên hosting, không nhập ở đây.</p>
                <div><button class="btn">Lưu</button></div>
            </form>
        </section>
        <section class="card hop20">
            <h2 class="h18">Thêm giáo viên</h2>
            <p class="muted s14" style="margin:6px 0 10px">Dành cho giáo viên không có tài khoản quản trị: đăng nhập phòng thi bằng họ tên và mã PIN. Khoá hoặc đặt lại PIN ở <a href="{{ route('admin.thi-thu-b1.hoc-vien') }}">Tài khoản học viên</a>.</p>
            <form method="post" action="{{ route('admin.thi-thu-b1.cai-dat') }}" class="cum" data-mot-lan="Đang tạo…">@csrf<input type="hidden" name="viec" value="gv"><input class="input" name="name" required placeholder="Họ tên giáo viên" aria-label="Họ tên giáo viên" style="flex:0 1 320px"><button class="btn">Tạo tài khoản</button></form>
        </section>
    @endunless
    @include('thi-thu-b1.phong.manh.phieu-dang-nhap', ['kq' => ['loi' => $loi, 'moi' => $moi]])
    @if ($tt['xong'])<p><a class="btn ghost" href="{{ route('thi-thu-b1.dang-nhap') }}" target="_blank">Mở trang đăng nhập phòng thi</a></p>@endif
</div>
@endsection
