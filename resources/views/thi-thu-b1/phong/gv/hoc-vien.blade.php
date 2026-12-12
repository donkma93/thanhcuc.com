@extends('thi-thu-b1.phong.khung')
@section('tieu-de', 'Học viên')
@section('noi-dung')
@php
    use App\ThiThuB1\Hien as H;
    $dung = $hv->where('active', true)->count();
    $ve = route('thi-thu-b1.gv.hoc-vien');
    $o = $kq['o'] ?? '';
    $loi = !empty($kq['loi']); // form báo lỗi thì giữ lại chữ đã gõ
    $cu = fn ($viec, $ten) => $o === $viec && $loi ? request()->input($ten) : '';
@endphp
@include('thi-thu-b1.phong.dau', ['o' => 'gv.hoc-vien'])
<main class="wrap trang" style="grid-template-columns:repeat(auto-fit,minmax(min(320px,100%),1fr));align-items:start">
    @if ($o === '' && $loi)<p class="alert err" role="alert" style="grid-column:1/-1">{{ $kq['loi'] }}</p>@endif
    <section class="card scroll-x" style="padding:8px;grid-column:1/-1">
        <div class="hang" style="padding:12px 12px 4px;gap:12px">
            <h1 style="font-size:22px">Học viên · {{ $dung }} đang dùng{{ count($hv) > $dung ? ', ' . (count($hv) - $dung) . ' đã khoá' : '' }}</h1>
            @if (count($lop) > 1)
                <nav class="cum s14" style="gap:6px" aria-label="Lọc theo lớp">
                    <a href="{{ $ve }}" class="chip {{ $loc === null ? 'amber' : 'gray' }}">Tất cả</a>
                    @foreach ($lop as $c)<a href="{{ $ve }}?lop={{ rawurlencode($c) }}" class="chip {{ $loc === $c ? 'amber' : 'gray' }}">{{ $c ?: 'Chưa xếp lớp' }}</a>@endforeach
                </nav>
            @endif
        </div>
        <table class="tbl">
            <thead><tr><th>Họ tên</th><th>Lớp</th><th>Bài đã nộp</th><th>Trạng thái</th><th>Tạo ngày</th></tr></thead>
            <tbody>
                @forelse ($hien as $r)
                    <tr @if (!$r->active) style="opacity:.6" @endif>
                        <td style="font-weight:600"><a href="{{ route('thi-thu-b1.gv.mot-hoc-vien', $r->id) }}">{{ $r->name }}</a></td><td>{{ $r->class_name }}</td><td class="num">{{ $r->n }}</td>
                        <td><span class="chip {{ $r->active ? 'green' : 'red' }}">{{ $r->active ? 'Đang dùng' : 'Đã khoá' }}</span></td><td class="num">{{ H::ngay($r->created_at, 10) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="muted">Chưa có học viên. Thêm ở bên dưới.</td></tr>
                @endforelse
            </tbody>
        </table>
        <p class="muted s13" style="padding:8px 12px">Bấm tên học viên để xem kết quả, đặt lại mã PIN, khoá hoặc xoá tài khoản.</p>
    </section>

    <section class="card hop20" id="them-lop" style="grid-column:span 2;min-width:0">
        <h2 class="h18" style="margin-bottom:12px">Thêm cả lớp</h2>
        <form method="post" action="{{ $ve }}#them-lop" style="display:grid;gap:14px" data-mot-lan="Đang tạo…">
            @csrf<input type="hidden" name="viec" value="them-lop">
            <div class="field"><label for="bc">Lớp</label><input id="bc" name="class_name" class="input" placeholder="Ví dụ: B1-K12" value="{{ $cu('them-lop', 'class_name') }}"></div>
            <div class="field"><label for="bl">Danh sách học viên, mỗi dòng một người</label>
                <textarea id="bl" name="list" class="input" required style="min-height:160px;padding:12px" placeholder="Nguyễn Thu Hà&#10;Trần Minh Đức&#10;Lê Hoàng Anh">{{ $cu('them-lop', 'list') }}</textarea>
                <span class="muted s13">Có thể chọn cột họ tên trong Excel rồi dán vào đây. Nếu chép cả cột lớp bên cạnh, mỗi người sẽ vào đúng lớp của mình. Mỗi lần tối đa 200 người. App tự tạo mã PIN 6 số cho từng người.</span></div>
            <button class="btn">Tạo tài khoản cho cả danh sách</button>
        </form>
        @if ($o === 'them-lop')<div style="margin-top:14px;display:grid;gap:10px">@include('thi-thu-b1.phong.manh.phieu-dang-nhap')</div>@endif
    </section>
    <section class="card hop20" id="them">
        <h2 class="h18" style="margin-bottom:12px">Thêm một học viên</h2>
        <form method="post" action="{{ $ve }}#them" style="display:grid;gap:14px" data-mot-lan="Đang tạo…">
            @csrf<input type="hidden" name="viec" value="them">
            <div class="field"><label for="n">Họ tên</label><input id="n" name="name" class="input" required value="{{ $cu('them', 'name') }}"></div>
            <div class="field"><label for="c">Lớp</label><input id="c" name="class_name" class="input" placeholder="Ví dụ: B1-K12" value="{{ $cu('them', 'class_name') }}"></div>
            <div class="field"><label for="p">Mã PIN (để trống: app tự tạo 6 số)</label><input id="p" name="pin" class="input num" inputmode="numeric" pattern="[0-9]*" minlength="4" maxlength="8" autocomplete="off"></div>
            <button class="btn">Tạo tài khoản</button>
        </form>
        @if ($o === 'them')<div style="margin-top:14px">@include('thi-thu-b1.phong.manh.phieu-dang-nhap')</div>@endif
    </section>

    <section class="card hop20" id="giao-vien" style="grid-column:1/-1;display:grid;gap:14px">
        <h2 class="h18">Tài khoản giáo viên ({{ $gv->where('active', true)->count() }})</h2>
        @foreach ($gv as $t)
            <div style="display:flex;gap:16px;align-items:flex-start;flex-wrap:wrap;border-top:1px solid var(--line);padding-top:12px">
                <div style="flex:1 1 200px"><b>{{ $t->name }}</b>@if ($t->id == $toi->id)<span class="muted"> (bạn)</span>@endif <span class="chip {{ $t->active ? 'green' : 'red' }}">{{ $t->active ? 'Đang dùng' : 'Đã khoá' }}</span><div class="muted s13">Tạo {{ H::ngay($t->created_at, 10) }}</div></div>
                <div style="flex:2 1 320px">@include('thi-thu-b1.phong.manh.viec-tai-khoan', ['u' => $t, 've' => $ve . '#giao-vien'])</div>
            </div>
        @endforeach
        <form method="post" action="{{ $ve }}#giao-vien" class="cum" data-mot-lan="Đang tạo…">
            @csrf<input type="hidden" name="viec" value="them-gv">
            <input name="name" class="input" placeholder="Họ tên giáo viên" required style="flex:1 1 200px" aria-label="Họ tên giáo viên" value="{{ $cu('them-gv', 'name') }}"><button class="btn">Thêm giáo viên</button>
        </form>
        @if ($o === 'them-gv')<div>@include('thi-thu-b1.phong.manh.phieu-dang-nhap')</div>@endif
    </section>
</main>
@endsection
