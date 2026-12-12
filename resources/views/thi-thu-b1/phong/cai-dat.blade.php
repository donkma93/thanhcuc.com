@extends('thi-thu-b1.phong.khung')
@section('tieu-de', 'Cài đặt phòng thi B1')
@section('noi-dung')
@php
    $o = [
        ['Bảng dữ liệu b1_*', $tt['bang'], $tt['bang'] ? 'Đã tạo' : 'Chưa tạo'],
        ['Kho đề', $tt['de'] > 0, $tt['de'] ? "{$tt['de']} đề, {$tt['viet']} đề Luyện Viết" : 'Chưa thấy đề trong storage/app/b1/exams'],
        ['File nghe', $tt['de'] > 0 && !$tt['thieuNghe'], $tt['thieuNghe'] ? 'Thiếu file của đề: ' . implode(', ', $tt['thieuNghe']) : ($tt['de'] ? 'Đủ' : 'Chưa có đề')],
        ['Giáo viên', $tt['gv'] > 0, $tt['gv'] ? $tt['gv'] . ' tài khoản' : 'Chưa có'],
        ['AI chấm Viết', $tt['ai'], $tt['ai'] ? 'Đã có khoá' : 'Chưa có ANTHROPIC_API_KEY trong .env: bài Viết chờ giáo viên chấm'],
    ];
@endphp
<main class="wrap trang" style="max-width:760px">
    <a class="ve" href="{{ route('thi-thu-b1.index') }}">← Thi thử tiếng Đức B1</a>
    <h1>Cài đặt phòng thi B1</h1>
    <section class="card hop20">
        <table class="tbl"><tbody>@foreach ($o as [$ten, $ok, $tin])<tr><td style="font-weight:600">{{ $ten }}</td><td><span class="chip {{ $ok ? 'green' : 'amber' }}">{{ $ok ? 'Xong' : 'Chưa' }}</span></td><td>{{ $tin }}</td></tr>@endforeach</tbody></table>
        <p class="muted s14" style="margin-top:12px">{{ $tt['xong'] ? 'Phòng thi đã mở cho học viên có tài khoản.' : 'Trang Thi thử B1 đang báo "Sắp mở" cho tới khi có bảng dữ liệu, kho đề và ít nhất một giáo viên.' }}</p>
    </section>
    @unless ($tt['bang'])
        <section class="card hop20" style="display:grid;gap:10px">
            <h2 class="h18">1. Tạo bảng dữ liệu</h2>
            <p class="muted s14">Chỉ thêm các bảng có tên bắt đầu bằng b1_. Không đổi bảng nào đang có của web. Nên sao lưu cơ sở dữ liệu trước.</p>
            <form method="post" data-mot-lan="Đang tạo…">@csrf<input type="hidden" name="viec" value="bang"><button class="btn">Tạo bảng</button></form>
        </section>
    @else
        <section class="card hop20" style="display:grid;gap:10px">
            <h2 class="h18">Thêm giáo viên</h2>
            <p class="muted s14">Giáo viên đăng nhập phòng thi bằng họ tên và mã PIN bên dưới, rồi tự tạo tài khoản học viên.</p>
            <form method="post" class="cum" data-mot-lan="Đang tạo…">@csrf<input type="hidden" name="viec" value="gv"><input class="input" name="name" required placeholder="Họ tên giáo viên" aria-label="Họ tên giáo viên" style="flex:1 1 220px"><button class="btn">Tạo tài khoản</button></form>
        </section>
    @endunless
    @include('thi-thu-b1.phong.manh.phieu-dang-nhap', ['kq' => ['loi' => $loi, 'moi' => $moi]])
    @if ($tt['xong'])<p><a class="btn ghost" href="{{ route('thi-thu-b1.dang-nhap') }}">Tới trang đăng nhập phòng thi</a></p>@endif
</main>
@endsection
