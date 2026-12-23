@php
    use App\KiemTra\{Kt, Quyen, Trang as T};
    use App\ThiThuB1\Hien as H;
    $gvien = $toi->role === 'teacher';
    $o = trim($__env->yieldContent('muc'));
    if ($gvien) {
        $cho = Kt::b('bai_lam')->join('kt_buoi', 'kt_buoi.id', '=', 'kt_bai_lam.buoi_id')->where('cho_gv', true)->whereIn('lop_id', Quyen::lopCua($toi) ?? [])->count();
        $muc = [['kt.gv.index', 'Lớp của tôi'], ['kt.gv.cho-xem', 'Chờ tôi xem' . ($cho ? " ($cho)" : '')]];
    } else {
        $muc = [['kt.trang', 'Trang của tôi']];
    }
@endphp
<header class="gridbg no-print">
    <div class="wrap dau">
        <a href="{{ route($muc[0][0]) }}" style="text-decoration:none">{{ T::logo(true) }}</a>
        <nav aria-label="Điều hướng chính">
            @foreach ($muc as [$k, $ten])
                <a href="{{ route($k) }}" @if ($o === $k) aria-current="page" @endif>{{ $ten }}</a>
            @endforeach
            <a href="{{ route('home') }}">Về trang Thanh Cúc</a>
        </nav>
        <div class="dau-toi">
            <span class="dau-ten">{{ $toi->name }}{{ $gvien ? ', giáo viên' : '' }}</span>
            <form action="{{ route('kt.dang-xuat') }}" method="post">@csrf<button class="btn dark sm" type="submit" aria-label="Đăng xuất">{{ H::icon('out', 18) }}</button></form>
        </div>
    </div>
</header>
