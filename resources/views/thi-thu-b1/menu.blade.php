{{-- Mục menu "Thi thử B1 · B2" trên thanh menu của web, được gọi một dòng trong layouts/app.blade.php --}}
@php
    $nhomMenu = ['b1' => config('thi_thu_b1.muc')];
    if (App\ThiThuB1\Kho::coCap('b2')) {
        $mucB2 = config('thi_thu_b1.muc');
        unset($mucB2['chan-doan']); // bài chẩn đoán chỉ có ở B1
        if (!is_file(rtrim(config('thi_thu_b1.thu_muc_b2'), '/') . '/luyen-viet.json')) {
            unset($mucB2['luyen-viet']);
        }
        $nhomMenu['b2'] = $mucB2;
    }
@endphp
<li class="nav-item dropdown b1-menu">
    <link href="{{ asset('css/thi-thu-b1.css') }}" rel="stylesheet">
    <a class="nav-link {{ Request::is('thi-thu-tieng-duc*') ? 'active' : '' }}" href="{{ count($nhomMenu) > 1 ? route('thi-thu.chon') : route('thi-thu-b1.index', ['capdo' => 'b1']) }}">
        <i class="fas fa-file-signature me-2"></i>THI THỬ B1 · B2
    </a>
    <ul class="dropdown-menu shadow-lg border-0" aria-label="Thi thử và ôn luyện tiếng Đức B1, B2">
        @if (App\KiemTra\Kt::daMo())
            <li>
                <a class="dropdown-header b1-menu-nhom" href="{{ route('kt.vao') }}">Kiểm tra tại lớp A1 – B1</a>
            </li>
            <li>
                <a class="dropdown-item fw-semibold py-2" href="{{ route('kt.vao') }}">
                    <i class="fas fa-door-open fa-fw me-2 text-primary"></i>Phòng học &amp; thi
                </a>
            </li>
            <li><hr class="dropdown-divider"></li>
        @endif
        @foreach ($nhomMenu as $capMenu => $dsMuc)
            @if (!$loop->first)
                <li><hr class="dropdown-divider"></li>
            @endif
            <li>
                <a class="dropdown-header b1-menu-nhom" href="{{ route('thi-thu-b1.index', ['capdo' => $capMenu]) }}">Trình độ {{ strtoupper($capMenu) }}</a>
            </li>
            @foreach ($dsMuc as $khoa => $m)
                <li>
                    <a class="dropdown-item fw-semibold py-2" href="{{ route('thi-thu-b1.vao', ['capdo' => $capMenu, 'muc' => $khoa]) }}">
                        <i class="fas {{ $m['icon'] }} fa-fw me-2 text-primary"></i>{{ $m['ten'] }}
                    </a>
                </li>
            @endforeach
        @endforeach
    </ul>
</li>
