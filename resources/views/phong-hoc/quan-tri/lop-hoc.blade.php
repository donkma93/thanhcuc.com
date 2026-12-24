@extends('phong-hoc.quan-tri.khung')
@section('tieu-de', 'Lớp học')
@section('trang')
@php use App\KiemTra\HocPhan; @endphp
<div class="wrap trang">
    <h1>Lớp học</h1>
    @include('phong-hoc.manh.bao')
    <section class="card hop"><h2>Các lớp đang chạy</h2>@include('phong-hoc.manh.bang-lop', ['lop' => $dang])</section>
    <section class="card hop"><h2>Tạo lớp mới</h2>
        <form method="post" action="{{ route('admin.kt.lop-hoc') }}" style="display:grid;gap:16px;margin-top:14px" data-mot-lan="Đang tạo…">@csrf
            <div class="cot2">
                <div class="field"><label for="l-ten">Tên lớp</label><input class="input" id="l-ten" name="ten" maxlength="80" required placeholder="A1.1 – Tối 2-4-6" value="{{ old('ten') }}"></div>
                <div class="field"><label for="l-hp">Học phần</label><select class="input" id="l-hp" name="hoc_phan">@foreach (HocPhan::tatCa() as $hp)<option value="{{ $hp }}" @selected(old('hoc_phan') === $hp)>{{ HocPhan::ten($hp) }}</option>@endforeach</select></div>
                <div class="field"><label for="l-gv">Giáo viên</label><select class="input" id="l-gv" name="gv"><option value="">Chưa xếp</option>@foreach ($gv as $g)<option value="{{ $g->id }}" @selected((int) old('gv') === (int) $g->id)>{{ $g->name }}</option>@endforeach</select></div>
                <div class="field"><label for="l-bd">Ngày bắt đầu</label><input class="input" type="date" id="l-bd" name="bat_dau" value="{{ old('bat_dau') }}"></div>
            </div>
            @if ($gv->isEmpty())<p class="muted s14">Chưa có tài khoản giáo viên. Tạo ở <a href="{{ route('admin.thi-thu-b1.cai-dat', ['capdo' => 'b1']) }}">Cài đặt phòng thi</a>.</p>@endif
            @include('phong-hoc.manh.o-lop', ['lop' => null])
            <div class="field"><label for="l-ds">Danh sách học viên, mỗi dòng một họ tên hoặc mã học viên (dán từ Excel được)</label><textarea class="input" id="l-ds" name="ds">{{ old('ds') }}</textarea></div>
            <div><button class="btn" type="submit">Tạo lớp và tài khoản</button></div>
        </form></section>
    @if ($xong->isNotEmpty())<section class="card hop"><h2>Lớp đã kết thúc</h2>@include('phong-hoc.manh.bang-lop', ['lop' => $xong])</section>@endif
</div>
@endsection
