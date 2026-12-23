@extends(App\KiemTra\Trang::khung())
@section('tieu-de', 'Lớp của tôi')
@section('muc', 'kt.gv.index')
@section('trang')
@php use App\KiemTra\{HocPhan, Kt, Trang as T}; use App\ThiThuB1\Hien as H; @endphp
<div class="wrap trang">
    <div><h1>Lớp của tôi</h1><p class="muted" style="margin-top:6px">Bạn chỉ thấy các lớp mình dạy.</p></div>
    @include('phong-hoc.manh.bao')
    @if ($lop->isEmpty())<section class="card hop"><p>Bạn chưa được xếp lớp nào. Báo quản lý trung tâm.</p></section>@endif
    <div class="ds-de" style="margin:0">
        @foreach ($lop as $x)
            <article class="the-de {{ $x['l']->trang_thai === 'xong' ? 'xong' : ($x['dangMo'] || ($x['ngay'] && $x['ngay'] <= date('Y-m-d')) ? 'do' : '') }}">
                <div class="bia"><b>{{ str_replace('ON-', '', $x['l']->hoc_phan) }}</b><span class="s14" style="font-weight:600">{{ $x['siso'] }} học viên</span></div>
                <div class="than"><h3 style="font-size:18px">{{ $x['l']->ten }}</h3><p class="muted s14">@include('phong-hoc.manh.tiep-theo', ['x' => $x])</p>
                    <a class="btn" href="{{ T::r('lop', $x['l']->id) }}">Vào lớp {{ H::icon('arrow', 18) }}</a></div>
            </article>
        @endforeach
    </div>
</div>
@endsection
