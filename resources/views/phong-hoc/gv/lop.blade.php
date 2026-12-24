@extends(App\KiemTra\Trang::khung())
@section('tieu-de', $lop->ten)
@section('trang')
@php use App\KiemTra\{HocPhan, Kt, Trang as T}; $tabs = ['kiem-tra' => 'Kiểm tra', 'hoc-vien' => 'Học viên']; if (HocPhan::coBai($lop->hoc_phan)) { $tabs['len-lop'] = 'Lên lớp'; } @endphp
<section class="hero" data-lon="{{ HocPhan::capLon($lop->hoc_phan) }}"><div class="wrap" style="padding-top:26px;padding-bottom:26px"><div>
    <h1 style="font-size:32px">{{ $lop->ten }}</h1>
    <p style="margin-top:6px">{{ HocPhan::ten($lop->hoc_phan) }}, {{ $hv->count() }} học viên{{ $lop->bat_dau ? ', bắt đầu ' . Kt::ngay($lop->bat_dau) : '' }}{{ $lop->thu ? '. Lớp chạy thử' : '' }}</p>
</div></div></section>
<nav class="mucluc no-print" aria-label="Các mục của lớp"><div class="wrap">@foreach ($tabs as $k => $t)<a href="{{ T::r('lop', ['id' => $lop->id, 'muc' => $k]) }}" @if ($muc === $k) aria-current="page" @endif>{{ $t }}</a>@endforeach</div></nav>
<div class="wrap trang">
    @include('phong-hoc.manh.bao')
    @include('phong-hoc.gv.' . $muc)
</div>
@endsection
