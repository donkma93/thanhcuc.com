@extends('phong-hoc.quan-tri.khung')
@section('tieu-de', $lop->ten)
@section('trang')
@php use App\KiemTra\{HocPhan, Kt}; use App\ThiThuB1\Hien as H; $u = route('admin.kt.sua-lop', $lop->id); @endphp
<div class="wrap trang">
    <div><a class="btn ghost sm" href="{{ route('admin.kt.lop-hoc') }}">{{ H::icon('back', 16) }} Lớp học</a><h1 style="margin-top:14px">{{ $lop->ten }}</h1>
        <p class="muted" style="margin-top:4px">{{ HocPhan::ten($lop->hoc_phan) }}{{ $lop->trang_thai === 'xong' ? '. Đã kết thúc' : '' }}. <a href="{{ route('admin.kt.lop', $lop->id) }}">Mở trang của lớp</a></p></div>
    @include('phong-hoc.manh.bao')
    @if ($them)
        @if ($them['co'])<p class="alert ok">Đã đưa vào lớp: {{ implode(', ', $them['co']) }}.</p>@endif
        @if ($them['loi'])<div class="alert err" role="alert">Chưa thêm được:<ul style="margin:6px 0 0;padding-left:18px">@foreach ($them['loi'] as $x)<li>{{ $x }}</li>@endforeach</ul></div>@endif
        @if ($them['trung'])
            <section class="card hop" style="border-color:var(--amber)"><h2>Có {{ count($them['trung']) }} người trùng họ tên</h2>
                <p class="muted" style="margin:4px 0 12px">Chọn đúng người cũ thì tài khoản và kết quả cũ đi theo. Người khác trùng tên thì tạo tài khoản mới, đăng nhập bằng mã học viên.</p>
                <form method="post" action="{{ $u }}" style="display:grid;gap:14px" data-mot-lan="Đang lưu…">@csrf<input type="hidden" name="viec" value="trung">
                    @foreach ($them['trung'] as $i => $x)<div class="field" style="max-width:520px"><label for="t{{ $i }}">{{ $x['ten'] }}</label><input type="hidden" name="nguoi[{{ $i }}][ten]" value="{{ $x['ten'] }}"><select class="input" id="t{{ $i }}" name="nguoi[{{ $i }}][chon]"><option value="">Chưa thêm</option>@foreach ($x['ds'] as $o)<option value="{{ $o['id'] }}">Người cũ: {{ $o['chu'] }}</option>@endforeach<option value="moi">Người khác, tạo tài khoản mới</option></select></div>@endforeach
                    <div><button class="btn">Thêm vào lớp</button></div></form></section>
        @endif
        @if ($them['moi'])
            <section class="card hop"><div class="hang"><h2>Đã tạo {{ count($them['moi']) }} tài khoản</h2><button type="button" class="btn" data-in-phieu>In phiếu đăng nhập</button></div>
                <p class="muted" style="margin:4px 0 12px">Mã PIN chỉ hiện lần này. In phiếu và phát cho học viên.</p>
                <div class="login-cards">@foreach ($them['moi'] as $p)<div class="login-card"><div class="muted s13">Phòng học &amp; thi, {{ $lop->ten }}</div><div style="font-weight:700;font-size:17px;margin:4px 0">{{ $p['name'] }}</div><div>Mã học viên: <b class="num">{{ $p['ma'] }}</b></div><div>Mã PIN: <b class="num" style="font-size:20px;letter-spacing:2px">{{ $p['pin'] }}</b></div>@if ($p['trung'])<div class="s13">Đăng nhập bằng mã học viên, vì trùng họ tên.</div>@endif<div class="muted s13" style="margin-top:4px">Vào {{ request()->getHost() }}/phong-hoc. Giữ kín mã PIN.</div></div>@endforeach</div></section>
        @endif
    @endif
    @if ($lop->trang_thai === 'dang')
        <section class="card hop"><h2>Học viên ({{ $hv->where('trang_thai', 'hoc')->count() }})</h2>
            <div class="tl"><table class="tbl"><tbody>@forelse ($hv as $g)<tr><td><b>{{ $g->name }}</b></td><td class="num">{{ $g->ma }}</td><td class="muted">{{ $g->trang_thai === 'bao_luu' ? 'Đang bảo lưu' : '' }}</td><td><a class="btn ghost sm" href="{{ route('admin.kt.mot-hoc-vien', $g->user_id) }}">Quyền và lớp</a></td></tr>@empty<tr><td>Lớp chưa có học viên.</td></tr>@endforelse</tbody></table></div>
            <form method="post" action="{{ $u }}" style="display:grid;gap:14px;margin-top:16px" data-mot-lan="Đang thêm…">@csrf<input type="hidden" name="viec" value="them">
                <div class="field"><label for="ds">Thêm học viên, mỗi dòng một họ tên hoặc mã học viên</label><textarea class="input" id="ds" name="ds" required></textarea></div><div><button class="btn ghost">Thêm vào lớp</button></div></form></section>
        <section class="card hop"><h2>Giáo viên</h2><div class="viec">@foreach ($gvLop as $g)<div><span><b>{{ $g->name }}</b>{{ $g->den_ngay ? ', dạy thay đến ' . Kt::ngay($g->den_ngay) : '' }}</span><form method="post" action="{{ $u }}">@csrf<input type="hidden" name="viec" value="bo_gv"><input type="hidden" name="gv" value="{{ $g->user_id }}"><button class="btn ghost sm">Bỏ khỏi lớp</button></form></div>@endforeach</div>
            <form method="post" action="{{ $u }}" class="cot2" style="margin-top:12px">@csrf<input type="hidden" name="viec" value="them_gv">
                <div class="field"><label for="gv">Thêm giáo viên</label><select class="input" id="gv" name="gv">@foreach ($gv as $g)<option value="{{ $g->id }}">{{ $g->name }}</option>@endforeach</select></div>
                <div class="field"><label for="den">Dạy thay đến ngày (để trống nếu dạy chính)</label><input class="input" type="date" id="den" name="den_ngay"></div><div><button class="btn ghost">Thêm</button></div></form></section>
        <section class="card hop"><h2>Thông tin lớp</h2><form method="post" action="{{ $u }}" style="display:grid;gap:16px;margin-top:14px">@csrf<input type="hidden" name="viec" value="sua">
            <div class="cot2"><div class="field"><label for="ten">Tên lớp</label><input class="input" id="ten" name="ten" maxlength="80" required value="{{ old('ten', $lop->ten) }}"></div><div class="field"><label for="bd">Ngày bắt đầu</label><input class="input" type="date" id="bd" name="bat_dau" value="{{ $lop->bat_dau }}"></div></div>
            @include('phong-hoc.manh.o-lop', ['lop' => $lop])<div><button class="btn ghost">Lưu</button></div></form></section>
        <section class="card hop"><h2>Kết thúc lớp</h2><p class="muted" style="margin:4px 0 12px">Học viên ra khỏi lớp, kết quả cũ vẫn giữ. Lớp B1.2 và lớp ôn được giữ khu ôn thêm 3 tháng.</p>
            <form method="post" action="{{ $u }}" data-kt-hoi="Kết thúc lớp {{ $lop->ten }}?">@csrf<input type="hidden" name="viec" value="ket_thuc"><button class="btn ghost">Kết thúc lớp</button></form></section>
    @else
        <form method="post" action="{{ $u }}">@csrf<input type="hidden" name="viec" value="mo_lai"><button class="btn ghost">Mở lại lớp</button></form>
    @endif
</div>
@endsection
