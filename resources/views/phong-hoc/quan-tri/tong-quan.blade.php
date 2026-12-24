@extends('phong-hoc.quan-tri.khung')
@section('tieu-de', 'Tổng quan')
@section('trang')
@php use App\KiemTra\{HocPhan, Kt, Trang as T}; $mx = max(1, max(array_column($cap, 0))); $tre = $lop->filter(fn ($x) => $x['tre'] > 0); $co = $duyet || $cho || $chuaLop || $tre->count() || $chuY || $cauNghi; @endphp
<div class="wrap trang">
    <h1>Tổng quan trung tâm</h1>
    @include('phong-hoc.manh.bao')
    @unless (Kt::daMo())<p class="alert goi-y">Khu này đang ẩn với học viên. Chỉ giáo viên và lớp chạy thử vào được. <a href="{{ route('admin.kt.cai-dat') }}">Mở ở Cài đặt</a>.</p>@endunless
    <div class="hai2">
        <section class="card hop"><h2>Học viên theo trình độ</h2><div class="cap" style="margin-top:12px">
            @foreach ($cap as $hp => [$n, $l])<div class="kn"><b>{{ HocPhan::ten($hp) }}</b><span class="day"><i style="width:{{ $n / $mx * 100 }}%"></i></span><span class="s14 num">{{ $l ? "$n người, $l lớp" : 'Chưa có lớp' }}</span></div>@endforeach</div></section>
        <section class="card hop"><h2>Cần xử lý</h2><div class="viec" style="margin-top:6px">
            @if ($duyet)<div><span><b>Duyệt lên lớp</b><br><span class="muted s14">{{ $duyet }} học viên</span></span><a class="btn sm" href="{{ route('admin.kt.duyet') }}">Xem</a></div>@endif
            @if ($cho)<div><span><b class="{{ $choLau ? 'chu-sai' : '' }}">{{ $cho }} bài chờ giáo viên xem</b><br><span class="muted s14">{{ $choLau ? "$choLau bài đã quá 2 ngày" : 'Chưa bài nào quá 2 ngày' }}</span></span><a class="btn ghost sm" href="{{ route('admin.kt.cho-xem') }}">Xem</a></div>@endif
            @foreach ($tre as $x)<div><span><b>{{ $x['l']->ten }} quá lịch</b><br><span class="muted s14">{{ HocPhan::BAI[$x['ke']] }} chậm {{ $x['tre'] }} ngày. {{ $x['gv'] }}</span></span><a class="btn ghost sm" href="{{ route('admin.kt.lop', $x['l']->id) }}">Vào lớp</a></div>@endforeach
            @foreach ($chuY as $x)<div><span><b>{{ $x['ten'] }}</b><br><span class="muted s14">{{ $x['vi'] }}. {{ $x['lop'] }}</span></span></div>@endforeach
            @foreach ($cauNghi as $x)<div><span><b>Câu {{ $x['cau'] }}, {{ $x['de'] }}: chỉ {{ $x['pt'] }}% đúng</b><br><span class="muted s14">{{ T::de($x['hoi']) }} ({{ $x['n'] }} lượt làm). Nên xem lại câu này.</span></span></div>@endforeach
            @if ($chuaLop)<div><span><b>{{ $chuaLop }} học viên không ở lớp nào</b><br><span class="muted s14">Bảo lưu, đã nghỉ hoặc chờ xếp lớp</span></span><a class="btn ghost sm" href="{{ route('admin.kt.hoc-vien', ['loc' => 'chua-lop']) }}">Xem</a></div>@endif
            @unless ($co)<div><span class="muted">Không có việc nào chờ.</span></div>@endunless
        </div></section>
    </div>
    <section class="card hop"><h2>Các lớp đang chạy</h2>@include('phong-hoc.manh.bang-lop', ['lop' => $lop, 'dat' => $dat])</section>
</div>
@endsection
