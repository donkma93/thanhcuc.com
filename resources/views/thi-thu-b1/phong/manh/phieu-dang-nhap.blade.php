{{-- Phiếu đăng nhập. PIN chỉ hiện một lần (CSDL chỉ giữ bản mã hoá). Cần: kq = [loi, moi, boQua] --}}
@if (!empty($kq['loi']))<p class="alert err" role="alert">{{ $kq['loi'] }}</p>@endif
@if (!empty($kq['moi']))
    <div style="display:grid;gap:10px">
        <div class="alert ok" role="status">Đã tạo / cập nhật {{ count($kq['moi']) }} tài khoản. <b>Mã PIN chỉ hiện lần này</b> — in phiếu hoặc chép lại ngay.</div>
        <div class="cum">
            <button type="button" class="btn" data-in-phieu>In phiếu đăng nhập</button>
            <button type="button" class="btn ghost" data-chep="{{ implode("\n", array_map(fn ($a) => "{$a['name']}\t{$a['class_name']}\t{$a['pin']}", $kq['moi'])) }}" title="Chép dạng bảng, dán vào Excel được">Chép danh sách</button>
        </div>
        <div class="login-cards">
            @foreach ($kq['moi'] as $a)
                <div class="login-card">
                    <div class="muted" style="font-size:12px">Thi thử tiếng Đức B1 · {{ $a['role'] === 'teacher' ? 'Giáo viên' : 'Lớp ' . ($a['class_name'] ?: '—') }}</div>
                    <div style="font-weight:700;font-size:17px;margin:4px 0">{{ $a['name'] }}</div>
                    <div>Mã PIN: <b class="num" style="font-size:20px;letter-spacing:2px">{{ $a['pin'] }}</b></div>
                    <div class="muted" style="font-size:12px;margin-top:4px">Vào {{ request()->getHost() }}, mục "Thi thử tiếng Đức B1" · nhập đúng họ tên như trên và mã PIN. Giữ kín mã PIN.</div>
                </div>
            @endforeach
        </div>
    </div>
@endif
@if (!empty($kq['boQua']))
    <div class="alert err" role="alert">Bỏ qua {{ count($kq['boQua']) }} dòng:
        <ul style="margin:6px 0 0;padding-left:18px">@foreach ($kq['boQua'] as $b)<li><b>{{ $b['name'] }}</b> — {{ $b['reason'] }}</li>@endforeach</ul>
        Sửa tên (thêm chữ đệm, tên lớp hoặc năm sinh) rồi thêm lại các dòng này.
    </div>
@endif
