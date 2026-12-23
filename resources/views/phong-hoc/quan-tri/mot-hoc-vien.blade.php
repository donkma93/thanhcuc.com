@extends('phong-hoc.quan-tri.khung')
@section('tieu-de', $u->name)
@section('trang')
@php
    use App\KiemTra\{HocPhan, Kt, TongKet};
    use App\ThiThuB1\Hien as H;
    $url = route('admin.kt.mot-hoc-vien', $u->id);
    $hoc = $gd->where('trang_thai', 'hoc');
    $hp = $hoc->pluck('hoc_phan')->filter(fn ($x) => HocPhan::coBai($x));
    $vao = $hp->map(fn ($x) => "Bài kiểm tra $x, tại lớp")->values()->all();
    $khong = array_map(fn ($x) => "Bài kiểm tra $x", array_values(array_diff(HocPhan::DS, $hp->all())));
    foreach (['b1' => 'B1', 'b2' => 'B2'] as $k => $t) {
        $c = "Khu ôn và thi thử telc $t";
        if ($q[$k]) { $vao[] = $c . (!empty($q['han'][$k]) ? ', đến ' . Kt::ngay($q['han'][$k]) : ''); } else { $khong[] = $c; }
    }
    if (collect($lam)->filter()->isNotEmpty()) { $vao[] = 'Kết quả các bài đã làm'; }
    $tt = ['hoc' => 'Đang học', 'bao_luu' => 'Bảo lưu', 'xong' => 'Đã xong', 'nghi' => 'Đã rời lớp'];
@endphp
<div class="wrap trang">
    <div><a class="btn ghost sm" href="{{ route('admin.kt.hoc-vien') }}">{{ H::icon('back', 16) }} Danh sách học viên</a><h1 style="margin-top:14px">{{ $u->name }}</h1><p class="muted" style="margin-top:4px">{{ $ma }}. {{ $hoc->count() ? 'Đang học: ' . $hoc->pluck('lop_ten')->implode('; ') : 'Chưa có lớp' }}</p></div>
    @include('phong-hoc.manh.bao')
    <section class="card hop"><h2>Tài khoản này thấy gì</h2><p class="muted" style="margin:4px 0 14px">Tự tính từ lớp đang học. Đổi lớp thì quyền đổi theo ngay.@unless (Kt::gioiHan()) <b>Giới hạn khu ôn đang tắt, nên hiện tài khoản nào cũng vào được cả hai khu ôn B1, B2.</b>@endunless</p>
        <div class="thay"><div class="fb ok"><b class="chu-dung">Vào được</b><ul>@forelse ($vao as $x)<li>{{ $x }}</li>@empty<li>Không có gì</li>@endforelse</ul></div><div class="fb"><b class="muted">Không vào được</b><ul class="muted">@foreach ($khong as $x)<li>{{ $x }}</li>@endforeach</ul></div></div></section>
    <section class="card hop"><h2>Lớp</h2>
        <div class="viec">@foreach ($gd as $g)<div><span><b>{{ $g->lop_ten }}</b>, {{ $tt[$g->trang_thai] ?? '' }}<br><span class="muted s14">{{ collect($lam[$g->id])->map(fn ($l, $i) => HocPhan::BAI[$i] . ' ' . (collect($l)->whereNotNull('phan_tram')->isEmpty() ? '…' : Kt::so(collect($l)->max('phan_tram')) . '%'))->implode(', ') ?: 'Chưa làm bài nào' }}{{ $g->tk_trang_thai === 'duyet' ? '. ' . TongKet::tenKl($g->ket_luan, $g->hoc_phan) : '' }}</span></span>
            @if (in_array($g->trang_thai, ['hoc', 'bao_luu'], true))<div class="cum">@foreach ($g->trang_thai === 'hoc' ? ['bao_luu' => 'Bảo lưu', 'roi_lop' => 'Ra khỏi lớp'] : ['hoc_tiep' => 'Học tiếp', 'roi_lop' => 'Ra khỏi lớp'] as $k => $t)<form method="post" action="{{ $url }}" @if ($k === 'roi_lop') data-kt-hoi="Cho {{ $u->name }} ra khỏi lớp {{ $g->lop_ten }}?" @endif>@csrf<input type="hidden" name="viec" value="{{ $k }}"><input type="hidden" name="gd" value="{{ $g->id }}"><button class="btn ghost sm">{{ $t }}</button></form>@endforeach</div>@endif
            @if ($g->trang_thai === 'hoc' && HocPhan::coBai($g->hoc_phan))<form method="post" action="{{ $url }}" class="cum s14" style="flex:1 0 100%">@csrf<input type="hidden" name="viec" value="bo_bai"><input type="hidden" name="gd" value="{{ $g->id }}"><span>Không tính vì vào muộn:</span>@foreach (['1', '2', '3'] as $i)<label class="cum"><input type="checkbox" name="bo[]" value="{{ $i }}" @checked(in_array($i, explode(',', $g->bo_bai), true)) style="width:18px;height:18px"> Bài {{ $i }}</label>@endforeach<button class="btn ghost sm">Lưu</button></form>@endif</div>@endforeach</div>
        <form method="post" action="{{ $url }}" class="cot2" style="margin-top:14px">@csrf<input type="hidden" name="viec" value="vao_lop"><div class="field"><label for="lop">Chuyển lớp hoặc học thêm lớp</label><select class="input" id="lop" name="lop"><option value="">Chọn lớp</option>@foreach ($lop as $l)<option value="{{ $l->id }}">{{ $l->ten }} ({{ HocPhan::ten($l->hoc_phan) }})</option>@endforeach</select></div><div><button class="btn ghost">Vào lớp</button></div></form>
        <p class="muted s14" style="margin-top:8px">Cùng học phần thì là chuyển lớp, kết quả đi theo. Khác học phần thì là học thêm lớp thứ hai.</p></section>
    <section class="card hop"><h2>Quyền ôn tại nhà có thời hạn</h2>
        <div class="viec">@foreach ($quyen as $k)<div><span><b>Ôn telc {{ strtoupper($k->khu) }}</b>, {{ $k->den_ngay ? 'đến ' . Kt::ngay($k->den_ngay) : 'chưa có hạn' }}<br><span class="muted s14">{{ ['tam' => 'Giữ tạm cho tới khi xếp lớp', 'cap' => 'Quản lý cấp', 'cho_thi' => 'Chờ thi telc sau khi hết lớp'][$k->ly_do] ?? '' }}</span></span><form method="post" action="{{ $url }}">@csrf<input type="hidden" name="viec" value="bo_quyen"><input type="hidden" name="khu" value="{{ $k->khu }}"><button class="btn ghost sm">Bỏ quyền</button></form></div>@endforeach</div>
        <form method="post" action="{{ $url }}" class="cot2" style="margin-top:12px">@csrf<input type="hidden" name="viec" value="quyen"><div class="field"><label for="khu">Khu ôn</label><select class="input" id="khu" name="khu"><option value="b1">Ôn telc B1</option><option value="b2">Ôn telc B2</option></select></div><div class="field"><label for="han">Đến ngày</label><input class="input" type="date" id="han" name="den_ngay" required></div><div><button class="btn ghost">Cấp quyền</button></div></form></section>
    <section class="card hop"><h2>Mã PIN</h2>@if ($pin)<p style="margin-top:8px">PIN mới: <b class="num" style="font-size:20px">{{ $pin }}</b>. Chỉ hiện lần này.</p>@else<form method="post" action="{{ $url }}" style="margin-top:10px" data-kt-hoi="Cấp mã PIN mới? Mã cũ hết dùng được.">@csrf<input type="hidden" name="viec" value="pin"><button class="btn ghost">Cấp lại PIN</button></form>@endif</section>
</div>
@endsection
